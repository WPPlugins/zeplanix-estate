<?php
/**
 * Admin shell: own top-level menu with sections and icons, branded top bar, Start, Settings and setup wizard.
 * The Estate design is scoped to the plugin screens.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

const ZXES_MENU = 'zxes';

/** Line icons (24×24, stroke). */
function zxes_icon_paths() {
	return array(
		'home'     => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/><path d="M10 19.5v-5h4v5"/>',
		'building' => '<rect x="4" y="3" width="11" height="18" rx="1.5"/><path d="M15 9h4.5v12H15M7.5 7h4M7.5 11h4M7.5 15h4"/>',
		'plus'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
		'bed'      => '<path d="M3 18V7M3 14h18v4M21 14v-2.5A2.5 2.5 0 0 0 18.5 9H11v5"/><circle cx="7" cy="11" r="2"/>',
		'layers'   => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
		'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
		'wand'     => '<path d="m4 20 11-11M14 4v3M18.5 5.5l-2 2M20 10h-3M9 4l.7 1.6L11.3 6l-1.6.7L9 8.3l-.7-1.6L6.7 6l1.6-.4L9 4Z"/>',
		'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'inbox'    => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5.5 5h13L21 13v6H3v-6Z"/>',
		'brush'    => '<path d="M14 4l6 6-8.5 8.5a3 3 0 0 1-4.2 0l-1.8-1.8a3 3 0 0 1 0-4.2Z"/><path d="m4 20 3-3"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15L6 16ZM10 20a2 2 0 0 0 4 0"/>',
		'tag'      => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
		'crane'    => '<path d="M5 21V4l14 3M5 7h14M17 7v5M15 12h4v3h-4zM3 21h6"/>',
		'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M7.5 14h3M13.5 14h3M7.5 17.5h3"/>',
		'sync'     => '<path d="M19.5 9A8 8 0 0 0 5.2 7.2L3.5 9M4.5 15a8 8 0 0 0 14.3 1.8l1.7-1.8"/><path d="M3.5 4.5V9H8M20.5 19.5V15H16"/>',
		'card'     => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>',
		'pin'      => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
	);
}

function zxes_icon( $name ) {
	if ( 'arrow' === $name && function_exists( 'zxes_dir_icon' ) ) {
		return zxes_dir_icon( 'arrow-forward', 'zxes-i' );
	}
	$p = zxes_icon_paths();
	return isset( $p[ $name ] ) ? '<svg class="zxes-i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $p[ $name ] . '</svg>' : '';
}

function zxes_svg_kses() {
	return array(
		'svg'    => array( 'class' => true, 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'data-dir-icon' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
		'path'   => array( 'd' => true, 'transform' => true ),
		'circle' => array( 'cx' => true, 'cy' => true, 'r' => true ),
		'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ),
	);
}

/** 1.0.1: Estate mark (slanted house ring, drawn like the O of Zeplanix One) sized for the WordPress menu. WordPress recolours the fill. */
function zxes_menu_icon() {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-8 -65 302 302"><path fill="#a7aaad" fill-rule="evenodd" transform="matrix(1 0 -.5 1 86 0)" d="M 0,88 Q 0,74 12,65 L 84.0,8 Q 100.0,-4 116.0,8 L 188,65 Q 200,74 200,88 V 142 Q 200,172 170,172 H 30 Q 0,172 0,142 Z M 42,94 Q 42,87 48,83 L 94.0,50 Q 100.0,46 106.0,50 L 152,83 Q 158,87 158,94 V 122 Q 158,130 150,130 H 50 Q 42,130 42,122 Z"/></svg>';
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

function zxes_page_url( $page, array $args = array() ) {
	$url = add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	return $args ? zxes_view_url( $url ) : $url; // 1.0.5: state in the URL (step, saved) is read only with this nonce.
}

/** Capability to see the plugin at all: any of our capabilities. */
function zxes_menu_cap() {
	foreach ( array( 'zxes_manage_settings', 'edit_zxes_properties', 'edit_zxes_accommodations' ) as $cap ) {
		if ( current_user_can( $cap ) ) {
			return $cap;
		}
	}
	return 'zxes_manage_settings';
}

add_action(
	'admin_menu',
	function () {
		$brand = 'Zeplanix Estate';
		$label = '<span class="zxes-menu-wordmark">' . esc_html( $brand ) . '</span>';
		add_menu_page( $brand, $label, zxes_menu_cap(), ZXES_MENU, 'zxes_start_page', zxes_menu_icon(), 26 );
		add_submenu_page( ZXES_MENU, __( 'Start', 'zeplanix-estate' ), __( 'Start', 'zeplanix-estate' ), zxes_menu_cap(), ZXES_MENU, 'zxes_start_page' );
		if ( zxes_module_on( 'estate' ) ) {
			add_submenu_page( ZXES_MENU, __( 'New property', 'zeplanix-estate' ), __( 'New property', 'zeplanix-estate' ), 'create_zxes_properties', 'post-new.php?post_type=zxes_property' );
		}
		if ( zxes_module_on( 'stay' ) ) {
			add_submenu_page( ZXES_MENU, __( 'New accommodation', 'zeplanix-estate' ), __( 'New accommodation', 'zeplanix-estate' ), 'create_zxes_accommodations', 'post-new.php?post_type=zxes_accommodation' );
		}
		add_submenu_page( ZXES_MENU, __( 'Design', 'zeplanix-estate' ), __( 'Design', 'zeplanix-estate' ), 'zxes_manage_settings', 'zxes-design', 'zxes_design_page' );
		add_submenu_page( ZXES_MENU, __( 'Settings', 'zeplanix-estate' ), __( 'Settings', 'zeplanix-estate' ), 'zxes_manage_settings', 'zxes-settings', 'zxes_settings_page' );
		add_submenu_page( ZXES_MENU, __( 'Setup wizard', 'zeplanix-estate' ), __( 'Setup wizard', 'zeplanix-estate' ), 'zxes_manage_settings', 'zxes-setup', 'zxes_wizard_page' );
	},
	9
);

/* Order, sections and icons. The post-type lists are added by WordPress (show_in_menu = zxes). */
add_action(
	'admin_menu',
	function () {
		global $submenu;
		if ( empty( $submenu[ ZXES_MENU ] ) ) {
			return;
		}
		$order = array(
			ZXES_MENU                                   => array( 'home', 'overview' ),
			'edit.php?post_type=zxes_request'           => array( 'inbox', '' ),
			'edit.php?post_type=zxes_valuation'         => array( 'tag', '' ),
			'edit.php?post_type=zxes_alert'             => array( 'bell', '' ),
			'edit.php?post_type=zxes_property'          => array( 'building', 'estate' ),
			'post-new.php?post_type=zxes_property'      => array( 'plus', '' ),
			'edit.php?post_type=zxes_project'           => array( 'crane', '' ),
			'edit.php?post_type=zxes_office'            => array( 'pin', '' ),
			'edit.php?post_type=zxes_accommodation'     => array( 'bed', 'stay' ),
			'edit.php?post_type=zxes_unit_type'         => array( 'layers', '' ),
			'post-new.php?post_type=zxes_accommodation' => array( 'plus', '' ),
			'zxes-bookings'                             => array( 'calendar', '' ),
			'zxes-ical'                                 => array( 'sync', '' ), // 0.9.9.
			'zxes-payments'                             => array( 'card', '' ),
			'zxes-design'                               => array( 'brush', 'system' ),
			'zxes-settings'                             => array( 'gear', '' ),
			'zxes-setup'                                => array( 'wand', '' ),
			'zxes-pro'                                  => array( 'card', '' ), // 1.0.2: Pro licence page (Zeplanix Estate Pro 1.2.2).
		);
		$items = array();
		foreach ( $submenu[ ZXES_MENU ] as $it ) {
			$slug = $it[2];
			if ( ! isset( $order[ $slug ] ) ) {
				$items[ 900 + count( $items ) ] = $it;
				continue;
			}
			if ( in_array( $slug, array( 'edit.php?post_type=zxes_property', 'edit.php?post_type=zxes_project', 'edit.php?post_type=zxes_valuation', 'edit.php?post_type=zxes_alert' ), true ) && ! zxes_module_on( 'estate' ) ) {
				continue;
			}
			if ( in_array( $slug, array( 'edit.php?post_type=zxes_accommodation', 'edit.php?post_type=zxes_unit_type' ), true ) && ! zxes_module_on( 'stay' ) ) {
				continue;
			}
			$it[4] = trim( ( isset( $it[4] ) ? $it[4] : '' ) . ' zxes-m zxes-i-' . $order[ $slug ][0] . ( $order[ $slug ][1] ? ' zxes-sec zxes-sec-' . $order[ $slug ][1] : '' ) );
			$items[ array_search( $slug, array_keys( $order ), true ) ] = $it;
		}
		ksort( $items );
		$submenu[ ZXES_MENU ] = array_values( $items );
	},
	999
);

/* Labels for the post-type list items in the menu. */
add_filter(
	'register_post_type_args',
	function ( $args, $type ) {
		$all = array(
			'zxes_property'      => __( 'Properties', 'zeplanix-estate' ),
			'zxes_accommodation' => __( 'Accommodations', 'zeplanix-estate' ),
			'zxes_unit_type'     => __( 'Room and unit types', 'zeplanix-estate' ),
			'zxes_request'       => __( 'Requests', 'zeplanix-estate' ),
		);
		if ( isset( $all[ $type ] ) ) {
			$args['show_in_menu']         = ZXES_MENU;
			$args['labels']['all_items']  = $all[ $type ];
			$args['labels']['menu_name']  = $all[ $type ];
		}
		return $args;
	},
	10,
	2
);

/* Assets and the menu look (on every admin screen, because the menu is always visible). */
add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		/* 1.0.5: icons are in menu.css; the translated section labels go through menu.js (no text in CSS). */
		wp_enqueue_style( 'zxes-menu', ZXES_URL . 'assets/menu.css', array(), ZXES_VERSION );
		wp_enqueue_script( 'zxes-menu', ZXES_URL . 'assets/menu.js', array(), ZXES_VERSION, array( 'strategy' => 'defer' ) );
		wp_localize_script(
			'zxes-menu',
			'zxesMenu',
			array(
				'sec' => array(
					'overview' => __( 'Overview', 'zeplanix-estate' ),
					'estate'   => __( 'Sale and rent', 'zeplanix-estate' ),
					'stay'     => __( 'Stays', 'zeplanix-estate' ),
					'system'   => __( 'System', 'zeplanix-estate' ),
				),
			)
		);

		if ( preg_match( '/_page_zxes(?:-settings|-setup|-design|-bookings|-ical)?$/', $hook_suffix ) ) {
			wp_enqueue_style( 'zxes-admin', ZXES_URL . 'assets/admin.css', array(), ZXES_VERSION );
			$accent = sanitize_hex_color( (string) zxes_setting( 'accent' ) ) ?: zxes_settings_defaults()['accent'];
			wp_add_inline_style( 'zxes-admin', '.zxes{--zxes-acc:' . esc_attr( $accent ) . '}' );
			if ( '-design' === substr( $hook_suffix, -7 ) ) {
				wp_enqueue_script( 'zxes-design', apply_filters( 'zxes_design_script_url', ZXES_URL . 'assets/design-preview.js' ), array(), ZXES_VERSION, true );
			} elseif ( '-settings' === substr( $hook_suffix, -9 ) ) {
				wp_enqueue_script( 'zxes-photo-settings', ZXES_URL . 'assets/photo-settings.js', array(), ZXES_VERSION, true );
			}
		}
	}
);

/** Brand header rendered inside Estate's own pages. */
function zxes_brand_header() {
	echo '<div class="zxes-bar"><img class="zxes-logo" src="' . esc_url( ZXES_URL . 'assets/zeplanix-estate-pictogram-licht.svg' ) . '" alt="Zeplanix Estate"><small>v' . esc_html( ZXES_VERSION ) . '</small></div>';
}

/* Highlight the right menu item on post screens. */
add_filter(
	'parent_file',
	function ( $parent ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $s && in_array( $s->post_type, array( 'zxes_property', 'zxes_accommodation', 'zxes_unit_type', 'zxes_request', 'zxes_valuation', 'zxes_alert', 'zxes_project', 'zxes_office' ), true ) ) {
			return ZXES_MENU;
		}
		return $parent;
	}
);

/*
 * 1.0.5: after activation, one dismissible notice on the Plugins screen points to the wizard (no redirect).
 * It disappears when the wizard is done, and after one week at the latest.
 */
add_action(
	'admin_notices',
	function () {
		$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $sc || 'plugins' !== $sc->id || ! get_transient( 'zxes_setup_notice' ) || ! current_user_can( 'zxes_manage_settings' ) ) {
			return;
		}
		if ( zxes_setting( 'wizard_done' ) ) {
			delete_transient( 'zxes_setup_notice' );
			return;
		}
		/* 1.0.6: "Not now" hides it for good (the X of is-dismissible only hides it until the next page). */
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=zxes_hide_setup_notice' ), 'zxes_hide_setup_notice' );
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Welcome to Zeplanix Estate', 'zeplanix-estate' ) . '</strong> ' . esc_html__( 'Set up your offer and design for your first property or accommodation.', 'zeplanix-estate' ) . '</p><p><a class="button button-primary" href="' . esc_url( zxes_page_url( 'zxes-setup' ) ) . '">' . esc_html__( 'Start the setup wizard', 'zeplanix-estate' ) . '</a> <a class="button-link" href="' . esc_url( $hide ) . '">' . esc_html__( 'Not now', 'zeplanix-estate' ) . '</a></p></div>';
	}
);

add_action(
	'admin_post_zxes_hide_setup_notice',
	function () {
		if ( ! current_user_can( 'zxes_manage_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_hide_setup_notice' );
		delete_transient( 'zxes_setup_notice' );
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}
);

/* Link "Start" in the plugin list. */
add_filter(
	'plugin_action_links_' . plugin_basename( ZXES_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( zxes_page_url( zxes_setting( 'wizard_done' ) ? ZXES_MENU : 'zxes-setup' ) ) . '">' . esc_html( zxes_setting( 'wizard_done' ) ? __( 'Start', 'zeplanix-estate' ) : __( 'Setup wizard', 'zeplanix-estate' ) ) . '</a>' );
		return $links;
	}
);

/**
 * 1.0.0: online booking and payments moved to Zeplanix Estate Pro (Stay). A site that took online bookings before
 * (Stripe keys or confirmed bookings) but runs without a matching Pro gets one clear notice, so guests are not left
 * without a checkout. Bookings, vouchers and settings stay in the database.
 * 1.0.4: an active Pro older than zxes_addon_min_version() always gets the notice (its online checkout is paused).
 */
function zxes_stay_moved_notice_needed() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return false;
	}
	if ( zxes_addon_outdated() ) {
		return true;
	}
	if ( defined( 'ZXESP_STAY' ) ) {
		return false;
	}
	$stripe = get_option( 'zxes_stripe' );
	if ( is_array( $stripe ) && ( ! empty( $stripe['sk'] ) || ! empty( $stripe['pk'] ) ) ) {
		return true;
	}
	global $wpdb;
	if ( (int) get_option( 'zxes_db_version', 0 ) < 1 ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table, one cheap check for an admin notice on a few screens.
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE status = 'confirmed' AND source = 'direct' LIMIT 1", zxes_table( 'bookings' ) ) );
}

add_action(
	'admin_notices',
	function () {
		/* 1.0.6: only on the Plugins screen and Estate's own screens (not the dashboard), and it can be hidden. */
		$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $sc || ( 'plugins' !== $sc->id && false === strpos( (string) $sc->id, 'zxes' ) ) ) {
			return;
		}
		if ( zxes_addon_min_version() === (string) get_user_meta( get_current_user_id(), 'zxes_stay_notice_hidden', true ) ) {
			return;
		}
		if ( zxes_stay_moved_notice_needed() ) {
			$hide = wp_nonce_url( admin_url( 'admin-post.php?action=zxes_hide_stay_notice' ), 'zxes_hide_stay_notice' );
			/* translators: %s: version number of Zeplanix Estate Pro, e.g. 1.4.1. */
			echo '<div class="notice notice-warning zxes-stay-moved"><p>' . esc_html( sprintf( __( 'Online booking and payments are now part of Estate Pro + Stay. Install Zeplanix Estate Pro %s or later, or update to it, so guests can keep booking and paying online.', 'zeplanix-estate' ), zxes_addon_min_version() ) ) . '</p><p><a class="button-link" href="' . esc_url( $hide ) . '">' . esc_html__( 'Hide this notice', 'zeplanix-estate' ) . '</a></p></div>';
		}
	}
);

add_action(
	'admin_post_zxes_hide_stay_notice',
	function () {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'zeplanix-estate' ), 403 );
		}
		check_admin_referer( 'zxes_hide_stay_notice' );
		update_user_meta( get_current_user_id(), 'zxes_stay_notice_hidden', zxes_addon_min_version() );
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}
);
