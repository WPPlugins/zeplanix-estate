<?php
/**
 * Stay request without payment (1.0.0).
 *
 * When online checkout is not available for an accommodation (no Zeplanix Estate Pro, or no payment set up), the
 * availability result offers a request form for the selected room type: arrival, departure and guests from the check,
 * plus name, e-mail, phone (optional) and a message. The request is stored like a viewing request (post type
 * zxes_request, kind "stay"), so the inbox, permissions (zxes_read_leads) and the privacy export/erase of requests
 * apply. No hold, no payment, no inventory change: the owner confirms availability and price.
 *
 * Protection: nonce, honeypot, the shared request rate limit per hashed IP (5 per hour), idempotency key (a double
 * click creates one request). Room type, dates and guests are validated again with the live quote.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Offer the request form for this accommodation (filter zxes_stay_request_enabled). */
function zxes_stay_request_enabled( $acc_id ) {
	return (bool) apply_filters( 'zxes_stay_request_enabled', true, (int) $acc_id );
}

/** Request status after the redirect: ok | err | wait | na | '' (display only). */
function zxes_stay_request_status() {
	$st = sanitize_key( zxes_qv_text( 'zx_sreq' ) );
	return in_array( $st, array( 'ok', 'err', 'wait', 'na' ), true ) ? $st : '';
}

/** Message shown above the availability check after sending (role status or alert). */
function zxes_stay_request_notice() {
	$st  = zxes_stay_request_status();
	$map = array(
		'ok'   => __( 'Thank you. We received your stay request and will contact you to confirm availability.', 'zeplanix-estate' ),
		'err'  => __( 'Please fill in your name and a valid e-mail address.', 'zeplanix-estate' ),
		'wait' => __( 'Too many requests. Please try again later.', 'zeplanix-estate' ),
		'na'   => zxes_quote_message( 'none' ),
	);
	if ( '' === $st ) {
		return '';
	}
	return 'ok' === $st ? '<p class="zxes-sreq-ok" role="status">' . esc_html( $map[ $st ] ) . '</p>' : '<p class="zxes-sreq-err" role="alert">' . esc_html( $map[ $st ] ) . '</p>';
}

/** Request form for one room type and the checked stay ($q = zxes_quote()). */
function zxes_stay_request_form( $acc_id, array $q ) {
	$acc_id = (int) $acc_id;
	$id     = 'zxes-sreq-' . (int) $q['unit'];
	$h      = '<form class="zxes-sreq" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" aria-labelledby="' . esc_attr( $id ) . '-t">';
	$h     .= '<h3 id="' . esc_attr( $id ) . '-t">' . esc_html__( 'Request this stay', 'zeplanix-estate' ) . '</h3>';
	$fields = array(
		'action'    => 'zxes_stay_request',
		'acc'       => $acc_id,
		'unit'      => (int) $q['unit'],
		'arrival'   => (string) $q['arrival'],
		'departure' => (string) $q['departure'],
		'guests'    => (int) $q['guests'],
		'key'       => wp_generate_uuid4(),
		'lang'      => determine_locale(),
	);
	foreach ( $fields as $k => $v ) {
		$h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
	}
	$h .= wp_nonce_field( 'zxes_stay_request_' . $acc_id, '_zxes', true, false ) . '<input type="hidden" name="_zxes_form" value="' . esc_attr( wp_create_nonce( 'zxes_stay_request' ) ) . '">';
	$h .= '<p class="zxes-sreq-row"><label for="' . esc_attr( $id ) . '-n">' . esc_html__( 'Name', 'zeplanix-estate' ) . '</label><input id="' . esc_attr( $id ) . '-n" name="name" required maxlength="100" autocomplete="name"></p>';
	$h .= '<p class="zxes-sreq-row"><label for="' . esc_attr( $id ) . '-e">' . esc_html__( 'E-mail', 'zeplanix-estate' ) . '</label><input id="' . esc_attr( $id ) . '-e" type="email" name="email" required maxlength="120" autocomplete="email"></p>';
	$h .= '<p class="zxes-sreq-row"><label for="' . esc_attr( $id ) . '-p">' . esc_html__( 'Phone (optional)', 'zeplanix-estate' ) . '</label><input id="' . esc_attr( $id ) . '-p" type="tel" name="phone" maxlength="40" autocomplete="tel"></p>';
	$h .= '<p class="zxes-sreq-row is-wide"><label for="' . esc_attr( $id ) . '-m">' . esc_html__( 'Question (optional)', 'zeplanix-estate' ) . '</label><textarea id="' . esc_attr( $id ) . '-m" name="message" rows="3" maxlength="2000"></textarea></p>';
	/* Honeypot: invisible for people, filled in by simple bots. */
	$h .= '<p class="zxes-hp" aria-hidden="true"><label>Website <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<p class="zxes-sreq-note" id="' . esc_attr( $id ) . '-note">' . esc_html__( 'No payment now. The accommodation confirms availability and the price by email.', 'zeplanix-estate' ) . '</p>';
	return $h . '<button type="submit" aria-describedby="' . esc_attr( $id ) . '-note">' . esc_html__( 'Send request', 'zeplanix-estate' ) . '</button></form>';
}

/** Date (Y-m-d) in a language for the e-mails: Intl when available, else the site format. */
function zxes_stay_request_date( $ymd, $locale ) {
	$ts = strtotime( substr( (string) $ymd, 0, 10 ) . ' 12:00 UTC' );
	if ( class_exists( 'IntlDateFormatter' ) ) {
		$f = new IntlDateFormatter( '' !== $locale ? $locale : 'en_US', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'UTC' );
		$s = $f->format( $ts );
		if ( is_string( $s ) && '' !== $s ) {
			return $s;
		}
	}
	return wp_date( get_option( 'date_format' ), $ts, new DateTimeZone( 'UTC' ) );
}

/** Whole number in the digits of a language (Arabic-Indic for ar), for the e-mails. */
function zxes_stay_request_number( $n, $locale ) {
	if ( class_exists( 'NumberFormatter' ) ) {
		$f   = new NumberFormatter( '' !== $locale ? $locale : 'en_US', NumberFormatter::DECIMAL );
		$out = $f->format( (int) $n );
		if ( false !== $out ) {
			return $out;
		}
	}
	return (string) (int) $n;
}

/** Back to the page with the availability check (same site only), with the status. */
function zxes_stay_request_back( $acc_id, $st ) {
	$back = wp_get_referer();
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! $back || wp_parse_url( $back, PHP_URL_HOST ) !== $home ) {
		$back = (string) get_permalink( (int) $acc_id );
	}
	wp_safe_redirect( add_query_arg( 'zx_sreq', $st, remove_query_arg( 'zx_sreq', $back ) ) . '#zxes-av-' . (int) $acc_id . '-t' );
	exit;
}

function zxes_handle_stay_request() {
	/* 1.0.5: the form nonce first, before any other value is read; then the per-accommodation nonce. */
	if ( ! isset( $_POST['_zxes_form'] ) ) {
		zxes_form_back( 'zx_sreq', 'err', 'zx-sreq' );
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['_zxes_form'] ) );
	if ( ! wp_verify_nonce( $nonce, 'zxes_stay_request' ) ) {
		zxes_form_back( 'zx_sreq', 'err', 'zx-sreq' );
	}
	$acc = isset( $_POST['acc'] ) ? absint( $_POST['acc'] ) : 0;
	if ( ! $acc || ! zxes_is_public_post( $acc, array( 'zxes_accommodation' ) ) || ! zxes_stay_request_enabled( $acc ) ) {
		wp_die( esc_html__( 'This property is not available.', 'zeplanix-estate' ), 404 );
	}
	if ( ! isset( $_POST['_zxes'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_zxes'] ) ), 'zxes_stay_request_' . $acc ) ) {
		zxes_stay_request_back( $acc, 'err' );
	}
	if ( ! empty( $_POST['website'] ) ) {
		zxes_stay_request_back( $acc, 'ok' ); // Honeypot: pretend success.
	}
	$name  = isset( $_POST['name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 100 ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) ) {
		zxes_stay_request_back( $acc, 'err' );
	}
	$unit = isset( $_POST['unit'] ) ? absint( $_POST['unit'] ) : 0;
	$arr  = isset( $_POST['arrival'] ) ? sanitize_text_field( wp_unslash( $_POST['arrival'] ) ) : '';
	$dep  = isset( $_POST['departure'] ) ? sanitize_text_field( wp_unslash( $_POST['departure'] ) ) : '';
	$gst  = isset( $_POST['guests'] ) ? absint( $_POST['guests'] ) : 0;
	if ( ! in_array( $unit, wp_list_pluck( zxes_bookable_units( $acc ), 'ID' ), true ) || ! \Zeplanix\Core\StayDates::valid( $arr ) || ! \Zeplanix\Core\StayDates::valid( $dep ) || $gst < 1 || $gst > 99 ) {
		zxes_stay_request_back( $acc, 'na' );
	}
	$q = zxes_quote( $unit, $arr, $dep, $gst );
	if ( ! $q['ok'] ) {
		zxes_stay_request_back( $acc, 'na' ); // Not available (any more): nothing is stored.
	}
	/* Rate limit shared with viewing requests: 5 per hour per hashed IP. */
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rk   = 'zxes_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 20 );
	$hits = (int) get_transient( $rk );
	if ( $hits >= 5 ) {
		zxes_stay_request_back( $acc, 'wait' );
	}
	set_transient( $rk, $hits + 1, HOUR_IN_SECONDS );
	/* Idempotency: the same form key creates one request. */
	$key = isset( $_POST['key'] ) ? preg_replace( '/[^a-f0-9-]/', '', strtolower( sanitize_text_field( wp_unslash( $_POST['key'] ) ) ) ) : '';
	if ( '' === $key || ! add_option( 'zxes_rq_' . md5( $key ), time(), '', false ) ) {
		zxes_stay_request_back( $acc, 'ok' );
	}
	$lang = isset( $_POST['lang'] ) ? substr( preg_replace( '/[^A-Za-z_]/', '', sanitize_text_field( wp_unslash( $_POST['lang'] ) ) ), 0, 10 ) : '';
	$data = array(
		'kind'      => 'stay',
		'name'      => $name,
		'email'     => $email,
		'phone'     => isset( $_POST['phone'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ) ), 0, 40 ) : '',
		'message'   => isset( $_POST['message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 2000 ) : '',
		'unit_type' => $unit,
		'arrival'   => $arr,
		'departure' => $dep,
		'guests'    => $gst,
		'total'     => (int) $q['total'],
		'currency'  => (string) $q['currency'],
		'lang'      => $lang,
	);
	$rid = wp_insert_post(
		array(
			'post_type'   => 'zxes_request',
			'post_status' => 'private',
			'post_title'  => get_the_title( $acc ) . ' – ' . $name,
			'post_author' => 0,
		),
		true
	);
	if ( is_wp_error( $rid ) ) {
		delete_option( 'zxes_rq_' . md5( $key ) );
		zxes_stay_request_back( $acc, 'err' );
	}
	foreach ( $data as $k => $v ) {
		update_post_meta( $rid, '_zxes_r_' . $k, $v );
	}
	update_post_meta( $rid, '_zxes_r_property', $acc );
	update_post_meta( $rid, '_zxes_r_status', 'new' );
	do_action( 'zxes_stay_request_received', $rid, $acc, $data );
	$vars = function ( $locale ) use ( $acc, $unit, $arr, $dep, $gst, $name, $rid ) {
		return array(
			'name'        => $name,
			'property'    => get_the_title( $acc ),
			'room_type'   => get_the_title( $unit ),
			'arrival'     => zxes_stay_request_date( $arr, $locale ),
			'departure'   => zxes_stay_request_date( $dep, $locale ),
			'guests'      => zxes_stay_request_number( $gst, $locale ),
			'request_url' => admin_url( 'post.php?post=' . (int) $rid . '&action=edit' ),
		);
	};
	$to = (string) zxes_setting( 'email' );
	if ( is_email( $to ) ) {
		zxes_send_template( 'stay_office', $to, $vars( get_locale() ), get_locale(), array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $name ) . ' <' . $email . '>' ) );
	}
	$guest = $vars( $lang );
	unset( $guest['request_url'] ); // Never an admin link in the guest's mail.
	zxes_send_template( 'stay_received', $email, $guest, $lang );
	zxes_stay_request_back( $acc, 'ok' );
}
add_action( 'admin_post_zxes_stay_request', 'zxes_handle_stay_request' );
add_action( 'admin_post_nopriv_zxes_stay_request', 'zxes_handle_stay_request' );

/** Kind of a request record: stay | visit (records from before 1.0.0 are viewing requests). */
function zxes_request_kind( $id ) {
	return 'stay' === get_post_meta( (int) $id, '_zxes_r_kind', true ) ? 'stay' : 'visit';
}

function zxes_request_kinds() {
	return array( 'visit' => __( 'Viewing request', 'zeplanix-estate' ), 'stay' => __( 'Stay request', 'zeplanix-estate' ) );
}

/* ---------- inbox: type column and filter ---------- */
add_filter(
	'manage_zxes_request_posts_columns',
	function ( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['zx_kind'] = __( 'Type', 'zeplanix-estate' );
			}
		}
		return $out;
	},
	20
);
add_action(
	'manage_zxes_request_posts_custom_column',
	function ( $col, $id ) {
		if ( 'zx_kind' === $col ) {
			echo esc_html( zxes_request_kinds()[ zxes_request_kind( $id ) ] );
		}
	},
	10,
	2
);
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		if ( 'zxes_request' !== $type ) {
			return;
		}
		$cur = sanitize_key( zxes_qv_text( 'zx_kind' ) );
		echo '<label class="screen-reader-text" for="zx-kind">' . esc_html__( 'Type', 'zeplanix-estate' ) . '</label><select name="zx_kind" id="zx-kind"><option value="">' . esc_html__( 'All', 'zeplanix-estate' ) . '</option>';
		foreach ( zxes_request_kinds() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'zxes_request' !== $q->get( 'post_type' ) ) {
			return;
		}
		$k = sanitize_key( zxes_qv_text( 'zx_kind' ) );
		if ( 'stay' === $k ) {
			$q->set( 'meta_query', array( array( 'key' => '_zxes_r_kind', 'value' => 'stay' ) ) );
		} elseif ( 'visit' === $k ) {
			$q->set( 'meta_query', array( array( 'key' => '_zxes_r_kind', 'compare' => 'NOT EXISTS' ) ) );
		}
	}
);

/** Detail rows of a stay request for the request screen (label => plain text). */
function zxes_stay_request_rows( $id ) {
	$m   = function ( $k ) use ( $id ) {
		return (string) get_post_meta( (int) $id, '_zxes_r_' . $k, true );
	};
	$cur = $m( 'currency' );
	return array(
		__( 'Room type', 'zeplanix-estate' )           => get_the_title( (int) $m( 'unit_type' ) ),
		__( 'Arrival', 'zeplanix-estate' )             => '' !== $m( 'arrival' ) ? zxes_stay_date_label( $m( 'arrival' ) ) : '',
		__( 'Departure', 'zeplanix-estate' )           => '' !== $m( 'departure' ) ? zxes_stay_date_label( $m( 'departure' ) ) : '',
		__( 'Guests', 'zeplanix-estate' )              => $m( 'guests' ),
		__( 'Total for your stay', 'zeplanix-estate' ) => '' !== $cur ? zxes_money_text( (int) $m( 'total' ), $cur ) : '',
	);
}

/** Date in the site format, from Y-m-d. */
function zxes_stay_date_label( $ymd ) {
	return wp_date( get_option( 'date_format' ), strtotime( substr( (string) $ymd, 0, 10 ) . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) );
}
