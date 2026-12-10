<?php
/**
 * Search-friendly addresses under the overview page: /<overview>/<for-sale>/<town>/<type>/
 * Words follow the site language. Each combination gets its own title, description and canonical URL.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Words for sale/rent per site language. */
function zxes_seo_modes() {
	$map = array(
		'nl' => array( 'te-koop', 'te-huur' ),
		'fr' => array( 'a-vendre', 'a-louer' ),
		'de' => array( 'kaufen', 'mieten' ),
		'es' => array( 'en-venta', 'en-alquiler' ),
		'it' => array( 'in-vendita', 'in-affitto' ),
		'pl' => array( 'na-sprzedaz', 'na-wynajem' ),
	);
	$l = substr( (string) ( get_option( 'WPLANG' ) ? get_option( 'WPLANG' ) : 'en_US' ), 0, 2 );
	$w = isset( $map[ $l ] ) ? $map[ $l ] : array( 'for-sale', 'for-rent' );
	return (array) apply_filters( 'zxes_seo_modes', array( 'sale' => $w[0], 'rent' => $w[1] ) );
}

/** Type slug => type key, from the labels in the site language. */
function zxes_seo_kinds() {
	$out = array();
	foreach ( zxes_property_choices( 'kind' ) as $k => $l ) {
		$out[ sanitize_title( $l ) ] = $k;
	}
	return $out;
}

/** Normalised town slug, stored next to the town. */
function zxes_town_slug( $town ) {
	return sanitize_title( remove_accents( (string) $town ) );
}

add_action(
	'updated_post_meta',
	function ( $mid, $post_id, $key, $value ) {
		if ( '_zxes_town' === $key ) {
			update_post_meta( $post_id, '_zxes_town_slug', zxes_town_slug( $value ) );
		}
	},
	10,
	4
);
add_action(
	'added_post_meta',
	function ( $mid, $post_id, $key, $value ) {
		if ( '_zxes_town' === $key ) {
			update_post_meta( $post_id, '_zxes_town_slug', zxes_town_slug( $value ) );
		}
	},
	10,
	4
);

/** Fill missing town slugs once (properties from before 0.6.1). */
function zxes_seo_backfill() {
	if ( get_option( 'zxes_town_slugs' ) ) {
		return;
	}
	foreach ( get_posts( array( 'post_type' => 'zxes_property', 'post_status' => 'any', 'numberposts' => 2000, 'fields' => 'ids' ) ) as $id ) {
		$t = zxes_prop( $id, 'town' );
		if ( '' !== $t ) {
			update_post_meta( $id, '_zxes_town_slug', zxes_town_slug( $t ) );
		}
	}
	update_option( 'zxes_town_slugs', 1, false );
}
add_action( 'admin_init', 'zxes_seo_backfill' );

add_filter(
	'query_vars',
	function ( $v ) {
		return array_merge( $v, array( 'zx_seo_m', 'zx_seo_a', 'zx_seo_b' ) );
	}
);

/** Rewrite rules below the overview page. */
function zxes_seo_rules() {
	$page = (int) get_option( 'zxes_overview_page' );
	if ( ! $page || 'publish' !== get_post_status( $page ) ) {
		return;
	}
	$path  = trim( (string) get_page_uri( $page ), '/' );
	$modes = implode( '|', array_map( 'preg_quote', zxes_seo_modes() ) );
	add_rewrite_rule( '^' . ( '' !== $path ? preg_quote( $path, '#' ) . '/' : '' ) . '(' . $modes . ')(?:/([^/]+))?(?:/([^/]+))?/?$', 'index.php?page_id=' . $page . '&zx_seo_m=$matches[1]&zx_seo_a=$matches[2]&zx_seo_b=$matches[3]', 'top' );
}
add_action( 'init', 'zxes_seo_rules', 20 );

/** Signature for zxes_maybe_flush(): rules change with the page, its slug and the site language. */
function zxes_seo_sig() {
	$page = (int) get_option( 'zxes_overview_page' );
	return array( $page, $page ? get_page_uri( $page ) : '', zxes_seo_modes() );
}

/**
 * Filters from the address. Unknown parts make the page a 404 (no endless duplicate pages).
 *
 * @return array|null array( mode, town, kind ) or null when not on such an address.
 */
function zxes_seo_state() {
	static $st = false;
	if ( false !== $st ) {
		return $st;
	}
	$st = null;
	$m  = (string) get_query_var( 'zx_seo_m' );
	if ( '' === $m ) {
		return $st;
	}
	$mode = array_search( $m, zxes_seo_modes(), true );
	$a    = sanitize_title( (string) get_query_var( 'zx_seo_a' ) );
	$b    = sanitize_title( (string) get_query_var( 'zx_seo_b' ) );
	$kind = '';
	$town = '';
	$kmap = zxes_seo_kinds();
	if ( '' !== $a && isset( $kmap[ $a ] ) && '' === $b ) {
		$kind = $kmap[ $a ];
	} else {
		$town = $a;
		if ( '' !== $b ) {
			if ( ! isset( $kmap[ $b ] ) ) {
				return $st;
			}
			$kind = $kmap[ $b ];
		}
	}
	if ( '' !== $town && ! zxes_town_name( $town ) ) {
		return $st;
	}
	$st = array( 'mode' => $mode, 'town' => $town, 'kind' => $kind );
	return $st;
}

/** Display name of a town slug (from the properties), or ''. */
function zxes_town_name( $slug ) {
	$ids = get_posts( array( 'post_type' => 'zxes_property', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_zxes_town_slug', 'meta_value' => $slug ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- display name of one town, one result.
	return $ids ? zxes_prop( $ids[0], 'town' ) : '';
}

/** Address for a combination (mode, town slug, kind key). */
function zxes_seo_url( $mode, $town = '', $kind = '' ) {
	$page = (int) get_option( 'zxes_overview_page' );
	if ( ! $page || ! get_option( 'permalink_structure' ) ) {
		return add_query_arg( array_filter( array( 'zx_mode' => $mode, 'zx_town' => $town, 'zx_kind' => $kind ) ), $page ? get_permalink( $page ) : home_url( '/' ) );
	}
	$k   = array_search( $kind, zxes_seo_kinds(), true );
	$url = trailingslashit( get_permalink( $page ) ) . zxes_seo_modes()[ $mode ] . '/';
	$url .= '' !== $town ? $town . '/' : '';
	$url .= $k ? $k . '/' : '';
	return $url;
}

/** Heading for the current combination, e.g. "House for sale in Lille". */
function zxes_seo_heading( $st ) {
	$kind = '' !== $st['kind'] ? zxes_property_choices( 'kind' )[ $st['kind'] ] : __( 'Properties', 'zeplanix-estate' );
	$mode = 'rent' === $st['mode'] ? __( 'for rent', 'zeplanix-estate' ) : __( 'for sale', 'zeplanix-estate' );
	return '' !== $st['town']
		/* translators: 1: property type, 2: for sale/for rent, 3: town */
		? sprintf( __( '%1$s %2$s in %3$s', 'zeplanix-estate' ), $kind, $mode, zxes_town_name( $st['town'] ) )
		/* translators: 1: property type, 2: for sale/for rent */
		: sprintf( __( '%1$s %2$s', 'zeplanix-estate' ), $kind, $mode );
}

add_action(
	'template_redirect',
	function () {
		if ( '' !== (string) get_query_var( 'zx_seo_m' ) && ! zxes_seo_state() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			remove_action( 'template_redirect', 'redirect_canonical' );
		}
	},
	5
);

add_filter(
	'document_title_parts',
	function ( $p ) {
		$st = zxes_seo_state();
		if ( $st ) {
			$p['title'] = zxes_seo_heading( $st );
		}
		return $p;
	}
);

add_filter(
	'get_canonical_url',
	function ( $url ) {
		$st = zxes_seo_state();
		return $st ? zxes_seo_url( $st['mode'], $st['town'], $st['kind'] ) : $url;
	}
);

add_action(
	'wp_head',
	function () {
		$st = zxes_seo_state();
		if ( ! $st || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return;
		}
		/* translators: 1: heading like "House for sale in Lille", 2: company name */
		echo '<meta name="description" content="' . esc_attr( sprintf( __( '%1$s at %2$s. See photos, prices and details, and plan a visit.', 'zeplanix-estate' ), zxes_seo_heading( $st ), (string) zxes_setting( 'company' ) ) ) . '">' . "\n";
	},
	1
);

/** Links to the other towns for this offer (internal links, like the large portals). */
function zxes_seo_towns( $mode, $kind = '' ) {
	global $wpdb;
	$key  = 'towns:' . md5( $mode . '|' . $kind . '|' . wp_cache_get_last_changed( 'posts' ) . '|' . wp_cache_get_last_changed( 'post_meta' ) );
	$rows = wp_cache_get( $key, 'zxes' );
	if ( false === $rows ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- one aggregate over post meta (no WP API for it), cached until posts or meta change.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT t.meta_value AS slug, MAX(n.meta_value) AS name, COUNT(*) AS c FROM {$wpdb->postmeta} t JOIN {$wpdb->postmeta} n ON n.post_id = t.post_id AND n.meta_key = '_zxes_town' JOIN {$wpdb->postmeta} m ON m.post_id = t.post_id AND m.meta_key = '_zxes_mode' AND m.meta_value = %s JOIN {$wpdb->posts} p ON p.ID = t.post_id AND p.post_status = 'publish' AND p.post_type = 'zxes_property' WHERE t.meta_key = '_zxes_town_slug' GROUP BY t.meta_value ORDER BY c DESC, name ASC LIMIT 30", $mode ) );
		wp_cache_set( $key, $rows, 'zxes', HOUR_IN_SECONDS );
	}
	if ( count( $rows ) < 2 ) {
		return '';
	}
	$h = '<nav class="es-towns" aria-label="' . esc_attr__( 'Search by town', 'zeplanix-estate' ) . '"><h3>' . esc_html__( 'Search by town', 'zeplanix-estate' ) . '</h3>';
	foreach ( $rows as $r ) {
		$h .= '<a href="' . esc_url( zxes_seo_url( $mode, $r->slug, $kind ) ) . '">' . esc_html( $r->name ) . ' <small>' . (int) $r->c . '</small></a>';
	}
	return $h . '</nav>';
}

/* ---------------------------------------------------------------- recently viewed + compare: cards by id */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'zxes/v1',
			'/cards',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'ids' => array( 'type' => 'string', 'required' => true ) ),
				'callback'            => function ( $req ) {
					$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $req['ids'] ) ) ), 0, 8 );
					$h   = '';
					foreach ( $ids as $id ) {
						if ( zxes_is_public_post( $id, array( 'zxes_property' ) ) ) {
							$h .= zxes_card_html( $id );
						}
					}
					return array( 'html' => zxes_front_out( $h ) );
				},
			)
		);
	}
);
