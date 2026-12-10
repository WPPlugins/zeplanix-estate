<?php
/**
 * Own capabilities. Nothing in Estate relies on the generic edit_posts capability,
 * so Contributors and Authors get no access unless a site owner grants it on purpose.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Capability types per post type (singular, plural). */
function zxes_capability_types() {
	return array(
		'zxes_property'      => array( 'zxes_property', 'zxes_properties' ),
		'zxes_accommodation' => array( 'zxes_accommodation', 'zxes_accommodations' ),
		'zxes_unit_type'     => array( 'zxes_unit_type', 'zxes_unit_types' ),
	);
}

/** Primitive capabilities WordPress derives from a capability type. */
function zxes_primitive_caps( $single, $plural ) {
	return array(
		"edit_{$plural}",
		"edit_others_{$plural}",
		"publish_{$plural}",
		"read_private_{$plural}",
		"delete_{$plural}",
		"delete_private_{$plural}",
		"delete_published_{$plural}",
		"delete_others_{$plural}",
		"edit_private_{$plural}",
		"edit_published_{$plural}",
		"create_{$plural}",
	);
}

/** Extra capabilities for inbox, bookings and settings. */
function zxes_extra_caps() {
	return array( 'zxes_read_leads', 'zxes_manage_bookings', 'zxes_manage_settings', 'zxes_manage_portal', 'zxes_portal_reception', 'zxes_manage_vouchers', 'zxes_cleaning_read' );
}

/** All capabilities of the plugin. */
function zxes_all_caps() {
	$caps = zxes_extra_caps();
	foreach ( zxes_capability_types() as $pair ) {
		$caps = array_merge( $caps, zxes_primitive_caps( $pair[0], $pair[1] ) );
	}
	return $caps;
}

/**
 * Give the Administrator every capability. Other roles are filterable (zxes_roles) and get nothing by default.
 */
function zxes_grant_caps() {
	$roles = (array) apply_filters( 'zxes_roles', array( 'administrator' ) );
	foreach ( $roles as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		foreach ( zxes_all_caps() as $cap ) {
			$role->add_cap( $cap );
		}
	}
}

/** Remove the plugin capabilities from every role (used by uninstall). */
function zxes_revoke_caps() {
	foreach ( wp_roles()->role_objects as $role ) {
		foreach ( zxes_all_caps() as $cap ) {
			$role->remove_cap( $cap );
		}
	}
}
