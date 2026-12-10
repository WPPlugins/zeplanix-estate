<?php
/**
 * Zeplanix shared core – version loader.
 *
 * Every Zeplanix plugin ships a copy of core/ and registers it here. Only the highest version is loaded,
 * once, on plugins_loaded (priority 1). Two plugins with different core copies can never load twice.
 *
 * @package Zeplanix\Core
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- shared Zeplanix library: "zeplanix" is our own vendor prefix, the same core is shared by the Zeplanix plugins and only the newest copy is loaded.

if ( ! function_exists( 'zeplanix_shared_core_register' ) ) {
	/**
	 * Register a core copy.
	 *
	 * @param string $version Semantic version of this core copy.
	 * @param string $bootstrap Absolute path to its bootstrap.php.
	 */
	function zeplanix_shared_core_register( $version, $bootstrap ) {
		$GLOBALS['zeplanix_shared_core_candidates'][ (string) $bootstrap ] = (string) $version;
	}

	/** Load the highest registered core copy (runs once). */
	function zeplanix_shared_core_load() {
		if ( defined( 'ZEPLANIX_CORE_VERSION' ) || empty( $GLOBALS['zeplanix_shared_core_candidates'] ) ) {
			return;
		}
		$best = '';
		$file = '';
		foreach ( (array) $GLOBALS['zeplanix_shared_core_candidates'] as $path => $version ) {
			if ( '' === $best || version_compare( $version, $best, '>' ) ) {
				$best = $version;
				$file = $path;
			}
		}
		if ( $file && is_readable( $file ) ) {
			define( 'ZEPLANIX_CORE_VERSION', $best );
			define( 'ZEPLANIX_CORE_DIR', trailingslashit( dirname( $file ) ) );
			require_once $file;
			do_action( 'zeplanix_shared_core_loaded', $best );
		}
	}
	add_action( 'plugins_loaded', 'zeplanix_shared_core_load', 1 );
}
