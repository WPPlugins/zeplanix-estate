<?php
/**
 * Map: location per property, map view of the offer and "Location" on the property page.
 *
 * Privacy first:
 * - Exact coordinates stay private (post meta, not in REST). The website only receives the public point:
 *   exact, or an approximate point (fixed per property) shown as an area of about 600 m.
 * - Leaflet is bundled with the plugin. Map tiles come from an outside service, so they load only after the
 *   visitor clicks "Show map" (unless the owner has their own consent tool and chooses "load directly").
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

const ZXES_AREA_RADIUS = 600; // Metres; always contains the true location (max. offset ≈ 500 m).

/* ---------------------------------------------------------------- settings */

add_filter(
	'zxes_settings_defaults',
	function ( $d ) {
		return array_merge(
			$d,
			array(
				'map_precision' => 'area',
				'map_tiles'     => 'osm',
				'map_tile_url'  => '',
				'map_attrib'    => '',
				'map_consent'   => 'click',
			)
		);
	}
);

/** Is this a usable tile URL? https (http only for localhost), with {z}, {x} and {y}. */
function zxes_map_valid_tiles( $url ) {
	$url = trim( (string) $url );
	if ( false === strpos( $url, '{z}' ) || false === strpos( $url, '{x}' ) || false === strpos( $url, '{y}' ) || preg_match( '/[\s"\'<>]/', $url ) ) {
		return false;
	}
	$p = wp_parse_url( str_replace( array( '{z}', '{x}', '{y}', '{s}', '{r}' ), array( '1', '1', '1', 'a', '' ), $url ) );
	if ( empty( $p['host'] ) || empty( $p['scheme'] ) ) {
		return false;
	}
	return 'https' === $p['scheme'] || ( 'http' === $p['scheme'] && in_array( $p['host'], array( 'localhost', '127.0.0.1' ), true ) );
}

add_filter(
	'zxes_sanitize_settings',
	function ( $s, $in ) {
		if ( isset( $in['map_precision'] ) && in_array( $in['map_precision'], array( 'exact', 'area' ), true ) ) {
			$s['map_precision'] = $in['map_precision'];
		}
		if ( isset( $in['map_consent'] ) && in_array( $in['map_consent'], array( 'click', 'auto' ), true ) ) {
			$s['map_consent'] = $in['map_consent'];
		}
		if ( isset( $in['map_tiles'] ) && in_array( $in['map_tiles'], array( 'osm', 'custom' ), true ) ) {
			$url = isset( $in['map_tile_url'] ) ? trim( (string) $in['map_tile_url'] ) : (string) $s['map_tile_url'];
			if ( 'custom' === $in['map_tiles'] && ! zxes_map_valid_tiles( $url ) ) {
				$in['map_tiles'] = 'osm'; // Unusable address: keep a working map.
				$url             = '';
			}
			$s['map_tiles']    = $in['map_tiles'];
			$s['map_tile_url'] = 'custom' === $in['map_tiles'] ? $url : '';
			$s['map_attrib']   = isset( $in['map_attrib'] ) ? mb_substr( sanitize_text_field( (string) $in['map_attrib'] ), 0, 160 ) : $s['map_attrib'];
		}
		return $s;
	},
	10,
	2
);

/** Tile layer for the website: url, attribution (plain text) and host (for the consent text). */
function zxes_map_tiles() {
	if ( 'custom' === zxes_setting( 'map_tiles' ) && zxes_map_valid_tiles( zxes_setting( 'map_tile_url' ) ) ) {
		$url = (string) zxes_setting( 'map_tile_url' );
		$att = (string) zxes_setting( 'map_attrib' );
	} else {
		$url = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
		$att = '© OpenStreetMap';
	}
	$host = (string) wp_parse_url( str_replace( array( '{z}', '{x}', '{y}', '{s}', '{r}' ), array( '1', '1', '1', 'a', '' ), $url ), PHP_URL_HOST );
	return (array) apply_filters( 'zxes_map_tiles', array( 'url' => $url, 'attrib' => $att, 'host' => $host ) );
}

add_action(
	'zxes_settings_sections',
	function ( $s ) {
		$sel = function ( $name, $opts, $cur ) {
			$o = '<select name="zxes[' . esc_attr( $name ) . ']">';
			foreach ( $opts as $v => $l ) {
				$o .= '<option value="' . esc_attr( $v ) . '"' . selected( $cur, $v, false ) . '>' . esc_html( $l ) . '</option>';
			}
			return $o . '</select>';
		};
		$h  = '<section class="zxes-card"><h2>' . esc_html__( 'Map', 'zeplanix-estate' ) . '</h2><div class="zxes-fields">';
		$h .= '<label><span>' . esc_html__( 'Location on the website', 'zeplanix-estate' ) . '</span>' . $sel( 'map_precision', array( 'area' => __( 'Approximate area only', 'zeplanix-estate' ), 'exact' => __( 'Exact location', 'zeplanix-estate' ) ), $s['map_precision'] ) . '<small>' . esc_html__( 'Default for every property. You can change it per property. The exact address is never shown.', 'zeplanix-estate' ) . '</small></label>';
		$h .= '<label><span>' . esc_html__( 'Loading the map', 'zeplanix-estate' ) . '</span>' . $sel( 'map_consent', array( 'click' => __( 'After a click on "Show map" (recommended)', 'zeplanix-estate' ), 'auto' => __( 'Directly (only with your own cookie consent tool)', 'zeplanix-estate' ) ), $s['map_consent'] ) . '<small>' . esc_html__( 'Map images come from an outside service, which sees the visitor\'s IP address.', 'zeplanix-estate' ) . '</small></label>';
		$h .= '<label><span>' . esc_html__( 'Map images', 'zeplanix-estate' ) . '</span>' . $sel( 'map_tiles', array( 'osm' => 'OpenStreetMap', 'custom' => __( 'Own map service', 'zeplanix-estate' ) ), $s['map_tiles'] ) . '<small>' . esc_html__( 'OpenStreetMap is free for normal use. For a busy website, choose a map service with your own key.', 'zeplanix-estate' ) . '</small></label>';
		$h .= '<label><span>' . esc_html__( 'Address of the map images', 'zeplanix-estate' ) . '</span><input type="url" name="zxes[map_tile_url]" value="' . esc_attr( $s['map_tile_url'] ) . '" placeholder="https://…/{z}/{x}/{y}.png"><small>' . esc_html__( 'Only for your own map service. Must start with https:// and contain {z}, {x} and {y}.', 'zeplanix-estate' ) . '</small></label>';
		$h .= '<label><span>' . esc_html__( 'Credit line of the map service', 'zeplanix-estate' ) . '</span><input type="text" name="zxes[map_attrib]" value="' . esc_attr( $s['map_attrib'] ) . '" maxlength="160"></label></div></section>';
		echo wp_kses( $h, zxes_kses_admin() );
	}
);

/* ---------------------------------------------------------------- public point */

/** Effective map mode of a property: exact, area or hidden. */
function zxes_geo_mode( $id ) {
	$m = zxes_prop( $id, 'geo_show' );
	return in_array( $m, array( 'exact', 'area', 'hidden' ), true ) ? $m : ( 'exact' === zxes_setting( 'map_precision' ) ? 'exact' : 'area' );
}

/**
 * Compute the public point from the private coordinates.
 * Area: snapped to a 0.005° grid plus a fixed offset per property (secret salt), so the same property
 * always lands on the same spot and the true location cannot be averaged out.
 *
 * @return array|null array( lat, lng, area ) or null.
 */
function zxes_geo_compute( $id ) {
	$lat = zxes_prop( $id, 'lat' );
	$lng = zxes_prop( $id, 'lng' );
	$m   = zxes_geo_mode( $id );
	if ( '' === $lat || '' === $lng || 'hidden' === $m ) {
		return null;
	}
	$lat = (float) $lat;
	$lng = (float) $lng;
	if ( 'area' === $m ) {
		$g   = 0.005;
		$h   = hash_hmac( 'sha256', 'zxes-geo-' . (int) $id, wp_salt( 'auth' ) );
		$o1  = ( hexdec( substr( $h, 0, 6 ) ) / 0xffffff - 0.5 ) * 0.003;
		$o2  = ( hexdec( substr( $h, 6, 6 ) ) / 0xffffff - 0.5 ) * 0.003;
		$lat = round( $lat / $g ) * $g + $o1;
		$lng = round( $lng / $g ) * $g + $o2;
	}
	return array( round( $lat, 6 ), round( $lng, 6 ), 'area' === $m );
}

/** Store the public point (used for the map and the "search in this area" filter). */
function zxes_geo_store( $id ) {
	$p = zxes_geo_compute( $id );
	if ( ! $p ) {
		delete_post_meta( $id, '_zxes_plat' );
		delete_post_meta( $id, '_zxes_plng' );
		delete_post_meta( $id, '_zxes_parea' );
		return;
	}
	update_post_meta( $id, '_zxes_plat', number_format( $p[0], 6, '.', '' ) );
	update_post_meta( $id, '_zxes_plng', number_format( $p[1], 6, '.', '' ) );
	update_post_meta( $id, '_zxes_parea', $p[2] ? 1 : 0 );
}
add_action( 'zxes_property_saved', 'zxes_geo_store' );

/** Public point for the website, or null. */
function zxes_geo_public( $id ) {
	$la = get_post_meta( $id, '_zxes_plat', true );
	$ln = get_post_meta( $id, '_zxes_plng', true );
	if ( '' === $la || '' === $ln ) {
		return null;
	}
	return array( (float) $la, (float) $ln, (bool) get_post_meta( $id, '_zxes_parea', true ) );
}

/* The default precision changed: recompute every public point (in batches of 300 per admin load). */
add_action(
	'zxes_settings_saved',
	function ( $s, $old ) {
		if ( $s['map_precision'] !== $old['map_precision'] ) {
			update_option( 'zxes_geo_todo', 1, false );
			zxes_geo_backfill();
		}
	},
	10,
	2
);

function zxes_geo_backfill() {
	if ( ! get_option( 'zxes_geo_todo' ) ) {
		return;
	}
	$done = (int) get_option( 'zxes_geo_done', 0 );
	$ids  = get_posts( array( 'post_type' => 'zxes_property', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 300, 'offset' => $done, 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_zxes_lat', 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time background fill of map coordinates, 300 properties per run.
	foreach ( $ids as $id ) {
		zxes_geo_store( $id );
	}
	if ( count( $ids ) < 300 ) {
		delete_option( 'zxes_geo_todo' );
		delete_option( 'zxes_geo_done' );
	} else {
		update_option( 'zxes_geo_done', $done + 300, false );
	}
}
add_action( 'admin_init', 'zxes_geo_backfill' );

/* ---------------------------------------------------------------- editor: find coordinates */

add_action(
	'zxes_property_box_end',
	function () {
		echo '<p class="zxes-pf zxes-geo-find"><button type="button" class="button" data-zxes-geofind>' . esc_html__( 'Find coordinates from the address', 'zeplanix-estate' ) . '</button> <small data-zxes-geomsg>' . esc_html__( 'Sends street, postcode, town and country to OpenStreetMap (Nominatim) once. Check the result.', 'zeplanix-estate' ) . '</small></p>';
		$msg = array(
			'none' => __( 'No location found. Fill in the coordinates by hand.', 'zeplanix-estate' ),
			'ok'   => __( 'Found. Check the location before you publish.', 'zeplanix-estate' ),
			'busy' => __( 'Searching…', 'zeplanix-estate' ),
		);
		/* 1.0.6: script file + wp_localize_script (no data inside an inline script). */
		wp_enqueue_script( 'zxes-geo-find', ZXES_URL . 'assets/geo-find.js', array(), ZXES_VERSION, true );
		wp_localize_script( 'zxes-geo-find', 'zxesGeo', $msg );
	}
);

/* ---------------------------------------------------------------- website */

function zxes_map_assets() {
	wp_enqueue_style( 'zxes-leaflet', ZXES_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
	wp_enqueue_script( 'zxes-leaflet', ZXES_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
	wp_enqueue_script( 'zxes-map', ZXES_URL . 'assets/front/estate-map.js', array( 'zxes-leaflet' ), ZXES_VERSION, true );
}

/** One map point for the JSON list. */
function zxes_map_point( $id ) {
	$p = zxes_geo_public( $id );
	if ( ! $p ) {
		return null;
	}
	$g = zxes_prop_gallery( $id );
	$m = zxes_prop_money( $id );
	return array(
		'id' => (int) $id,
		'la' => $p[0],
		'ln' => $p[1],
		'a'  => $p[2] ? 1 : 0,
		'p'  => $m ? $m->format() : __( 'Price on request', 'zeplanix-estate' ),
		't'  => get_the_title( $id ),
		'u'  => get_permalink( $id ),
		'i'  => $g ? (string) wp_get_attachment_image_url( $g[0], 'medium' ) : '',
	);
}

/**
 * Map container with consent gate.
 *
 * @param array $points Points (zxes_map_point).
 * @param bool  $single Property page (pin or area) instead of price labels.
 */
function zxes_map_html( array $points, $single = false ) {
	$points = array_values( array_filter( $points ) );
	if ( ! $points ) {
		return '';
	}
	zxes_map_assets();
	$tiles  = zxes_map_tiles();
	$approx = (bool) array_filter( wp_list_pluck( $points, 'a' ) );
	$texts  = array(
		'area' => __( 'Search in this area', 'zeplanix-estate' ),
		'view' => __( 'View', 'zeplanix-estate' ),
		'arrow' => zxes_dir_icon( 'arrow-forward', 'zxes-di' ),
		'in'   => __( 'Zoom in', 'zeplanix-estate' ),
		'out'  => __( 'Zoom out', 'zeplanix-estate' ),
	);
	$h  = '<div class="es-map' . ( $single ? ' es-map-one' : '' ) . '" data-map data-tiles="' . esc_attr( $tiles['url'] ) . '" data-attrib="' . esc_attr( $tiles['attrib'] ) . '" data-consent="' . esc_attr( 'auto' === zxes_setting( 'map_consent' ) ? 'auto' : 'click' ) . '" data-radius="' . (int) ZXES_AREA_RADIUS . '">';
	$h .= zxes_json_holder( $points, 'data-map-pts' );
	$h .= zxes_json_holder( $texts, 'data-map-txt' );
	$h .= '<div class="es-map-gate" data-map-gate><svg class="es-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4 3 6.5v13.5l6-2.5 6 2.5 6-2.5V4l-6 2.5L9 4ZM9 4v13.5M15 6.5V20"/></svg>';
	/* translators: %s: host name of the map service, e.g. tile.openstreetmap.org */
	$h .= '<p>' . esc_html( sprintf( __( 'The map is loaded from %s. That service sees your IP address.', 'zeplanix-estate' ), $tiles['host'] ) ) . '</p>';
	$h .= '<button type="button" class="es-btn" data-map-ok>' . esc_html__( 'Show map', 'zeplanix-estate' ) . '</button><label class="es-chk"><input type="checkbox" data-map-keep><span>' . esc_html__( 'Remember my choice', 'zeplanix-estate' ) . '</span></label></div>';
	$h .= $single ? '' : '<button type="button" class="es-map-area es-pill" data-map-area hidden>' . esc_html__( 'Search in this area', 'zeplanix-estate' ) . '</button>';
	$h .= $approx ? '<small class="es-map-note">' . esc_html( $single ? __( 'Approximate area. The office gives the exact address.', 'zeplanix-estate' ) : __( 'Locations are approximate', 'zeplanix-estate' ) ) . '</small>' : '';
	return $h . '</div>';
}

/** "Location" section on the property page ('' when the property has no public point). */
function zxes_map_section( $id ) {
	$p = zxes_map_point( $id );
	if ( ! $p ) {
		return '';
	}
	$town = trim( zxes_prop( $id, 'postcode' ) . ' ' . zxes_prop( $id, 'town' ) );
	return '<section id="zx-map" class="es-lsec es-lmap"><h2>' . esc_html__( 'Location', 'zeplanix-estate' ) . '</h2>' . ( '' !== $town ? '<p class="es-mut">' . esc_html( $town ) . '</p>' : '' ) . zxes_map_html( array( $p ), true ) . '</section>';
}

/** Read the "search in this area" box from the URL: array( south, west, north, east ) or null. */
function zxes_map_bbox() {
	$raw = zxes_qv_text( 'zx_bbox' );
	if ( ! preg_match( '/^-?\d{1,3}(\.\d{1,6})?(,-?\d{1,3}(\.\d{1,6})?){3}$/', $raw ) ) {
		return null;
	}
	$b = array_map( 'floatval', explode( ',', $raw ) );
	if ( $b[0] >= $b[2] || $b[1] >= $b[3] || abs( $b[0] ) > 90 || abs( $b[2] ) > 90 || abs( $b[1] ) > 180 || abs( $b[3] ) > 180 ) {
		return null;
	}
	return $b;
}

/** Meta conditions for the box. */
function zxes_map_bbox_meta( $b ) {
	return array(
		array( 'key' => '_zxes_plat', 'value' => array( $b[0], $b[2] ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,6)' ),
		array( 'key' => '_zxes_plng', 'value' => array( $b[1], $b[3] ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,6)' ),
	);
}

/* A map area is a filter, not a page for search engines. */
add_filter(
	'wp_robots',
	function ( $r ) {
		if ( zxes_map_bbox() ) {
			$r['noindex'] = true;
			$r['follow']  = true;
		}
		return $r;
	}
);
