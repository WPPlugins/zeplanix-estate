<?php
/**
 * Settings (option zxes_settings), countries, currencies and profiles.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Business profiles chosen in the setup wizard. [module, label, description] */
function zxes_profiles() {
	return array(
		'sale'     => array( 'estate', __( 'Property for sale', 'zeplanix-estate' ), __( 'Houses, apartments, land and commercial property.', 'zeplanix-estate' ) ),
		'rent'     => array( 'estate', __( 'Long-term rental', 'zeplanix-estate' ), __( 'Homes and apartments rented per month.', 'zeplanix-estate' ) ),
		'newbuild' => array( 'estate', __( 'New-build projects', 'zeplanix-estate' ), __( 'Projects with buildings, floors and units.', 'zeplanix-estate' ) ),
		'hotel'    => array( 'stay', __( 'Hotel', 'zeplanix-estate' ), __( 'Hotels and aparthotels with room types.', 'zeplanix-estate' ) ),
		'bnb'      => array( 'stay', __( 'B&B or guest rooms', 'zeplanix-estate' ), __( 'A house with a few rooms, often with breakfast.', 'zeplanix-estate' ) ),
		'holiday'  => array( 'stay', __( 'Holiday home or apartment', 'zeplanix-estate' ), __( 'One or more self-contained homes, booked as a whole.', 'zeplanix-estate' ) ),
		'park'     => array( 'stay', __( 'Holiday park or resort', 'zeplanix-estate' ), __( 'A park with chalets, lodges or cottages.', 'zeplanix-estate' ) ),
		'camping'  => array( 'stay', __( 'Camping and glamping', 'zeplanix-estate' ), __( 'Pitches, camper spots, tents and cabins.', 'zeplanix-estate' ) ),
	);
}

/** Supported countries with their default currency. */
function zxes_countries() {
	return array(
		'BE' => array( __( 'Belgium', 'zeplanix-estate' ), 'EUR' ),
		'NL' => array( __( 'Netherlands', 'zeplanix-estate' ), 'EUR' ),
		'LU' => array( __( 'Luxembourg', 'zeplanix-estate' ), 'EUR' ),
		'DE' => array( __( 'Germany', 'zeplanix-estate' ), 'EUR' ),
		'FR' => array( __( 'France', 'zeplanix-estate' ), 'EUR' ),
		'ES' => array( __( 'Spain', 'zeplanix-estate' ), 'EUR' ),
		'IT' => array( __( 'Italy', 'zeplanix-estate' ), 'EUR' ),
		'PT' => array( __( 'Portugal', 'zeplanix-estate' ), 'EUR' ),
		'AT' => array( __( 'Austria', 'zeplanix-estate' ), 'EUR' ),
		'PL' => array( __( 'Poland', 'zeplanix-estate' ), 'PLN' ),
		'CZ' => array( __( 'Czechia', 'zeplanix-estate' ), 'CZK' ),
		'HR' => array( __( 'Croatia', 'zeplanix-estate' ), 'EUR' ),
		'SE' => array( __( 'Sweden', 'zeplanix-estate' ), 'SEK' ),
		'CH' => array( __( 'Switzerland', 'zeplanix-estate' ), 'CHF' ),
		'GB' => array( __( 'United Kingdom', 'zeplanix-estate' ), 'GBP' ),
		'TR' => array( __( 'Türkiye', 'zeplanix-estate' ), 'TRY' ),
		'AE' => array( __( 'United Arab Emirates', 'zeplanix-estate' ), 'AED' ),
		'US' => array( __( 'United States', 'zeplanix-estate' ), 'USD' ),
	);
}

/** Currencies offered in settings. */
function zxes_currencies() {
	return array( 'EUR', 'GBP', 'CHF', 'PLN', 'CZK', 'SEK', 'TRY', 'AED', 'USD' );
}

/** Defaults; the country is guessed from the site language. */
function zxes_settings_defaults() {
	$loc     = strtoupper( substr( (string) get_locale(), -2 ) );
	$country = isset( zxes_countries()[ $loc ] ) ? $loc : 'BE';
	$d       = array(
		'profiles'    => array(),
		'country'     => $country,
		'currency'    => zxes_countries()[ $country ][1],
		'units'       => in_array( $country, array( 'GB', 'US' ), true ) ? 'imperial' : 'metric',
		'company'     => (string) get_bloginfo( 'name' ),
		'email'       => (string) get_option( 'admin_email' ),
		'phone'       => '',
		'accent'      => '#1D1D1F',
		'wizard_done' => 0,
		'theme'       => 'baksteenhof',
		'card_style'  => '',
	);
	return (array) apply_filters( 'zxes_settings_defaults', $d );
}

/** All settings, merged with defaults. */
function zxes_settings() {
	$s = get_option( 'zxes_settings', array() );
	return array_merge( zxes_settings_defaults(), is_array( $s ) ? $s : array() );
}

function zxes_setting( $key ) {
	if ( 'width' === $key && function_exists( 'zxes_preview_state' ) && zxes_preview_state() ) {
		return zxes_preview_state()['width'];
	}
	$s = zxes_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

/**
 * Validate and store a partial update.
 *
 * @param array $in Raw values (already unslashed).
 */
function zxes_save_settings( array $in ) {
	$s = zxes_settings();
	if ( isset( $in['profiles'] ) ) {
		$s['profiles'] = array_values( array_intersect( array_map( 'sanitize_key', (array) $in['profiles'] ), array_keys( zxes_profiles() ) ) );
	}
	if ( isset( $in['country'] ) && isset( zxes_countries()[ $in['country'] ] ) ) {
		$s['country'] = $in['country'];
	}
	if ( isset( $in['currency'] ) && in_array( $in['currency'], zxes_currencies(), true ) ) {
		$s['currency'] = $in['currency'];
	}
	if ( isset( $in['units'] ) && in_array( $in['units'], array( 'metric', 'imperial' ), true ) ) {
		$s['units'] = $in['units'];
	}
	foreach ( array( 'company', 'phone' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$s[ $k ] = sanitize_text_field( (string) $in[ $k ] );
		}
	}
	if ( isset( $in['email'] ) ) {
		$s['email'] = is_email( $in['email'] ) ? sanitize_email( $in['email'] ) : $s['email'];
	}
	if ( isset( $in['accent'] ) && sanitize_hex_color( $in['accent'] ) ) {
		$s['accent'] = sanitize_hex_color( $in['accent'] );
	}
	if ( isset( $in['theme'] ) && function_exists( 'zxes_themes' ) && isset( zxes_themes()[ $in['theme'] ] ) ) {
		$s['theme'] = $in['theme'];
	}
	if ( isset( $in['card_style'] ) && function_exists( 'zxes_card_styles' ) && ( '' === $in['card_style'] || isset( zxes_card_styles()[ $in['card_style'] ] ) ) ) {
		$s['card_style'] = $in['card_style'];
	}
	if ( function_exists( 'zxes_can_edit_pro' ) && ! zxes_can_edit_pro() ) {
		/* Option B: after the subscription ended the saved Pro design stays, but only free choices can be made. */
		$old = zxes_settings();
		if ( $s['theme'] !== $old['theme'] && ! in_array( $s['theme'], zxes_free_themes(), true ) ) {
			$s['theme'] = $old['theme'];
		}
		if ( $s['card_style'] !== $old['card_style'] && '' !== $s['card_style'] ) {
			$s['card_style'] = $old['card_style'];
		}
	}
	if ( isset( $in['photos'] ) && is_array( $in['photos'] ) ) {
		$s['photos'] = array_replace( zxes_photo_sanitize( $s['photos'] ?? array() ), zxes_photo_sanitize( $in['photos'] ) );
	}
	if ( isset( $in['width'] ) && in_array( $in['width'], array( 'full', 'theme' ), true ) ) {
		$s['width'] = $in['width'];
	}
	if ( isset( $in['wizard_done'] ) ) {
		$s['wizard_done'] = (int) (bool) $in['wizard_done'];
	}
	$old = zxes_settings();
	$s   = (array) apply_filters( 'zxes_sanitize_settings', $s, $in );
	update_option( 'zxes_settings', $s, false );
	do_action( 'zxes_settings_saved', $s, $old );
	return $s;
}

/** Which modules are on (estate, stay). Before the wizard both are on, so nothing is hidden. */
function zxes_module_on( $module ) {
	$p = (array) zxes_setting( 'profiles' );
	if ( ! $p ) {
		return true;
	}
	foreach ( $p as $key ) {
		if ( isset( zxes_profiles()[ $key ] ) && zxes_profiles()[ $key ][0] === $module ) {
			return true;
		}
	}
	return false;
}
