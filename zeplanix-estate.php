<?php
/**
 * Plugin Name:       Zeplanix Estate – Real Estate Plugin: Property Listings, Vacation Rentals & Availability Calendar
 * Plugin URI:        https://zeplanix.com/estate/
 * Description:       Show properties for sale and rent on your WordPress site. Help visitors find a property and request a viewing.
 * Version:           1.0.8
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Zeplanix
 * Author URI:        https://zeplanix.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       zeplanix-estate
 * Domain Path:       /languages
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

define( 'ZXES_VERSION', '1.0.8' );
define( 'ZXES_FILE', __FILE__ );
define( 'ZXES_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZXES_URL', plugin_dir_url( __FILE__ ) );

/* Shared Zeplanix core: register this copy; the highest version on the site is loaded once. */
require_once ZXES_DIR . 'core/loader.php';
zeplanix_shared_core_register( '1.0.0', ZXES_DIR . 'core/bootstrap.php' );

require_once ZXES_DIR . 'includes/output.php';
require_once ZXES_DIR . 'includes/request.php';
require_once ZXES_DIR . 'includes/capabilities.php';
require_once ZXES_DIR . 'includes/post-types.php';
require_once ZXES_DIR . 'includes/install.php';
require_once ZXES_DIR . 'includes/settings.php';
require_once ZXES_DIR . 'includes/design.php';
require_once ZXES_DIR . 'includes/appearance.php';
require_once ZXES_DIR . 'includes/languages.php';
require_once ZXES_DIR . 'includes/data-removal.php';
require_once ZXES_DIR . 'includes/theme-integration.php';
require_once ZXES_DIR . 'includes/privacy.php';
require_once ZXES_DIR . 'includes/seo.php';
require_once ZXES_DIR . 'includes/photos.php';
require_once ZXES_DIR . 'includes/map.php';
require_once ZXES_DIR . 'includes/property.php';
require_once ZXES_DIR . 'includes/requests.php';
require_once ZXES_DIR . 'includes/booking-inventory.php';
require_once ZXES_DIR . 'includes/booking-availability.php';
require_once ZXES_DIR . 'includes/booking-requests.php';
require_once ZXES_DIR . 'includes/compat-addons.php';
/**
 * Extension point (1.0.0): add-ons load their modules here, in the place where they hook in best (Zeplanix Estate Pro
 * loads its Stay modules: online booking, payments, planner, calendar sync, vouchers, guest portal).
 */
do_action( 'zxes_load_modules' );
require_once ZXES_DIR . 'includes/direction-icons.php';
require_once ZXES_DIR . 'includes/frontend.php';
if ( is_admin() ) {
	require_once ZXES_DIR . 'includes/admin.php';
	require_once ZXES_DIR . 'includes/pages.php';
	require_once ZXES_DIR . 'includes/wizard.php';
	require_once ZXES_DIR . 'includes/demo.php';
	require_once ZXES_DIR . 'includes/booking-admin.php';
	do_action( 'zxes_load_admin_modules' ); // Admin screens of add-ons (Pro: payments, planner, calendar sync …).
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! defined( 'ZEPLANIX_CORE_VERSION' ) ) {
			return; // Core failed to load: stay inactive instead of fatal.
		}
		add_action( 'init', 'zxes_register_post_types' );
		add_action( 'init', 'zxes_load_main_variant', 0 );
		add_action( 'admin_init', 'zxes_maybe_upgrade' );
	},
	5
);

register_activation_hook( __FILE__, 'zxes_activate' );
register_deactivation_hook( __FILE__, 'zxes_deactivate' );
