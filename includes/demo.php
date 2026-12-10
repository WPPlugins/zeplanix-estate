<?php
/**
 * Demo content (0.9.0): 12 properties and 4 accommodations with photos, from assets/demo/demo.json.
 * Repeatable: every item keeps its demo id (_zxes_demo), so a second import updates instead of duplicating.
 * Photos are bundled (no outside downloads) and imported once (_zxes_demo_img).
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Approximate coordinates of the demo towns (public places, not addresses). */
function zxes_demo_geo() {
	return array(
		'villa'     => array( 51.0118, 3.6334 ),
		'beton'     => array( 47.9990, 7.8421 ),
		'curve'     => array( 43.5995, 7.0076 ),
		'terrace'   => array( 52.2526, 5.2287 ),
		'waterline' => array( 52.1717, 5.0008 ),
		'pool'      => array( 43.5297, 5.4474 ),
		'glas'      => array( 50.8030, 4.3397 ),
		'veranda'   => array( 47.6779, 9.1732 ),
		'huur'      => array( 52.1561, 5.3878 ),
		'rent2'     => array( 51.3397, 12.3731 ),
		'rent3'     => array( 51.0543, 3.7174 ),
		'rent4'     => array( 48.5734, 7.7521 ),
	);
}

/** Existing post for a demo id, or 0. */
function zxes_demo_find( $type, $demo_id ) {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_zxes_demo', 'meta_value' => $demo_id, 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- finds one demo post by its demo id during the one-time demo import.
	return $ids ? (int) $ids[0] : 0;
}

/** Import one bundled image once; returns the attachment ID or 0. */
function zxes_demo_image( $file, $parent ) {
	$file = basename( (string) $file );
	$ex   = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_zxes_demo_img', 'meta_value' => $file, 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- finds one bundled demo image during the one-time demo import.
	if ( $ex ) {
		return (int) $ex[0];
	}
	$src = ZXES_DIR . 'assets/demo/img/' . $file;
	if ( ! preg_match( '/^[a-z0-9-]+\.webp$/', $file ) || ! is_readable( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	if ( ! $tmp || ! copy( $src, $tmp ) ) {
		return 0;
	}
	$aid = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), $parent );
	if ( is_wp_error( $aid ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $aid, '_zxes_demo_img', $file );
	update_post_meta( $aid, '_zxes_demo', 'img' );
	return (int) $aid;
}

/** Text in the site language (fallback English). */
function zxes_demo_text( array $item ) {
	$l = substr( (string) get_locale(), 0, 2 );
	$t = isset( $item['translations'][ $l ] ) ? $item['translations'][ $l ] : ( isset( $item['translations']['en'] ) ? $item['translations']['en'] : array() );
	return array_merge( array( 'title' => '', 'description' => '' ), (array) $t );
}

/**
 * 1.0.5: time budget for heavy work (the demo import) without changing the host's PHP limits:
 * 60 % of max_execution_time, at most 20 seconds.
 *
 * @return int Seconds.
 */
function zxes_time_budget() {
	$max = (int) ini_get( 'max_execution_time' );
	return (int) apply_filters( 'zxes_time_budget', $max > 0 ? max( 5, min( 20, (int) floor( $max * 0.6 ) ) ) : 20 );
}

/** The demo data, or an empty array. */
function zxes_demo_data() {
	$raw = file_get_contents( ZXES_DIR . 'assets/demo/demo.json' );
	$d   = $raw ? json_decode( $raw, true ) : array();
	return is_array( $d ) ? $d : array();
}

/**
 * Import (or update) one demo property.
 *
 * @param array $p   Item from demo.json.
 * @param int   $i   Position (for the reference).
 * @param array $geo Coordinates by demo id.
 * @return bool
 */
function zxes_demo_property( array $p, $i, array $geo ) {
	$t  = zxes_demo_text( $p );
	$id = zxes_demo_find( 'zxes_property', $p['id'] );
	$arr = array( 'post_type' => 'zxes_property', 'post_status' => 'publish', 'post_title' => $t['title'], 'post_content' => $t['description'] );
	$id  = $id ? (int) wp_update_post( array_merge( $arr, array( 'ID' => $id ) ) ) : (int) wp_insert_post( $arr );
	if ( ! $id ) {
		return false;
	}
	update_post_meta( $id, '_zxes_demo', $p['id'] );
	$imgs = array_values( array_filter( array_map( function ( $f ) use ( $id ) { return zxes_demo_image( $f, $id ); }, (array) $p['images'] ) ) );
	if ( $imgs ) {
		set_post_thumbnail( $id, $imgs[0] );
	}
	$in = array(
		'mode'      => $p['mode'],
		'status'    => $p['status'],
		'kind'      => $p['kind'],
		'reference' => 'DEMO-' . ( 101 + $i ),
		'town'      => $p['town'],
		'postcode'  => $p['postcode'],
		'country'   => $p['country'],
		'currency'  => $p['currency'],
		'price'     => (string) ( (int) $p['price'] / 100 ),
		'bedrooms'  => $p['bedrooms'],
		'bathrooms' => $p['bathrooms'],
		'living'    => $p['living'],
		'plot'      => isset( $p['plot'] ) ? $p['plot'] : '',
		'year'      => isset( $p['year'] ) ? $p['year'] : '',
		'energy'    => $p['energy'],
		'gallery'   => implode( ',', array_slice( $imgs, 1 ) ),
	);
	if ( isset( $geo[ $p['id'] ] ) ) {
		$in['lat'] = $geo[ $p['id'] ][0];
		$in['lng'] = $geo[ $p['id'] ][1];
	}
	zxes_save_property( $id, $in );
	return true;
}

/**
 * Import (or update) one demo accommodation with its room types.
 *
 * @param array $a Item from demo.json.
 * @return int|false Number of room types, or false.
 */
function zxes_demo_accommodation( array $a ) {
	$units = 0;
	$t     = zxes_demo_text( $a );
	$id  = zxes_demo_find( 'zxes_accommodation', $a['id'] );
	$arr = array( 'post_type' => 'zxes_accommodation', 'post_status' => 'publish', 'post_title' => $t['title'], 'post_content' => $t['description'] );
	$id  = $id ? (int) wp_update_post( array_merge( $arr, array( 'ID' => $id ) ) ) : (int) wp_insert_post( $arr );
	if ( ! $id ) {
		return false;
	}
	update_post_meta( $id, '_zxes_demo', $a['id'] );
	$imgs = array_values( array_filter( array_map( function ( $f ) use ( $id ) { return zxes_demo_image( $f, $id ); }, (array) $a['images'] ) ) );
	if ( $imgs ) {
		set_post_thumbnail( $id, $imgs[0] );
	}
	foreach ( array( 'town', 'postcode', 'country', 'currency' ) as $k ) {
		update_post_meta( $id, '_zxes_' . $k, (string) $a[ $k ] );
	}
	update_post_meta( $id, '_zxes_stay_kind', (string) $a['kind'] );
	update_post_meta( $id, '_zxes_gallery', implode( ',', array_slice( $imgs, 1 ) ) );
	foreach ( (array) $a['unitTypes'] as $o => $u ) {
		$ut  = zxes_demo_text( $u );
		$uid = zxes_demo_find( 'zxes_unit_type', $a['id'] . '/' . $u['id'] );
		$arr = array( 'post_type' => 'zxes_unit_type', 'post_status' => 'publish', 'post_title' => $ut['title'], 'post_content' => $ut['description'], 'post_parent' => $id, 'menu_order' => $o );
		$uid = $uid ? (int) wp_update_post( array_merge( $arr, array( 'ID' => $uid ) ) ) : (int) wp_insert_post( $arr );
		if ( ! $uid ) {
			continue;
		}
		update_post_meta( $uid, '_zxes_demo', $a['id'] . '/' . $u['id'] );
		update_post_meta( $uid, '_zxes_u_price', (int) $u['pricePerNight'] );
		update_post_meta( $uid, '_zxes_u_guests', (int) $u['maxGuests'] );
		update_post_meta( $uid, '_zxes_u_count', 3 );
		update_post_meta( $uid, '_zxes_u_amen', array_values( array_map( 'sanitize_key', (array) $u['amenities'] ) ) );
		$img = ! empty( $u['image'] ) ? zxes_demo_image( $u['image'], $uid ) : 0;
		if ( $img ) {
			set_post_thumbnail( $uid, $img );
		}
		++$units;
	}
	return $units;
}

/**
 * Import (or update) all demo content. 1.0.5: in steps. With a deadline (microtime) the import stops after the item
 * that passes it and continues at the next call (progress in zxes_demo_progress); every item is repeatable, so a
 * step that was cut off is simply done again. Without a deadline everything runs in this request.
 *
 * @param float $deadline Stop after this moment (0 = no limit).
 * @return array Counts: properties, accommodations, units; done (bool), pos and total.
 */
function zxes_demo_import( $deadline = 0 ) {
	$d = zxes_demo_data();
	$n = array( 'properties' => 0, 'accommodations' => 0, 'units' => 0, 'done' => true, 'pos' => 0, 'total' => 0 );
	if ( ! $d ) {
		return $n;
	}
	$props = array_values( (array) $d['properties'] );
	$accs  = array_values( (array) $d['accommodations'] );
	$total = count( $props ) + count( $accs );
	$pos   = $deadline ? min( $total, absint( get_option( 'zxes_demo_progress', 0 ) ) ) : 0;
	$geo   = zxes_demo_geo();
	while ( $pos < $total ) {
		if ( $pos < count( $props ) ) {
			zxes_demo_property( $props[ $pos ], $pos, $geo );
		} else {
			zxes_demo_accommodation( $accs[ $pos - count( $props ) ] );
		}
		++$pos;
		if ( $deadline && $pos < $total && microtime( true ) >= $deadline ) {
			update_option( 'zxes_demo_progress', $pos, false );
			return array_merge( $n, array( 'done' => false, 'pos' => $pos, 'total' => $total ) );
		}
	}
	delete_option( 'zxes_demo_progress' );
	foreach ( array( 'properties' => 'zxes_property', 'accommodations' => 'zxes_accommodation', 'units' => 'zxes_unit_type' ) as $k => $type ) {
		$n[ $k ] = count( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1, 'meta_key' => '_zxes_demo', 'no_found_rows' => true ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- counts the demo posts once at the end of the demo import.
	}
	$n['pos']   = $total;
	$n['total'] = $total;
	update_option( 'zxes_demo_imported', time(), false );
	do_action( 'zxes_demo_imported', array_intersect_key( $n, array_flip( array( 'properties', 'accommodations', 'units' ) ) ) );
	return $n;
}

/** Remove all demo content, including its photos. Own content is never touched. */
function zxes_demo_remove() {
	$n = 0;
	foreach ( array( 'zxes_property', 'zxes_accommodation', 'zxes_unit_type', 'attachment' ) as $type ) {
		$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1, 'meta_key' => '_zxes_demo', 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- removes only demo content, on request of the site owner.
		foreach ( $ids as $id ) {
			$n += ( 'attachment' === $type ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true ) ) ? 1 : 0;
		}
	}
	delete_option( 'zxes_demo_imported' );
	return $n;
}

add_action(
	'admin_post_zxes_demo_remove',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) || ! current_user_can( 'delete_zxes_properties' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_demo_remove', '_zxes_demo' );
		zxes_demo_remove();
		wp_safe_redirect( zxes_page_url( 'zxes-settings', array( 'saved' => 1 ) ) );
		exit;
	}
);

add_action(
	'zxes_settings_sections',
	function () {
		if ( ! get_option( 'zxes_demo_imported' ) ) {
			return;
		}
		wp_nonce_field( 'zxes_demo_remove', '_zxes_demo' );
		echo '<section class="zxes-card"><h2>' . esc_html__( 'Demo content', 'zeplanix-estate' ) . '</h2><p class="zxes-muted">' . esc_html__( 'Removes the sample properties, accommodations and their photos. Your own content stays.', 'zeplanix-estate' ) . '</p><button class="zxes-btn" type="submit" name="action" value="zxes_demo_remove" formnovalidate data-zxes-confirm="' . esc_attr__( 'Remove all demo content?', 'zeplanix-estate' ) . '">' . esc_html__( 'Remove demo content', 'zeplanix-estate' ) . '</button></section>';
		zxes_inline_js( 'document.querySelectorAll("[data-zxes-confirm]").forEach(function(b){b.addEventListener("click",function(e){if(!window.confirm(b.getAttribute("data-zxes-confirm"))){e.preventDefault();}});});' );
	}
);

/* "Sample" label in the admin lists. */
add_filter(
	'display_post_states',
	function ( $states, $post ) {
		if ( in_array( $post->post_type, array( 'zxes_property', 'zxes_accommodation', 'zxes_unit_type' ), true ) && get_post_meta( $post->ID, '_zxes_demo', true ) ) {
			$states['zxes_demo'] = __( 'Sample', 'zeplanix-estate' );
		}
		return $states;
	},
	10,
	2
);
