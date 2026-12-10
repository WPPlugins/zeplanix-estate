<?php
/**
 * Stays, step 1 (0.9.4, calendar and hints 0.9.5): management screens for accommodations and room types.
 * Accommodation: address, currency, time zone, check-in/out, minimum nights, house rules, room types, closed dates.
 * Room type: accommodation, price per night, guests, units, amenities, seasons, closed dates, inventory.
 * Storage and inventory logic: booking-inventory.php.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/* Form-heavy screens: the classic editor shows validation results after saving. */
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $type ) {
		return in_array( $type, array( 'zxes_accommodation', 'zxes_unit_type' ), true ) ? false : $use;
	},
	20,
	2
);

/** Validation message per error code. */
function zxes_stay_error_text( $code ) {
	$map = array(
		'required' => __( 'Complete all required fields.', 'zeplanix-estate' ),
		'dates'    => __( 'The end date must be on or after the start date.', 'zeplanix-estate' ),
		'price'    => __( 'Enter a valid price of zero or more.', 'zeplanix-estate' ),
		'count'    => __( 'Enter a whole number of at least 1.', 'zeplanix-estate' ),
		'overlap'  => __( 'These season dates overlap. Adjust the dates.', 'zeplanix-estate' ),
		'denied'   => __( 'You do not have permission to do this.', 'zeplanix-estate' ),
		'number'   => __( 'Enter a whole number in the allowed range.', 'zeplanix-estate' ),
	);
	return isset( $map[ $code ] ) ? $map[ $code ] : (string) apply_filters( 'zxes_stay_error_text', __( 'Changes could not be saved. Try again.', 'zeplanix-estate' ), $code );
}

/** Remember validation errors until the editor is shown again. */
function zxes_stay_errors( $post_id, array $codes = null ) {
	$key = 'zxes_stay_err_' . get_current_user_id() . '_' . (int) $post_id;
	if ( null === $codes ) {
		$out = get_transient( $key );
		delete_transient( $key );
		return is_array( $out ) ? $out : array();
	}
	$codes = array_values( array_unique( $codes ) );
	if ( $codes ) {
		set_transient( $key, $codes, 300 );
	}
	return $codes;
}

add_action(
	'admin_notices',
	function () {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || 'post' !== $s->base || 'add' === $s->action || ! in_array( $s->post_type, array( 'zxes_accommodation', 'zxes_unit_type' ), true ) ) {
			return;
		}
		$post_id = (int) get_the_ID();
		if ( ! $post_id ) {
			return;
		}
		if ( 'zxes_unit_type' === $s->post_type && zxes_inventory_overbooked( $post_id ) ) {
			echo '<div class="notice notice-warning zxes-stay-notice"><p>' . esc_html__( 'Some nights have more bookings than units. Check the inventory.', 'zeplanix-estate' ) . '</p></div>';
		}
		$codes = zxes_stay_errors( $post_id );
		if ( ! $codes ) {
			return;
		}
		echo '<div class="notice notice-error zxes-stay-notice" role="alert"><p><strong>' . esc_html__( 'Changes could not be saved. Try again.', 'zeplanix-estate' ) . '</strong></p><ul>';
		foreach ( $codes as $c ) {
			echo '<li>' . esc_html( zxes_stay_error_text( $c ) ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/* ---------- assets ---------- */

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $s || ! in_array( $s->post_type, array( 'zxes_accommodation', 'zxes_unit_type' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'zxes-stay-admin', ZXES_URL . 'assets/booking-admin.css', array(), ZXES_VERSION );
		$accent = sanitize_hex_color( (string) zxes_setting( 'accent' ) );
		if ( $accent ) {
			wp_add_inline_style( 'zxes-stay-admin', '.zxes-stay{--zxes-acc:' . esc_attr( $accent ) . '}' );
		}
		wp_enqueue_script( 'zxes-stay-admin', ZXES_URL . 'assets/booking-admin.js', array(), ZXES_VERSION, true );
		wp_localize_script(
			'zxes-stay-admin',
			'zxesStay',
			array(
				'deleteSeason' => __( 'Delete season “{name}”?', 'zeplanix-estate' ),
				'unsaved'      => __( 'You have unsaved changes.', 'zeplanix-estate' ),
				'monthHint'    => __( 'One month at a time. Select a night for details.', 'zeplanix-estate' ),
			)
		);
	}
);

/* ---------- meta boxes ---------- */

add_action(
	'add_meta_boxes_zxes_accommodation',
	function () {
		add_meta_box( 'zxes-stay', __( 'Accommodation', 'zeplanix-estate' ), 'zxes_stay_box', 'zxes_accommodation', 'normal', 'high' );
		add_meta_box( 'zxes-stay-units', __( 'Room and unit types', 'zeplanix-estate' ), 'zxes_stay_units_box', 'zxes_accommodation', 'normal', 'high' );
		add_meta_box( 'zxes-stay-closed', __( 'Closed dates', 'zeplanix-estate' ), 'zxes_stay_closed_box', 'zxes_accommodation', 'normal', 'default' );
	}
);

add_action(
	'add_meta_boxes_zxes_unit_type',
	function () {
		add_meta_box( 'zxes-unit', __( 'Room type', 'zeplanix-estate' ), 'zxes_unit_box', 'zxes_unit_type', 'normal', 'high' );
		add_meta_box( 'zxes-unit-seasons', __( 'Seasons', 'zeplanix-estate' ), 'zxes_unit_seasons_box', 'zxes_unit_type', 'normal', 'high' );
		add_meta_box( 'zxes-stay-closed', __( 'Closed dates', 'zeplanix-estate' ), 'zxes_stay_closed_box', 'zxes_unit_type', 'normal', 'default' );
		add_meta_box( 'zxes-unit-inventory', __( 'Inventory', 'zeplanix-estate' ), 'zxes_unit_inventory_box', 'zxes_unit_type', 'normal', 'default' );
	}
);

/** One labelled field. */
function zxes_stay_field( $label, $control, $hint = '', $wide = false ) {
	return '<div class="zxes-sf' . ( $wide ? ' is-wide' : '' ) . '"><label>' . esc_html( $label ) . $control . '</label>' . ( '' !== $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</div>';
}

function zxes_stay_box( $post ) {
	wp_nonce_field( 'zxes_stay_' . $post->ID, 'zxes_stay_nonce' );
	$s   = zxes_stay_settings( $post->ID );
	$val = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_zxes_' . $k, true );
	};
	$h  = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '" data-zxes-stay><p class="zxes-stay-dirty" data-zxes-dirty hidden role="status">' . esc_html__( 'You have unsaved changes.', 'zeplanix-estate' ) . '</p>';
	$h .= '<h4>' . esc_html__( 'Address', 'zeplanix-estate' ) . '</h4><div class="zxes-sgrid">';
	$h .= zxes_stay_field( __( 'Street and number (private)', 'zeplanix-estate' ), '<input type="text" name="zxes_s[street]" value="' . esc_attr( $val( 'street' ) ) . '" autocomplete="off">' );
	$h .= zxes_stay_field( __( 'Postcode', 'zeplanix-estate' ), '<input type="text" name="zxes_s[postcode]" value="' . esc_attr( $val( 'postcode' ) ) . '">' );
	$h .= zxes_stay_field( __( 'Town', 'zeplanix-estate' ), '<input type="text" name="zxes_s[town]" value="' . esc_attr( $val( 'town' ) ) . '">' );
	$opts = '<option value=""></option>';
	foreach ( zxes_countries() as $code => $c ) {
		$opts .= '<option value="' . esc_attr( $code ) . '"' . selected( $val( 'country' ), $code, false ) . '>' . esc_html( $c[0] ) . '</option>';
	}
	$h .= zxes_stay_field( __( 'Country', 'zeplanix-estate' ), '<select name="zxes_s[country]">' . $opts . '</select>' );
	$h .= '</div><h4>' . esc_html__( 'Accommodation', 'zeplanix-estate' ) . '</h4><div class="zxes-sgrid">';
	$opts = '';
	foreach ( zxes_currencies() as $c ) {
		$opts .= '<option value="' . esc_attr( $c ) . '"' . selected( $s['currency'], $c, false ) . '>' . esc_html( $c ) . '</option>';
	}
	$h  .= zxes_stay_field( __( 'Currency', 'zeplanix-estate' ), '<select name="zxes_s[currency]">' . $opts . '</select>' );
	$tz  = '' !== $s['tz'] ? $s['tz'] : wp_timezone_string();
	$h  .= zxes_stay_field( __( 'Time zone', 'zeplanix-estate' ), '<select name="zxes_s[tz]">' . wp_timezone_choice( $tz, get_user_locale() ) . '</select>', __( 'Dates and times use the accommodation’s time zone.', 'zeplanix-estate' ) );
	$h  .= zxes_stay_field( __( 'Check-in from', 'zeplanix-estate' ), '<input type="time" name="zxes_s[check_in]" value="' . esc_attr( $s['check_in'] ) . '" required>' );
	$h  .= zxes_stay_field( __( 'Check-out by', 'zeplanix-estate' ), '<input type="time" name="zxes_s[check_out]" value="' . esc_attr( $s['check_out'] ) . '" required>' );
	$h  .= zxes_stay_field( __( 'Minimum nights', 'zeplanix-estate' ), '<input type="number" inputmode="numeric" min="1" max="' . ZXES_STAY_LIMITS['nights'] . '" step="1" name="zxes_s[min]" value="' . esc_attr( (string) $s['min'] ) . '" required>' );
	$h  .= zxes_stay_field( __( 'House rules', 'zeplanix-estate' ), '<textarea name="zxes_s[rules]" rows="4">' . esc_textarea( $s['rules'] ) . '</textarea>', '', true );
	$h  .= '</div></div>';
	echo wp_kses( $h, zxes_kses_admin() );
}

function zxes_stay_units_box( $post ) {
	$units = 'auto-draft' === $post->post_status ? array() : zxes_unit_types_of( $post->ID );
	$h     = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '">';
	if ( ! $units ) {
		$h .= '<p class="zxes-stay-empty">' . esc_html__( 'No room types yet', 'zeplanix-estate' ) . '</p>';
	} else {
		$h .= '<ul class="zxes-stay-units">';
		foreach ( $units as $u ) {
			$st  = zxes_unit_settings( $u->ID );
			$cur = zxes_stay_settings( $post->ID )['currency'];
			$pr  = null !== $st['price'] ? ( new \Zeplanix\Core\Money( $st['price'], $cur ) )->format( get_user_locale() ) : '–';
			$h  .= '<li><a href="' . esc_url( (string) get_edit_post_link( $u->ID ) ) . '"><b>' . esc_html( get_the_title( $u ) ) . '</b></a><span>' . esc_html( $pr ) . '</span><span>' . esc_html__( 'Number of units', 'zeplanix-estate' ) . ': <bdi>' . (int) $st['count'] . '</bdi></span><span>' . esc_html__( 'Maximum guests per unit', 'zeplanix-estate' ) . ': <bdi>' . (int) $st['guests'] . '</bdi></span>' . ( 'publish' !== $u->post_status ? '<em>' . esc_html( get_post_status_object( $u->post_status )->label ) . '</em>' : '' ) . '</li>';
		}
		$h .= '</ul>';
	}
	if ( 'auto-draft' !== $post->post_status && current_user_can( 'create_zxes_unit_types' ) ) {
		$h .= '<p><a class="button" href="' . esc_url( zxes_view_url( add_query_arg( array( 'post_type' => 'zxes_unit_type', 'zxes_parent' => $post->ID ), admin_url( 'post-new.php' ) ) ) ) . '">' . esc_html__( 'Add room type', 'zeplanix-estate' ) . '</a></p>';
	}
	echo wp_kses( $h . '</div>', zxes_kses_admin() );
}

/** Closed dates: one row per range plus an empty row (works without JavaScript). */
function zxes_stay_closed_box( $post ) {
	$ranges = 'zxes_unit_type' === $post->post_type ? zxes_unit_settings( $post->ID )['closed'] : zxes_stay_settings( $post->ID )['closed'];
	$row = function ( $i, $r ) {
		return '<div class="zxes-crow" data-zxes-row><label>' . esc_html__( 'Start date', 'zeplanix-estate' ) . '<input type="date" name="zxes_closed[' . $i . '][start]" value="' . esc_attr( $r[0] ) . '"></label><label>' . esc_html__( 'End date', 'zeplanix-estate' ) . '<input type="date" name="zxes_closed[' . $i . '][end]" value="' . esc_attr( $r[1] ) . '"><small>' . esc_html__( 'The end date is the last night that is included.', 'zeplanix-estate' ) . '</small></label>'
			. '<button type="button" class="button-link zxes-del" data-zxes-remove>' . esc_html__( 'Reopen dates', 'zeplanix-estate' ) . '</button></div>';
	};
	$h = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '" data-zxes-stay data-zxes-list="closed"><p class="description">' . esc_html__( 'Leave the end date empty to close a single night.', 'zeplanix-estate' ) . '</p><div data-zxes-rows>';
	foreach ( $ranges as $i => $r ) {
		$h .= $row( $i, $r );
	}
	$h .= $row( count( $ranges ), array( '', '' ) ) . '</div>';
	$h .= '<template data-zxes-tpl>' . $row( '__i__', array( '', '' ) ) . '</template>';
	$h .= '<p><button type="button" class="button" data-zxes-add>' . esc_html__( 'Close dates', 'zeplanix-estate' ) . '</button></p></div>';
	echo wp_kses( $h, zxes_kses_admin() );
}

function zxes_unit_box( $post ) {
	$u      = zxes_unit_settings( $post->ID );
	$parent = $u['accommodation'];
	if ( ! $parent ) {
		$parent = absint( (string) zxes_get_arg( 'zxes_parent' ) );
	}
	$cur  = zxes_stay_settings( $parent )['currency'];
	$accs = get_posts( array( 'post_type' => 'zxes_accommodation', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	$opts = '<option value=""></option>';
	foreach ( $accs as $a ) {
		if ( current_user_can( 'edit_post', $a->ID ) ) {
			$opts .= '<option value="' . (int) $a->ID . '"' . selected( $parent, $a->ID, false ) . '>' . esc_html( zxes_post_label( $a ) ) . '</option>';
		}
	}
	wp_nonce_field( 'zxes_stay_' . $post->ID, 'zxes_stay_nonce' );
	$h  = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '" data-zxes-stay><p class="zxes-stay-dirty" data-zxes-dirty hidden role="status">' . esc_html__( 'You have unsaved changes.', 'zeplanix-estate' ) . '</p><div class="zxes-sgrid">';
	$h .= zxes_stay_field( __( 'Accommodation', 'zeplanix-estate' ), '<select name="zxes_u[accommodation]" required>' . $opts . '</select>' );
	$h .= zxes_stay_field( __( 'Price per night', 'zeplanix-estate' ), '<span class="zxes-money"><input type="text" inputmode="decimal" name="zxes_u[price]" value="' . esc_attr( zxes_price_out( $u['price'], $cur ) ) . '" required><bdi>' . esc_html( $cur ) . '</bdi></span>', __( 'Enter the price in the selected currency.', 'zeplanix-estate' ) );
	$h .= zxes_stay_field( __( 'Maximum guests per unit', 'zeplanix-estate' ), '<input type="number" inputmode="numeric" min="1" max="' . ZXES_STAY_LIMITS['guests'] . '" step="1" name="zxes_u[guests]" value="' . (int) $u['guests'] . '" required>' );
	$h .= zxes_stay_field( __( 'Number of units', 'zeplanix-estate' ), '<input type="number" inputmode="numeric" min="1" max="' . ZXES_STAY_LIMITS['units'] . '" step="1" name="zxes_u[count]" value="' . (int) $u['count'] . '" required>', __( 'Count separate rooms or homes, not beds.', 'zeplanix-estate' ) );
	$h .= '</div><fieldset class="zxes-amen"><legend>' . esc_html__( 'Amenities', 'zeplanix-estate' ) . '</legend><input type="hidden" name="zxes_u[amenities][]" value="">';
	foreach ( zxes_amenity_choices() as $k => $label ) {
		$h .= '<label><input type="checkbox" name="zxes_u[amenities][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $u['amenities'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	$h .= '</fieldset></div>';
	echo wp_kses( $h, zxes_kses_admin() );
}

/** Weekdays in display order (start of week from the site settings): [index 0–6 => label]. */
function zxes_weekdays( $abbrev = true ) {
	global $wp_locale;
	$start = (int) get_option( 'start_of_week', 1 );
	$out   = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$d         = ( $start + $i ) % 7;
		$name      = $wp_locale->get_weekday( $d );
		$out[ $d ] = $abbrev ? $wp_locale->get_weekday_abbrev( $name ) : $name;
	}
	return $out;
}

function zxes_unit_seasons_box( $post ) {
	$u   = zxes_unit_settings( $post->ID );
	$cur = zxes_stay_settings( $u['accommodation'] )['currency'];
	$row = function ( $i, $s ) use ( $cur ) {
		$days = isset( $s['days'] ) ? array_map( 'intval', (array) $s['days'] ) : array();
		$h    = '<div class="zxes-season" data-zxes-row><div class="zxes-sgrid">';
		$h   .= zxes_stay_field( _x( 'Name', 'season name', 'zeplanix-estate' ), '<input type="text" maxlength="60" name="zxes_seasons[' . $i . '][name]" value="' . esc_attr( isset( $s['name'] ) ? $s['name'] : '' ) . '" data-zxes-name>' );
		$h   .= zxes_stay_field( __( 'Start date', 'zeplanix-estate' ), '<input type="date" name="zxes_seasons[' . $i . '][start]" value="' . esc_attr( isset( $s['start'] ) ? $s['start'] : '' ) . '">' );
		$h   .= zxes_stay_field( __( 'End date', 'zeplanix-estate' ), '<input type="date" name="zxes_seasons[' . $i . '][end]" value="' . esc_attr( isset( $s['end'] ) ? $s['end'] : '' ) . '">', __( 'The end date is the last night that is included.', 'zeplanix-estate' ) );
		$h   .= zxes_stay_field( __( 'Price per night', 'zeplanix-estate' ), '<span class="zxes-money"><input type="text" inputmode="decimal" name="zxes_seasons[' . $i . '][price]" value="' . esc_attr( isset( $s['price'] ) ? zxes_price_out( $s['price'], $cur ) : '' ) . '"><bdi>' . esc_html( $cur ) . '</bdi></span>' );
		$h   .= zxes_stay_field( __( 'Minimum nights', 'zeplanix-estate' ), '<input type="number" inputmode="numeric" min="1" max="' . ZXES_STAY_LIMITS['nights'] . '" step="1" name="zxes_seasons[' . $i . '][min]" value="' . esc_attr( ! empty( $s['min'] ) ? (string) (int) $s['min'] : '' ) . '">' );
		$h   .= '</div><fieldset class="zxes-days"><legend>' . esc_html__( 'Allowed arrival days', 'zeplanix-estate' ) . '</legend>';
		foreach ( zxes_weekdays() as $d => $label ) {
			$h .= '<label><input type="checkbox" name="zxes_seasons[' . $i . '][days][]" value="' . (int) $d . '"' . checked( ! $days || in_array( $d, $days, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		$h .= '</fieldset><button type="button" class="button-link zxes-del" data-zxes-remove data-zxes-confirm>' . esc_html__( 'Delete', 'zeplanix-estate' ) . '</button></div>';
		return $h;
	};
	$h = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '" data-zxes-stay data-zxes-list="seasons"><p class="description">' . esc_html__( 'Leave price empty to use the room type’s price. Leave minimum nights empty to use the accommodation’s minimum.', 'zeplanix-estate' ) . '</p><div data-zxes-rows>';
	foreach ( $u['seasons'] as $i => $s ) {
		$h .= $row( $i, $s );
	}
	$h .= '</div><template data-zxes-tpl>' . $row( '__i__', array() ) . '</template>';
	/* 1.0.7: an empty row for use without JavaScript, hidden by booking-admin.css when scripts run (no <noscript>: WordPress 7.2 wp_kses() drops everything after it). An untouched row is not saved. */
	$h .= '<div class="zxes-nojs">' . $row( count( $u['seasons'] ), array() ) . '</div>';
	$h .= '<p><button type="button" class="button" data-zxes-add>' . esc_html__( 'Add season', 'zeplanix-estate' ) . '</button></p></div>';
	echo wp_kses( $h, zxes_kses_admin() );
}

/**
 * Inventory: one month at a time (0.9.5). Every month of the window is rendered on the server (works without
 * JavaScript; dates and weekdays localized by WordPress); booking-admin.js shows one month with month choice,
 * night details and keyboard support. A night shows details only: inventory is not edited in the calendar.
 * State priority: closed > fully booked (capacity > 0, nothing free) > no capacity > available.
 */
function zxes_unit_inventory_box( $post ) {
	$h = '<div class="zxes-stay" dir="' . esc_attr( zxes_direction() ) . '"><p class="description">' . esc_html__( 'Availability is prepared for the next 365 days.', 'zeplanix-estate' ) . '</p>';
	if ( 'publish' !== $post->post_status ) {
		echo wp_kses( $h . '</div>', zxes_kses_admin() );
		return;
	}
	$acc    = zxes_unit_settings( $post->ID )['accommodation'];
	$win    = zxes_inventory_window( $acc );
	$rows   = zxes_inventory_get( $post->ID, $win[0], $win[1] );
	$week   = zxes_weekdays();
	$full   = zxes_weekdays( false );
	$sow    = (int) get_option( 'start_of_week', 1 );
	$utc    = new DateTimeZone( 'UTC' );
	$fmt    = get_option( 'date_format' );
	$date   = function ( DateTimeImmutable $d ) use ( $fmt ) {
		return date_i18n( $fmt, $d->getTimestamp(), true );
	};
	$sel    = '';
	$tables = '';
	$day    = new DateTimeImmutable( substr( $win[0], 0, 8 ) . '01', $utc );
	$end    = new DateTimeImmutable( $win[1], $utc );
	$first  = true;
	while ( $day <= $end ) {
		$ym      = $day->format( 'Y-m' );
		$caption = date_i18n( 'F Y', $day->getTimestamp(), true );
		$sel    .= '<option value="' . esc_attr( $ym ) . '">' . esc_html( $caption ) . '</option>';
		$tables .= '<table class="zxes-cal" data-month="' . esc_attr( $ym ) . '"><caption>' . esc_html( $caption ) . '</caption><thead><tr>';
		foreach ( $week as $d => $label ) {
			$tables .= '<th scope="col"><abbr title="' . esc_attr( $full[ $d ] ) . '">' . esc_html( $label ) . '</abbr></th>';
		}
		$tables .= '</tr></thead><tbody><tr>';
		$lead    = ( (int) $day->format( 'w' ) - $sow + 7 ) % 7;
		$tables .= str_repeat( '<td></td>', $lead );
		$month   = $day->format( 'm' );
		$col     = $lead;
		while ( $day->format( 'm' ) === $month ) {
			$d = $day->format( 'Y-m-d' );
			$j = number_format_i18n( (int) $day->format( 'j' ) );
			if ( isset( $rows[ $d ] ) ) {
				$r = $rows[ $d ];
				if ( $r['closed'] ) {
					$cls  = 'is-closed';
					$text = __( 'Closed dates', 'zeplanix-estate' );
					$num  = '×';
				} elseif ( $r['capacity'] > 0 && 0 === $r['available'] ) {
					$cls  = 'is-full';
					$text = __( 'Fully booked', 'zeplanix-estate' );
					$num  = number_format_i18n( 0 );
				} else {
					$cls  = $r['capacity'] > 0 ? 'is-open' : 'is-none';
					$text = str_replace( array( '{available}', '{capacity}' ), array( number_format_i18n( $r['available'] ), number_format_i18n( $r['capacity'] ) ), __( '{available} of {capacity} units available', 'zeplanix-estate' ) );
					$num  = number_format_i18n( $r['available'] );
				}
				if ( $r['booked'] > $r['capacity'] ) {
					$cls .= ' is-over';
				}
				$label   = $date( $day ) . ' – ' . $text;
				$tables .= '<td class="' . esc_attr( $cls ) . '"><button type="button" class="zxes-night" data-night="' . esc_attr( $d ) . '" tabindex="' . ( $first ? '0' : '-1' ) . '" aria-label="' . esc_attr( $label ) . '"><span>' . esc_html( $j ) . '</span><b>' . esc_html( $num ) . '</b></button></td>';
				$first   = false;
			} else {
				$tables .= '<td class="is-out"><button type="button" class="zxes-night" disabled aria-label="' . esc_attr( $date( $day ) . ' – ' . __( 'Outside the inventory window', 'zeplanix-estate' ) ) . '"><span>' . esc_html( $j ) . '</span></button></td>';
			}
			$day = $day->modify( '+1 day' );
			if ( 0 === ++$col % 7 && $day->format( 'm' ) === $month ) {
				$tables .= '</tr><tr>';
			}
		}
		$tables .= str_repeat( '<td></td>', ( 7 - $col % 7 ) % 7 ) . '</tr></tbody></table>';
	}
	$h .= '<div class="zxes-ical" data-zxes-cal>';
	$h .= '<p class="zxes-inv-legend"><span class="is-open"><i></i>' . esc_html__( 'Available units', 'zeplanix-estate' ) . '</span><span class="is-full"><i></i>' . esc_html__( 'Fully booked', 'zeplanix-estate' ) . '</span><span class="is-closed"><i></i>' . esc_html__( 'Closed dates', 'zeplanix-estate' ) . '</span></p>';
	$h .= '<div class="zxes-ical-nav" hidden data-zxes-cal-nav><button type="button" class="button" data-zxes-cal-prev aria-label="' . esc_attr__( 'Previous month', 'zeplanix-estate' ) . '">' . zxes_dir_icon( 'chevron-previous' ) . '</button>';
	$h .= '<label><span class="screen-reader-text">' . esc_html__( 'Choose month', 'zeplanix-estate' ) . '</span><select data-zxes-cal-month>' . $sel . '</select></label>';
	$h .= '<button type="button" class="button" data-zxes-cal-next aria-label="' . esc_attr__( 'Next month', 'zeplanix-estate' ) . '">' . zxes_dir_icon( 'chevron-next' ) . '</button></div>';
	$h .= '<div class="zxes-inv">' . $tables . '</div>';
	$h .= '<div class="zxes-ical-detail" hidden data-zxes-cal-detail><b>' . esc_html__( 'Selected night', 'zeplanix-estate' ) . '</b><p aria-live="polite" data-zxes-cal-text>' . esc_html__( 'One month at a time. Select a night for details.', 'zeplanix-estate' ) . '</p></div>';
	$h .= '<p class="description">' . esc_html( str_replace( array( '{start}', '{end}' ), array( $date( new DateTimeImmutable( $win[0], $utc ) ), $date( $end ) ), __( 'Inventory window: {start}–{end}.', 'zeplanix-estate' ) ) ) . '</p></div>';
	echo wp_kses( $h . '</div>', zxes_kses_admin() );
}

/* ---------- saving ---------- */

/** Nonce + capability check for our boxes. */
function zxes_stay_can_save( $post_id ) {
	/* 1.0.6: separate, simple checks: the field, the nonce, then the capability. */
	if ( ! isset( $_POST['zxes_stay_nonce'] ) ) {
		return false;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['zxes_stay_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'zxes_stay_' . (int) $post_id ) ) {
		return false;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	return ! wp_is_post_autosave( $post_id ) && ! wp_is_post_revision( $post_id );
}

/** Raw posted array (validated per field by the save functions). */
function zxes_stay_posted( $key, $post_id = 0 ) {
	/* 1.0.2: verifies the box nonce itself (empty array when it fails) and sanitizes every value. */
	/* 1.0.6: separate, simple checks: the post, the field, then the nonce (every caller passes the post ID). */
	if ( ! $post_id ) {
		return array();
	}
	if ( ! isset( $_POST['zxes_stay_nonce'] ) ) {
		return array();
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['zxes_stay_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'zxes_stay_' . (int) $post_id ) ) {
		return array();
	}
	return isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? map_deep( wp_unslash( $_POST[ $key ] ), 'sanitize_textarea_field' ) : array();
}

/* The room type belongs to the chosen accommodation (post_parent), only when the user may edit that accommodation. */
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr ) {
		if ( 'zxes_unit_type' !== $data['post_type'] || empty( $postarr['ID'] ) || ! zxes_stay_can_save( (int) $postarr['ID'] ) ) {
			return $data;
		}
		$in  = zxes_stay_posted( 'zxes_u', (int) $postarr['ID'] );
		$acc = isset( $in['accommodation'] ) ? absint( $in['accommodation'] ) : 0;
		if ( $acc && 'zxes_accommodation' === get_post_type( $acc ) && current_user_can( 'edit_post', $acc ) ) {
			$data['post_parent'] = $acc;
		}
		return $data;
	},
	10,
	2
);

add_action(
	'save_post_zxes_accommodation',
	function ( $post_id ) {
		if ( ! zxes_stay_can_save( $post_id ) ) {
			return;
		}
		$err = zxes_save_stay( $post_id, zxes_stay_posted( 'zxes_s', $post_id ) );
		$c   = zxes_closed_validate( zxes_stay_posted( 'zxes_closed', $post_id ) );
		if ( $c['errors'] ) {
			$err = array_merge( $err, $c['errors'] );
		} else {
			update_post_meta( $post_id, '_zxes_s_closed', $c['ranges'] );
		}
		zxes_stay_errors( $post_id, $err );
	},
	10
);

add_action(
	'save_post_zxes_unit_type',
	function ( $post_id ) {
		if ( ! zxes_stay_can_save( $post_id ) ) {
			return;
		}
		$err = zxes_save_unit( $post_id, zxes_stay_posted( 'zxes_u', $post_id ) );
		$cur = zxes_stay_settings( wp_get_post_parent_id( $post_id ) )['currency'];
		$s   = zxes_seasons_validate( zxes_stay_posted( 'zxes_seasons', $post_id ), $cur );
		if ( $s['errors'] ) {
			$err = array_merge( $err, $s['errors'] ); // Keep the previous seasons as a whole; never store half a price list.
		} else {
			update_post_meta( $post_id, '_zxes_u_seasons', $s['seasons'] );
		}
		$c = zxes_closed_validate( zxes_stay_posted( 'zxes_closed', $post_id ) );
		if ( $c['errors'] ) {
			$err = array_merge( $err, $c['errors'] );
		} else {
			update_post_meta( $post_id, '_zxes_u_closed', $c['ranges'] );
		}
		zxes_stay_errors( $post_id, $err );
	},
	10
);

/**
 * Validate and store accommodation fields. An invalid value is not stored (the old value stays).
 *
 * @return string[] Error codes.
 */
function zxes_save_stay( $post_id, array $in ) {
	$err = array();
	$set = function ( $key, $value ) use ( $post_id ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	};
	foreach ( array( 'street', 'postcode', 'town' ) as $k ) {
		if ( array_key_exists( $k, $in ) ) {
			$set( '_zxes_' . $k, sanitize_text_field( (string) $in[ $k ] ) );
		}
	}
	if ( array_key_exists( 'country', $in ) ) {
		$set( '_zxes_country', isset( zxes_countries()[ (string) $in['country'] ] ) ? (string) $in['country'] : '' );
	}
	if ( isset( $in['currency'] ) && in_array( $in['currency'], zxes_currencies(), true ) ) {
		update_post_meta( $post_id, '_zxes_currency', (string) $in['currency'] );
	}
	if ( isset( $in['tz'] ) ) {
		$tz = zxes_valid_tz( (string) $in['tz'] );
		$set( '_zxes_s_tz', $tz === wp_timezone_string() ? '' : $tz ); // Same as the site: follow the site setting.
	}
	foreach ( array( 'check_in' => '_zxes_s_in', 'check_out' => '_zxes_s_out' ) as $k => $meta ) {
		if ( isset( $in[ $k ] ) ) {
			if ( zxes_valid_time( (string) $in[ $k ] ) ) {
				update_post_meta( $post_id, $meta, (string) $in[ $k ] );
			} else {
				$err[] = 'required';
			}
		}
	}
	if ( isset( $in['min'] ) ) {
		$min = zxes_int_in( $in['min'], 1, ZXES_STAY_LIMITS['nights'] );
		if ( null === $min ) {
			$err[] = 'count';
		} else {
			update_post_meta( $post_id, '_zxes_s_min', $min );
		}
	}
	if ( isset( $in['rules'] ) ) {
		$set( '_zxes_s_rules', sanitize_textarea_field( (string) $in['rules'] ) );
	}
	do_action( 'zxes_stay_saved', $post_id, $err );
	return $err;
}

/**
 * Validate and store room-type fields.
 *
 * @return string[] Error codes.
 */
function zxes_save_unit( $post_id, array $in ) {
	$err = array();
	$acc = wp_get_post_parent_id( $post_id );
	if ( ! $acc || ( isset( $in['accommodation'] ) && absint( $in['accommodation'] ) !== $acc ) ) {
		$err[] = isset( $in['accommodation'] ) && absint( $in['accommodation'] ) ? 'denied' : 'required';
	}
	$cur = zxes_stay_settings( $acc )['currency'];
	if ( array_key_exists( 'price', $in ) ) {
		$p = zxes_price_in( $in['price'], $cur );
		if ( null === $p ) {
			$err[] = '' === trim( (string) $in['price'] ) ? 'required' : 'price';
		} else {
			update_post_meta( $post_id, '_zxes_u_price', $p );
		}
	}
	foreach ( array( 'guests' => array( '_zxes_u_guests', ZXES_STAY_LIMITS['guests'] ), 'count' => array( '_zxes_u_count', ZXES_STAY_LIMITS['units'] ) ) as $k => $m ) {
		if ( array_key_exists( $k, $in ) ) {
			$n = zxes_int_in( $in[ $k ], 1, $m[1] );
			if ( null === $n ) {
				$err[] = 'count';
			} else {
				update_post_meta( $post_id, $m[0], $n );
			}
		}
	}
	if ( isset( $in['amenities'] ) ) {
		$allowed = array_keys( zxes_amenity_choices() );
		update_post_meta( $post_id, '_zxes_u_amen', array_values( array_intersect( array_map( 'sanitize_key', (array) $in['amenities'] ), $allowed ) ) );
	}
	do_action( 'zxes_unit_saved', $post_id, $err );
	return $err;
}
