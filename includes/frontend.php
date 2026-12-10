<?php
/**
 * Website: [zeplanix_estate] (overview with search, filters, sorting, pagination) and the property page.
 * Server-rendered (works without JavaScript); the active theme and card style come from design.php.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		add_shortcode(
			'zeplanix_estate',
			function ( $atts ) {
				return zxes_front_out( zxes_shortcode( $atts ) ); // 1.0.5: wp_kses() as the last step.
			}
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'zxes-fonts', ZXES_URL . 'assets/front/fonts.css', array(), ZXES_VERSION );
		wp_register_style( 'zxes-front', ZXES_URL . 'assets/front/estate.css', array( 'zxes-fonts' ), ZXES_VERSION );
		wp_register_style( 'zxes-wp', ZXES_URL . 'assets/front/estate-wp.css', array( 'zxes-front' ), ZXES_VERSION );
		wp_register_style( 'zxes-photos', ZXES_URL . 'assets/front/photos.css', array( 'zxes-wp' ), ZXES_VERSION );
		wp_register_script( 'zxes-front', ZXES_URL . 'assets/front/estate-wp.js', array(), ZXES_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_register_script( 'zxes-photos', ZXES_URL . 'assets/front/photos.js', array(), ZXES_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		if ( is_singular( zxes_single_types() ) ) {
			zxes_front_assets();
		}
	}
);

function zxes_front_assets() {
	wp_enqueue_style( 'zxes-photos' );
	wp_enqueue_style( 'zxes-direction' ); // 1.0.5: registered in languages.php (priority 21).
	wp_enqueue_script( 'zxes-front' );
	wp_enqueue_script( 'zxes-photos' );
}

/** Text for a price incl. basis (per month for rent). */
function zxes_price_html( $id ) {
	$m = zxes_prop_money( $id );
	if ( ! $m ) {
		return '<b>' . esc_html__( 'Price on request', 'zeplanix-estate' ) . '</b>';
	}
	return '<b>' . esc_html( $m->format() ) . '</b>' . ( 'rent' === zxes_prop( $id, 'mode' ) ? ' <span>' . esc_html__( 'per month', 'zeplanix-estate' ) . '</span>' : '' );
}

/** Price per m² for a sale with a known living area (rounded to whole units), or ''. */
function zxes_ppm_html( $id ) {
	$m    = zxes_prop_money( $id );
	$area = (int) zxes_prop( $id, 'living' );
	if ( ! $m || $area < 1 || 'rent' === zxes_prop( $id, 'mode' ) ) {
		return '';
	}
	$unit = (int) pow( 10, \Zeplanix\Core\Money::exponent( $m->currency() ) );
	$per  = new \Zeplanix\Core\Money( (int) ( round( $m->minor() / $area / $unit ) * $unit ), $m->currency() );
	return '<small class="es-ppm">' . esc_html( $per->format() ) . '/m²</small>';
}

function zxes_badges_html( $id ) {
	$h = '';
	foreach ( zxes_badges( $id ) as $k => $l ) {
		$h .= '<span class="es-badge es-b-' . esc_attr( $k ) . '">' . esc_html( $l ) . '</span>';
	}
	return $h;
}

function zxes_icon_svg( $n ) {
	$p = array(
		'bed'   => '<path d="M3 18V7M3 14h18v4M21 14v-2.5A2.5 2.5 0 0 0 18.5 9H11v5"/>',
		'area'  => '<path d="M4 4h16v16H4zM4 9h5V4"/>',
		'bolt'  => '<path d="M13 3 5 14h6l-1 7 8-11h-6l1-7Z"/>',
		'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'cmp'   => '<path d="M7 4v16M17 4v16M3 8h8M13 16h8"/>',
		'grid'  => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
		'list'  => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
		'bath'  => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3ZM6 12V6a2 2 0 0 1 4 0"/>',
		'map'   => '<path d="M9 4 3 6.5v13.5l6-2.5 6 2.5 6-2.5V4l-6 2.5L9 4ZM9 4v13.5M15 6.5V20"/>',
		'bell'  => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15L6 16ZM10 20a2 2 0 0 0 4 0"/>',
	);
	if ( 'arrow' === $n && function_exists( 'zxes_dir_icon' ) ) {
		return zxes_dir_icon( 'arrow-forward', 'es-i' );
	}
	return '<svg class="es-i" viewBox="0 0 24 24" aria-hidden="true">' . $p[ $n ] . '</svg>';
}

function zxes_img( $aid, $size = 'large' ) {
	return $aid ? wp_get_attachment_image( $aid, $size, false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
}

/** One card (same markup as the zeplanix.com showroom, so all card styles apply). */
function zxes_card_html( $id ) {
	$mode  = zxes_prop( $id, 'mode' );
	$lab   = 'rent' === $mode ? __( 'For rent', 'zeplanix-estate' ) : __( 'For sale', 'zeplanix-estate' );
	$g     = zxes_photo_ids( zxes_prop_gallery( $id ), max( 3, (int) zxes_photo_options()['card_count'] ) );
	$town  = trim( zxes_prop( $id, 'town' ) . ( '' !== zxes_prop( $id, 'country' ) ? ' · ' . zxes_prop( $id, 'country' ) : '' ), ' ·' );
	$mono  = esc_html( strtoupper( substr( (string) zxes_setting( 'company' ), 0, 2 ) ) );
	$facts = '';
	if ( '' !== zxes_prop( $id, 'bedrooms' ) ) {
		$n      = (int) zxes_prop( $id, 'bedrooms' );
		/* translators: %s: number of bedrooms */
		$facts .= '<span>' . zxes_icon_svg( 'bed' ) . esc_html( sprintf( _n( '%s bedroom', '%s bedrooms', $n, 'zeplanix-estate' ), number_format_i18n( $n ) ) ) . '</span>';
	}
	if ( '' !== zxes_prop( $id, 'living' ) ) {
		$facts .= '<span>' . zxes_icon_svg( 'area' ) . esc_html( number_format_i18n( (int) zxes_prop( $id, 'living' ) ) . ' m²' ) . '</span>';
	}
	if ( '' !== zxes_prop( $id, 'energy' ) ) {
		$facts .= '<span>' . zxes_icon_svg( 'bolt' ) . zxes_energy_html( $id, true ) . '</span>';
	}
	$price = zxes_price_html( $id );
	$title = get_the_title( $id );
	$tools = '<div class="es-po">' . $price . '</div><div class="es-badges"><span class="es-badge is-acc">' . esc_html( $lab ) . '</span>' . zxes_badges_html( $id ) . '</div><div class="es-tools"><button type="button" data-fav="' . (int) $id . '" aria-pressed="false" aria-label="' . esc_attr__( 'Save as favourite', 'zeplanix-estate' ) . '">' . zxes_icon_svg( 'heart' ) . '</button><button type="button" data-cmp="' . (int) $id . '" aria-pressed="false" aria-label="' . esc_attr__( 'Compare', 'zeplanix-estate' ) . '">' . zxes_icon_svg( 'cmp' ) . '</button></div>';
	$h     = '<article class="es-card">' . zxes_card_photo_html( $g, $tools );
	$h    .= '<div class="es-pair"><span>' . zxes_img( isset( $g[1] ) ? $g[1] : 0, 'medium' ) . '</span><span>' . zxes_img( isset( $g[2] ) ? $g[2] : 0, 'medium' ) . '</span></div>';
	$h    .= '<div class="es-cb"><span class="es-ctx h">' . esc_html( $lab ) . '</span><div class="es-price es-pricetop">' . $price . '</div>' . ( $town ? '<small>' . esc_html( $town ) . '</small>' : '' );
	$h    .= '<div class="es-head"><span class="es-mono l">' . $mono . '</span><h4>' . esc_html( $title ) . '</h4><span class="es-mono r">' . $mono . '</span></div>' . ( $facts ? '<div class="es-facts">' . $facts . '</div>' : '' );
	$h    .= '<div class="es-price">' . $price . zxes_ppm_html( $id ) . '</div><span class="es-ctx f">' . esc_html( $lab ) . '</span><span class="es-act e">' . esc_html__( 'View', 'zeplanix-estate' ) . zxes_icon_svg( 'arrow' ) . '</span><span class="es-act s">' . esc_html__( 'Plan a visit', 'zeplanix-estate' ) . '</span></div>';
	return $h . '<a class="es-open" href="' . esc_url( get_permalink( $id ) ) . '" aria-label="' . esc_attr( $title ) . '"></a></article>';
}

/** Read and clean the overview filters from the URL. */
/** Yes/no features that can be filtered. */
function zxes_feature_keys() {
	return array( 'garden', 'terrace', 'parking', 'solar', 'newbuild', 'investment' );
}

function zxes_filters() {
	$g    = 'zxes_qv_text';
	$feat = zxes_qv( 'zx_feat' );
	$f = array(
		'mode' => in_array( $g( 'zx_mode' ), array( 'sale', 'rent' ), true ) ? $g( 'zx_mode' ) : '',
		'q'    => mb_substr( $g( 'zx_q' ), 0, 80 ),
		'kind' => isset( zxes_property_choices( 'kind' )[ $g( 'zx_kind' ) ] ) ? $g( 'zx_kind' ) : '',
		'min'   => absint( $g( 'zx_min' ) ),
		'max'   => absint( $g( 'zx_max' ) ),
		'beds'  => min( 9, absint( $g( 'zx_beds' ) ) ),
		'baths' => min( 9, absint( $g( 'zx_baths' ) ) ),
		'area'  => min( 5000, absint( $g( 'zx_area' ) ) ),
		'epc'   => in_array( $g( 'zx_epc' ), array( 'A', 'B', 'C', 'D', 'E', 'F' ), true ) ? $g( 'zx_epc' ) : '',
		'build' => isset( zxes_property_choices( 'building' )[ $g( 'zx_build' ) ] ) ? $g( 'zx_build' ) : '',
		'feat'  => implode( ',', array_intersect( is_array( $feat ) ? array_map( 'sanitize_key', array_filter( $feat, 'is_string' ) ) : explode( ',', $g( 'zx_feat' ) ), zxes_feature_keys() ) ),
		'fav'   => implode( ',', array_slice( array_filter( array_map( 'absint', explode( ',', $g( 'zx_fav' ) ) ) ), 0, 60 ) ),
		'sort' => in_array( $g( 'zx_sort' ), array( 'new', 'lo', 'hi', 'area' ), true ) ? $g( 'zx_sort' ) : 'new',
		'view' => 'map' === $g( 'zx_view' ) ? 'map' : '',
		'bbox' => function_exists( 'zxes_map_bbox' ) && zxes_map_bbox() ? implode( ',', zxes_map_bbox() ) : '',
		'pg'   => max( 1, absint( $g( 'zx_pg' ) ) ),
	);
	$f['town'] = sanitize_title( $g( 'zx_town' ) );
	$seo       = function_exists( 'zxes_seo_state' ) ? zxes_seo_state() : null;
	if ( $seo ) {
		$f['mode'] = '' !== $g( 'zx_mode' ) ? $f['mode'] : $seo['mode'];
		$f['kind'] = '' !== $g( 'zx_kind' ) ? $f['kind'] : $seo['kind'];
		$f['town'] = '' !== $f['town'] ? $f['town'] : $seo['town'];
	}
	return (array) apply_filters( 'zxes_filters', $f );
}

function zxes_shortcode( $atts ) {
	$a = shortcode_atts( array( 'mode' => '', 'per_page' => 12 ), $atts, 'zeplanix_estate' );
	zxes_front_assets();
	$f    = zxes_filters();
	$cmp  = array_slice( array_filter( array_map( 'absint', explode( ',', zxes_qv_text( 'zx_cmp' ) ) ) ), 0, 3 );
	if ( $cmp ) {
		return zxes_compare_html( $cmp );
	}
	$mode = in_array( $a['mode'], array( 'sale', 'rent' ), true ) ? $a['mode'] : ( $f['mode'] ? $f['mode'] : 'sale' );
	$args = zxes_query_args( $f, $mode, (int) $a['per_page'] );
	$q    = new WP_Query( $args );
	$base = remove_query_arg( array( 'zx_pg' ) );
	$h    = '<div class="es zxes-front' . ( 'theme' === zxes_setting( 'width' ) ? ' alignwide' : ' zxes-full' ) . '"' . zxes_design_attrs() . '>';
	$h .= '<div class="es-top"><b>' . esc_html( (string) zxes_setting( 'company' ) ) . '</b>';
	if ( ! $a['mode'] ) {
		$h .= '<nav class="es-tabs" aria-label="' . esc_attr__( 'Offer', 'zeplanix-estate' ) . '">';
		foreach ( zxes_property_choices( 'mode' ) as $mk => $ml ) {
			$h .= '<a class="es-tab" href="' . esc_url( zxes_seo_state() ? zxes_seo_url( $mk, $f['town'], $f['kind'] ) : add_query_arg( 'zx_mode', $mk, remove_query_arg( array( 'zx_pg', 'zx_max', 'zx_min' ) ) ) ) . '"' . ( $mk === $mode ? ' aria-current="page"' : '' ) . '>' . esc_html( $ml ) . '</a>';
		}
		$h .= '</nav>';
	}
	$h .= '</div>';
	/* introduction with two photos from the offer */
	$pics = array();
	foreach ( $q->posts as $p ) {
		$g = zxes_prop_gallery( $p->ID );
		if ( $g ) {
			$pics[] = $g[0];
		}
		if ( count( $pics ) > 1 ) {
			break;
		}
	}
	$side = zxes_filter_form( $f, $mode );
	$h   .= '<div class="es-hero"><div class="es-ht"><small>' . esc_html( ( 'rent' === $mode ? __( 'For rent', 'zeplanix-estate' ) : __( 'For sale', 'zeplanix-estate' ) ) . ( $f['town'] ? ' · ' . zxes_town_name( $f['town'] ) : '' ) ) . '</small><h2>' . esc_html( zxes_seo_state() ? zxes_seo_heading( array( 'mode' => $mode, 'town' => $f['town'], 'kind' => $f['kind'] ) ) : ( 'rent' === $mode ? __( 'Rent a home that fits', 'zeplanix-estate' ) : __( 'Find a home that fits', 'zeplanix-estate' ) ) ) . '<em class="es-hc">' . esc_html( sprintf( /* translators: %s: number of results */ _n( '%s result', '%s results', (int) $q->found_posts, 'zeplanix-estate' ), number_format_i18n( (int) $q->found_posts ) ) ) . '</em></h2>';
	$h   .= '<form class="es-search" method="get" role="search">' . zxes_keep_fields( array( 'zx_q', 'zx_pg' ) ) . '<input type="search" name="zx_q" value="' . esc_attr( $f['q'] ) . '" placeholder="' . esc_attr__( 'Town, street or keyword', 'zeplanix-estate' ) . '" aria-label="' . esc_attr__( 'Search', 'zeplanix-estate' ) . '"><button class="es-btn" type="submit">' . esc_html__( 'Search', 'zeplanix-estate' ) . '</button></form>';
	$h   .= ( 'inset' === zxes_active_theme()['layout']['filterDock'] ? $side : '' ) . '</div><div class="es-hi a">' . zxes_img( isset( $pics[0] ) ? $pics[0] : 0 ) . '</div><div class="es-hi b">' . zxes_img( isset( $pics[1] ) ? $pics[1] : 0 ) . '</div></div>';
	$h   .= '<div class="es-body">' . ( 'inset' === zxes_active_theme()['layout']['filterDock'] ? '' : $side ) . '<div><div class="es-bar"><b>' . esc_html( sprintf( /* translators: %s: number of results */ _n( '%s result', '%s results', (int) $q->found_posts, 'zeplanix-estate' ), number_format_i18n( (int) $q->found_posts ) ) ) . '</b>';
	$h   .= $f['fav'] ? '<a class="es-favs" href="' . esc_url( remove_query_arg( array( 'zx_fav', 'zx_pg' ) ) ) . '">' . esc_html__( 'Show all properties', 'zeplanix-estate' ) . '</a>' : '<a class="es-favs" href="' . esc_url( remove_query_arg( 'zx_pg' ) ) . '" data-favs hidden>' . zxes_icon_svg( 'heart' ) . esc_html__( 'Favourites', 'zeplanix-estate' ) . ' <b>0</b></a>';
	$map  = 'map' === $f['view'];
	$back = remove_query_arg( array( 'zx_view', 'zx_bbox', 'zx_pg' ) );
	$h   .= '<span class="es-view" role="group" aria-label="' . esc_attr__( 'View', 'zeplanix-estate' ) . '">';
	foreach ( array( 'grid' => __( 'Grid', 'zeplanix-estate' ), 'list' => __( 'List', 'zeplanix-estate' ) ) as $vk => $vl ) {
		$h .= $map ? '<a href="' . esc_url( $back ) . '" data-view="' . $vk . '" aria-pressed="false" aria-label="' . esc_attr( $vl ) . '">' . zxes_icon_svg( $vk ) . '</a>' : '<button type="button" data-view="' . $vk . '" aria-pressed="' . ( 'grid' === $vk ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $vl ) . '">' . zxes_icon_svg( $vk ) . '</button>';
	}
	$h .= '<a href="' . esc_url( add_query_arg( 'zx_view', 'map', remove_query_arg( 'zx_pg' ) ) ) . '" data-view-map aria-pressed="' . ( $map ? 'true' : 'false' ) . '" aria-label="' . esc_attr__( 'Map', 'zeplanix-estate' ) . '">' . zxes_icon_svg( 'map' ) . '</a></span>';
	$h .= $f['bbox'] ? '<a class="es-favs es-bboxoff" href="' . esc_url( remove_query_arg( array( 'zx_bbox', 'zx_pg' ) ) ) . '">' . esc_html__( 'In this map area', 'zeplanix-estate' ) . ' ×</a>' : '';
	$h   .= '<form method="get">' . zxes_keep_fields( array( 'zx_sort', 'zx_pg' ) ) . '<select name="zx_sort" data-autosubmit aria-label="' . esc_attr__( 'Sort', 'zeplanix-estate' ) . '">';
	foreach ( array( 'new' => __( 'Newest', 'zeplanix-estate' ), 'lo' => __( 'Price low to high', 'zeplanix-estate' ), 'hi' => __( 'Price high to low', 'zeplanix-estate' ), 'area' => __( 'Largest living area', 'zeplanix-estate' ) ) as $sk => $sl ) {
		$h .= '<option value="' . esc_attr( $sk ) . '"' . selected( $f['sort'], $sk, false ) . '>' . esc_html( $sl ) . '</option>';
	}
	/* 1.0.7: no <noscript> (WordPress 7.2 wp_kses() drops everything after it); estate.css hides the button when scripts run. */
	$h .= '</select><button class="es-btn es-nojs" type="submit">' . esc_html__( 'Sort', 'zeplanix-estate' ) . '</button></form>' . ( function_exists( 'zxes_alert_button' ) ? zxes_alert_button( $f, $mode ) : '' ) . '</div>' . ( $map ? '<div class="es-mapwrap"><div class="es-grid" data-view="list">' : '<div class="es-grid">' );
	$h .= $q->have_posts() ? implode( '', array_map( 'zxes_card_html', wp_list_pluck( $q->posts, 'ID' ) ) ) : '<div class="es-empty">' . esc_html__( 'Nothing matches these filters.', 'zeplanix-estate' ) . '</div>';
	$h .= '</div>';
	if ( $map ) {
		/* All matching properties on the map (max. 300), not only this page. */
		$all = get_posts( array_merge( $args, array( 'posts_per_page' => 300, 'paged' => 1, 'fields' => 'ids', 'no_found_rows' => true ) ) );
		$pts = array_filter( array_map( 'zxes_map_point', $all ) );
		$h  .= $pts ? zxes_map_html( $pts ) : '<div class="es-map es-map-empty"><p>' . esc_html__( 'None of these properties has a location yet.', 'zeplanix-estate' ) . '</p></div>';
		$h  .= '</div>';
	}
	if ( $q->max_num_pages > 1 ) {
		$last = (int) min( 50, $q->max_num_pages );
		$h   .= '<nav class="es-pages" aria-label="' . esc_attr__( 'Pages', 'zeplanix-estate' ) . '">';
		$h   .= $f['pg'] > 1 ? '<a class="es-pv" href="' . esc_url( add_query_arg( 'zx_pg', $f['pg'] - 1, $base ) ) . '" rel="prev" aria-label="' . esc_attr__( 'Previous page', 'zeplanix-estate' ) . '">' . zxes_dir_icon( 'chevron-previous' ) . '</a>' : '';
		for ( $i = 1; $i <= $last; $i++ ) {
			if ( $i > 2 && $i < $last - 1 && abs( $i - $f['pg'] ) > 1 ) {
				$h .= ( 3 === $i || $last - 2 === $i ) ? '<em>…</em>' : '';
				continue;
			}
			$h .= $i === $f['pg'] ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . esc_url( add_query_arg( 'zx_pg', $i, $base ) ) . '">' . $i . '</a>';
		}
		$h .= $f['pg'] < $last ? '<a class="es-pv" href="' . esc_url( add_query_arg( 'zx_pg', $f['pg'] + 1, $base ) ) . '" rel="next" aria-label="' . esc_attr__( 'Next page', 'zeplanix-estate' ) . '">' . zxes_dir_icon( 'chevron-next' ) . '</a>' : '';
		/* translators: 1: current page, 2: number of pages */
		$h .= '<small>' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'zeplanix-estate' ), $f['pg'], $last ) ) . '</small></nav>';
	}
	$h .= function_exists( 'zxes_projects_section' ) ? zxes_projects_section( $mode, $f ) : '';
	$h .= '<section class="es-seen" data-seen hidden><h3>' . esc_html__( 'Recently viewed', 'zeplanix-estate' ) . '</h3><div class="es-grid es-mini" data-seen-grid></div></section>';
	$h .= zxes_seo_towns( $mode, $f['kind'] );
	return $h . '</div></div><div class="es-tray" data-tray hidden><span data-tray-n></span><a class="es-btn" data-cmp-go href="' . esc_url( remove_query_arg( array( 'zx_pg', 'zx_cmp' ) ) ) . '">' . esc_html__( 'Compare', 'zeplanix-estate' ) . '</a><button type="button" class="es-tray-x" data-cmp-clear aria-label="' . esc_attr__( 'Clear comparison', 'zeplanix-estate' ) . '">×</button></div></div>';
}

/**
 * WP_Query arguments for the overview filters (also used by search alerts and blocks).
 *
 * @param array  $f        Filters (zxes_filters()).
 * @param string $mode     sale|rent.
 * @param int    $per_page Results per page.
 */
function zxes_query_args( array $f, $mode, $per_page = 12 ) {
	$meta = array( array( 'key' => '_zxes_mode', 'value' => $mode ) );
	if ( $f['kind'] ) {
		$meta[] = array( 'key' => '_zxes_kind', 'value' => $f['kind'] );
	}
	if ( $f['town'] ) {
		$meta[] = array( 'key' => '_zxes_town_slug', 'value' => $f['town'] );
	}
	if ( $f['beds'] ) {
		$meta[] = array( 'key' => '_zxes_bedrooms', 'value' => $f['beds'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $f['max'] ) {
		$meta[] = array( 'key' => '_zxes_price', 'value' => $f['max'] * 100, 'compare' => '<=', 'type' => 'NUMERIC' );
	}
	if ( $f['min'] ) {
		$meta[] = array( 'key' => '_zxes_price', 'value' => $f['min'] * 100, 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $f['baths'] ) {
		$meta[] = array( 'key' => '_zxes_bathrooms', 'value' => $f['baths'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $f['area'] ) {
		$meta[] = array( 'key' => '_zxes_living', 'value' => $f['area'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( $f['epc'] ) {
		$all    = array_keys( zxes_property_choices( 'energy' ) );
		$meta[] = array( 'key' => '_zxes_energy', 'value' => array_slice( $all, 0, array_search( $f['epc'], $all, true ) + 1 ), 'compare' => 'IN' );
	}
	if ( $f['build'] ) {
		$meta[] = array( 'key' => '_zxes_building', 'value' => $f['build'] );
	}
	foreach ( array_filter( explode( ',', $f['feat'] ) ) as $ft ) {
		$meta[] = array( 'key' => '_zxes_' . $ft, 'value' => 'yes' );
	}
	if ( $f['bbox'] ) {
		$meta = array_merge( $meta, zxes_map_bbox_meta( array_map( 'floatval', explode( ',', $f['bbox'] ) ) ) );
	}
	$args = array(
		'post_type'      => 'zxes_property',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 48, (int) $per_page ) ),
		'paged'          => $f['pg'],
		's'              => $f['q'],
		'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- visitor filters of the property overview (type, price, bedrooms); paged, at most 48 per page.
		'no_found_rows'  => false,
	);
	if ( $f['fav'] ) {
		$args['post__in'] = array_map( 'intval', explode( ',', $f['fav'] ) );
	}
	if ( in_array( $f['sort'], array( 'lo', 'hi', 'area' ), true ) ) {
		$args['meta_key'] = 'area' === $f['sort'] ? '_zxes_living' : '_zxes_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- sorting the property overview by price or living area.
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'lo' === $f['sort'] ? 'ASC' : 'DESC';
	}
	return (array) apply_filters( 'zxes_query_args', $args, $f, $mode );
}

/** Hidden inputs that keep the other filters when one form is submitted. */
function zxes_keep_fields( array $skip ) {
	$h = '';
	foreach ( zxes_filters() as $k => $v ) {
		$name = 'zx_' . $k;
		if ( in_array( $name, $skip, true ) || '' === (string) $v || 0 === $v || ( 'sort' === $k && 'new' === $v ) || 'pg' === $k ) {
			continue;
		}
		$h .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">';
	}
	return $h;
}

function zxes_filter_form( $f, $mode ) {
	$steps = 'rent' === $mode ? array( 500, 750, 1000, 1250, 1500, 2000, 3000 ) : array( 150000, 250000, 350000, 500000, 750000, 1000000, 1500000 );
	$cur   = (string) zxes_setting( 'currency' );
	$all   = esc_html__( 'All', 'zeplanix-estate' );
	$sel   = function ( $name, $label, $opts, $cur_v, $first ) {
		$o = '<label class="es-fl"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $first ) . '</option>';
		foreach ( $opts as $v => $l ) {
			$o .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $cur_v, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $o . '</select></label>';
	};
	$money = array();
	foreach ( $steps as $m ) {
		$money[ $m ] = ( new \Zeplanix\Core\Money( $m * 100, $cur ) )->format();
	}
	$plus = function ( $list, $suffix = '+' ) {
		$o = array();
		foreach ( $list as $v ) {
			$o[ $v ] = number_format_i18n( $v ) . $suffix;
		}
		return $o;
	};
	$h  = '<aside class="es-side" aria-label="' . esc_attr__( 'Filters', 'zeplanix-estate' ) . '"><form method="get">' . zxes_keep_fields( array( 'zx_kind', 'zx_min', 'zx_max', 'zx_beds', 'zx_baths', 'zx_area', 'zx_epc', 'zx_build', 'zx_feat', 'zx_pg' ) );
	$h .= '<div class="es-fg">' . $sel( 'zx_kind', __( 'Type', 'zeplanix-estate' ), zxes_property_choices( 'kind' ), $f['kind'], $all ) . '</div>';
	$h .= '<div class="es-fg es-fg2">' . $sel( 'zx_min', __( 'Price from', 'zeplanix-estate' ), $money, $f['min'], __( 'No minimum', 'zeplanix-estate' ) ) . $sel( 'zx_max', __( 'Price to', 'zeplanix-estate' ), $money, $f['max'], __( 'No maximum', 'zeplanix-estate' ) ) . '</div>';
	$h .= '<div class="es-fg es-fg2">' . $sel( 'zx_beds', __( 'Bedrooms', 'zeplanix-estate' ), $plus( array( 1, 2, 3, 4, 5 ) ), $f['beds'], $all ) . $sel( 'zx_baths', __( 'Bathrooms', 'zeplanix-estate' ), $plus( array( 1, 2, 3 ) ), $f['baths'], $all ) . '</div>';
	$h .= '<div class="es-fg es-fg2">' . $sel( 'zx_area', __( 'Living area', 'zeplanix-estate' ), $plus( array( 50, 100, 150, 200, 300 ), ' m²+' ), $f['area'], $all ) . $sel( 'zx_epc', __( 'Energy label', 'zeplanix-estate' ), array_combine( array( 'A', 'B', 'C', 'D', 'E', 'F' ), array_map( function ( $l ) { /* translators: %s: energy label letter */ return sprintf( __( '%s or better', 'zeplanix-estate' ), $l ); }, array( 'A', 'B', 'C', 'D', 'E', 'F' ) ) ), $f['epc'], $all ) . '</div>';
	if ( 'land' !== $f['kind'] ) {
		$h .= '<div class="es-fg">' . $sel( 'zx_build', __( 'Building type', 'zeplanix-estate' ), zxes_property_choices( 'building' ), $f['build'], $all ) . '</div>';
	}
	$labels = zxes_property_fields();
	$on     = array_filter( explode( ',', $f['feat'] ) );
	$h     .= '<fieldset class="es-fg es-feat"><legend>' . esc_html__( 'Features', 'zeplanix-estate' ) . '</legend>';
	foreach ( zxes_feature_keys() as $ft ) {
		$h .= '<label class="es-chk"><input type="checkbox" name="zx_feat[]" value="' . esc_attr( $ft ) . '"' . checked( in_array( $ft, $on, true ), true, false ) . '><span>' . esc_html( $labels[ $ft ][1] ) . '</span></label>';
	}
	$h .= '</fieldset>';
	return $h . '<div class="es-fg es-fact"><button class="es-btn" type="submit">' . esc_html__( 'Show results', 'zeplanix-estate' ) . '</button> <a class="es-reset" href="' . esc_url( add_query_arg( 'zx_mode', $mode, strtok( (string) ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ), '?' ) ) ) . '">' . esc_html__( 'Clear filters', 'zeplanix-estate' ) . '</a></div></form></aside>';
}

/** Side-by-side comparison of up to 3 properties. */
function zxes_compare_html( array $ids ) {
	$ids    = array_values(
		array_filter(
			$ids,
			function ( $id ) {
				return zxes_is_public_post( $id, array( 'zxes_property' ) );
			}
		)
	);
	$fields = zxes_property_fields();
	$rows   = array( 'price' => __( 'Price', 'zeplanix-estate' ), 'town' => $fields['town'][1], 'kind' => $fields['kind'][1], 'bedrooms' => $fields['bedrooms'][1], 'bathrooms' => $fields['bathrooms'][1], 'living' => $fields['living'][1], 'plot' => $fields['plot'][1], 'year' => $fields['year'][1], 'energy' => $fields['energy'][1], 'building' => $fields['building'][1], 'features' => __( 'Features', 'zeplanix-estate' ) );
	$h      = '<div class="es zxes-front zxes-cmp' . ( 'theme' === zxes_setting( 'width' ) ? ' alignwide' : ' zxes-full' ) . '"' . zxes_design_attrs() . '><div class="es-body es-cmpbody"><div><div class="es-bar"><b>' . esc_html__( 'Compare', 'zeplanix-estate' ) . '</b><a class="es-favs" href="' . esc_url( remove_query_arg( 'zx_cmp' ) ) . '">' . esc_html__( 'Show all properties', 'zeplanix-estate' ) . '</a></div>';
	if ( ! $ids ) {
		return $h . '<div class="es-empty">' . esc_html__( 'Nothing matches these filters.', 'zeplanix-estate' ) . '</div></div></div></div>';
	}
	$h .= '<div class="es-cmpwrap"><table class="es-cmptbl"><thead><tr><td></td>';
	foreach ( $ids as $id ) {
		$g  = zxes_prop_gallery( $id );
		$h .= '<th scope="col"><a href="' . esc_url( get_permalink( $id ) ) . '"><span class="es-ph">' . zxes_img( $g ? $g[0] : 0, 'medium_large' ) . '</span><b>' . esc_html( get_the_title( $id ) ) . '</b></a></th>';
	}
	$h .= '</tr></thead><tbody>';
	foreach ( $rows as $k => $label ) {
		$h .= '<tr><th scope="row">' . esc_html( $label ) . '</th>';
		foreach ( $ids as $id ) {
			$v = zxes_prop( $id, $k );
			if ( 'price' === $k ) {
				$v = trim( wp_strip_all_tags( zxes_price_html( $id ) ) );
			} elseif ( 'features' === $k ) {
				$on = array();
				foreach ( zxes_feature_keys() as $ft ) {
					if ( 'yes' === zxes_prop( $id, $ft ) ) {
						$on[] = $fields[ $ft ][1];
					}
				}
				$v = implode( ', ', $on );
			} elseif ( '' !== $v && in_array( $k, array( 'kind', 'building' ), true ) ) {
				$v = zxes_property_choices( $k )[ $v ];
			} elseif ( '' !== $v && in_array( $k, array( 'living', 'plot' ), true ) ) {
				$v = number_format_i18n( (int) $v ) . ' m²';
			}
			$h .= '<td>' . ( 'energy' === $k && '' !== $v ? zxes_energy_html( $id, true ) : esc_html( '' !== $v ? $v : '–' ) ) . '</td>';
		}
		$h .= '</tr>';
	}
	return $h . '</tbody></table></div></div></div></div>';
}

/* ---------- property page ---------- */

/** Features (tags) and the mandatory information table. Legal block: always for Belgium (empty = "–"), elsewhere only when filled. */
function zxes_property_sections( $id, $part = 'all' ) {
	$fields = zxes_property_fields();
	$tags   = '';
	foreach ( zxes_feature_keys() as $k ) {
		if ( 'yes' === zxes_prop( $id, $k ) ) {
			$tags .= '<span>' . esc_html( $fields[ $k ][1] ) . '</span>';
		}
	}
	if ( '' !== zxes_prop( $id, 'building' ) ) {
		$tags = '<span>' . esc_html( zxes_property_choices( 'building' )[ zxes_prop( $id, 'building' ) ] ) . '</span>' . $tags;
	}
	$av = zxes_prop( $id, 'available' );
	if ( '' !== $av ) {
		/* translators: %s: date */
		$tags .= '<span>' . esc_html( sprintf( __( 'Available from %s', 'zeplanix-estate' ), date_i18n( get_option( 'date_format' ), strtotime( $av ) ) ) ) . '</span>';
	}
	if ( 'tags' === $part ) {
		return $tags ? '<div class="es-tags">' . $tags . '</div>' : '';
	}
	$h    = $tags && 'all' === $part ? '<div class="es-sec"><h4>' . esc_html__( 'Features', 'zeplanix-estate' ) . '</h4><div class="es-tags">' . $tags . '</div></div>' : '';
	$rows = '';
	$any  = false;
	foreach ( $fields as $k => $f ) {
		if ( ! isset( $f[2] ) || 'legal' !== $f[2] ) {
			continue;
		}
		$v = zxes_prop( $id, $k );
		if ( '' !== $v ) {
			$any = true;
			if ( 'yesno' === $f[0] ) {
				$v = zxes_property_choices( 'yesno' )[ $v ];
			} elseif ( 'choice' === $f[0] ) {
				$v = zxes_property_choices( $k )[ $v ];
			} elseif ( 'cadastral' === $k ) {
				$v = ( new \Zeplanix\Core\Money( (int) $v * 100, (string) zxes_setting( 'currency' ) ) )->format();
			}
		}
		$rows .= '<tr><th scope="row">' . esc_html( $f[1] ) . '</th><td>' . esc_html( '' !== $v ? $v : '–' ) . '</td></tr>';
	}
	if ( $any || 'BE' === zxes_prop( $id, 'country' ) ) {
		$h .= 'legal' === $part ? '<section id="zx-legal" class="es-lsec"><h2>' . esc_html__( 'Mandatory information', 'zeplanix-estate' ) . '</h2><table class="es-tbl">' . $rows . '</table></section>' : '<div class="es-sec"><h4>' . esc_html__( 'Mandatory information', 'zeplanix-estate' ) . '</h4><table class="es-tbl">' . $rows . '</table></div>';
	}
	return $h;
}
/*
 * 1.0.6: the filters that hide the theme's own title, date, author and featured image are only added on a single
 * Estate page, so they never touch titles or content elsewhere on the site.
 */
add_action(
	'wp',
	function () {
		if ( ! is_singular( zxes_single_types() ) ) {
			return;
		}
		add_filter(
			'post_thumbnail_html',
			function ( $html, $post_id ) {
				// The property page shows its own gallery; avoid the theme's duplicate featured image.
				if ( is_singular( zxes_single_types() ) && (int) get_queried_object_id() === (int) $post_id ) {
					return '';
				}
				return wp_kses( (string) $html, zxes_kses_front() ); // 1.0.6: the unchanged value is escaped too.
			},
			10,
			2
		);

		add_filter(
			'the_content',
			function ( $content ) {
				if ( ! is_singular( 'zxes_property' ) || ! in_the_loop() || ! is_main_query() ) {
					return $content;
				}
				/* 1.0.5: our markup through wp_kses(); the description itself was already filtered by WordPress for its author. */
				$token = '%%zxes-content-' . wp_generate_password( 12, false ) . '%%';
				return zxes_front_out( zxes_single_html( get_the_ID(), $token ), array( $token => $content ) );
			},
			20
		);

		/* The property page brings its own heading, price and gallery: hide the theme's title, date and author for this post. */
		add_filter(
			'the_title',
			function ( $title, $id = 0 ) {
				if ( is_singular( zxes_single_types() ) && in_the_loop() && is_main_query() && (int) $id === (int) get_queried_object_id() && ! doing_filter( 'the_content' ) ) {
					return '';
				}
				return wp_kses( (string) $title, zxes_kses_front() ); // 1.0.6: the unchanged title is escaped too (menu icons may stay).
			},
			10,
			2
		);
		foreach ( array( 'core/post-title', 'core/post-date', 'core/post-author', 'core/post-author-name' ) as $zxes_block ) {
			add_filter(
				'render_block_' . $zxes_block,
				function ( $html, $block, $instance = null ) {
					$pid = is_object( $instance ) && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_queried_object_id();
					if ( is_singular( zxes_single_types() ) && get_queried_object_id() === $pid ) {
						return '';
					}
					return wp_kses( (string) $html, zxes_kses_front() ); // 1.0.6: the unchanged block is escaped too.
				},
				10,
				3
			);
		}
	}
);

/** Similar properties: same offer, preferably the same type or town. */
function zxes_similar_ids( $id, $n = 3 ) {
	$base = array( 'post_type' => 'zxes_property', 'post_status' => 'publish', 'post__not_in' => array( $id ), 'posts_per_page' => $n, 'fields' => 'ids', 'no_found_rows' => true ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- similar properties: at most 3 results, the current property is excluded.
	$mode = array( 'key' => '_zxes_mode', 'value' => zxes_prop( $id, 'mode' ) );
	$ids  = get_posts( $base + array( 'meta_query' => array( $mode, array( 'relation' => 'OR', array( 'key' => '_zxes_kind', 'value' => zxes_prop( $id, 'kind' ) ), array( 'key' => '_zxes_town_slug', 'value' => (string) get_post_meta( $id, '_zxes_town_slug', true ) ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- similar properties: same offer and type or town, at most 3 results.
	if ( count( $ids ) < $n ) {
		$ids = array_unique( array_merge( $ids, get_posts( array_merge( $base, array( 'post__not_in' => array_merge( array( $id ), $ids ), 'posts_per_page' => $n - count( $ids ), 'meta_query' => array( $mode ) ) ) ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in, WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- similar properties: fills up to 3 results, the current property is excluded.
	}
	return $ids;
}

/** Photo gallery with full-screen viewer and video button (property and project pages). */
function zxes_gallery_html( array $g, $video = '' ) {
	return zxes_property_photo_gallery( zxes_photo_ids( $g ), zxes_photo_options(), (string) $video );
}

/** Post types with their own full page (title, date and author of the theme are hidden). */
function zxes_single_types() {
	return (array) apply_filters( 'zxes_single_types', array( 'zxes_property' ) );
}

/** Full property page: gallery, section menu, description, features, mandatory information, contact, similar. */
function zxes_single_html( $id, $content ) {
	$post  = get_post( $id );
	$g     = zxes_prop_gallery( $id );
	$mode  = zxes_prop( $id, 'mode' );
	$town  = trim( zxes_prop( $id, 'postcode' ) . ' ' . zxes_prop( $id, 'town' ) );
	$kind  = zxes_prop( $id, 'kind' );
	$wide  = 'theme' === zxes_setting( 'width' ) ? ' alignwide' : ' zxes-full';
	$over  = (int) get_option( 'zxes_overview_page' );
	$video = zxes_prop( $id, 'video' );
	$h     = '<div class="es zxes-front zxes-single zxes-lux' . $wide . '" data-id="' . (int) $id . '"' . zxes_design_attrs() . '><div class="es-lux">';
	/* header */
	$h .= '<header class="es-lhead"><div>' . ( $over ? '<a class="es-back" href="' . esc_url( get_permalink( $over ) ) . '">' . zxes_dir_icon( 'arrow-back' ) . ' ' . esc_html__( 'Back to the offer', 'zeplanix-estate' ) . '</a>' : '' ) . '<h1>' . esc_html( $post->post_title ) . '</h1><p>' . esc_html( trim( $town . ( $kind ? ' · ' . zxes_property_choices( 'kind' )[ $kind ] : '' ) . ' · ' . ( 'rent' === $mode ? __( 'For rent', 'zeplanix-estate' ) : __( 'For sale', 'zeplanix-estate' ) ), ' ·' ) ) . '</p><div class="es-badges">' . zxes_badges_html( $id ) . '</div></div>';
	$ref = zxes_prop( $id, 'reference' );
	$h  .= '<div class="es-lprice"><div class="es-price">' . zxes_price_html( $id ) . '</div>' . zxes_ppm_html( $id ) . ( '' !== $ref ? '<small>' . esc_html__( 'Reference', 'zeplanix-estate' ) . ' ' . esc_html( $ref ) . '</small>' : '' ) . '</div></header>';
	$h .= zxes_gallery_html( $g, $video );
	/* section menu */
	$mapsec = function_exists( 'zxes_map_section' ) ? zxes_map_section( $id ) : '';
	$secs   = array( 'zx-desc' => __( 'Description', 'zeplanix-estate' ), 'zx-feat' => __( 'Features', 'zeplanix-estate' ), 'zx-legal' => __( 'Mandatory information', 'zeplanix-estate' ) );
	if ( $mapsec ) {
		$secs['zx-map'] = __( 'Location', 'zeplanix-estate' );
	}
	$secs['zx-req'] = __( 'Contact', 'zeplanix-estate' );
	$h   .= '<nav class="es-lnav" aria-label="' . esc_attr__( 'On this page', 'zeplanix-estate' ) . '">';
	foreach ( $secs as $k => $l ) {
		$h .= '<a href="#' . esc_attr( $k ) . '">' . esc_html( $l ) . '</a>';
	}
	$h .= '</nav><div class="es-lcols"><div class="es-lmain">';
	/* description + highlights */
	$hl = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, '_zxes_highlights', true ) ) ) );
	$h .= '<section id="zx-desc" class="es-lsec"><h2>' . esc_html__( 'Description', 'zeplanix-estate' ) . '</h2><div class="es-ldesc" data-more>' . $content . '</div><button type="button" class="es-more" data-more-btn hidden>' . esc_html__( 'Read more', 'zeplanix-estate' ) . '</button>';
	if ( $hl ) {
		$h .= '<h3>' . esc_html__( 'Highlights', 'zeplanix-estate' ) . '</h3><ul class="es-hl">';
		foreach ( array_slice( $hl, 0, 8 ) as $line ) {
			$h .= '<li>' . esc_html( $line ) . '</li>';
		}
		$h .= '</ul>';
	}
	$h .= '</section>';
	/* key facts */
	$rows = '';
	foreach ( array( 'bedrooms' => __( 'Bedrooms', 'zeplanix-estate' ), 'bathrooms' => __( 'Bathrooms', 'zeplanix-estate' ), 'living' => __( 'Living area', 'zeplanix-estate' ), 'plot' => __( 'Plot area', 'zeplanix-estate' ), 'year' => __( 'Year built', 'zeplanix-estate' ) ) as $k => $l ) {
		$v     = zxes_prop( $id, $k );
		$rows .= '<tr><th scope="row">' . esc_html( $l ) . '</th><td>' . esc_html( '' === $v ? '–' : ( in_array( $k, array( 'living', 'plot' ), true ) ? number_format_i18n( (int) $v ) . ' m²' : ( 'year' === $k ? $v : number_format_i18n( (int) $v ) ) ) ) . '</td></tr>';
	}
	if ( '' !== zxes_prop( $id, 'energy' ) ) {
		$rows .= '<tr><th scope="row">' . esc_html__( 'Energy', 'zeplanix-estate' ) . '</th><td>' . zxes_energy_html( $id ) . '</td></tr>';
	}
	$h .= '<section id="zx-feat" class="es-lsec"><h2>' . esc_html__( 'Features', 'zeplanix-estate' ) . '</h2><table class="es-tbl">' . $rows . '</table>' . zxes_property_sections( $id, 'tags' ) . '</section>' . zxes_property_sections( $id, 'legal' ) . $mapsec;
	$h .= '</div><aside class="es-lside" id="zx-req">' . zxes_request_form( $id ) . zxes_agent_card( $id ) . '<div class="es-lprint"><button type="button" class="es-pill" data-print>' . esc_html__( 'Print version', 'zeplanix-estate' ) . '</button><button type="button" class="es-pill" data-print>' . esc_html__( 'Download brochure', 'zeplanix-estate' ) . '</button></div></aside></div>';
	/* similar */
	$sim = zxes_similar_ids( $id );
	if ( $sim ) {
		$h .= '<section class="es-lsim"><h2>' . esc_html__( 'Similar properties', 'zeplanix-estate' ) . '</h2><div class="es-grid">' . implode( '', array_map( 'zxes_card_html', $sim ) ) . '</div></section>';
	}
	return $h . '</div></div>';
}

/** Office card with a call button. */
function zxes_agent_card( $id = 0 ) {
	$o  = (array) apply_filters( 'zxes_agent', array( 'company' => (string) zxes_setting( 'company' ), 'phone' => (string) zxes_setting( 'phone' ), 'email' => (string) zxes_setting( 'email' ) ), $id );
	$co = (string) $o['company'];
	$ph = (string) $o['phone'];
	$em = (string) $o['email'];
	if ( '' === $co ) {
		return '';
	}
	$tel = preg_replace( '/[^0-9+]/', '', $ph );
	return '<div class="es-agent"><span class="es-mono">' . esc_html( strtoupper( mb_substr( $co, 0, 1 ) ) ) . '</span><div><small>' . esc_html__( 'Your agent', 'zeplanix-estate' ) . '</small><b>' . esc_html( $co ) . '</b>' . ( '' !== $tel ? '<a class="es-pill" href="tel:' . esc_attr( $tel ) . '">' . esc_html__( 'Call the office', 'zeplanix-estate' ) . '</a>' : '' ) . ( is_email( $em ) ? ' <a class="es-pill" href="mailto:' . esc_attr( $em ) . '">' . esc_html__( 'E-mail', 'zeplanix-estate' ) . '</a>' : '' ) . '</div></div>';
}
