<?php
/**
 * Setup wizard (0.9.0, design wizard/): welcome · your offer · office details · theme · demo content · ready.
 * Every step saves through zxes_save_settings(); running the wizard again changes nothing you did not touch.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

function zxes_wizard_steps() {
	return array(
		1 => __( 'Welcome', 'zeplanix-estate' ),
		2 => __( 'Your offer', 'zeplanix-estate' ),
		3 => __( 'Office details', 'zeplanix-estate' ),
		4 => __( 'Theme', 'zeplanix-estate' ),
		5 => __( 'Demo content', 'zeplanix-estate' ),
		6 => __( 'Ready', 'zeplanix-estate' ),
	);
}

/** Offer choice → profiles. */
function zxes_wizard_offers() {
	return array(
		'sale' => array( __( 'Sales and rentals', 'zeplanix-estate' ), __( 'Publish properties for sale and rent and receive viewing requests.', 'zeplanix-estate' ), array( 'sale', 'rent', 'newbuild' ), 'building' ),
		'stay' => array( __( 'Accommodation', 'zeplanix-estate' ), __( 'Manage hotels, B&Bs, holiday homes, parks and campsites.', 'zeplanix-estate' ), array( 'hotel', 'bnb', 'holiday', 'park', 'camping' ), 'bed' ),
		'both' => array( __( 'Both', 'zeplanix-estate' ), __( 'Manage properties and accommodation from the same Estate menu.', 'zeplanix-estate' ), array_keys( zxes_profiles() ), 'layers' ),
	);
}

function zxes_wizard_offer_now() {
	$on = array( zxes_module_on( 'estate' ), zxes_module_on( 'stay' ) );
	if ( ! zxes_setting( 'profiles' ) ) {
		return '';
	}
	return $on[0] && $on[1] ? 'both' : ( $on[0] ? 'sale' : 'stay' );
}

function zxes_wizard_page() {
	if ( ! current_user_can( 'zxes_manage_settings' ) ) {
		return;
	}
	$steps = zxes_wizard_steps();
	$step  = max( 1, min( 6, absint( (string) zxes_get_arg( 'step' ) ) ) );
	$err   = sanitize_key( (string) zxes_get_arg( 'err' ) );
	$s     = zxes_settings();
	$ic    = function ( $n ) {
		return wp_kses( zxes_icon( $n ), zxes_svg_kses() );
	};
	echo '<div class="wrap zxes zxes-w2"><hr class="wp-header-end"><div class="zxes-w2-box"><header class="zxes-w2-top"><img src="' . esc_url( ZXES_URL . 'assets/zeplanix-estate-pictogram-licht.svg' ) . '" alt="Zeplanix Estate"><span>' . esc_html__( 'Setup wizard', 'zeplanix-estate' ) . '</span></header><div class="zxes-w2-body"><nav class="zxes-w2-nav" aria-label="' . esc_attr__( 'Setup steps', 'zeplanix-estate' ) . '"><ol>';
	foreach ( $steps as $n => $l ) {
		echo wp_kses( '<li class="' . ( $n < $step ? 'is-done' : ( $n === $step ? 'is-on' : '' ) ) . '"' . ( $n === $step ? ' aria-current="step"' : '' ) . '><span>' . ( $n < $step ? $ic( 'check' ) : sprintf( '%02d', $n ) ) . '</span>' . ( $n < $step ? '<a href="' . esc_url( zxes_page_url( 'zxes-setup', array( 'step' => $n ) ) ) . '">' . esc_html( $l ) . '</a>' : esc_html( $l ) ) . '</li>', zxes_kses_admin() );
	}
	echo '</ol></nav><main class="zxes-w2-main">';
	/* translators: 1: step, 2: number of steps */
	echo '<small class="zxes-w2-prog">' . esc_html( sprintf( __( 'Step %1$d of %2$d', 'zeplanix-estate' ), $step, 6 ) ) . '</small>';
	if ( 6 === $step ) {
		zxes_wizard_ready( $s );
		echo '</main></div></div></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zxes_wizard"><input type="hidden" name="step" value="' . (int) $step . '">';
	wp_nonce_field( 'zxes_wizard' );
	if ( 1 === $step ) {
		echo '<h1>' . esc_html__( 'Welcome to Zeplanix Estate', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Set up your offer and design for your first property or accommodation.', 'zeplanix-estate' ) . '</p><p class="zxes-w2-time">' . esc_html__( 'Setup takes about 3 minutes.', 'zeplanix-estate' ) . '</p>';
	} elseif ( 2 === $step ) {
		echo '<h1>' . esc_html__( 'What do you offer?', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Choose which parts of Estate you want to use.', 'zeplanix-estate' ) . '</p><div class="zxes-w2-opts">';
		$cur = zxes_wizard_offer_now();
		foreach ( zxes_wizard_offers() as $k => $o ) {
			echo wp_kses( '<label class="zxes-w2-opt"><input type="radio" name="offer" value="' . esc_attr( $k ) . '"' . checked( $cur, $k, false ) . ' required><span class="zxes-w2-ic">' . $ic( $o[3] ) . '</span><span><b>' . esc_html( $o[0] ) . '</b><small>' . esc_html( $o[1] ) . '</small></span><i></i></label>', zxes_kses_admin() );
		}
		echo '</div>' . ( 'offer' === $err ? '<p class="zxes-err" role="alert">' . esc_html__( 'Choose your offer to continue.', 'zeplanix-estate' ) . '</p>' : '' );
	} elseif ( 3 === $step ) {
		echo '<h1>' . esc_html__( 'Enter your office details', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Use an email address your team checks. That’s where viewing requests arrive.', 'zeplanix-estate' ) . '</p>';
		echo '<div class="zxes-fields"><label><span>' . esc_html__( 'Office name', 'zeplanix-estate' ) . '</span><input type="text" name="zxes[company]" value="' . esc_attr( $s['company'] ) . '" maxlength="120" required></label><label><span>' . esc_html__( 'E-mail', 'zeplanix-estate' ) . '</span><input type="email" name="zxes[email]" value="' . esc_attr( $s['email'] ) . '" required></label><label><span>' . esc_html__( 'Phone', 'zeplanix-estate' ) . '</span><input type="tel" name="zxes[phone]" value="' . esc_attr( $s['phone'] ) . '" maxlength="40"></label></div>';
		zxes_field_region( $s );
		echo 'office' === $err ? '<p class="zxes-err" role="alert">' . esc_html__( 'Enter a name and a valid email address.', 'zeplanix-estate' ) . '</p>' : '';
	} elseif ( 4 === $step ) {
		$all = array_merge( (array) ( zxes_design_data( 'themes' )['themes'] ?? array() ), (array) ( zxes_design_data( 'themes' )['upsell'] ?? array() ) );
		$by  = array();
		foreach ( $all as $t ) {
			$by[ $t['id'] ] = $t;
		}
		echo '<h1>' . esc_html__( 'Choose a theme', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'See how photos, colours and cards work together. You can change your choice later under Design.', 'zeplanix-estate' ) . '</p><h2 class="zxes-sub">' . esc_html__( 'Free themes', 'zeplanix-estate' ) . '</h2><div class="zxes-w2-themes">';
		foreach ( zxes_free_themes() as $id ) {
			if ( isset( $by[ $id ] ) ) {
				echo '<label class="zxes-w2-th"><input type="radio" name="zxes[theme]" value="' . esc_attr( $id ) . '"' . checked( in_array( $s['theme'], zxes_free_themes(), true ) ? $s['theme'] : 'baksteenhof', $id, false ) . '><img src="' . esc_url( zxes_preview_url( $by[ $id ] ) ) . '" alt="" width="320" height="213"><b>' . esc_html( zxes_dname( $by[ $id ] ) ) . '</b><i></i></label>';
			}
		}
		echo '</div>';
		if ( ! zxes_is_pro() && isset( $by['haardkamer'] ) ) {
			$pv = zxes_preview_url( $by['haardkamer'] );
			echo '<div class="zxes-w2-pro"><img src="' . esc_url( $pv ) . '" alt="" width="112" height="75"><div><b>' . esc_html__( 'Pro preview', 'zeplanix-estate' ) . ' · ' . esc_html( zxes_dname( $by['haardkamer'] ) ) . '</b><small>' . esc_html__( 'Preview a Pro theme. Your free choice stays selected.', 'zeplanix-estate' ) . '</small></div><button type="button" class="zxes-btn is-line" data-zxes-pv>' . esc_html__( 'View preview', 'zeplanix-estate' ) . '</button></div><dialog class="zxes-w2-dlg" data-zxes-pvd><img src="' . esc_url( $pv ) . '" alt=""><button type="button" class="zxes-btn" data-zxes-pvx>' . esc_html__( 'Close preview', 'zeplanix-estate' ) . '</button></dialog>';
			zxes_inline_js( 'document.querySelectorAll("[data-zxes-pv]").forEach(function(b){var d=document.querySelector("[data-zxes-pvd]");b.addEventListener("click",function(){d.showModal();});d.querySelector("[data-zxes-pvx]").addEventListener("click",function(){d.close();});});' );
		}
	} elseif ( 5 === $step && zxes_get_arg( 'run' ) && get_option( 'zxes_demo_progress' ) ) {
		/* 1.0.5: the demo import continues in the next request (automatically; the button works without JavaScript). */
		$d     = zxes_demo_data();
		$total = count( (array) ( $d['properties'] ?? array() ) ) + count( (array) ( $d['accommodations'] ?? array() ) );
		echo '<h1>' . esc_html__( 'Import demo content', 'zeplanix-estate' ) . '</h1><p class="zxes-muted" role="status" aria-live="polite" data-zxes-demo-run>' . esc_html__( 'In progress', 'zeplanix-estate' ) . ' · ' . (int) get_option( 'zxes_demo_progress' ) . ' / ' . (int) $total . '</p><input type="hidden" name="demo" value="import">';
		zxes_inline_js( 'window.setTimeout(function(){var p=document.querySelector("[data-zxes-demo-run]"),f=p?p.closest("form"):null;if(f){f.submit();}},300);' );
		$running = true;
	} elseif ( 5 === $step ) {
		$done = (bool) get_option( 'zxes_demo_imported' );
		echo '<h1>' . esc_html__( 'How would you like to start?', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Explore the overview with sample content or start with your own data.', 'zeplanix-estate' ) . '</p><div class="zxes-w2-demo"><div class="zxes-w2-opts">';
		echo wp_kses( '<label class="zxes-w2-opt"><input type="radio" name="demo" value="import"' . checked( $done, true, false ) . '><span class="zxes-w2-ic">' . $ic( 'layers' ) . '</span><span><b>' . esc_html__( 'Import demo content', 'zeplanix-estate' ) . '</b><small>' . esc_html__( 'Add 12 sample properties and 4 sample accommodations, with photos and descriptions.', 'zeplanix-estate' ) . '</small></span><i></i></label>', zxes_kses_admin() );
		echo wp_kses( '<label class="zxes-w2-opt"><input type="radio" name="demo" value="empty"' . checked( $done, false, false ) . '><span class="zxes-w2-ic">' . $ic( 'plus' ) . '</span><span><b>' . esc_html__( 'Start empty', 'zeplanix-estate' ) . '</b><small>' . esc_html__( 'Add your first property or accommodation yourself.', 'zeplanix-estate' ) . '</small></span><i></i></label>', zxes_kses_admin() );
		echo '<p class="zxes-muted">' . esc_html__( 'Demo content is marked as sample content.', 'zeplanix-estate' ) . '</p></div><div class="zxes-w2-pics"><img src="' . esc_url( ZXES_URL . 'assets/demo/img/terrace-1.webp' ) . '" alt=""><img src="' . esc_url( ZXES_URL . 'assets/demo/img/atelier-1.webp' ) . '" alt=""></div></div>';
		echo 'demo' === $err ? '<p class="zxes-err" role="alert">' . esc_html__( 'The demo content could not be imported. Try again or start empty.', 'zeplanix-estate' ) . '</p>' : '';
	}
	echo '<div class="zxes-w2-foot">' . ( $step > 1 ? '<a class="zxes-btn is-text" href="' . esc_url( zxes_page_url( 'zxes-setup', array( 'step' => $step - 1 ) ) ) . '">← ' . esc_html__( 'Back', 'zeplanix-estate' ) . '</a>' : '<span></span>' );
	echo wp_kses( '<button class="zxes-btn is-acc" type="submit">' . esc_html( 1 === $step ? __( 'Start setup', 'zeplanix-estate' ) : ( 5 === $step ? ( empty( $running ) ? __( 'Finish setup', 'zeplanix-estate' ) : __( 'Continue', 'zeplanix-estate' ) ) : __( 'Continue', 'zeplanix-estate' ) ) ) . $ic( 'arrow' ) . '</button></div></form></main></div></div></div>', zxes_kses_admin() );
}

function zxes_wizard_ready( array $s ) {
	$off  = zxes_wizard_offer_now();
	$offs = zxes_wizard_offers();
	$th   = zxes_themes();
	$page = (int) get_option( 'zxes_overview_page' );
	echo '<h1>' . esc_html__( 'Zeplanix Estate is ready', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Add your first property, view the overview or refine your design.', 'zeplanix-estate' ) . '</p><div class="zxes-summary">';
	echo '<div><small>' . esc_html__( 'Offer', 'zeplanix-estate' ) . '</small><b>' . esc_html( isset( $offs[ $off ] ) ? ( 'both' === $off ? __( 'Sales, rentals and accommodation', 'zeplanix-estate' ) : $offs[ $off ][0] ) : '—' ) . '</b></div>';
	echo '<div><small>' . esc_html__( 'Theme', 'zeplanix-estate' ) . '</small><b>' . esc_html( isset( $th[ $s['theme'] ] ) ? zxes_dname( $th[ $s['theme'] ] ) : '—' ) . '</b></div>';
	echo '<div><small>' . esc_html__( 'Demo content', 'zeplanix-estate' ) . '</small><b>' . esc_html( get_option( 'zxes_demo_imported' ) ? __( 'Imported', 'zeplanix-estate' ) : __( 'Started empty', 'zeplanix-estate' ) ) . '</b></div></div><div class="zxes-w2-foot zxes-w2-end">';
	if ( zxes_module_on( 'estate' ) ) {
		echo '<a class="zxes-btn is-acc" href="' . esc_url( admin_url( 'post-new.php?post_type=zxes_property' ) ) . '">' . esc_html__( 'Add your first property', 'zeplanix-estate' ) . '</a>';
	} else {
		echo '<a class="zxes-btn is-acc" href="' . esc_url( admin_url( 'post-new.php?post_type=zxes_accommodation' ) ) . '">' . esc_html__( 'Add your first accommodation', 'zeplanix-estate' ) . '</a>';
	}
	echo ( $page ? '<a class="zxes-btn is-line" href="' . esc_url( get_permalink( $page ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View the overview', 'zeplanix-estate' ) . '</a>' : '' ) . '<a class="zxes-btn is-text" href="' . esc_url( zxes_page_url( 'zxes-design' ) ) . '">' . esc_html__( 'Open Design', 'zeplanix-estate' ) . '</a></div>';
}

/** Create the overview page once (wizard finish). */
function zxes_ensure_overview_page() {
	$page = (int) get_option( 'zxes_overview_page' );
	if ( $page && 'publish' === get_post_status( $page ) ) {
		return $page;
	}
	if ( ! current_user_can( 'publish_pages' ) ) {
		return 0;
	}
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Our offer', 'zeplanix-estate' ), 'post_content' => '<!-- wp:shortcode -->[zeplanix_estate]<!-- /wp:shortcode -->' ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'zxes_overview_page', (int) $id, false );
		return (int) $id;
	}
	return 0;
}

add_action(
	'admin_post_zxes_wizard',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_wizard' );
		$step = isset( $_POST['step'] ) ? max( 1, min( 5, absint( $_POST['step'] ) ) ) : 1;
		$go   = function ( $n, $err = '', $run = 0 ) {
			wp_safe_redirect( zxes_page_url( 'zxes-setup', array_filter( array( 'step' => $n, 'err' => $err, 'run' => $run ) ) ) );
			exit;
		};
		$in = zxes_posted( 'zxes_wizard' );
		if ( 2 === $step ) {
			$o = isset( $_POST['offer'] ) ? sanitize_key( wp_unslash( $_POST['offer'] ) ) : '';
			if ( ! isset( zxes_wizard_offers()[ $o ] ) ) {
				$go( 2, 'offer' );
			}
			zxes_save_settings( array( 'profiles' => zxes_wizard_offers()[ $o ][2] ) );
		} elseif ( 3 === $step ) {
			if ( empty( $in['company'] ) || empty( $in['email'] ) || ! is_email( $in['email'] ) ) {
				$go( 3, 'office' );
			}
			zxes_save_settings( array_intersect_key( $in, array_flip( array( 'company', 'email', 'phone', 'country', 'currency', 'units' ) ) ) );
		} elseif ( 4 === $step ) {
			if ( isset( $in['theme'] ) && in_array( $in['theme'], zxes_free_themes(), true ) ) {
				zxes_save_settings( array( 'theme' => $in['theme'] ) );
			}
		} elseif ( 5 === $step ) {
			$demo = isset( $_POST['demo'] ) && 'import' === sanitize_key( wp_unslash( $_POST['demo'] ) );
			if ( $demo && current_user_can( 'publish_zxes_properties' ) ) {
				/* 1.0.5: in steps within the time budget of one request; the next request continues. */
				$n = zxes_demo_import( microtime( true ) + zxes_time_budget() );
				if ( empty( $n['done'] ) ) {
					$go( 5, '', 1 );
				}
				if ( ! $n['properties'] ) {
					$go( 5, 'demo' );
				}
			}
			zxes_ensure_overview_page();
			zxes_save_settings( array( 'wizard_done' => 1 ) );
			$go( 6 );
		}
		$go( $step + 1 );
	}
);
