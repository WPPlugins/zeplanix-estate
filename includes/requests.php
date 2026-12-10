<?php
/**
 * Viewing requests: public form → private request record → e-mail to the office.
 * Protection: nonce, honeypot, rate limit per hashed IP, idempotency key (a double click creates one request).
 * Only users with zxes_read_leads see requests.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'zxes_request',
			array(
				'labels'          => array(
					'name'          => __( 'Requests', 'zeplanix-estate' ),
					'singular_name' => __( 'Request', 'zeplanix-estate' ),
					'edit_item'     => __( 'Request', 'zeplanix-estate' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'zxes',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => array( 'zxes_request', 'zxes_requests' ),
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}
);

/* Leads capability maps onto the request post type caps. */
add_filter(
	'user_has_cap',
	function ( $all ) {
		if ( ! empty( $all['zxes_read_leads'] ) ) {
			foreach ( array( 'edit_zxes_requests', 'edit_others_zxes_requests', 'read_private_zxes_requests', 'edit_private_zxes_requests', 'edit_published_zxes_requests', 'delete_zxes_requests', 'delete_others_zxes_requests', 'delete_private_zxes_requests', 'delete_published_zxes_requests', 'publish_zxes_requests' ) as $c ) {
				$all[ $c ] = true;
			}
		}
		return $all;
	}
);

function zxes_request_statuses() {
	return array( 'new' => __( 'New', 'zeplanix-estate' ), 'progress' => __( 'In progress', 'zeplanix-estate' ), 'planned' => __( 'Visit planned', 'zeplanix-estate' ), 'closed' => __( 'Closed', 'zeplanix-estate' ) );
}

/** Public form on the property page. */
function zxes_request_form( $id ) {
	$st = sanitize_key( zxes_qv_text( 'zx_req' ) );
	if ( 'ok' === $st ) {
		return '<div class="es-box"><div class="es-ok" role="status">' . esc_html__( 'Thank you. We received your request and will contact you to confirm a time.', 'zeplanix-estate' ) . '</div></div>';
	}
	$h  = '<form class="es-box" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><h5>' . esc_html__( 'Plan a visit', 'zeplanix-estate' ) . '</h5>';
	$h .= ( 'err' === $st ? '<p class="es-err" role="alert">' . esc_html__( 'Please fill in your name and a valid e-mail address.', 'zeplanix-estate' ) . '</p>' : '' ) . ( 'wait' === $st ? '<p class="es-err" role="alert">' . esc_html__( 'Too many requests. Please try again later.', 'zeplanix-estate' ) . '</p>' : '' );
	$h .= apply_filters( 'zxes_request_form_fields', '', $id );
	$h .= '<input type="hidden" name="action" value="zxes_request"><input type="hidden" name="property" value="' . (int) $id . '"><input type="hidden" name="key" value="' . esc_attr( wp_generate_uuid4() ) . '"><input type="hidden" name="lang" value="' . esc_attr( determine_locale() ) . '">' . wp_nonce_field( 'zxes_request_' . $id, '_zxes', true, false ) . '<input type="hidden" name="_zxes_form" value="' . esc_attr( wp_create_nonce( 'zxes_request' ) ) . '">';
	$h .= '<div class="es-row" style="grid-template-columns:1fr"><label>' . esc_html__( 'What is your message about?', 'zeplanix-estate' ) . '<select name="subject"><option value="visit">' . esc_html__( 'Plan a visit', 'zeplanix-estate' ) . '</option><option value="info">' . esc_html__( 'More information', 'zeplanix-estate' ) . '</option><option value="other">' . esc_html__( 'Something else', 'zeplanix-estate' ) . '</option></select></label></div>';
	$h .= '<div class="es-row"><label>' . esc_html__( 'Name', 'zeplanix-estate' ) . '<input name="name" required maxlength="100" autocomplete="name"></label><label>' . esc_html__( 'E-mail', 'zeplanix-estate' ) . '<input type="email" name="email" required maxlength="120" autocomplete="email"></label></div>';
	$h .= '<div class="es-row"><label>' . esc_html__( 'Phone (optional)', 'zeplanix-estate' ) . '<input type="tel" name="phone" maxlength="40" autocomplete="tel"></label><label>' . esc_html__( 'Preferred moment', 'zeplanix-estate' ) . '<input name="moment" maxlength="120"></label></div>';
	$h .= '<label class="es-row" style="display:block">' . esc_html__( 'Question (optional)', 'zeplanix-estate' ) . '<textarea name="message" rows="3" maxlength="2000" style="width:100%"></textarea></label>';
	$h .= '<label class="es-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><button class="es-btn" type="submit">' . esc_html__( 'Send request', 'zeplanix-estate' ) . '</button></form>';
	return $h;
}

/**
 * Back to the page the form came from (same site only) with a status, when the form nonce failed.
 *
 * @param string $arg    Status argument.
 * @param string $st     Status.
 * @param string $anchor Anchor on the page.
 */
function zxes_form_back( $arg, $st, $anchor ) {
	$back = wp_get_referer(); // Validated by WordPress (same site only).
	$back = $back ? $back : home_url( '/' );
	wp_safe_redirect( add_query_arg( $arg, $st, remove_query_arg( $arg, $back ) ) . '#' . $anchor );
	exit;
}

function zxes_request_back( $id, $st ) {
	wp_safe_redirect( add_query_arg( 'zx_req', $st, get_permalink( $id ) ) . '#zx-req' );
	exit;
}

function zxes_handle_request() {
	/* 1.0.5: the form nonce first, before any other value is read; then the per-property nonce (also checked by Pro). */
	if ( ! isset( $_POST['_zxes_form'] ) ) {
		zxes_form_back( 'zx_req', 'err', 'zx-req' );
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['_zxes_form'] ) );
	if ( ! wp_verify_nonce( $nonce, 'zxes_request' ) ) {
		zxes_form_back( 'zx_req', 'err', 'zx-req' );
	}
	$id = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
	if ( ! $id || ! zxes_is_public_post( $id, (array) apply_filters( 'zxes_request_post_types', array( 'zxes_property' ) ) ) ) {
		wp_die( esc_html__( 'This property is not available.', 'zeplanix-estate' ), 404 );
	}
	if ( ! isset( $_POST['_zxes'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_zxes'] ) ), 'zxes_request_' . $id ) ) {
		zxes_request_back( $id, 'err' );
	}
	if ( ! empty( $_POST['website'] ) ) {
		zxes_request_back( $id, 'ok' ); // Honeypot: pretend success.
	}
	$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) ) {
		zxes_request_back( $id, 'err' );
	}
	/* rate limit: 5 per hour per hashed IP */
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rk   = 'zxes_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 20 );
	$hits = (int) get_transient( $rk );
	if ( $hits >= 5 ) {
		zxes_request_back( $id, 'wait' );
	}
	set_transient( $rk, $hits + 1, HOUR_IN_SECONDS );
	/* idempotency: the same form key creates one request */
	$key = isset( $_POST['key'] ) ? preg_replace( '/[^a-f0-9-]/', '', strtolower( sanitize_text_field( wp_unslash( $_POST['key'] ) ) ) ) : '';
	if ( '' === $key || ! add_option( 'zxes_rq_' . md5( $key ), time(), '', false ) ) {
		zxes_request_back( $id, 'ok' );
	}
	$data = array(
		'name'    => $name,
		'email'   => $email,
		'phone'   => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'moment'  => isset( $_POST['moment'] ) ? sanitize_text_field( wp_unslash( $_POST['moment'] ) ) : '',
		'subject' => isset( $_POST['subject'] ) && in_array( sanitize_key( wp_unslash( $_POST['subject'] ) ), array( 'visit', 'info', 'other' ), true ) ? sanitize_key( wp_unslash( $_POST['subject'] ) ) : 'visit',
		'message' => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'unit'    => isset( $_POST['unit'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['unit'] ) ), 0, 20 ) : '',
	);
	$rid = wp_insert_post(
		array(
			'post_type'   => 'zxes_request',
			'post_status' => 'private',
			'post_title'  => get_the_title( $id ) . ' – ' . $name,
			'post_author' => 0,
		),
		true
	);
	if ( is_wp_error( $rid ) ) {
		delete_option( 'zxes_rq_' . md5( $key ) );
		zxes_request_back( $id, 'err' );
	}
	foreach ( $data as $k => $v ) {
		update_post_meta( $rid, '_zxes_r_' . $k, $v );
	}
	update_post_meta( $rid, '_zxes_r_property', $id );
	update_post_meta( $rid, '_zxes_r_status', 'new' );
	$to = (string) zxes_setting( 'email' );
	if ( is_email( $to ) ) {
		/* translators: %s: property title */
		wp_mail( $to, sprintf( __( 'New viewing request: %s', 'zeplanix-estate' ), get_the_title( $id ) ), __( 'A new request is waiting in Estate › Requests:', 'zeplanix-estate' ) . "\n" . admin_url( 'post.php?post=' . $rid . '&action=edit' ) . "\n", array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );
	}
	$lang = isset( $_POST['lang'] ) ? preg_replace( '/[^A-Za-z_]/', '', sanitize_text_field( wp_unslash( $_POST['lang'] ) ) ) : '';
	zxes_mail_visitor( $email, $name, $id, substr( $lang, 0, 10 ) );
	zxes_request_back( $id, 'ok' );
}
add_action( 'admin_post_zxes_request', 'zxes_handle_request' );
add_action( 'admin_post_nopriv_zxes_request', 'zxes_handle_request' );

/* ---------- admin: columns and details ---------- */
add_filter(
	'manage_zxes_request_posts_columns',
	function () {
		return array( 'cb' => '<input type="checkbox">', 'title' => __( 'Request', 'zeplanix-estate' ), 'zx_status' => __( 'Status', 'zeplanix-estate' ), 'zx_contact' => __( 'Contact', 'zeplanix-estate' ), 'date' => __( 'Date', 'zeplanix-estate' ) );
	}
);
add_action(
	'manage_zxes_request_posts_custom_column',
	function ( $col, $id ) {
		if ( 'zx_status' === $col ) {
			$s = (string) get_post_meta( $id, '_zxes_r_status', true );
			echo esc_html( isset( zxes_request_statuses()[ $s ] ) ? zxes_request_statuses()[ $s ] : $s );
		} elseif ( 'zx_contact' === $col ) {
			echo esc_html( get_post_meta( $id, '_zxes_r_email', true ) );
		}
	},
	10,
	2
);
add_action(
	'add_meta_boxes_zxes_request',
	function () {
		remove_meta_box( 'submitdiv', 'zxes_request', 'side' );
		add_meta_box(
			'zxes-request',
			__( 'Request', 'zeplanix-estate' ),
			function ( $post ) {
				$pid  = (int) get_post_meta( $post->ID, '_zxes_r_property', true );
				$stay = function_exists( 'zxes_request_kind' ) && 'stay' === zxes_request_kind( $post->ID ); // 1.0.0: stay request.
				echo '<table class="form-table"><tr><th>' . esc_html( $stay ? __( 'Accommodation', 'zeplanix-estate' ) : __( 'Property', 'zeplanix-estate' ) ) . '</th><td><a href="' . esc_url( get_edit_post_link( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a></td></tr>';
				if ( $stay ) {
					echo '<tr><th>' . esc_html__( 'Type', 'zeplanix-estate' ) . '</th><td>' . esc_html( zxes_request_kinds()['stay'] ) . '</td></tr>';
					foreach ( zxes_stay_request_rows( $post->ID ) as $l => $v ) {
						echo '<tr><th>' . esc_html( $l ) . '</th><td><bdi>' . esc_html( $v ) . '</bdi></td></tr>';
					}
				}
				$rows = $stay ? array( 'name' => __( 'Name', 'zeplanix-estate' ), 'email' => __( 'E-mail', 'zeplanix-estate' ), 'phone' => __( 'Phone', 'zeplanix-estate' ), 'message' => __( 'Question', 'zeplanix-estate' ) ) : array( 'unit' => __( 'Unit', 'zeplanix-estate' ), 'subject' => __( 'Subject', 'zeplanix-estate' ), 'name' => __( 'Name', 'zeplanix-estate' ), 'email' => __( 'E-mail', 'zeplanix-estate' ), 'phone' => __( 'Phone', 'zeplanix-estate' ), 'moment' => __( 'Preferred moment', 'zeplanix-estate' ), 'message' => __( 'Question', 'zeplanix-estate' ) );
				foreach ( $rows as $k => $l ) {
					echo '<tr><th>' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( (string) get_post_meta( $post->ID, '_zxes_r_' . $k, true ) ) ) . '</td></tr>';
				}
				wp_nonce_field( 'zxes_request_status_' . $post->ID, '_zxes_rs' );
				echo '<tr><th>' . esc_html__( 'Status', 'zeplanix-estate' ) . '</th><td><select name="zxes_status">';
				foreach ( zxes_request_statuses() as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( get_post_meta( $post->ID, '_zxes_r_status', true ), $k, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select> ';
				submit_button( __( 'Save', 'zeplanix-estate' ), 'primary', 'save', false );
				echo '<input type="hidden" name="post_status" value="private"></td></tr></table>';
			},
			'zxes_request',
			'normal',
			'high'
		);
	}
);
add_action(
	'save_post_zxes_request',
	function ( $id ) {
		/* 1.0.6: separate, simple checks: the field, the nonce, then the capability. */
		if ( ! isset( $_POST['_zxes_rs'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['_zxes_rs'] ) );
		if ( ! wp_verify_nonce( $nonce, 'zxes_request_status_' . $id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$s = isset( $_POST['zxes_status'] ) ? sanitize_key( wp_unslash( $_POST['zxes_status'] ) ) : '';
		if ( isset( zxes_request_statuses()[ $s ] ) ) {
			update_post_meta( $id, '_zxes_r_status', $s );
		}
	}
);
