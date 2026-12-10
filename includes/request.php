<?php
/**
 * 1.0.5: the only places where the plugin reads values from the URL.
 *
 * - Admin screens: zxes_get_arg() verifies the nonce that zxes_view_url() (and zxes_page_url()) add to our own links,
 *   and only then reads and sanitizes the value. Without a valid nonce the screen shows its default state.
 * - Front end (public, cacheable, shareable search links): registered query variables. WordPress parses them;
 *   we take them out of the main query (so a static front page keeps working) and read them with zxes_qv().
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add the view nonce to an admin URL that carries state (step, saved notice, preselected parent).
 *
 * @param string $url    URL.
 * @param string $action Nonce action.
 * @return string
 */
function zxes_view_url( $url, $action = 'zxes_nav' ) {
	return add_query_arg( '_zxv', wp_create_nonce( $action ), $url );
}

/**
 * Read one value from the admin URL, after the nonce of zxes_view_url().
 * Returns '' when the value is missing, and null when it is there but the nonce is missing or expired.
 *
 * @param string $key    Query argument.
 * @param string $action Nonce action.
 * @return string|null Sanitized as plain text.
 */
function zxes_get_arg( $key, $action = 'zxes_nav' ) {
	if ( ! isset( $_GET[ $key ] ) ) {
		return '';
	}
	if ( ! isset( $_GET['_zxv'] ) ) {
		return null;
	}
	$nonce = sanitize_text_field( wp_unslash( $_GET['_zxv'] ) );
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		return null;
	}
	if ( ! is_scalar( $_GET[ $key ] ) ) {
		return '';
	}
	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
}

/** Public query variables of the overview, map, compare, availability check and the forms' status messages. */
function zxes_front_vars() {
	return array( 'zx_mode', 'zx_q', 'zx_kind', 'zx_min', 'zx_max', 'zx_beds', 'zx_baths', 'zx_area', 'zx_epc', 'zx_build', 'zx_feat', 'zx_fav', 'zx_sort', 'zx_view', 'zx_bbox', 'zx_pg', 'zx_town', 'zx_cmp', 'zxes_av', 'zx_req', 'zx_sreq' );
}

add_filter(
	'query_vars',
	function ( $vars ) {
		return array_values( array_unique( array_merge( (array) $vars, zxes_front_vars() ) ) );
	}
);

/*
 * Keep our variables for zxes_qv() and take them out of the main query: WordPress would otherwise no longer
 * recognise a static front page that carries search filters (unknown query variables turn it into the blog).
 */
add_filter(
	'request',
	function ( $qv ) {
		$keep = array();
		foreach ( zxes_front_vars() as $k ) {
			if ( isset( $qv[ $k ] ) ) {
				$keep[ $k ] = $qv[ $k ];
				unset( $qv[ $k ] );
			}
		}
		zxes_qv_store( $keep );
		return $qv;
	},
	1
);

/**
 * Store (when given) and return the parsed front-end variables of this request.
 *
 * @param array|null $set Variables to store.
 * @return array
 */
function zxes_qv_store( $set = null ) {
	static $vars = array();
	if ( is_array( $set ) ) {
		$vars = $set;
	}
	return $vars;
}

/**
 * One front-end variable as WordPress parsed it, unslashed; null when absent. Callers sanitize for their use.
 *
 * @param string $key Variable name (see zxes_front_vars()).
 * @return string|array|null
 */
function zxes_qv( $key ) {
	$vars = zxes_qv_store();
	return array_key_exists( $key, $vars ) ? wp_unslash( $vars[ $key ] ) : null;
}

/**
 * One front-end variable as sanitized text ('' when absent or not a string).
 *
 * @param string $key Variable name.
 * @return string
 */
function zxes_qv_text( $key ) {
	$v = zxes_qv( $key );
	return is_string( $v ) ? sanitize_text_field( $v ) : '';
}
