<?php
/**
 * Privacy (GDPR): text for the WordPress privacy guide, export and erase of viewing requests,
 * and the confirmation mail to the visitor. Texts: assets/data/privacy.json and emails.json (7 languages).
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table zxes_bookings: privacy export and erasure must read and change the stored rows directly.

/** JSON from assets/data, cached per request. */
function zxes_data( $file ) {
	static $c = array();
	if ( ! isset( $c[ $file ] ) ) {
		$path        = (string) apply_filters( 'zxes_data_path', ZXES_DIR . 'assets/data/' . $file . '.json', $file ); // Add-ons ship their own data files.
		$raw         = is_readable( $path ) ? file_get_contents( $path ) : '';
		$c[ $file ] = $raw ? (array) json_decode( $raw, true ) : array();
	}
	return $c[ $file ];
}

/** Two-letter language for texts in data files, English fallback. */
function zxes_data_lang( $set, $locale = '' ) {
	$l = substr( '' !== $locale ? $locale : determine_locale(), 0, 2 );
	return isset( $set[ $l ] ) ? $l : 'en';
}

/** Fill {placeholders}. Values are plain text. */
function zxes_fill( $text, array $vars ) {
	foreach ( $vars as $k => $v ) {
		$text = str_replace( '{' . $k . '}', (string) $v, $text );
	}
	return $text;
}

add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$p = zxes_data( 'privacy' );
		$l = zxes_data_lang( $p, get_locale() );
		if ( empty( $p[ $l ]['text'] ) ) {
			return;
		}
		$mail = (string) zxes_setting( 'email' );
		$text = zxes_fill( $p[ $l ]['text'], array( 'office_email' => is_email( $mail ) ? $mail : get_option( 'admin_email' ) ) );
		wp_add_privacy_policy_content( 'Zeplanix Estate', '<h2>' . esc_html( $p[ $l ]['title'] ) . '</h2><p>' . esc_html( $text ) . '</p>' );
	}
);

/** Requests sent with this e-mail address. */
function zxes_requests_by_email( $email, $page ) {
	return get_posts(
		array(
			'post_type'      => 'zxes_request',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'paged'          => max( 1, (int) $page ),
			'meta_key'       => '_zxes_r_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WordPress personal data export and erasure by e-mail address, 50 requests per page.
			'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- WordPress personal data export and erasure by e-mail address, 50 requests per page.
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $ex ) {
		$ex['zeplanix-estate'] = array(
			'exporter_friendly_name' => __( 'Zeplanix Estate viewing requests', 'zeplanix-estate' ),
			'callback'               => function ( $email, $page = 1 ) {
				$items  = array();
				$fields = array( 'name' => __( 'Name', 'zeplanix-estate' ), 'email' => __( 'E-mail', 'zeplanix-estate' ), 'phone' => __( 'Phone (optional)', 'zeplanix-estate' ), 'moment' => __( 'Preferred moment', 'zeplanix-estate' ), 'message' => __( 'Question', 'zeplanix-estate' ) );
				$found  = zxes_requests_by_email( $email, $page );
				foreach ( $found as $r ) {
					$data = array(
						array( 'name' => __( 'Date', 'zeplanix-estate' ), 'value' => get_the_date( 'Y-m-d H:i', $r ) ),
						array( 'name' => __( 'Property', 'zeplanix-estate' ), 'value' => get_the_title( (int) get_post_meta( $r->ID, '_zxes_r_property', true ) ) ),
					);
					foreach ( $fields as $k => $label ) {
						$data[] = array( 'name' => $label, 'value' => (string) get_post_meta( $r->ID, '_zxes_r_' . $k, true ) );
					}
					if ( function_exists( 'zxes_request_kind' ) && 'stay' === zxes_request_kind( $r->ID ) ) { // 1.0.0: stay request details.
						foreach ( zxes_stay_request_rows( $r->ID ) as $label => $value ) {
							$data[] = array( 'name' => $label, 'value' => $value );
						}
					}
					$items[] = array( 'group_id' => 'zxes-requests', 'group_label' => __( 'Viewing requests', 'zeplanix-estate' ), 'item_id' => 'zxes-request-' . $r->ID, 'data' => $data );
				}
				return array( 'data' => $items, 'done' => count( $found ) < 50 );
			},
		);
		return $ex;
	}
);

/**
 * 1.0.1: privacy export of bookings without Zeplanix Estate Pro. The booking tables stay in the free plugin (schema
 * 1–9), so a guest's data must remain exportable when Pro is removed or never installed. Read-only. With Pro (Stay)
 * the same exporter key comes from Pro (priority 10) and this one is not added: never two exports of one booking.
 * The output has the same fields as Pro's exporter. Erasing: see zxes_privacy_bookings_erase() below.
 */
function zxes_privacy_bookings_export( $email, $page = 1 ) {
	global $wpdb;
	$email = sanitize_email( (string) $email );
	if ( '' === $email || (int) get_option( 'zxes_db_version', 0 ) < 2 ) {
		return array( 'data' => array(), 'done' => true );
	}
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE guest_email = %s ORDER BY id ASC LIMIT 25 OFFSET %d', zxes_table( 'bookings' ), $email, 25 * ( max( 1, (int) $page ) - 1 ) ), ARRAY_A );
	$out  = array();
	foreach ( $rows as $b ) {
		$fields = array(
			'reference'      => (string) $b['reference'],
			'accommodation'  => get_the_title( (int) $b['accommodation_id'] ),
			'arrival'        => substr( (string) $b['arrival'], 0, 10 ),
			'departure'      => substr( (string) $b['departure'], 0, 10 ),
			'status'         => (string) $b['status'],
			'payment_status' => (string) $b['payment_status'],
			'total'          => zxes_money_text( (int) $b['total_minor'], (string) $b['currency'] ),
			'terms_accepted' => (string) $b['terms_gmt'],
			'created'        => (string) $b['created_gmt'],
		);
		foreach ( array( 'guest_name', 'guest_email', 'guest_phone' ) as $k ) {
			if ( isset( $b[ $k ] ) && '' !== (string) $b[ $k ] ) {
				$fields[ $k ] = (string) $b[ $k ];
			}
		}
		$data = array();
		foreach ( $fields as $k => $v ) {
			$data[] = array( 'name' => $k, 'value' => $v );
		}
		$out[] = array( 'group_id' => 'zxes-bookings', 'group_label' => __( 'Booking details', 'zeplanix-estate' ), 'item_id' => 'zxes-booking-' . (int) $b['id'], 'data' => $data );
	}
	return array( 'data' => $out, 'done' => count( $rows ) < 25 );
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $ex ) {
		if ( ! isset( $ex['zeplanix-estate-bookings'] ) ) {
			$ex['zeplanix-estate-bookings'] = array(
				'exporter_friendly_name' => __( 'Zeplanix Estate bookings', 'zeplanix-estate' ),
				'callback'               => 'zxes_privacy_bookings_export',
			);
		}
		return $ex;
	},
	20
);

/**
 * 1.0.1: privacy erase of bookings without Zeplanix Estate Pro (blind spot 5 of 1.0.1). Same retention rules as Pro:
 * a confirmed stay that has not ended yet, a booking conflict and a payment mismatch keep the guest data for now
 * (the owner still needs it); the owner can erase again after departure. Only guest name, e-mail and phone are
 * erased; reference, dates and amounts stay (bookkeeping). With Pro (Stay) the same eraser key comes from Pro and
 * this one is not added: one rule set, never two erasers on one booking.
 */
function zxes_privacy_booking_retained( array $b ) {
	if ( 'conflict' === (string) $b['status'] || 'mismatch' === (string) $b['payment_status'] ) {
		return true;
	}
	if ( 'confirmed' !== (string) $b['status'] ) {
		return false;
	}
	$tz = (string) ( zxes_stay_settings( (int) $b['accommodation_id'] )['tz'] ?? '' );
	return substr( (string) $b['departure'], 0, 10 ) >= \Zeplanix\Core\StayDates::today( '' !== $tz ? $tz : wp_timezone_string() );
}

/** Eraser callback (WordPress privacy tools). Erased rows drop out of the query, so it always reads from the start. */
function zxes_privacy_bookings_erase( $email, $page = 1 ) {
	global $wpdb;
	$email = sanitize_email( (string) $email );
	$res   = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
	if ( '' === $email || (int) get_option( 'zxes_db_version', 0 ) < 3 ) {
		return $res;
	}
	$t    = zxes_table( 'bookings' );
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE guest_email = %s ORDER BY id ASC LIMIT 500', $t, $email ), ARRAY_A );
	foreach ( $rows as $b ) {
		if ( zxes_privacy_booking_retained( $b ) ) {
			$res['items_retained'] = true;
			/* translators: {reference} = booking reference. */
			$res['messages'][] = strtr( __( 'Upcoming or ongoing stay or unresolved payment problem: personal data for booking {reference} is kept for now.', 'zeplanix-estate' ), array( '{reference}' => (string) $b['reference'] ) );
			continue;
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$n   = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET guest_name = NULL, guest_email = NULL, guest_phone = NULL, erased_gmt = %s, updated_gmt = %s WHERE id = %d AND guest_email = %s', $t, $now, $now, (int) $b['id'], $email ) );
		if ( $n ) {
			$res['items_removed'] = true;
			$quiet = $wpdb->suppress_errors( true );
			$wpdb->insert( zxes_table( 'booking_log' ), array( 'booking_id' => (int) $b['id'], 'event' => 'erased', 'actor' => get_current_user_id(), 'detail' => '', 'created_gmt' => $now ) );
			$wpdb->suppress_errors( $quiet );
		}
	}
	$res['done'] = count( $rows ) < 500 || ! $res['items_removed']; // Retained rows stay in the list: stop when nothing more can be erased.
	return $res;
}

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $er ) {
		if ( ! isset( $er['zeplanix-estate-bookings'] ) ) {
			$er['zeplanix-estate-bookings'] = array(
				'eraser_friendly_name' => __( 'Zeplanix Estate bookings', 'zeplanix-estate' ),
				'callback'             => 'zxes_privacy_bookings_erase',
			);
		}
		return $er;
	},
	20
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $er ) {
		$er['zeplanix-estate'] = array(
			'eraser_friendly_name' => __( 'Zeplanix Estate viewing requests', 'zeplanix-estate' ),
			'callback'             => function ( $email, $page = 1 ) {
				$found = zxes_requests_by_email( $email, 1 ); // Always page 1: removed items drop out of the list.
				foreach ( $found as $r ) {
					wp_delete_post( $r->ID, true );
				}
				return array( 'items_removed' => count( $found ) > 0, 'items_retained' => false, 'messages' => array(), 'done' => count( $found ) < 50 );
			},
		);
		return $er;
	}
);

/**
 * Send a template from assets/data/emails.json in the given language (English fallback).
 *
 * @param string $tpl     Template key.
 * @param string $to      Recipient.
 * @param array  $vars    Placeholder values (plain text).
 * @param string $locale  Locale of the visitor ('' = site).
 * @param array  $headers Extra headers.
 */
function zxes_send_template( $tpl, $to, array $vars, $locale = '', array $headers = array() ) {
	$t = zxes_data( 'emails' );
	$t = isset( $t['templates'][ $tpl ]['translations'] ) ? $t['templates'][ $tpl ]['translations'] : array();
	$l = zxes_data_lang( $t, $locale );
	if ( empty( $t[ $l ] ) || ! is_email( $to ) ) {
		return false;
	}
	$office         = (string) zxes_setting( 'company' );
	$vars['office'] = isset( $vars['office'] ) ? $vars['office'] : ( '' !== $office ? $office : get_bloginfo( 'name' ) );
	$from           = (string) zxes_setting( 'email' );
	if ( is_email( $from ) && $to !== $from ) {
		$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $vars['office'] ) . ' <' . $from . '>';
	}
	return wp_mail( $to, zxes_fill( $t[ $l ]['subject'], $vars ), zxes_fill( $t[ $l ]['body'], $vars ), $headers );
}

/** Confirmation to the visitor in the language of the site visit (template visit_received). */
function zxes_mail_visitor( $email, $name, $property_id, $locale = '' ) {
	$t = zxes_data( 'emails' );
	$t = isset( $t['templates']['visit_received']['translations'] ) ? $t['templates']['visit_received']['translations'] : array();
	$l = zxes_data_lang( $t, $locale );
	if ( empty( $t[ $l ] ) || ! is_email( $email ) ) {
		return false;
	}
	$office = (string) zxes_setting( 'company' );
	$vars   = array( 'name' => $name, 'property' => get_the_title( $property_id ), 'office' => '' !== $office ? $office : get_bloginfo( 'name' ) );
	$from   = (string) zxes_setting( 'email' );
	$head   = is_email( $from ) ? array( 'Reply-To: ' . $vars['office'] . ' <' . $from . '>' ) : array();
	return wp_mail( $email, zxes_fill( $t[ $l ]['subject'], $vars ), zxes_fill( $t[ $l ]['body'], $vars ), $head );
}
