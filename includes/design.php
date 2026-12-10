<?php
/**
 * Design: 30 themes and 25 card styles from assets/design/*.json (same data as the zeplanix.com showroom).
 * Free: three themes and the standard card. Pro (filter zxes_is_pro) unlocks everything.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Pro design renders on this site (active subscription, or the saved design after it ended – option B). */
function zxes_is_pro() {
	return (bool) apply_filters( 'zxes_is_pro', false );
}

/** Pro design may be changed (only with an active subscription). */
function zxes_can_edit_pro() {
	return zxes_is_pro() && (bool) apply_filters( 'zxes_can_edit_pro', true );
}

/** free | active | expired (set by Zeplanix Estate Pro). */
function zxes_license_state() {
	return (string) apply_filters( 'zxes_license_state', zxes_is_pro() ? 'active' : 'free' );
}

/** Decoded JSON, cached per request. */
function zxes_design_data( $file ) {
	static $c = array();
	$k = $file . '|' . zxes_license_state(); // Pro adds its themes; the cache follows the licence state.
	if ( ! isset( $c[ $k ] ) ) {
		$raw     = file_get_contents( ZXES_DIR . 'assets/design/' . $file . '.json' );
		$c[ $k ] = (array) apply_filters( 'zxes_design_data', $raw ? (array) json_decode( $raw, true ) : array(), $file );
	}
	return $c[ $k ];
}

function zxes_free_themes() {
	return array( 'baksteenhof', 'kalkgewelf', 'rietdak' );
}

/** Themes available on this site, id => theme. */
function zxes_themes() {
	$out = array();
	foreach ( (array) ( zxes_design_data( 'themes' )['themes'] ?? array() ) as $t ) {
		if ( zxes_is_pro() || in_array( $t['id'], zxes_free_themes(), true ) ) {
			$out[ $t['id'] ] = $t;
		}
	}
	return $out;
}

/** Themes the owner may choose now: all, or (subscription ended) the free themes plus the saved one. */
function zxes_themes_choosable() {
	$all = zxes_themes();
	if ( zxes_can_edit_pro() ) {
		return $all;
	}
	$keep = array_merge( zxes_free_themes(), array( (string) zxes_setting( 'theme' ) ) );
	return array_intersect_key( $all, array_flip( $keep ) );
}

/** Card styles the owner may choose now. */
function zxes_card_styles_choosable() {
	$all = zxes_card_styles();
	return zxes_can_edit_pro() ? $all : array_intersect_key( $all, array( (string) zxes_setting( 'card_style' ) => 1 ) );
}

/** Preview image URL of a theme (t) or card style (c); Pro items bring their own URL. */
function zxes_preview_url( $item, $kind = 't' ) {
	return isset( $item['previewUrl'] ) ? (string) $item['previewUrl'] : ZXES_URL . 'assets/design/previews/' . $kind . '-' . $item['preview'];
}

/**
 * Subscription texts (assets/data/subscription.json, 7 languages) in the admin language.
 *
 * @param string $key  expiringSoon.title | expired.body | lockedSetting | buttons.renew …
 * @param array  $vars Placeholders, e.g. array( 'date' => '…' ).
 */
function zxes_license_text( $key, array $vars = array() ) {
	$d = function_exists( 'zxes_data' ) ? zxes_data( 'subscription' ) : array();
	$t = isset( $d['translations'] ) ? $d['translations'] : array();
	$l = function_exists( 'zxes_data_lang' ) ? zxes_data_lang( $t, get_user_locale() ) : 'en';
	$v = isset( $t[ $l ] ) ? $t[ $l ] : array();
	foreach ( explode( '.', $key ) as $k ) {
		$v = is_array( $v ) && isset( $v[ $k ] ) ? $v[ $k ] : '';
	}
	return is_string( $v ) ? ( function_exists( 'zxes_fill' ) ? zxes_fill( $v, $vars ) : $v ) : '';
}

/** Card styles available on this site (Pro only), id => style. */
function zxes_card_styles() {
	$out = array();
	if ( zxes_is_pro() ) {
		foreach ( (array) ( zxes_design_data( 'card-styles' )['cardStyles'] ?? array() ) as $c ) {
			$out[ $c['id'] ] = $c;
		}
	}
	return $out;
}

/** Name in the current language (English fallback). */
function zxes_dname( $item ) {
	$l = substr( (string) determine_locale(), 0, 2 );
	return isset( $item['name'][ $l ] ) ? $item['name'][ $l ] : ( isset( $item['name']['en'] ) ? $item['name']['en'] : $item['id'] );
}

function zxes_active_theme() {
	$th = zxes_themes();
	$pv = function_exists( 'zxes_preview_state' ) ? zxes_preview_state() : null;
	$id = $pv ? $pv['theme'] : (string) zxes_setting( 'theme' );
	return isset( $th[ $id ] ) ? $th[ $id ] : ( isset( $th['baksteenhof'] ) ? $th['baksteenhof'] : reset( $th ) );
}

function zxes_active_card() {
	$cs = zxes_card_styles();
	$pv = function_exists( 'zxes_preview_state' ) ? zxes_preview_state() : null;
	$id = $pv ? $pv['card_style'] : (string) zxes_setting( 'card_style' );
	return isset( $cs[ $id ] ) ? $cs[ $id ] : null;
}

function zxes_hex_rgba( $hex, $a ) {
	$h = sanitize_hex_color( $hex );
	if ( ! $h ) {
		return 'transparent';
	}
	$n = hexdec( substr( $h, 1 ) );
	return 'rgba(' . ( ( $n >> 16 ) & 255 ) . ',' . ( ( $n >> 8 ) & 255 ) . ',' . ( $n & 255 ) . ',' . $a . ')';
}

function zxes_font_stack( $f ) {
	$f = preg_replace( '/[^A-Za-z ]/', '', (string) $f );
	return '"' . $f . '",' . ( preg_match( '/Baskervville|Gloock/', $f ) ? 'Georgia,serif' : '-apple-system,"Segoe UI",Arial,sans-serif' );
}

/**
 * Attributes for the .es wrapper: style with CSS variables + data-* for the layout.
 *
 * @return string Escaped attribute string.
 */
function zxes_design_attrs() {
	$t = zxes_effective_theme();
	if ( ! $t ) {
		return '';
	}
	$k    = $t['tokens'];
	$l    = $t['layout'];
	$hex  = function ( $v ) {
		$h = sanitize_hex_color( $v );
		return $h ? $h : '#000000';
	};
	$vars = array(
		'--bg'       => $hex( $k['bg'] ),
		'--card'     => $hex( $k['surface'] ),
		'--ink'      => $hex( $k['ink'] ),
		'--mut'      => $hex( $k['muted'] ),
		'--line'     => $hex( $k['line'] ),
		'--field'    => 'color-mix(in srgb,' . $hex( $k['surface'] ) . ' 70%,' . $hex( $k['bg'] ) . ')',
		'--acc'      => $hex( $k['accent'] ),
		'--acc-ink'  => $hex( $k['accentInk'] ),
		'--hero'     => $hex( $k['heroBg'] ),
		'--hero-ink' => $hex( $k['heroInk'] ),
		'--glow'     => 'radial-gradient(60% 130% at 100% 0%,' . zxes_hex_rgba( $k['heroGlow'], .5 ) . ',transparent 62%),radial-gradient(45% 90% at 78% 115%,' . zxes_hex_rgba( $k['heroGlow'], .2 ) . ',transparent 70%)',
		'--rad'      => absint( $k['radius'] ) . 'px',
		'--radb'     => absint( $k['radiusButton'] ) . 'px',
		'--hf'       => zxes_font_stack( $k['fontHeading'] ),
		'--bf'       => zxes_font_stack( $k['fontBody'] ),
		'--hw'       => absint( $k['headingWeight'] ),
		'--ls'       => (float) $k['letterSpacing'] . 'em',
	);
	/* Price font (0.9.5): currency sign and digits in one legible face; Arabic letters fall back to Noto Sans Arabic. */
	if ( ! empty( $k['fontPrice'] ) ) {
		$vars['--pf'] = preg_replace( '/,/', ',"Noto Sans Arabic",', zxes_font_stack( $k['fontPrice'] ), 1 );
		$vars['--pw'] = max( 100, min( 900, absint( isset( $k['priceWeight'] ) ? $k['priceWeight'] : 600 ) ) );
	}
	$data = array(
		'th'      => $t['id'],
		'intro'   => $l['intro'],
		'dock'    => $l['filterDock'],
		'results' => $l['results'],
		'density' => $l['density'],
		'treat'   => $l['cardTreatment'],
		'shadow'  => $k['shadow'],
	);
	$c = zxes_active_card();
	if ( $c ) {
		$r                     = explode( ':', $c['photoRatio'] );
		$vars['--cs-ratio']    = absint( $r[0] ) . '/' . absint( isset( $r[1] ) ? $r[1] : 1 );
		$vars['--cs-rad']      = absint( $c['radius'] ) . 'px';
		$vars['--cs-inset']    = ( absint( $c['photoInset'] ) ? absint( $c['photoInset'] ) : 10 ) . 'px';
		$vars['--cs-ts']       = absint( $c['titleSize'] ) . 'px';
		$vars['--cs-tw']       = absint( $c['titleWeight'] );
		$data['cs']            = $c['id'];
		$data['cs-media']      = $c['layout']['media'];
		$data['cs-context']    = $c['layout']['context'];
		$data['cs-facts']      = $c['layout']['facts'];
		$data['cs-action']     = $c['layout']['action'];
		$data['cs-price']      = $c['pricePosition'];
		$data['cs-specs']      = $c['specs'];
		$data['cs-logo']       = $c['logo'];
	} else {
		$data['cs-media']   = 'attached';
		$data['cs-context'] = 'media';
		$data['cs-price']   = 'bottom';
	}
	$look = zxes_look();
	if ( isset( $look['photo_ratio'] ) ) {
		$r                  = explode( ':', $look['photo_ratio'] );
		$vars['--cs-ratio'] = absint( $r[0] ) . '/' . absint( $r[1] );
	}
	$style = '';
	foreach ( $vars as $n => $v ) {
		$style .= $n . ':' . $v . ';';
	}
	$out = ' dir="' . esc_attr( zxes_direction() ) . '" lang="' . esc_attr( str_replace( '_', '-', determine_locale() ) ) . '" style="' . esc_attr( $style ) . '"';
	foreach ( $data as $n => $v ) {
		$out .= ' data-' . $n . '="' . esc_attr( sanitize_key( $v ) ) . '"';
	}
	return $out;
}
