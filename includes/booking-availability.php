<?php
/**
 * Stays, step 2 (0.9.5): price quote and availability.
 *
 * - zxes_quote(): total in minor units from zxes_night_rule(); checks dates, minimum nights (arrival night),
 *   arrival weekday, guests, closed nights and free units.
 * - Available = capacity − booked − active holds (expires_gmt in the future), see zxes_inventory_get().
 * - Holds are created by an add-on (Zeplanix Estate Pro, Stay: online checkout and POST zxes/v1/holds, moved there in
 *   1.0.4). This plugin keeps the holds table, counts active holds in the availability and removes expired holds.
 * - REST: GET zxes/v1/quote (public, read-only).
 *
 * Money in minor units; formatting via Money::format() (no fixed currency sign).
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own tables (zxes_holds, zxes_bookings): live availability and housekeeping, never cached.

/**
 * Price and availability for one stay.
 *
 * @param int    $unit_id   Room/unit type.
 * @param string $arrival   Y-m-d (first night).
 * @param string $departure Y-m-d (not a night).
 * @param int    $guests    Guests in total.
 * @param int    $qty       Units wanted.
 * @return array{ok:bool, code:string, unit:int, accommodation:int, arrival:string, departure:string, nights:int, guests:int, qty:int, currency:string, total:?int, lines:array, available:int, minimum:int}
 */
function zxes_quote( $unit_id, $arrival, $departure, $guests, $qty = 1 ) {
	$unit_id = (int) $unit_id;
	$qty     = max( 1, min( ZXES_STAY_LIMITS['units'], (int) $qty ) );
	$guests  = (int) $guests;
	$post    = get_post( $unit_id );
	$u       = zxes_unit_settings( $unit_id );
	$acc     = zxes_stay_settings( $u['accommodation'] );
	$q       = array(
		'ok'            => false,
		'code'          => '',
		'unit'          => $unit_id,
		'accommodation' => $u['accommodation'],
		'arrival'       => (string) $arrival,
		'departure'     => (string) $departure,
		'nights'        => 0,
		'guests'        => $guests,
		'qty'           => $qty,
		'currency'      => $acc['currency'],
		'total'         => null,
		'lines'         => array(),
		'available'     => 0,
		'minimum'       => $acc['min'],
	);
	$fail = function ( $code ) use ( &$q ) {
		$q['code'] = $code;
		return apply_filters( 'zxes_quote', $q );
	};
	if ( ! zxes_is_public_post( $post, array( 'zxes_unit_type' ) ) ) { // 1.0.6: the room type and its accommodation.
		return $fail( 'unknown' );
	}
	$nights = \Zeplanix\Core\StayDates::each_night( (string) $arrival, (string) $departure, ZXES_STAY_LIMITS['nights'] );
	if ( ! $nights ) {
		return $fail( 'invalid_stay' );
	}
	$q['nights'] = count( $nights );
	$win         = zxes_inventory_window( $u['accommodation'] );
	if ( $nights[0] < $win[0] || end( $nights ) > $win[1] ) {
		return $fail( 'window' );
	}
	$first          = zxes_night_rule( $unit_id, $nights[0] );
	$q['minimum']   = (int) $first['min'];
	$weekday        = (int) ( new DateTimeImmutable( $nights[0], new DateTimeZone( 'UTC' ) ) )->format( 'w' );
	if ( $guests < 1 || $guests > $u['guests'] * $qty ) {
		return $fail( 'guests' );
	}
	if ( $q['nights'] < $q['minimum'] ) {
		return $fail( 'minimum' );
	}
	if ( $first['days'] && ! in_array( $weekday, $first['days'], true ) ) {
		return $fail( 'arrival_day' );
	}
	$total = 0;
	foreach ( $nights as $i => $n ) {
		$rule = 0 === $i ? $first : zxes_night_rule( $unit_id, $n );
		if ( $rule['closed'] ) {
			return $fail( 'closed' );
		}
		if ( null === $rule['price'] ) {
			return $fail( 'price' );
		}
		$q['lines'][] = array(
			'night'  => $n,
			'price'  => (int) $rule['price'] * $qty,
			'season' => (string) $rule['season'],
		);
		$total       += (int) $rule['price'] * $qty;
	}
	$inv  = zxes_inventory_get( $unit_id, $nights[0], end( $nights ) );
	$free = PHP_INT_MAX;
	foreach ( $nights as $n ) {
		$free = min( $free, isset( $inv[ $n ] ) ? $inv[ $n ]['available'] : 0 );
	}
	$q['available'] = $free;
	$q['total']     = $total;
	if ( $free < $qty ) {
		return $fail( 'none' );
	}
	$q['ok'] = true;
	return apply_filters( 'zxes_quote', $q );
}

/** Guest-facing text for a quote or hold result code. */
function zxes_quote_message( $code, $q = array() ) {
	switch ( $code ) {
		case '':
		case 'ok':
			return __( 'Available', 'zeplanix-estate' );
		case 'invalid_stay':
			return __( 'Choose a departure date after your arrival date.', 'zeplanix-estate' );
		case 'minimum':
			return str_replace( '{nights}', zxes_count_text( isset( $q['minimum'] ) ? (int) $q['minimum'] : 1 ), __( 'Minimum number of nights: {nights}.', 'zeplanix-estate' ) );
		case 'arrival_day':
			return __( 'Arrival is not possible on this day. Choose another date.', 'zeplanix-estate' );
		case 'guests':
			return __( 'Choose a room type that fits your guest numbers.', 'zeplanix-estate' );
		case 'hold_expired':
			return __( 'Your hold has expired. Check availability again.', 'zeplanix-estate' );
		case 'changed':
			return __( 'Price or availability has changed. Review your selection before continuing.', 'zeplanix-estate' );
		default: // none, closed, window, price, unknown, busy.
			return __( 'No availability for these dates and guest numbers. Try different dates.', 'zeplanix-estate' );
	}
}

/** Formatted amount in the accommodation's currency for the current language. */
function zxes_money_text( $minor, $currency ) {
	return ( new \Zeplanix\Core\Money( (int) $minor, (string) $currency ) )->format( determine_locale() );
}

/**
 * Whole number for guest screens with the same formatter and locale as zxes_money_text() (0.9.13), so counts and
 * amounts share one digit set (Arabic-Indic digits for counts and amounts), also without a WordPress language pack. Display only.
 */
function zxes_count_text( $n ) {
	return function_exists( 'zxes_count_in' ) ? zxes_count_in( (int) $n, determine_locale() ) : number_format_i18n( (int) $n );
}

/** Remove expired holds and mark their bookings as expired. Only housekeeping: expired holds never count anyway. */
function zxes_holds_cleanup() {
	global $wpdb;
	$now = gmdate( 'Y-m-d H:i:s' );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE expires_gmt <= %s', zxes_table( 'holds' ), $now ) );
	return (int) $wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'expired', updated_gmt = %s WHERE status = 'hold' AND id NOT IN (SELECT booking_id FROM %i)", zxes_table( 'bookings' ), $now, zxes_table( 'holds' ) ) );
}
add_action( 'zxes_inventory_daily', 'zxes_holds_cleanup', 5 );

/* ---------- REST ---------- */

/** Quote as JSON for the front end (amounts as minor units and as formatted text). */
function zxes_quote_json( array $q ) {
	$lines = array();
	foreach ( $q['lines'] as $l ) {
		$lines[] = array(
			'night'  => $l['night'],
			'label'  => wp_date( get_option( 'date_format' ), strtotime( $l['night'] . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ),
			'price'  => $l['price'],
			'amount' => zxes_money_text( $l['price'], $q['currency'] ),
			'season' => $l['season'],
		);
	}
	return array(
		'available' => $q['ok'],
		'code'      => $q['ok'] ? 'ok' : $q['code'],
		'status'    => $q['ok'] ? __( 'Available', 'zeplanix-estate' ) : __( 'Unavailable', 'zeplanix-estate' ),
		'message'   => $q['ok'] ? '' : zxes_quote_message( $q['code'], $q ),
		'nights'    => $q['nights'],
		'currency'  => $q['currency'],
		'total'     => $q['ok'] ? $q['total'] : null,
		'amount'    => $q['ok'] ? zxes_money_text( $q['total'], $q['currency'] ) : '',
		'lines'     => $q['ok'] ? $lines : array(),
		'free'      => $q['available'],
	);
}

add_action(
	'rest_api_init',
	function () {
		$args = array(
			'unit'      => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
			'arrival'   => array( 'required' => true, 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
			'departure' => array( 'required' => true, 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
			'guests'    => array( 'required' => true, 'type' => 'integer', 'minimum' => 1, 'maximum' => 9999 ),
		);
		register_rest_route(
			'zxes/v1',
			'/quote',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Public, read-only; only published room types answer.
				'args'                => $args,
				'callback'            => function ( WP_REST_Request $r ) {
					return rest_ensure_response( zxes_quote_json( zxes_quote( $r['unit'], $r['arrival'], $r['departure'], $r['guests'] ) ) );
				},
			)
		);
	}
);

/* ---------- front end: dates, room types, price overview (0.9.6: with "Continue" to the checkout) ---------- */

/**
 * Published, priced room types of an accommodation (or the one given).
 * 1.0.6: the accommodation must be public too (published, no password), also when only a room type ID is given.
 */
function zxes_bookable_units( $acc_id, $unit_id = 0 ) {
	if ( ! $unit_id && ! zxes_is_public_post( (int) $acc_id, array( 'zxes_accommodation' ) ) ) {
		return array();
	}
	$units = $unit_id ? array_filter( array( get_post( $unit_id ) ) ) : zxes_unit_types_of( $acc_id, 'publish' );
	return array_values(
		array_filter(
			$units,
			function ( $p ) {
				return zxes_is_public_post( $p, array( 'zxes_unit_type' ) ) && null !== zxes_unit_settings( $p->ID )['price'];
			}
		)
	);
}

/**
 * Availability form for the room types of an accommodation, or one room type. Works without JavaScript
 * (GET to the same page); with JavaScript the month calendar and the result are fetched from the REST API.
 */
function zxes_availability_html( $acc_id, $unit_id = 0 ) {
	$units = zxes_bookable_units( $acc_id, $unit_id );
	if ( ! $units ) {
		return '';
	}
	$acc_id = (int) zxes_unit_settings( $units[0]->ID )['accommodation'];
	$today  = \Zeplanix\Core\StayDates::today( zxes_stay_settings( $acc_id )['tz'] );
	$in     = zxes_qv( 'zxes_av' );
	$in     = is_array( $in ) ? array_map( 'sanitize_text_field', array_filter( $in, 'is_string' ) ) : array();
	$sel    = isset( $in['unit'] ) && in_array( absint( $in['unit'] ), wp_list_pluck( $units, 'ID' ), true ) ? absint( $in['unit'] ) : $units[0]->ID;
	$arr    = isset( $in['arrival'] ) && \Zeplanix\Core\StayDates::valid( $in['arrival'] ) ? $in['arrival'] : '';
	$dep    = isset( $in['departure'] ) && \Zeplanix\Core\StayDates::valid( $in['departure'] ) ? $in['departure'] : '';
	$gst    = isset( $in['guests'] ) ? max( 1, min( 99, absint( $in['guests'] ) ) ) : min( 2, zxes_unit_settings( $sel )['guests'] );
	$id     = 'zxes-av-' . $acc_id;
	wp_enqueue_style( 'zxes-availability', ZXES_URL . 'assets/front/availability.css', array( 'zxes-fonts' ), ZXES_VERSION );
	wp_enqueue_style( 'zxes-direction' ); // 1.0.5: showroom styles and direction, as on the other Estate pages.
	wp_enqueue_script( 'zxes-availability', ZXES_URL . 'assets/front/availability.js', array(), ZXES_VERSION, true );
	wp_localize_script(
		'zxes-availability',
		'zxesAvail',
		array(
			'url'      => esc_url_raw( rest_url( 'zxes/v1/availability' ) ),
			'calendar' => esc_url_raw( rest_url( 'zxes/v1/calendar' ) ),
			'rtl'      => 'rtl' === zxes_direction(),
		)
	);
	$h  = '<section class="zxes-avail"' . zxes_design_attrs() . ' aria-labelledby="' . esc_attr( $id ) . '-t"><h2 id="' . esc_attr( $id ) . '-t">' . esc_html__( 'Check availability', 'zeplanix-estate' ) . '</h2>';
	$h .= function_exists( 'zxes_stay_request_notice' ) ? zxes_stay_request_notice() : '';
	$h .= '<form method="get" action="#' . esc_attr( $id ) . '-t" data-zxes-avail data-acc="' . (int) $acc_id . '" data-unit="' . (int) $unit_id . '">';
	if ( count( $units ) > 1 ) {
		$o = '';
		foreach ( $units as $p ) {
			$o .= '<option value="' . (int) $p->ID . '"' . selected( $sel, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
		}
		$h .= '<label>' . esc_html__( 'Room type', 'zeplanix-estate' ) . '<select name="zxes_av[unit]">' . $o . '</select></label>';
	} else {
		$h .= '<input type="hidden" name="zxes_av[unit]" value="' . (int) $units[0]->ID . '">';
	}
	$h .= '<label>' . esc_html__( 'Arrival', 'zeplanix-estate' ) . '<input type="date" name="zxes_av[arrival]" min="' . esc_attr( $today ) . '" value="' . esc_attr( $arr ) . '" required></label>';
	$h .= '<label>' . esc_html__( 'Departure', 'zeplanix-estate' ) . '<input type="date" name="zxes_av[departure]" min="' . esc_attr( $today ) . '" value="' . esc_attr( $dep ) . '" required></label>';
	$h .= '<label>' . esc_html__( 'Guests', 'zeplanix-estate' ) . '<input type="number" inputmode="numeric" min="1" max="99" step="1" name="zxes_av[guests]" value="' . (int) $gst . '" required></label>';
	$h .= '<button type="submit">' . esc_html__( 'Check availability', 'zeplanix-estate' ) . '</button></form>';
	$h .= zxes_calendar_shell();
	$h .= '<div class="zxes-avail-result" data-zxes-avail-result aria-live="polite">';
	if ( $arr && $dep ) {
		$h .= zxes_availability_rooms_html( $acc_id, $units, $sel, $arr, $dep, $gst );
	}
	return $h . '</div></section>';
}

/** Result block for the selected room type (status, total, price details). Kept for the 0.9.5 API. */
function zxes_availability_result_html( array $j ) {
	$h = '<p class="zxes-avail-status ' . ( $j['available'] ? 'is-ok' : 'is-no' ) . '"><strong>' . esc_html( $j['status'] ) . '</strong>' . ( '' !== $j['message'] ? ' <span>' . esc_html( $j['message'] ) . '</span>' : '' ) . '</p>';
	if ( ! $j['available'] ) {
		return $h;
	}
	$h .= '<p class="zxes-avail-total"><span>' . esc_html__( 'Total for your stay', 'zeplanix-estate' ) . '</span> <b class="zxes-amount"><bdi>' . esc_html( $j['amount'] ) . '</bdi></b></p>';
	$h .= '<details class="zxes-avail-lines"><summary>' . esc_html__( 'Price details', 'zeplanix-estate' ) . '</summary><table class="zxes-rates"><thead><tr><th scope="col">' . esc_html__( 'Date', 'zeplanix-estate' ) . '</th><th scope="col">' . esc_html__( 'Season', 'zeplanix-estate' ) . '</th><th scope="col">' . esc_html__( 'Amount', 'zeplanix-estate' ) . '</th></tr></thead><tbody>';
	foreach ( $j['lines'] as $l ) {
		$h .= '<tr><td><bdi>' . esc_html( $l['label'] ) . '</bdi></td><td>' . esc_html( $l['season'] ) . '</td><td><b class="zxes-amount"><bdi>' . esc_html( $l['amount'] ) . '</bdi></b></td></tr>';
	}
	$h .= '</tbody><tfoot><tr><th scope="row" colspan="2">' . esc_html__( 'Taxes and fees', 'zeplanix-estate' ) . '</th><td><b class="zxes-amount"><bdi>' . esc_html( zxes_money_text( 0, $j['currency'] ) ) . '</bdi></b></td></tr></tfoot></table></details>';
	return $h;
}

/** "Continue" form for one room type: starts the protected hold (screen 04 follows). */
function zxes_availability_continue_html( $unit_id, array $q, $form_key ) {
	$h  = '<form method="post" class="zxes-avail-go" action="' . esc_url( get_permalink( (int) $q['accommodation'] ) ) . '"><input type="hidden" name="zxes_co_start" value="1">';
	$f  = array( 'unit' => (int) $unit_id, 'arrival' => $q['arrival'], 'departure' => $q['departure'], 'guests' => (int) $q['guests'], 'expected_total' => (int) $q['total'], 'form_key' => $form_key );
	foreach ( $f as $k => $v ) {
		$h .= '<input type="hidden" name="zxes_co[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $v ) . '">';
	}
	/* Honeypot: invisible for people, filled in by simple bots. */
	$h .= '<p class="zxes-hp" aria-hidden="true"><label>Website <input type="text" name="zxes_co[website]" value="" tabindex="-1" autocomplete="off"></label></p>';
	return $h . '<button type="submit">' . esc_html__( 'Continue', 'zeplanix-estate' ) . '</button></form>';
}

/**
 * Screens 02 + 03: the selected room type with price overview, then the other room types that fit the guests.
 * Units that do not fit the guest number are left out; units without availability are not offered.
 */
function zxes_availability_rooms_html( $acc_id, array $units, $sel, $arr, $dep, $gst ) {
	$go   = function_exists( 'zxes_checkout_enabled' ) && zxes_checkout_enabled( $acc_id ); // Online checkout: Zeplanix Estate Pro (Stay).
	$key  = wp_generate_password( 20, false );
	$qs   = zxes_quote( $sel, $arr, $dep, $gst );
	$j    = zxes_quote_json( $qs );
	$h    = zxes_availability_result_html( $j ) . ( $j['available'] ? (string) apply_filters( 'zxes_availability_quote_html', '', $qs ) : '' );
	if ( $j['available'] && $go ) {
		$h .= zxes_availability_continue_html( $sel, $qs, $key );
	} elseif ( $j['available'] && function_exists( 'zxes_stay_request_form' ) && zxes_stay_request_enabled( $acc_id ) ) {
		$h .= zxes_stay_request_form( $acc_id, $qs ); // 1.0.0: request without payment when there is no online checkout.
	}
	$other = '';
	foreach ( $units as $p ) {
		if ( (int) $p->ID === (int) $sel || zxes_unit_settings( $p->ID )['guests'] < $gst ) {
			continue;
		}
		$q = zxes_quote( $p->ID, $arr, $dep, $gst );
		if ( ! $q['ok'] ) {
			continue;
		}
		$other .= '<li class="zxes-room"><h4>' . esc_html( get_the_title( $p ) ) . '</h4><p>' . esc_html( strtr( __( 'Guests: {count}', 'zeplanix-estate' ), array( '{count}' => zxes_count_text( zxes_unit_settings( $p->ID )['guests'] ) ) ) ) . '</p>';
		$other .= '<p class="zxes-room-total"><b class="zxes-amount"><bdi>' . esc_html( zxes_money_text( $q['total'], $q['currency'] ) ) . '</bdi></b></p>';
		$other .= (string) apply_filters( 'zxes_availability_quote_html', '', $q );
		$other .= $go ? zxes_availability_continue_html( $p->ID, $q, $key ) : '';
		$other .= '</li>';
	}
	if ( '' !== $other ) {
		$h .= '<h3 class="zxes-rooms-t">' . esc_html__( 'Choose your room', 'zeplanix-estate' ) . '</h3><ul class="zxes-rooms">' . $other . '</ul>';
	}
	return $h;
}

/** Empty month calendar; the script fills it from zxes/v1/calendar (without JavaScript the date fields suffice). */
function zxes_calendar_shell() {
	$t = array(
		'prev'   => __( 'Previous month', 'zeplanix-estate' ),
		'next'   => __( 'Next month', 'zeplanix-estate' ),
		'empty'  => __( 'No availability this month.', 'zeplanix-estate' ),
		'day'    => __( '{date}, {status}', 'zeplanix-estate' ),
		'open'   => __( 'Available', 'zeplanix-estate' ),
		'full'   => __( 'Fully booked', 'zeplanix-estate' ),
		'closed' => _x( 'Closed', 'guest calendar night', 'zeplanix-estate' ),
		'rule'   => __( 'Choose an allowed arrival day.', 'zeplanix-estate' ),
		'title'  => __( 'Choose your dates', 'zeplanix-estate' ),
		'error'  => __( 'This could not be loaded. Try again.', 'zeplanix-estate' ),
	);
	return '<div class="zxes-cal" data-zxes-cal="' . esc_attr( wp_json_encode( $t ) ) . '" hidden></div>';
}

/**
 * Nights of one month for the guest calendar: open | full | closed | out (before today / outside the window).
 *
 * @return array{month:string, label:string, prev:string, next:string, start:int, weekdays:string[], days:array}
 */
function zxes_calendar_month( $unit_id, $month ) {
	$u     = zxes_unit_settings( $unit_id );
	$win   = zxes_inventory_window( $u['accommodation'] );
	$first = preg_match( '/^\d{4}-\d{2}$/', (string) $month ) ? $month . '-01' : substr( $win[0], 0, 8 ) . '01';
	if ( $first < substr( $win[0], 0, 8 ) . '01' || $first > $win[1] ) {
		$first = substr( $win[0], 0, 8 ) . '01';
	}
	$dt    = new DateTimeImmutable( $first, new DateTimeZone( 'UTC' ) );
	$last  = $dt->modify( 'last day of this month' )->format( 'Y-m-d' );
	$rows  = zxes_inventory_get( $unit_id, $first, $last );
	$days  = array();
	$night = $first;
	while ( $night <= $last ) {
		$st     = $night < $win[0] || $night > $win[1] || ! isset( $rows[ $night ] ) ? 'out' : ( $rows[ $night ]['closed'] ? 'closed' : ( $rows[ $night ]['available'] > 0 ? 'open' : 'full' ) );
		$rule   = 'open' === $st ? zxes_night_rule( $unit_id, $night ) : null;
		$wd     = (int) ( new DateTimeImmutable( $night, new DateTimeZone( 'UTC' ) ) )->format( 'w' );
		$days[] = array(
			'd'      => $night,
			's'      => $st,
			'arrive' => $rule && ( ! $rule['days'] || in_array( $wd, $rule['days'], true ) ),
			'label'  => wp_date( get_option( 'date_format' ), strtotime( $night . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ),
		);
		$night  = zxes_day_shift( $night, 1 );
	}
	global $wp_locale;
	$start = (int) get_option( 'start_of_week', 1 );
	$wk    = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$wk[] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( ( $start + $i ) % 7 ) );
	}
	$prev = $dt->modify( '-1 month' )->format( 'Y-m' );
	$next = $dt->modify( '+1 month' )->format( 'Y-m' );
	return array(
		'month'    => $dt->format( 'Y-m' ),
		'label'    => wp_date( 'F Y', strtotime( $first . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ),
		'prev'     => $prev . '-01' >= substr( $win[0], 0, 8 ) . '01' ? $prev : '',
		'next'     => $next . '-01' <= $win[1] ? $next : '',
		'start'    => $start,
		'weekdays' => $wk,
		'days'     => $days,
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'zxes/v1',
			'/calendar',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Public, read-only; only a published room type of a published accommodation answers (1.0.6).
				'args'                => array(
					'unit'  => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
					'month' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}$' ),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					if ( ! zxes_bookable_units( 0, (int) $r['unit'] ) ) {
						return new WP_Error( 'unknown', zxes_quote_message( 'unknown' ), array( 'status' => 404 ) );
					}
					return rest_ensure_response( zxes_calendar_month( (int) $r['unit'], (string) $r['month'] ) );
				},
			)
		);
		register_rest_route(
			'zxes/v1',
			'/availability',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Public, read-only HTML of screens 02–03 (same markup as without JavaScript).
				'args'                => array(
					'acc'       => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
					'only'      => array( 'type' => 'integer', 'minimum' => 0 ),
					'unit'      => array( 'required' => true, 'type' => 'integer', 'minimum' => 1 ),
					'arrival'   => array( 'required' => true, 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
					'departure' => array( 'required' => true, 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
					'guests'    => array( 'required' => true, 'type' => 'integer', 'minimum' => 1, 'maximum' => 99 ),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					$units = zxes_bookable_units( (int) $r['acc'], (int) $r['only'] );
					if ( ! $units || (int) zxes_unit_settings( $units[0]->ID )['accommodation'] !== (int) $r['acc'] || ! in_array( (int) $r['unit'], wp_list_pluck( $units, 'ID' ), true ) ) {
						return new WP_Error( 'unknown', zxes_quote_message( 'unknown' ), array( 'status' => 404 ) );
					}
					$res = rest_ensure_response( array( 'html' => zxes_front_out( zxes_availability_rooms_html( (int) $r['acc'], $units, (int) $r['unit'], $r['arrival'], $r['departure'], (int) $r['guests'] ) ) ) );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			)
		);
	}
);

add_shortcode(
	'zeplanix_availability',
	function ( $atts ) {
		$a = shortcode_atts( array( 'accommodation' => 0, 'unit' => 0 ), $atts, 'zeplanix_availability' );
		$acc = absint( $a['accommodation'] ) ? absint( $a['accommodation'] ) : ( 'zxes_accommodation' === get_post_type() ? get_the_ID() : 0 );
		return zxes_front_out( zxes_availability_html( $acc, absint( $a['unit'] ) ) );
	}
);

/* On the accommodation page the check follows the description (filter zxes_show_availability to switch off). */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular( 'zxes_accommodation' ) || ! in_the_loop() || ! is_main_query() || has_shortcode( $content, 'zeplanix_availability' ) || ! apply_filters( 'zxes_show_availability', true, get_the_ID() ) ) {
			return $content;
		}
		return $content . zxes_front_out( zxes_availability_html( get_the_ID() ) );
	},
	20
);
