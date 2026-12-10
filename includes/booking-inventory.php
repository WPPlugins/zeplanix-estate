<?php
/**
 * Stays, step 1 (0.9.4): accommodation and room-type settings, seasons, closed dates
 * and the night inventory for the next 365 days. Prices, availability and holds: booking-availability.php (0.9.5).
 *
 * Dates are local calendar dates of the accommodation (Y-m-d, see Core\StayDates).
 * Seasons and closed-date ranges are inclusive: start and end are both nights of the range.
 * Money is stored in minor units in the accommodation's currency.
 *
 * Filters: zxes_inventory_days, zxes_inventory_capacity, zxes_night_rule.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own tables (zxes_inventory, zxes_holds, zxes_bookings): availability must be read live inside transactions, a cache would hand out nights that are already taken.

const ZXES_STAY_LIMITS = array(
	'units'   => 999,
	'guests'  => 99,
	'nights'  => 365,
	'seasons' => 60,
	'closed'  => 200,
	'price'   => 100000000000,
);

/** Days the inventory is kept ready ahead (today included). */
function zxes_inventory_days() {
	return max( 30, min( 730, (int) apply_filters( 'zxes_inventory_days', 365 ) ) );
}

/* ---------- validation helpers (pure) ---------- */

/** "HH:MM", 24 hours. */
function zxes_valid_time( $s ) {
	return is_string( $s ) && (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $s );
}

/** Valid IANA time zone or ''. */
function zxes_valid_tz( $tz ) {
	return is_string( $tz ) && '' !== $tz && in_array( $tz, timezone_identifiers_list(), true ) ? $tz : '';
}

/** Whole number in [min, max] from user input, or null. */
function zxes_int_in( $raw, $min, $max ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw || ! preg_match( '/^[0-9]+$/', (string) $raw ) || strlen( $raw ) > 6 ) {
		return null;
	}
	$n = (int) $raw;
	return $n >= $min && $n <= $max ? $n : null;
}

/** Price input → minor units (0 allowed), or null. */
function zxes_price_in( $raw, $currency ) {
	$m = \Zeplanix\Core\Money::parse( (string) $raw, $currency );
	return $m && $m->minor() >= 0 && $m->minor() <= ZXES_STAY_LIMITS['price'] ? $m->minor() : null;
}

/** Minor units → plain input value ("125" or "125.50"); '' for null. */
function zxes_price_out( $minor, $currency ) {
	if ( null === $minor || '' === $minor ) {
		return '';
	}
	$exp  = \Zeplanix\Core\Money::exponent( $currency );
	$unit = 10 ** $exp;
	$int  = intdiv( (int) $minor, $unit );
	$frac = (int) $minor % $unit;
	return (string) $int . ( $frac ? '.' . str_pad( (string) $frac, $exp, '0', STR_PAD_LEFT ) : '' );
}

/** Day after / before a Y-m-d date. */
function zxes_day_shift( $date, $days ) {
	return ( new DateTimeImmutable( $date, new DateTimeZone( 'UTC' ) ) )->modify( ( $days >= 0 ? '+' : '' ) . (int) $days . ' day' )->format( 'Y-m-d' );
}

/**
 * Sort and merge inclusive date ranges; invalid ranges are dropped. Adjacent ranges are merged.
 *
 * @param array $ranges List of [start, end].
 * @return array<int, array{0:string,1:string}>
 */
function zxes_ranges_normalize( $ranges ) {
	$ok = array();
	foreach ( (array) $ranges as $r ) {
		if ( is_array( $r ) && isset( $r[0], $r[1] ) && \Zeplanix\Core\StayDates::valid( $r[0] ) && \Zeplanix\Core\StayDates::valid( $r[1] ) && $r[0] <= $r[1] ) {
			$ok[] = array( (string) $r[0], (string) $r[1] );
		}
	}
	usort( $ok, function ( $a, $b ) { return strcmp( $a[0], $b[0] ); } );
	$out = array();
	foreach ( $ok as $r ) {
		$last = count( $out ) - 1;
		if ( $last >= 0 && $r[0] <= zxes_day_shift( $out[ $last ][1], 1 ) ) {
			$out[ $last ][1] = max( $out[ $last ][1], $r[1] );
		} else {
			$out[] = $r;
		}
	}
	return $out;
}

/** Is a night inside one of the (normalized) ranges? */
function zxes_ranges_has( $ranges, $night ) {
	foreach ( (array) $ranges as $r ) {
		if ( $night >= $r[0] && $night <= $r[1] ) {
			return true;
		}
	}
	return false;
}

/**
 * Validate closed-date rows from the editor. Rows with both fields empty are ignored.
 *
 * @return array{ranges: array, errors: string[]}
 */
function zxes_closed_validate( $rows ) {
	$ranges = array();
	$errors = array();
	foreach ( array_slice( (array) $rows, 0, ZXES_STAY_LIMITS['closed'] ) as $row ) {
		$s = isset( $row['start'] ) ? trim( (string) $row['start'] ) : '';
		$e = isset( $row['end'] ) ? trim( (string) $row['end'] ) : '';
		if ( '' === $s && '' === $e ) {
			continue;
		}
		if ( '' === $e ) {
			$e = $s; // One closed night.
		}
		if ( ! \Zeplanix\Core\StayDates::valid( $s ) || ! \Zeplanix\Core\StayDates::valid( $e ) ) {
			$errors[] = 'required';
		} elseif ( $e < $s ) {
			$errors[] = 'dates';
		} else {
			$ranges[] = array( $s, $e );
		}
	}
	return array( 'ranges' => zxes_ranges_normalize( $ranges ), 'errors' => array_values( array_unique( $errors ) ) );
}

/**
 * Validate season rows. Rows with every field empty are ignored. Price and minimum nights are optional
 * (empty = the room type's price / the accommodation's minimum). Overlapping seasons are refused.
 *
 * @param array  $rows     Raw rows.
 * @param string $currency ISO currency of the accommodation.
 * @return array{seasons: array, errors: string[]}
 */
function zxes_seasons_validate( $rows, $currency ) {
	$out    = array();
	$errors = array();
	foreach ( array_slice( (array) $rows, 0, ZXES_STAY_LIMITS['seasons'] ) as $row ) {
		$row  = (array) $row;
		$name = isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '';
		$s    = isset( $row['start'] ) ? trim( (string) $row['start'] ) : '';
		$e    = isset( $row['end'] ) ? trim( (string) $row['end'] ) : '';
		$p    = isset( $row['price'] ) ? trim( (string) $row['price'] ) : '';
		$mn   = isset( $row['min'] ) ? trim( (string) $row['min'] ) : '';
		$days = isset( $row['days'] ) ? (array) $row['days'] : array();
		if ( '' === $name && '' === $s && '' === $e && '' === $p && '' === $mn ) {
			continue; // An added but untouched row (the weekdays are pre-ticked).
		}
		if ( '' === $name || ! $days || ! \Zeplanix\Core\StayDates::valid( $s ) || ! \Zeplanix\Core\StayDates::valid( $e ) ) {
			$errors[] = 'required';
			continue;
		}
		if ( $e < $s ) {
			$errors[] = 'dates';
			continue;
		}
		$price = null;
		if ( '' !== $p ) {
			$price = zxes_price_in( $p, $currency );
			if ( null === $price ) {
				$errors[] = 'price';
				continue;
			}
		}
		$min = null;
		if ( '' !== $mn ) {
			$min = zxes_int_in( $mn, 1, ZXES_STAY_LIMITS['nights'] );
			if ( null === $min ) {
				$errors[] = 'count';
				continue;
			}
		}
		$d = array();
		foreach ( $days as $day ) {
			$day = zxes_int_in( $day, 0, 6 );
			if ( null !== $day ) {
				$d[ $day ] = $day;
			}
		}
		ksort( $d );
		$out[] = array(
			'name'  => function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 60 ) : substr( $name, 0, 60 ),
			'start' => $s,
			'end'   => $e,
			'price' => $price,
			'min'   => $min,
			'days'  => 7 === count( $d ) ? array() : array_values( $d ), // All days = no restriction.
		);
	}
	usort( $out, function ( $a, $b ) { return strcmp( $a['start'], $b['start'] ); } );
	for ( $i = 1, $n = count( $out ); $i < $n; $i++ ) {
		if ( $out[ $i ]['start'] <= $out[ $i - 1 ]['end'] ) {
			$errors[] = 'overlap';
			break;
		}
	}
	return array( 'seasons' => $out, 'errors' => array_values( array_unique( $errors ) ) );
}

/* ---------- stored settings ---------- */

/** Settings of an accommodation with defaults. */
function zxes_stay_settings( $acc_id ) {
	$acc_id = (int) $acc_id;
	$cur    = (string) get_post_meta( $acc_id, '_zxes_currency', true );
	$min    = (int) get_post_meta( $acc_id, '_zxes_s_min', true );
	$closed = get_post_meta( $acc_id, '_zxes_s_closed', true );
	return array(
		'tz'        => zxes_valid_tz( (string) get_post_meta( $acc_id, '_zxes_s_tz', true ) ),
		'check_in'  => zxes_valid_time( (string) get_post_meta( $acc_id, '_zxes_s_in', true ) ) ? (string) get_post_meta( $acc_id, '_zxes_s_in', true ) : '15:00',
		'check_out' => zxes_valid_time( (string) get_post_meta( $acc_id, '_zxes_s_out', true ) ) ? (string) get_post_meta( $acc_id, '_zxes_s_out', true ) : '11:00',
		'rules'     => (string) get_post_meta( $acc_id, '_zxes_s_rules', true ),
		'min'       => $min > 0 ? $min : 1,
		'currency'  => in_array( $cur, zxes_currencies(), true ) ? $cur : (string) zxes_setting( 'currency' ),
		'closed'    => zxes_ranges_normalize( is_array( $closed ) ? $closed : array() ),
	);
}

/** Settings of a room/unit type with defaults; price is minor units or null (unknown). */
function zxes_unit_settings( $unit_id ) {
	$unit_id = (int) $unit_id;
	$price   = get_post_meta( $unit_id, '_zxes_u_price', true );
	$count   = (int) get_post_meta( $unit_id, '_zxes_u_count', true );
	$guests  = (int) get_post_meta( $unit_id, '_zxes_u_guests', true );
	$seasons = get_post_meta( $unit_id, '_zxes_u_seasons', true );
	$closed  = get_post_meta( $unit_id, '_zxes_u_closed', true );
	$amen    = get_post_meta( $unit_id, '_zxes_u_amen', true );
	return array(
		'accommodation' => (int) wp_get_post_parent_id( $unit_id ),
		'price'         => '' === $price || null === $price || ! is_numeric( $price ) ? null : (int) $price,
		'count'         => $count > 0 ? min( $count, ZXES_STAY_LIMITS['units'] ) : 1,
		'guests'        => $guests > 0 ? $guests : 2,
		'amenities'     => is_array( $amen ) ? array_values( array_map( 'sanitize_key', $amen ) ) : array(),
		'seasons'       => is_array( $seasons ) ? $seasons : array(),
		'closed'        => zxes_ranges_normalize( is_array( $closed ) ? $closed : array() ),
	);
}

/** Amenity choices with labels in the given (or current) language, from the demo data set. */
function zxes_amenity_choices( $locale = '' ) {
	static $labels = null;
	if ( null === $labels ) {
		$file   = ZXES_DIR . 'assets/demo/demo.json';
		$data   = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
		$labels = isset( $data['amenityLabels'] ) && is_array( $data['amenityLabels'] ) ? $data['amenityLabels'] : array();
	}
	$out = array();
	foreach ( $labels as $key => $set ) {
		$l                            = zxes_data_lang( (array) $set, '' !== $locale ? $locale : get_user_locale() );
		$out[ sanitize_key( $key ) ] = (string) $set[ $l ];
	}
	return (array) apply_filters( 'zxes_amenity_choices', $out, $locale );
}

/** Room types of an accommodation (published and drafts), ordered. */
function zxes_unit_types_of( $acc_id, $status = array( 'publish', 'draft', 'pending', 'private', 'future' ) ) {
	return get_posts(
		array(
			'post_type'      => 'zxes_unit_type',
			'post_parent'    => (int) $acc_id,
			'post_status'    => $status,
			'posts_per_page' => 200,
			'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
			'no_found_rows'  => true,
		)
	);
}

/**
 * 0.9.19: label of an accommodation or room type in a picker. A post without a title gets WordPress's own
 * "(no title)" (core translation, where the admin template functions are loaded) plus its ID, never an empty option.
 *
 * @param int|WP_Post $post Post.
 */
function zxes_post_label( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$title = (string) get_the_title( $post );
	if ( '' !== trim( $title ) ) {
		return $title;
	}
	$none = function_exists( '_draft_or_post_title' ) ? html_entity_decode( _draft_or_post_title( $post ), ENT_QUOTES, 'UTF-8' ) : '';
	return trim( $none . ' #' . $post->ID );
}

/**
 * 0.9.19: default accommodation of a picker: the first published one with a room type, otherwise the first one.
 * An untitled draft (alphabetically first) is never the default any more.
 *
 * @param int[] $ids Accommodation IDs in display order.
 */
function zxes_default_accommodation( array $ids ) {
	foreach ( $ids as $id ) {
		if ( 'publish' === get_post_status( (int) $id ) && zxes_unit_types_of( (int) $id ) ) {
			return (int) $id;
		}
	}
	return $ids ? (int) reset( $ids ) : 0;
}

/**
 * Rule for one night of a room type: price (minor, null = unknown), minimum nights, allowed arrival weekdays
 * (0 = Sunday … 6 = Saturday; empty = every day) and the season that applies.
 */
function zxes_night_rule( $unit_id, $night ) {
	$u    = zxes_unit_settings( $unit_id );
	$acc  = zxes_stay_settings( $u['accommodation'] );
	$rule = array(
		'price'  => $u['price'],
		'min'    => $acc['min'],
		'days'   => array(),
		'season' => '',
		'closed' => zxes_ranges_has( $acc['closed'], $night ) || zxes_ranges_has( $u['closed'], $night ),
	);
	foreach ( $u['seasons'] as $s ) {
		if ( isset( $s['start'], $s['end'] ) && $night >= $s['start'] && $night <= $s['end'] ) {
			$rule['season'] = (string) $s['name'];
			$rule['price']  = isset( $s['price'] ) && null !== $s['price'] ? (int) $s['price'] : $rule['price'];
			$rule['min']    = ! empty( $s['min'] ) ? (int) $s['min'] : $rule['min'];
			$rule['days']   = isset( $s['days'] ) ? array_map( 'intval', (array) $s['days'] ) : array();
			break;
		}
	}
	return apply_filters( 'zxes_night_rule', $rule, (int) $unit_id, (string) $night );
}

/* ---------- inventory ---------- */

/** First and last night of the inventory window in the accommodation's time zone. */
function zxes_inventory_window( $acc_id ) {
	$from = \Zeplanix\Core\StayDates::today( zxes_stay_settings( $acc_id )['tz'] );
	return array( $from, zxes_day_shift( $from, zxes_inventory_days() - 1 ) );
}

/**
 * Bring the inventory of one room type in line with its settings for the whole window.
 * Only capacity and the closed flag are written; confirmed bookings (booked) are never changed here.
 *
 * @return int Number of nights inserted or changed; -1 when the room type is not bookable (not published).
 */
function zxes_inventory_sync( $unit_id ) {
	global $wpdb;
	$unit_id = (int) $unit_id;
	$post    = get_post( $unit_id );
	if ( ! $post || 'zxes_unit_type' !== $post->post_type || 'publish' !== $post->post_status ) {
		return -1;
	}
	$u     = zxes_unit_settings( $unit_id );
	$acc   = zxes_stay_settings( $u['accommodation'] );
	$cap   = max( 0, min( 65535, (int) apply_filters( 'zxes_inventory_capacity', $u['count'], $unit_id ) ) );
	$win   = zxes_inventory_window( $u['accommodation'] );
	$table = zxes_table( 'inventory' );
	$have  = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT night, capacity, closed FROM %i WHERE unit_type_id = %d AND night BETWEEN %s AND %s', $table, $unit_id, $win[0], $win[1] ), ARRAY_A ) as $r ) {
		$have[ substr( (string) $r['night'], 0, 10 ) ] = array( (int) $r['capacity'], (int) $r['closed'] );
	}
	$now     = gmdate( 'Y-m-d H:i:s' );
	$insert  = array();
	$changes = 0;
	$runs    = array(); // Consecutive changed nights with the same target: [start, end, closed].
	$night   = $win[0];
	for ( $i = 0, $n = zxes_inventory_days(); $i < $n; $i++ ) {
		$closed = ( zxes_ranges_has( $acc['closed'], $night ) || zxes_ranges_has( $u['closed'], $night ) ) ? 1 : 0;
		if ( ! isset( $have[ $night ] ) ) {
			array_push( $insert, $unit_id, $night, $cap, $closed, $now );
			++$changes;
		} elseif ( $have[ $night ][0] !== $cap || $have[ $night ][1] !== $closed ) {
			$last = count( $runs ) - 1;
			if ( $last >= 0 && $runs[ $last ][2] === $closed && zxes_day_shift( $runs[ $last ][1], 1 ) === $night ) {
				$runs[ $last ][1] = $night;
			} else {
				$runs[] = array( $night, $night, $closed );
			}
			++$changes;
		}
		$night = zxes_day_shift( $night, 1 );
	}
	foreach ( array_chunk( $insert, 500 ) as $chunk ) { // 100 nights × 5 values.
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one (%d,%s,%d,0,%d,%s) group per night in the chunk, values passed as one array.
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (unit_type_id, night, capacity, booked, closed, updated_gmt) VALUES ' . implode( ',', array_fill( 0, count( $chunk ) / 5, '(%d,%s,%d,0,%d,%s)' ) ), array_merge( array( $table ), $chunk ) ) );
	}
	foreach ( $runs as $r ) {
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET capacity = %d, closed = %d, updated_gmt = %s WHERE unit_type_id = %d AND night BETWEEN %s AND %s', $table, $cap, $r[2], $now, $unit_id, $r[0], $r[1] ) );
	}
	update_post_meta( $unit_id, '_zxes_u_synced', $win[0] );
	do_action( 'zxes_inventory_synced', $unit_id, $changes );
	return $changes;
}

/** Sync every published room type (daily cron and after accommodation changes). */
function zxes_inventory_sync_all( $acc_id = 0 ) {
	$args = array(
		'post_type'      => 'zxes_unit_type',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	if ( $acc_id ) {
		$args['post_parent'] = (int) $acc_id;
	}
	$n = 0;
	foreach ( get_posts( $args ) as $id ) {
		$n += max( 0, zxes_inventory_sync( $id ) );
	}
	return $n;
}

/**
 * Units held by active holds per night (expires_gmt in the future). An expired hold never counts, with or without cron.
 *
 * @return array<string, int> Night => units held.
 */
function zxes_holds_active( $unit_id, $from, $to ) {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT night, SUM(qty) AS q FROM %i WHERE unit_type_id = %d AND night BETWEEN %s AND %s AND expires_gmt > %s GROUP BY night', zxes_table( 'holds' ), (int) $unit_id, $from, $to, gmdate( 'Y-m-d H:i:s' ) ), ARRAY_A ) as $r ) {
		$out[ substr( (string) $r['night'], 0, 10 ) ] = (int) $r['q'];
	}
	return $out;
}

/**
 * Inventory rows between two nights (inclusive), keyed by night.
 * available = capacity − booked − active holds; 0 when closed; never negative.
 *
 * @return array<string, array{capacity:int, booked:int, held:int, closed:bool, available:int}>
 */
function zxes_inventory_get( $unit_id, $from, $to ) {
	global $wpdb;
	$table = zxes_table( 'inventory' );
	$held  = zxes_holds_active( $unit_id, $from, $to );
	$out   = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT night, capacity, booked, closed FROM %i WHERE unit_type_id = %d AND night BETWEEN %s AND %s ORDER BY night', $table, (int) $unit_id, $from, $to ), ARRAY_A ) as $r ) {
		$night         = substr( (string) $r['night'], 0, 10 );
		$closed        = (bool) (int) $r['closed'];
		$h             = isset( $held[ $night ] ) ? $held[ $night ] : 0;
		$out[ $night ] = array(
			'capacity'  => (int) $r['capacity'],
			'booked'    => (int) $r['booked'],
			'held'      => $h,
			'closed'    => $closed,
			'available' => $closed ? 0 : max( 0, (int) $r['capacity'] - (int) $r['booked'] - $h ),
		);
	}
	return $out;
}

/** Nights in the window where confirmed bookings exceed the units (only real data; empty for a room type without bookings). */
function zxes_inventory_overbooked( $unit_id ) {
	global $wpdb;
	$win = zxes_inventory_window( zxes_unit_settings( $unit_id )['accommodation'] );
	return array_map(
		function ( $n ) {
			return substr( (string) $n, 0, 10 );
		},
		(array) $wpdb->get_col( $wpdb->prepare( 'SELECT night FROM %i WHERE unit_type_id = %d AND night BETWEEN %s AND %s AND booked > 0 AND booked > capacity ORDER BY night', zxes_table( 'inventory' ), (int) $unit_id, $win[0], $win[1] ) )
	);
}

/* ---------- triggers ---------- */

add_action( 'zxes_inventory_daily', 'zxes_inventory_sync_all' );

add_action(
	'init',
	function () {
		if ( defined( 'ZEPLANIX_CORE_VERSION' ) && ! wp_next_scheduled( 'zxes_inventory_daily' ) ) {
			wp_schedule_event( time() + 300, 'daily', 'zxes_inventory_daily' );
		}
	}
);
register_deactivation_hook( ZXES_FILE, function () { wp_clear_scheduled_hook( 'zxes_inventory_daily' ); } );

/* Settings saved (editor or API) → bring the inventory up to date. Runs after the meta boxes stored their values. */
add_action(
	'save_post_zxes_unit_type',
	function ( $post_id ) {
		if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
			zxes_inventory_sync( $post_id );
		}
	},
	50
);
add_action(
	'save_post_zxes_accommodation',
	function ( $post_id ) {
		if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
			zxes_inventory_sync_all( $post_id );
		}
	},
	50
);
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		global $wpdb;
		if ( 'zxes_unit_type' !== $post->post_type || $new === $old ) {
			return;
		}
		if ( 'publish' === $new ) {
			zxes_inventory_sync( $post->ID );
		} elseif ( 'publish' === $old ) {
			/* No longer bookable: future capacity 0. Bookings already made stay visible in "booked". */
			$from = zxes_inventory_window( wp_get_post_parent_id( $post->ID ) )[0];
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET capacity = 0, updated_gmt = %s WHERE unit_type_id = %d AND night >= %s', zxes_table( 'inventory' ), gmdate( 'Y-m-d H:i:s' ), (int) $post->ID, $from ) );
		}
	},
	10,
	3
);

/* A deleted room type leaves no empty future nights behind; nights with bookings stay for the records. */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		global $wpdb;
		if ( 'zxes_unit_type' === get_post_type( $post_id ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE unit_type_id = %d AND booked = 0', zxes_table( 'inventory' ), (int) $post_id ) );
		}
	}
);
