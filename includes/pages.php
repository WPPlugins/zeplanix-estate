<?php
/**
 * Start, Settings and the setup wizard.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

function zxes_count( $type, $status = 'publish' ) {
	$c = wp_count_posts( $type );
	return isset( $c->$status ) ? (int) $c->$status : 0;
}

/* ---------------------------------------------------------------- Start */

function zxes_start_page() {
	$estate = zxes_module_on( 'estate' );
	$stay   = zxes_module_on( 'stay' );
	echo '<div class="wrap zxes zxes-start"><hr class="wp-header-end">';
	zxes_brand_header();

	if ( ! zxes_setting( 'wizard_done' ) && current_user_can( 'zxes_manage_settings' ) ) {
		echo '<div class="zxes-callout"><p>' . esc_html__( 'Set up your offer and design for your first property or accommodation.', 'zeplanix-estate' ) . '</p><a class="zxes-btn is-acc" href="' . esc_url( zxes_page_url( 'zxes-setup' ) ) . '">' . esc_html__( 'Start the setup wizard', 'zeplanix-estate' ) . '</a></div>';
	}

	echo '<header class="zxes-hero"><div><span class="zxes-kicker">' . esc_html( (string) zxes_setting( 'company' ) ) . '</span><h1>' . esc_html__( 'What would you like to do today?', 'zeplanix-estate' ) . '</h1><p>' . esc_html__( 'Your properties, accommodations and bookings in one place.', 'zeplanix-estate' ) . '</p></div><div class="zxes-hero-act">';
	if ( $estate && current_user_can( 'create_zxes_properties' ) ) {
		echo '<a class="zxes-btn is-acc" href="' . esc_url( admin_url( 'post-new.php?post_type=zxes_property' ) ) . '">' . esc_html__( 'Add property', 'zeplanix-estate' ) . wp_kses( zxes_icon( 'plus' ), zxes_svg_kses() ) . '</a>';
	}
	if ( $stay && current_user_can( 'create_zxes_accommodations' ) ) {
		echo '<a class="zxes-btn ' . ( $estate ? 'is-ghost' : 'is-acc' ) . '" href="' . esc_url( admin_url( 'post-new.php?post_type=zxes_accommodation' ) ) . '">' . esc_html__( 'Add accommodation', 'zeplanix-estate' ) . wp_kses( zxes_icon( 'plus' ), zxes_svg_kses() ) . '</a>';
	}
	echo '</div></header>';

	/* Figures */
	echo '<div class="zxes-stats">';
	if ( $estate ) {
		echo '<div><b>' . (int) zxes_count( 'zxes_property' ) . '</b><span>' . esc_html__( 'Properties online', 'zeplanix-estate' ) . '</span></div>';
		echo '<div><b>' . (int) zxes_count( 'zxes_property', 'draft' ) . '</b><span>' . esc_html__( 'Property drafts', 'zeplanix-estate' ) . '</span></div>';
	}
	if ( $stay ) {
		echo '<div><b>' . (int) zxes_count( 'zxes_accommodation' ) . '</b><span>' . esc_html__( 'Accommodations online', 'zeplanix-estate' ) . '</span></div>';
		echo '<div><b>' . (int) ( zxes_count( 'zxes_unit_type' ) + zxes_count( 'zxes_unit_type', 'draft' ) ) . '</b><span>' . esc_html__( 'Room and unit types', 'zeplanix-estate' ) . '</span></div>';
	}
	echo '</div>';

	echo '<div class="zxes-dashboard">';

	/* Checklist */
	if ( current_user_can( 'zxes_manage_settings' ) ) {
		$steps = array(
			array( (bool) zxes_setting( 'wizard_done' ), __( 'Choose what you offer', 'zeplanix-estate' ), zxes_page_url( 'zxes-setup' ) ),
			array( '' !== (string) zxes_setting( 'phone' ), __( 'Add your contact details', 'zeplanix-estate' ), zxes_page_url( 'zxes-settings' ) ),
		);
		if ( $estate ) {
			$steps[] = array( zxes_count( 'zxes_property' ) > 0, __( 'Publish your first property', 'zeplanix-estate' ), admin_url( 'post-new.php?post_type=zxes_property' ) );
		}
		if ( $stay ) {
			$steps[] = array( zxes_count( 'zxes_accommodation' ) > 0, __( 'Publish your first accommodation', 'zeplanix-estate' ), admin_url( 'post-new.php?post_type=zxes_accommodation' ) );
			$steps[] = array( ( zxes_count( 'zxes_unit_type' ) + zxes_count( 'zxes_unit_type', 'draft' ) ) > 0, __( 'Add a room or unit type', 'zeplanix-estate' ), admin_url( 'post-new.php?post_type=zxes_unit_type' ) );
		}
		$done = count( array_filter( wp_list_pluck( $steps, 0 ) ) );
		echo '<section class="zxes-card zxes-check"><div class="zxes-card-head"><h2>' . esc_html__( 'Getting started', 'zeplanix-estate' ) . '</h2><span class="zxes-pill">' . esc_html( sprintf( /* translators: 1: done, 2: total */ __( '%1$d of %2$d done', 'zeplanix-estate' ), $done, count( $steps ) ) ) . '</span></div>';
		echo '<div class="zxes-progress"><i style="width:' . (int) round( 100 * $done / max( 1, count( $steps ) ) ) . '%"></i></div><ol>';
		foreach ( $steps as $st ) {
			echo '<li class="' . ( $st[0] ? 'is-done' : '' ) . '"><span class="zxes-dot">' . ( $st[0] ? wp_kses( zxes_icon( 'check' ), zxes_svg_kses() ) : '' ) . '</span>' . ( $st[0] ? '<span>' . esc_html( $st[1] ) . '</span>' : '<a href="' . esc_url( $st[2] ) . '">' . esc_html( $st[1] ) . wp_kses( zxes_icon( 'arrow' ), zxes_svg_kses() ) . '</a>' ) . '</li>';
		}
		echo '</ol></section>';
	}

	/* Quick links */
	echo '<section class="zxes-card zxes-shortcuts"><h2 class="zxes-section-title">' . esc_html__( 'Go to', 'zeplanix-estate' ) . '</h2><div class="zxes-grid">';
	if ( $estate ) {
		zxes_card( 'building', __( 'Properties', 'zeplanix-estate' ), __( 'Homes, apartments and land for sale or rent.', 'zeplanix-estate' ), admin_url( 'edit.php?post_type=zxes_property' ), __( 'Open properties', 'zeplanix-estate' ) );
	}
	if ( $stay ) {
		zxes_card( 'bed', __( 'Accommodations', 'zeplanix-estate' ), __( 'Hotels, B&Bs, holiday homes, parks and campsites.', 'zeplanix-estate' ), admin_url( 'edit.php?post_type=zxes_accommodation' ), __( 'Open accommodations', 'zeplanix-estate' ) );
		zxes_card( 'layers', __( 'Room and unit types', 'zeplanix-estate' ), __( 'What guests book: rooms, chalets, pitches or the whole home.', 'zeplanix-estate' ), admin_url( 'edit.php?post_type=zxes_unit_type' ), __( 'Open types', 'zeplanix-estate' ) );
	}
	if ( current_user_can( 'zxes_manage_settings' ) ) {
		zxes_card( 'gear', __( 'Settings', 'zeplanix-estate' ), __( 'Country, currency, units, contact details and colour.', 'zeplanix-estate' ), zxes_page_url( 'zxes-settings' ), __( 'Open settings', 'zeplanix-estate' ) );
	}
	echo '</div></section></div></div>'; // 1.0.1: the old "follow in the next versions" note is gone (bookings and requests exist since 0.9 / 1.0).
}

function zxes_card( $icon, $title, $text, $url, $cta ) {
	echo '<a class="zxes-card zxes-link" href="' . esc_url( $url ) . '"><span class="zxes-card-ic">' . wp_kses( zxes_icon( $icon ), zxes_svg_kses() ) . '</span><b>' . esc_html( $title ) . '</b><p>' . esc_html( $text ) . '</p><span class="zxes-more">' . esc_html( $cta ) . wp_kses( zxes_icon( 'arrow' ), zxes_svg_kses() ) . '</span></a>';
}

/* ---------------------------------------------------------------- shared form parts */

function zxes_field_profiles( array $chosen ) {
	$groups = array(
		'estate' => __( 'Sale and rental', 'zeplanix-estate' ),
		'stay'   => __( 'Overnight stays', 'zeplanix-estate' ),
	);
	foreach ( $groups as $g => $title ) {
		echo '<h3 class="zxes-sub">' . esc_html( $title ) . '</h3><div class="zxes-choices">';
		foreach ( zxes_profiles() as $k => $p ) {
			if ( $p[0] !== $g ) {
				continue;
			}
			echo '<label class="zxes-choice"><input type="checkbox" name="zxes[profiles][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $chosen, true ), true, false ) . '><span><b>' . esc_html( $p[1] ) . '</b><small>' . esc_html( $p[2] ) . '</small></span><i class="zxes-tick">' . wp_kses( zxes_icon( 'check' ), zxes_svg_kses() ) . '</i></label>';
		}
		echo '</div>';
	}
}

function zxes_field_region( array $s ) {
	echo '<div class="zxes-fields"><label><span>' . esc_html__( 'Country of your business', 'zeplanix-estate' ) . '</span><select name="zxes[country]" data-zxes-country>';
	foreach ( zxes_countries() as $code => $c ) {
		echo '<option value="' . esc_attr( $code ) . '" data-cur="' . esc_attr( $c[1] ) . '"' . selected( $s['country'], $code, false ) . '>' . esc_html( $c[0] ) . '</option>';
	}
	echo '</select><small>' . esc_html__( 'Decides which legal fields we show, for example the energy label.', 'zeplanix-estate' ) . '</small></label>';
	echo '<label><span>' . esc_html__( 'Currency', 'zeplanix-estate' ) . '</span><select name="zxes[currency]" data-zxes-currency>';
	foreach ( zxes_currencies() as $cur ) {
		echo '<option value="' . esc_attr( $cur ) . '"' . selected( $s['currency'], $cur, false ) . '>' . esc_html( $cur ) . '</option>';
	}
	echo '</select><small>' . esc_html__( 'Default for new properties and accommodations. You can change it per accommodation.', 'zeplanix-estate' ) . '</small></label>';
	echo '<label><span>' . esc_html__( 'Units', 'zeplanix-estate' ) . '</span><select name="zxes[units]" data-zxes-units><option value="metric"' . selected( $s['units'], 'metric', false ) . '>' . esc_html__( 'Metric (m², km)', 'zeplanix-estate' ) . '</option><option value="imperial"' . selected( $s['units'], 'imperial', false ) . '>' . esc_html__( 'Imperial (ft², mi)', 'zeplanix-estate' ) . '</option></select></label></div>';
	zxes_inline_js( 'document.querySelectorAll("[data-zxes-country]").forEach(function(c){c.addEventListener("change",function(){var o=c.options[c.selectedIndex],f=c.form.querySelector("[data-zxes-currency]"),u=c.form.querySelector("[data-zxes-units]");if(f&&o.dataset.cur){f.value=o.dataset.cur;}if(u){u.value=(c.value==="GB"||c.value==="US")?"imperial":"metric";}});});' );
}

function zxes_field_company( array $s ) {
	echo '<div class="zxes-fields"><label><span>' . esc_html__( 'Business name', 'zeplanix-estate' ) . '</span><input type="text" name="zxes[company]" value="' . esc_attr( $s['company'] ) . '" maxlength="120"></label>';
	echo '<label><span>' . esc_html__( 'E-mail for requests and bookings', 'zeplanix-estate' ) . '</span><input type="email" name="zxes[email]" value="' . esc_attr( $s['email'] ) . '"></label>';
	echo '<label><span>' . esc_html__( 'Phone', 'zeplanix-estate' ) . '</span><input type="tel" name="zxes[phone]" value="' . esc_attr( $s['phone'] ) . '" maxlength="40"></label>';
	echo '<label><span>' . esc_html__( 'Brand colour', 'zeplanix-estate' ) . '</span><input type="color" name="zxes[accent]" value="' . esc_attr( $s['accent'] ) . '"><small>' . esc_html__( 'Buttons and highlights in the admin and on your website.', 'zeplanix-estate' ) . '</small></label></div>';
}

/** Read and save the posted zxes[] form. */
function zxes_posted( $action = '', $field = '_wpnonce' ) {
	/* 1.0.2: verifies the nonce itself (empty array when it fails) and sanitizes every value; fields are validated again on save. */
	$checks = '' !== $action ? array( array( $action, $field ) ) : array( array( 'zxes_save_settings', '_wpnonce' ), array( 'zxes_save_design', '_wpnonce' ), array( 'zxes_wizard', '_wpnonce' ), array( 'zxes_my_look', '_zxes_l' ) );
	$ok     = false;
	foreach ( $checks as $c ) {
		if ( ! isset( $_POST[ $c[1] ] ) ) {
			continue;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ $c[1] ] ) );
		if ( wp_verify_nonce( $nonce, $c[0] ) ) {
			$ok = true;
			break;
		}
	}
	if ( ! $ok ) {
		return array();
	}
	if ( ! isset( $_POST['zxes'] ) || ! is_array( $_POST['zxes'] ) ) {
		return array();
	}
	return map_deep( wp_unslash( $_POST['zxes'] ), 'sanitize_textarea_field' );
}

/* ---------------------------------------------------------------- Settings */

function zxes_settings_page() {
	if ( ! current_user_can( 'zxes_manage_settings' ) ) {
		return;
	}
	$s = zxes_settings();
	echo '<div class="wrap zxes"><hr class="wp-header-end">';
	zxes_brand_header();
	echo '<header class="zxes-head"><span class="zxes-kicker">' . esc_html__( 'System', 'zeplanix-estate' ) . '</span><h1>' . esc_html__( 'Settings', 'zeplanix-estate' ) . '</h1></header>';
	if ( '' !== (string) zxes_get_arg( 'saved' ) ) {
		echo '<div class="zxes-ok">' . esc_html__( 'Saved.', 'zeplanix-estate' ) . '</div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zxes_save_settings">';
	wp_nonce_field( 'zxes_save_settings' );
	echo '<section class="zxes-card"><h2>' . esc_html__( 'What you offer', 'zeplanix-estate' ) . '</h2><p class="zxes-muted">' . esc_html__( 'Turning an offer off only hides it in the menu. Your properties and accommodations stay.', 'zeplanix-estate' ) . '</p>';
	echo '<input type="hidden" name="zxes[profiles][]" value="">';
	zxes_field_profiles( (array) $s['profiles'] );
	echo '</section><section class="zxes-card"><h2>' . esc_html__( 'Country, currency and units', 'zeplanix-estate' ) . '</h2>';
	zxes_field_region( $s );
	echo '</section><section class="zxes-card"><h2>' . esc_html__( 'Business details', 'zeplanix-estate' ) . '</h2>';
	zxes_field_company( $s );
	echo '</section>';
	do_action( 'zxes_settings_sections', $s );
	echo '<p><button class="zxes-btn is-acc" type="submit">' . esc_html__( 'Save', 'zeplanix-estate' ) . '</button></p></form>';
	zxes_photo_settings_section( $s ); // Own form with live preview (forms cannot be nested).
	echo '</div>';
}

add_action(
	'admin_post_zxes_save_settings',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_save_settings' );
		$posted = zxes_posted( 'zxes_save_settings' );
		zxes_save_settings( $posted );
		wp_safe_redirect( zxes_page_url( 'zxes-settings', array( 'saved' => 1 ) ) . ( isset( $posted['photos'] ) ? '#zxes-photos' : '' ) );
		exit;
	}
);

/* ---------------------------------------------------------------- Design */

function zxes_design_page() {
	if ( ! current_user_can( 'zxes_manage_settings' ) ) {
		return;
	}
	$s    = zxes_settings();
	$pro  = zxes_can_edit_pro();
	$lock = zxes_is_pro() && ! $pro;
	$page = (int) get_option( 'zxes_overview_page' );
	$live = $page && 'publish' === get_post_status( $page );
	echo '<div class="wrap zxes zxes-designer"><hr class="wp-header-end">';
	zxes_brand_header();
	echo '<header class="zxes-head"><span class="zxes-kicker">' . esc_html__( 'Website', 'zeplanix-estate' ) . '</span><h1>' . esc_html__( 'Design', 'zeplanix-estate' ) . '</h1><p class="zxes-muted">' . esc_html__( 'Choose how your offer looks on your website. Colours, fonts, layout and cards change together.', 'zeplanix-estate' ) . '</p></header>';
	if ( '' !== (string) zxes_get_arg( 'saved' ) ) {
		echo '<div class="zxes-ok">' . esc_html__( 'Saved.', 'zeplanix-estate' ) . '</div>';
	}
	if ( ! $live ) {
		echo '<section class="zxes-card"><h2>' . esc_html__( 'Overview page', 'zeplanix-estate' ) . '</h2><p class="zxes-muted">' . esc_html__( 'Place [zeplanix_estate] on any page, or let us create a page for you.', 'zeplanix-estate' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zxes_make_page">';
		wp_nonce_field( 'zxes_make_page' );
		echo '<button class="zxes-btn is-acc" type="submit">' . esc_html__( 'Create overview page', 'zeplanix-estate' ) . '</button></form></section>';
	}
	if ( $lock ) {
		echo '<div class="zxes-callout zxes-locked"><p>' . esc_html( zxes_license_text( 'lockedSetting' ) ) . '</p>' . wp_kses( apply_filters( 'zxes_renew_button', '' ), zxes_kses_admin() ) . '</div>';
	}
	$themes = array();
	foreach ( zxes_themes() as $id => $t ) {
		$themes[ $id ] = array( 'tokens' => $t['tokens'], 'layout' => $t['layout'] );
	}
	$data = array(
		'base'   => $live ? get_permalink( $page ) : '',
		'nonce'  => wp_create_nonce( 'zxes_preview' ),
		'themes' => $themes,
		'looks'  => array(),
		'pro'    => $pro,
	);
	$data = apply_filters( 'zxes_designer_data', $data );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="zxes-dz" data-zxes-designer><input type="hidden" name="action" value="zxes_save_design">';
	wp_nonce_field( 'zxes_save_design' );
	wp_nonce_field( 'zxes_my_look', '_zxes_l' );
	echo '<div hidden id="zxes-dz-data">' . esc_html( (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ) . '</div>';
	echo '<div class="zxes-dz-ctl">';
	/* themes */
	echo '<details class="zxes-dz-sec" open><summary><h2>' . esc_html__( 'Width', 'zeplanix-estate' ) . '</h2></summary><div class="zxes-dz-w"><div class="zxes-dz-in"><select name="zxes[width]" data-width><option value="full"' . selected( zxes_setting( 'width' ), 'full', false ) . '>' . esc_html__( 'Full screen width', 'zeplanix-estate' ) . '</option><option value="theme"' . selected( zxes_setting( 'width' ), 'theme', false ) . '>' . esc_html__( 'Width of my WordPress theme', 'zeplanix-estate' ) . '</option></select></div></div></details>';
	echo '<details class="zxes-dz-sec" open><summary><h2>' . esc_html__( 'Theme', 'zeplanix-estate' ) . ' <small>' . count( zxes_themes_choosable() ) . '</small></h2></summary><div class="zxes-themes">';
	foreach ( zxes_themes_choosable() as $id => $t ) {
		echo '<label class="zxes-theme"><input type="radio" name="zxes[theme]" value="' . esc_attr( $id ) . '"' . checked( $s['theme'], $id, false ) . '><span><img src="' . esc_url( zxes_preview_url( $t ) ) . '" alt="" loading="lazy" width="240" height="160"><b>' . esc_html( zxes_dname( $t ) ) . '</b></span></label>';
	}
	echo '</div>' . ( $pro || $lock ? '' : '<p class="zxes-upsell"><b>Zeplanix Estate Pro</b> ' . esc_html__( 'adds 39 more themes, 25 card styles and full control over colours, fonts, shape and layout.', 'zeplanix-estate' ) . '</p>' ) . '</details>';
	do_action( 'zxes_design_controls', $s );
	echo '</div><div class="zxes-dz-pv"><div class="zxes-dz-bar"><div role="group" aria-label="' . esc_attr__( 'Preview size', 'zeplanix-estate' ) . '"><button type="button" data-dev="desk" aria-pressed="true">' . esc_html__( 'Computer', 'zeplanix-estate' ) . '</button><button type="button" data-dev="phone" aria-pressed="false">' . esc_html__( 'Phone', 'zeplanix-estate' ) . '</button></div><span class="zxes-dz-live"><b></b>' . esc_html__( 'Live preview', 'zeplanix-estate' ) . '</span>' . ( $live ? '<a href="' . esc_url( get_permalink( $page ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $page ) ) . ' ↗</a>' : '' ) . '</div>';
	echo $live ? '<div class="zxes-dz-frame"><iframe title="' . esc_attr__( 'Live preview', 'zeplanix-estate' ) . '" data-pv loading="lazy"></iframe></div>' : '<p class="zxes-dz-none">' . esc_html__( 'Create the overview page to see a live preview.', 'zeplanix-estate' ) . '</p>';
	echo '</div><div class="zxes-dz-save"><span data-dirty hidden>' . esc_html__( 'Not saved yet', 'zeplanix-estate' ) . '</span><button class="zxes-btn is-acc" type="submit">' . esc_html__( 'Save', 'zeplanix-estate' ) . '</button></div></form></div>';
}

add_action(
	'admin_post_zxes_save_design',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_save_design' );
		zxes_save_settings( zxes_posted( 'zxes_save_design' ) );
		wp_safe_redirect( zxes_page_url( 'zxes-design', array( 'saved' => 1 ) ) );
		exit;
	}
);

add_action(
	'admin_post_zxes_make_page',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_make_page' );
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Our offer', 'zeplanix-estate' ),
				'post_content' => '<!-- wp:shortcode -->[zeplanix_estate]<!-- /wp:shortcode -->',
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			update_option( 'zxes_overview_page', (int) $id, false );
		}
		wp_safe_redirect( zxes_page_url( 'zxes-design', array( 'saved' => 1 ) ) );
		exit;
	}
);
