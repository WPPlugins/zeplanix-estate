<?php
/**
 * Post types: property (Estate), accommodation and unit type (Stay).
 * Content lives in posts; mutable booking data lives in own tables (see install.php).
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** URL slugs from the site language (not the user language), so links never change per user. Filter: zxes_slugs. */
function zxes_slugs() {
	$map = array(
		'nl' => array( 'pand', 'verblijf' ),
		'fr' => array( 'bien', 'sejour' ),
		'de' => array( 'immobilie', 'unterkunft' ),
		'es' => array( 'inmueble', 'alojamiento' ),
		'it' => array( 'immobile', 'alloggio' ),
		'pl' => array( 'nieruchomosc', 'nocleg' ),
	);
	$l = substr( (string) ( get_option( 'WPLANG' ) ? get_option( 'WPLANG' ) : 'en_US' ), 0, 2 ); // Site language, not the per-request locale of multilingual plugins.
	$s = isset( $map[ $l ] ) ? $map[ $l ] : array( 'property', 'stay' );
	return (array) apply_filters( 'zxes_slugs', array( 'property' => $s[0], 'stay' => $s[1] ) );
}

function zxes_register_post_types() {
	$slugs = zxes_slugs();
	$caps = zxes_capability_types();

	register_post_type(
		'zxes_property',
		array(
			'labels'          => array(
				'name'          => __( 'Properties', 'zeplanix-estate' ),
				'singular_name' => __( 'Property', 'zeplanix-estate' ),
				'add_new_item'  => __( 'Add property', 'zeplanix-estate' ),
				'edit_item'     => __( 'Edit property', 'zeplanix-estate' ),
			),
			'public'          => true,
			'show_in_rest'    => true,
			'has_archive'     => false,
			'rewrite'         => array(
				'slug'       => sanitize_title( $slugs['property'] ),
				'with_front' => false,
			),
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'capability_type' => $caps['zxes_property'],
			'map_meta_cap'    => true,
			'menu_icon'       => 'dashicons-admin-home',
		)
	);

	register_post_type(
		'zxes_accommodation',
		array(
			'labels'          => array(
				'name'          => __( 'Accommodations', 'zeplanix-estate' ),
				'singular_name' => __( 'Accommodation', 'zeplanix-estate' ),
				'add_new_item'  => __( 'Add accommodation', 'zeplanix-estate' ),
				'edit_item'     => __( 'Edit accommodation', 'zeplanix-estate' ),
			),
			'public'          => true,
			'show_in_rest'    => true,
			'has_archive'     => false,
			'rewrite'         => array(
				'slug'       => sanitize_title( $slugs['stay'] ),
				'with_front' => false,
			),
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'capability_type' => $caps['zxes_accommodation'],
			'map_meta_cap'    => true,
			'menu_icon'       => 'dashicons-palmtree',
		)
	);

	/* A unit type belongs to one accommodation (post_parent) and is shown on the accommodation page. */
	register_post_type(
		'zxes_unit_type',
		array(
			'labels'          => array(
				'name'          => __( 'Room and unit types', 'zeplanix-estate' ),
				'singular_name' => __( 'Room or unit type', 'zeplanix-estate' ),
				'add_new_item'  => __( 'Add room or unit type', 'zeplanix-estate' ),
				'edit_item'     => __( 'Edit room or unit type', 'zeplanix-estate' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => 'zxes',
			'show_in_rest'        => true,
			'hierarchical'        => false,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'capability_type'     => $caps['zxes_unit_type'],
			'map_meta_cap'        => true,
			'exclude_from_search' => true,
		)
	);
}
