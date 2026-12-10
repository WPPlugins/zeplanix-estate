<?php
/**
 * Version check for the add-on Zeplanix Estate Pro (1.0.4).
 *
 * Since 1.0.4 the add-on brings its own holds and Stay tables (Zeplanix Estate Pro 1.4.1 or later). An older add-on
 * (1.1.0–1.4.0) expects them in this plugin and would fail during checkout. Those versions skip their Stay modules
 * when this plugin defines zxes_checkout_enabled() (their check for a free plugin that still contains the modules).
 * This plugin does exactly that while such an add-on is active: guests then see the request form instead of a broken
 * checkout, and the owner gets a notice to update the add-on (admin.php). Bookings and data are not touched.
 * Zeplanix Estate Pro loads before this plugin (alphabetical order), so its version is known here.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Minimum version of Zeplanix Estate Pro for online booking with this plugin. */
function zxes_addon_min_version() {
	return '1.4.1';
}

/** Is an older Zeplanix Estate Pro active that needs an update before online booking works again? */
function zxes_addon_outdated() {
	return defined( 'ZXESP_VERSION' ) && version_compare( (string) ZXESP_VERSION, zxes_addon_min_version(), '<' );
}

if ( zxes_addon_outdated() && ! function_exists( 'zxes_checkout_enabled' ) ) {
	/**
	 * Online checkout is off until Zeplanix Estate Pro is updated (see the file comment).
	 *
	 * @param int $acc_id Accommodation (unused).
	 * @return bool
	 */
	function zxes_checkout_enabled( $acc_id = 0 ) {
		unset( $acc_id );
		return false;
	}
}
