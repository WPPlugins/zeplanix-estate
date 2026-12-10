<?php
/**
 * Property data: schema, editor box, validation and getters.
 * Money is stored in minor units with an ISO currency. An empty field means "unknown" and is never shown as 0.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Field schema: key => [type, label]. */
function zxes_property_fields() {
	return array(
		'mode'       => array( 'choice', __( 'Offer', 'zeplanix-estate' ) ),
		'status'     => array( 'choice', __( 'Status', 'zeplanix-estate' ) ),
		'kind'       => array( 'choice', __( 'Property type', 'zeplanix-estate' ) ),
		'reference'  => array( 'text', __( 'Reference', 'zeplanix-estate' ) ),
		'price'      => array( 'money', __( 'Price', 'zeplanix-estate' ) ),
		'currency'   => array( 'currency', __( 'Currency', 'zeplanix-estate' ) ),
		'street'     => array( 'text', __( 'Street and number (private)', 'zeplanix-estate' ) ),
		'postcode'   => array( 'text', __( 'Postcode', 'zeplanix-estate' ) ),
		'town'       => array( 'text', __( 'Town', 'zeplanix-estate' ) ),
		'country'    => array( 'country', __( 'Country', 'zeplanix-estate' ) ),
		'bedrooms'   => array( 'int', __( 'Bedrooms', 'zeplanix-estate' ) ),
		'bathrooms'  => array( 'int', __( 'Bathrooms', 'zeplanix-estate' ) ),
		'living'     => array( 'int', __( 'Living area (m²)', 'zeplanix-estate' ) ),
		'plot'       => array( 'int', __( 'Plot area (m²)', 'zeplanix-estate' ) ),
		'year'       => array( 'int', __( 'Year built', 'zeplanix-estate' ) ),
		'energy'     => array( 'energy', __( 'Energy label', 'zeplanix-estate' ) ),
		'energy_val' => array( 'int', __( 'Energy score (kWh/m² per year)', 'zeplanix-estate' ) ),
		'gallery'    => array( 'gallery', __( 'Photos', 'zeplanix-estate' ) ),
		'building'   => array( 'choice', __( 'Building type', 'zeplanix-estate' ), 'features' ),
		'garden'     => array( 'yesno', __( 'Garden', 'zeplanix-estate' ), 'features' ),
		'terrace'    => array( 'yesno', __( 'Terrace', 'zeplanix-estate' ), 'features' ),
		'parking'    => array( 'yesno', __( 'Parking or garage', 'zeplanix-estate' ), 'features' ),
		'solar'      => array( 'yesno', __( 'Solar panels', 'zeplanix-estate' ), 'features' ),
		'newbuild'   => array( 'yesno', __( 'New build', 'zeplanix-estate' ), 'features' ),
		'investment' => array( 'yesno', __( 'Investment property', 'zeplanix-estate' ), 'features' ),
		'available'  => array( 'date', __( 'Available from', 'zeplanix-estate' ), 'features' ),
		'video'      => array( 'url', __( 'Video (link)', 'zeplanix-estate' ), 'features' ),
		'highlights' => array( 'lines', __( 'Highlights (one per line)', 'zeplanix-estate' ), 'features' ),
		'epc_code'   => array( 'text', __( 'EPC certificate number', 'zeplanix-estate' ), 'legal' ),
		'cadastral'  => array( 'int', __( 'Cadastral income (per year)', 'zeplanix-estate' ), 'legal' ),
		'permit'     => array( 'yesno', __( 'Planning permission', 'zeplanix-estate' ), 'legal' ),
		'subdivision' => array( 'yesno', __( 'Subdivision permit', 'zeplanix-estate' ), 'legal' ),
		'zoning'     => array( 'text', __( 'Zoning', 'zeplanix-estate' ), 'legal' ),
		'preemption' => array( 'yesno', __( 'Right of pre-emption', 'zeplanix-estate' ), 'legal' ),
		'summons'    => array( 'yesno', __( 'Planning summons or court order', 'zeplanix-estate' ), 'legal' ),
		'flood'      => array( 'choice', __( 'Flood risk', 'zeplanix-estate' ), 'legal' ),
		'flood_score' => array( 'text', __( 'Flood scores (P-score / G-score)', 'zeplanix-estate' ), 'legal' ),
		'asbestos'   => array( 'choice', __( 'Asbestos certificate', 'zeplanix-estate' ), 'legal' ),
		'lat'        => array( 'geo', __( 'Latitude', 'zeplanix-estate' ), 'location' ),
		'lng'        => array( 'geo', __( 'Longitude', 'zeplanix-estate' ), 'location' ),
		'geo_show'   => array( 'choice', __( 'Show on the map', 'zeplanix-estate' ), 'location', __( 'As in Settings', 'zeplanix-estate' ) ),
	);
}

function zxes_property_groups() {
	return array(
		''         => __( 'Property details', 'zeplanix-estate' ),
		'features' => __( 'Features', 'zeplanix-estate' ),
		'legal'    => __( 'Mandatory information', 'zeplanix-estate' ),
		'location' => __( 'Location on the map', 'zeplanix-estate' ),
	);
}

function zxes_property_choices( $key ) {
	switch ( $key ) {
		case 'mode':
			return array( 'sale' => __( 'For sale', 'zeplanix-estate' ), 'rent' => __( 'For rent', 'zeplanix-estate' ) );
		case 'status':
			return array( 'available' => __( 'Available', 'zeplanix-estate' ), 'option' => __( 'Under option', 'zeplanix-estate' ), 'sold' => __( 'Sold', 'zeplanix-estate' ), 'rented' => __( 'Rented', 'zeplanix-estate' ) );
		case 'kind':
			return array( 'house' => __( 'House', 'zeplanix-estate' ), 'villa' => __( 'Villa', 'zeplanix-estate' ), 'apartment' => __( 'Apartment', 'zeplanix-estate' ), 'land' => __( 'Building land', 'zeplanix-estate' ), 'commercial' => __( 'Commercial property', 'zeplanix-estate' ), 'garage' => __( 'Garage or parking', 'zeplanix-estate' ) );
		case 'building':
			return array( 'detached' => __( 'Detached', 'zeplanix-estate' ), 'semi' => __( 'Semi-detached', 'zeplanix-estate' ), 'terraced' => __( 'Terraced', 'zeplanix-estate' ) );
		case 'flood':
			return array( 'none' => __( 'Not in a flood-risk area', 'zeplanix-estate' ), 'possible' => __( 'Possible flood risk', 'zeplanix-estate' ), 'effective' => __( 'Flood-risk area', 'zeplanix-estate' ) );
		case 'asbestos':
			return array( 'yes' => __( 'Available', 'zeplanix-estate' ), 'no' => __( 'Not yet available', 'zeplanix-estate' ), 'na' => __( 'Not required', 'zeplanix-estate' ) );
		case 'geo_show':
			return array( 'exact' => __( 'Exact location', 'zeplanix-estate' ), 'area' => __( 'Approximate area only', 'zeplanix-estate' ), 'hidden' => __( 'Do not show', 'zeplanix-estate' ) );
		case 'yesno':
			return array( 'yes' => __( 'Yes', 'zeplanix-estate' ), 'no' => __( 'No', 'zeplanix-estate' ) );
		case 'energy':
			return array_combine( array( 'A++++', 'A+++', 'A++', 'A+', 'A', 'B', 'C', 'D', 'E', 'F', 'G' ), array( 'A++++', 'A+++', 'A++', 'A+', 'A', 'B', 'C', 'D', 'E', 'F', 'G' ) );
	}
	return array();
}

/** Raw stored value ('' = unknown). */
function zxes_prop( $id, $key ) {
	$v = get_post_meta( $id, '_zxes_' . $key, true );
	return is_scalar( $v ) ? (string) $v : '';
}

/** Price as Money or null. */
function zxes_prop_money( $id ) {
	$minor = zxes_prop( $id, 'price' );
	if ( '' === $minor || ! class_exists( '\Zeplanix\Core\Money' ) ) {
		return null;
	}
	$cur = zxes_prop( $id, 'currency' );
	return new \Zeplanix\Core\Money( (int) $minor, '' !== $cur ? $cur : (string) zxes_setting( 'currency' ) );
}

/** Gallery attachment IDs (featured image first). */
function zxes_prop_gallery( $id ) {
	$ids = array_filter( array_map( 'absint', explode( ',', zxes_prop( $id, 'gallery' ) ) ) );
	$f   = (int) get_post_thumbnail_id( $id );
	if ( $f ) {
		array_unshift( $ids, $f );
	}
	return array_values( array_unique( $ids ) );
}

/* ---------- editor ---------- */
add_action(
	'add_meta_boxes_zxes_property',
	function () {
		add_meta_box( 'zxes-property', __( 'Property details', 'zeplanix-estate' ), 'zxes_property_box', 'zxes_property', 'normal', 'high' );
	}
);

function zxes_property_box( $post ) {
	wp_nonce_field( 'zxes_property_' . $post->ID, 'zxes_property_nonce' );
	wp_enqueue_media();
	echo '<div class="zxes-pbox">';
	$grp = '';
	foreach ( zxes_property_fields() as $k => $f ) {
		$v  = zxes_prop( $post->ID, $k );
		$id = 'zxes-f-' . $k;
		$fg = isset( $f[2] ) ? $f[2] : '';
		if ( $fg !== $grp ) {
			$grp = $fg;
			echo '<h3 class="zxes-pgh">' . esc_html( zxes_property_groups()[ $fg ] ) . '</h3>';
		}
		echo '<p class="zxes-pf zxes-pf-' . esc_attr( $k ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[1] ) . '</label>';
		switch ( $f[0] ) {
			case 'choice':
			case 'energy':
				$opts = zxes_property_choices( 'energy' === $f[0] ? 'energy' : $k );
				echo '<select id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']"><option value="">' . esc_html( isset( $f[3] ) ? $f[3] : __( 'Unknown', 'zeplanix-estate' ) ) . '</option>';
				foreach ( $opts as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( $v, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'currency':
				echo '<select id="' . esc_attr( $id ) . '" name="zxes_p[currency]">';
				foreach ( zxes_currencies() as $c ) {
					echo '<option value="' . esc_attr( $c ) . '"' . selected( '' !== $v ? $v : zxes_setting( 'currency' ), $c, false ) . '>' . esc_html( $c ) . '</option>';
				}
				echo '</select>';
				break;
			case 'country':
				echo '<select id="' . esc_attr( $id ) . '" name="zxes_p[country]">';
				foreach ( zxes_countries() as $code => $c ) {
					echo '<option value="' . esc_attr( $code ) . '"' . selected( '' !== $v ? $v : zxes_setting( 'country' ), $code, false ) . '>' . esc_html( $c[0] ) . '</option>';
				}
				echo '</select>';
				break;
			case 'money':
				$m = zxes_prop_money( $post->ID );
				$s = $m ? number_format_i18n( $m->minor() / ( 10 ** \Zeplanix\Core\Money::exponent( $m->currency() ) ), 0 === $m->minor() % 100 ? 0 : 2 ) : '';
				echo '<input type="text" inputmode="decimal" id="' . esc_attr( $id ) . '" name="zxes_p[price]" value="' . esc_attr( $s ) . '" placeholder="' . esc_attr__( 'e.g. 395.000 or 1.250', 'zeplanix-estate' ) . '"><small>' . esc_html__( 'Sale: total price. Rent: per month.', 'zeplanix-estate' ) . '</small>';
				break;
			case 'int':
				echo '<input type="number" min="0" step="1" id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
				break;
			case 'yesno':
				echo '<select id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']"><option value="">' . esc_html__( 'Unknown', 'zeplanix-estate' ) . '</option>';
				foreach ( zxes_property_choices( 'yesno' ) as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( $v, $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'lines':
				echo '<textarea id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" rows="4" maxlength="800">' . esc_textarea( $v ) . '</textarea>';
				break;
			case 'date':
				echo '<input type="date" id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
				break;
			case 'geo':
				echo '<input type="text" inputmode="decimal" id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( 'lat' === $k ? '51.054342' : '3.717424' ) . '" data-zxes-geo="' . esc_attr( $k ) . '">';
				break;
			case 'url':
				echo '<input type="url" id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '" placeholder="https://">';
				break;
			case 'gallery':
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="zxes_p[gallery]" value="' . esc_attr( $v ) . '" data-zxes-gallery><span class="zxes-gal" data-zxes-gal>';
				foreach ( array_filter( array_map( 'absint', explode( ',', $v ) ) ) as $aid ) {
					echo wp_get_attachment_image( $aid, 'thumbnail' );
				}
				echo '</span><button type="button" class="button" data-zxes-gal-add>' . esc_html__( 'Choose photos', 'zeplanix-estate' ) . '</button> <small>' . esc_html__( 'The featured image is shown first.', 'zeplanix-estate' ) . '</small>';
				break;
			default:
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="zxes_p[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '" maxlength="120">';
		}
		echo '</p>';
	}
	do_action( 'zxes_property_box_end', $post );
	echo '</div><p class="description">' . esc_html__( 'Leave a field empty when it is unknown. Unknown values are not shown on your website.', 'zeplanix-estate' ) . '</p>';
	wp_enqueue_script( 'zxes-property-gallery', ZXES_URL . 'assets/property-gallery.js', array( 'jquery' ), ZXES_VERSION, true ); // 1.0.6: script file instead of inline JS.
	wp_enqueue_style( 'zxes-property-admin', ZXES_URL . 'assets/property-admin.css', array(), ZXES_VERSION );
}

add_action(
	'save_post_zxes_property',
	function ( $post_id ) {
		/* 1.0.6: separate, simple checks: the field, the nonce, then the capability. */
		if ( ! isset( $_POST['zxes_property_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['zxes_property_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'zxes_property_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$in = isset( $_POST['zxes_p'] ) && is_array( $_POST['zxes_p'] ) ? map_deep( wp_unslash( $_POST['zxes_p'] ), 'sanitize_textarea_field' ) : array();
		zxes_save_property( $post_id, $in );
	}
);

/**
 * Validate and store property fields. Invalid input is ignored (the old value stays).
 *
 * @param int   $post_id Post ID.
 * @param array $in      Raw values.
 * @return array Errors (field keys).
 */
function zxes_save_property( $post_id, array $in ) {
	$err   = array();
	$old_p = zxes_prop( $post_id, 'price' );
	$cur = isset( $in['currency'] ) && in_array( $in['currency'], zxes_currencies(), true ) ? $in['currency'] : (string) zxes_setting( 'currency' );
	foreach ( zxes_property_fields() as $k => $f ) {
		if ( ! array_key_exists( $k, $in ) ) {
			continue;
		}
		$raw = is_scalar( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
		if ( '' === $raw ) {
			delete_post_meta( $post_id, '_zxes_' . $k );
			continue;
		}
		$val = null;
		switch ( $f[0] ) {
			case 'choice':
			case 'energy':
				$val = isset( zxes_property_choices( 'energy' === $f[0] ? 'energy' : $k )[ $raw ] ) ? $raw : null;
				break;
			case 'currency':
				$val = $cur;
				break;
			case 'country':
				$val = isset( zxes_countries()[ $raw ] ) ? $raw : null;
				break;
			case 'money':
				$m   = \Zeplanix\Core\Money::parse( $raw, $cur );
				$val = $m ? (string) $m->minor() : null;
				break;
			case 'int':
				$val = preg_match( '/^[0-9]+$/', (string) $raw ) && strlen( $raw ) < 8 ? (string) (int) $raw : null;
				break;
			case 'yesno':
				$val = in_array( $raw, array( 'yes', 'no' ), true ) ? $raw : null;
				break;
			case 'lines':
				$val = implode( "\n", array_slice( array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( $raw ) ) ) ), 0, 8 ) );
				break;
			case 'date':
				$d   = DateTime::createFromFormat( '!Y-m-d', $raw );
				$val = $d && $d->format( 'Y-m-d' ) === $raw ? $raw : null;
				break;
			case 'geo':
				$n   = str_replace( ',', '.', $raw );
				$lim = 'lat' === $k ? 90 : 180;
				$val = preg_match( '/^-?\d{1,3}(\.\d{1,12})?$/', $n ) && abs( (float) $n ) <= $lim && 0.0 !== (float) $n ? number_format( (float) $n, 6, '.', '' ) : null;
				break;
			case 'url':
				$u   = esc_url_raw( $raw, array( 'https', 'http' ) );
				$val = '' !== $u ? $u : null;
				break;
			case 'gallery':
				$ids = array();
				foreach ( explode( ',', $raw ) as $a ) {
					$a = absint( $a );
					if ( $a && wp_attachment_is_image( $a ) && current_user_can( 'read_post', $a ) ) {
						$ids[] = $a;
					}
				}
				$val = implode( ',', array_slice( array_unique( $ids ), 0, 40 ) );
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		if ( null === $val ) {
			$err[] = $k;
			continue;
		}
		update_post_meta( $post_id, '_zxes_' . $k, $val );
	}
	/* Price history: a lower price shows "Price reduced" for 30 days; a higher price clears it. */
	$new_p = zxes_prop( $post_id, 'price' );
	if ( '' !== $old_p && '' !== $new_p && (int) $new_p !== (int) $old_p ) {
		if ( (int) $new_p < (int) $old_p ) {
			update_post_meta( $post_id, '_zxes_price_prev', $old_p );
			update_post_meta( $post_id, '_zxes_price_drop', time() );
		} else {
			delete_post_meta( $post_id, '_zxes_price_prev' );
			delete_post_meta( $post_id, '_zxes_price_drop' );
		}
	}
	do_action( 'zxes_property_saved', $post_id );
	return $err;
}

/** Automatic labels: new (14 days), price reduced (30 days), status. */
function zxes_badges( $id ) {
	$b  = array();
	$st = zxes_prop( $id, 'status' );
	if ( in_array( $st, array( 'option', 'sold', 'rented' ), true ) ) {
		$b[ $st ] = zxes_property_choices( 'status' )[ $st ];
	} else {
		$drop = (int) get_post_meta( $id, '_zxes_price_drop', true );
		if ( $drop && time() - $drop < 30 * DAY_IN_SECONDS ) {
			$b['drop'] = __( 'Price reduced', 'zeplanix-estate' );
		}
		if ( time() - (int) get_post_time( 'U', true, $id ) < 14 * DAY_IN_SECONDS ) {
			$b['new'] = __( 'New', 'zeplanix-estate' );
		}
	}
	return $b;
}

/** Energy display per country (BE EPC, NL label, DE Energieausweis, GB EPC). */
function zxes_energy_html( $id, $short = false ) {
	$l = zxes_prop( $id, 'energy' );
	if ( '' === $l ) {
		return '';
	}
	$c    = array( 'A++++' => '#00a651', 'A+++' => '#00a651', 'A++' => '#00a651', 'A+' => '#00a651', 'A' => '#19b14b', 'B' => '#8cc63f', 'C' => '#e6be00', 'D' => '#fcb814', 'E' => '#f7941d', 'F' => '#ed1c24', 'G' => '#be1e2d' );
	$cty  = zxes_prop( $id, 'country' );
	$fr   = 'fr' === substr( determine_locale(), 0, 2 );
	$name = array( 'BE' => $fr ? 'PEB' : 'EPC', 'FR' => 'DPE', 'NL' => __( 'Energy label', 'zeplanix-estate' ), 'DE' => 'Energieausweis', 'GB' => 'EPC' );
	$v    = zxes_prop( $id, 'energy_val' );
	$out  = '<span class="es-epc">' . ( $short ? '' : esc_html( isset( $name[ $cty ] ) ? $name[ $cty ] : __( 'Energy label', 'zeplanix-estate' ) ) . ' ' ) . '<i style="background:' . esc_attr( $c[ $l ] ) . '">' . esc_html( $l ) . '</i>';
	if ( ! $short && '' !== $v ) {
		$out .= ' ' . esc_html( number_format_i18n( (int) $v ) . ' kWh/m²' );
	}
	return $out . '</span>';
}
