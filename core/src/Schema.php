<?php
/**
 * Versioned schema migrations per plugin. Each step runs once, in order, and is recorded.
 * A failing step stops the chain and is retried on the next admin load; earlier steps are not repeated.
 *
 * @package Zeplanix\Core
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- shared Zeplanix library: "zeplanix" is our own vendor prefix, the same core is shared by the Zeplanix plugins and only the newest copy is loaded.
namespace Zeplanix\Core;

defined( 'ABSPATH' ) || exit;

final class Schema {

	/**
	 * Run pending steps.
	 *
	 * @param string                $option Option that stores the applied version (int).
	 * @param array<int, callable> $steps  Version => callable returning true on success.
	 * @return int Applied version after running.
	 */
	public static function migrate( $option, array $steps ) {
		ksort( $steps );
		$done = (int) get_option( $option, 0 );
		foreach ( $steps as $version => $step ) {
			if ( (int) $version <= $done ) {
				continue;
			}
			if ( true !== call_user_func( $step ) ) {
				break;
			}
			$done = (int) $version;
			update_option( $option, $done, false );
		}
		return $done;
	}

	/**
	 * dbDelta wrapper that verifies the table exists afterwards.
	 *
	 * @param string $table Full table name.
	 * @param string $sql   CREATE TABLE statement (dbDelta format).
	 */
	public static function table( $table, $sql ) {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- live existence check right after dbDelta; a cached answer would hide a failed CREATE.
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}
}
