<?php
/**
 * Direction-aware arrows (assets/icons/direction/*.svg, 24×24, stroke 1.8, currentColor).
 * The right file is chosen once per reading direction; the icon is never mirrored a second time with CSS.
 * Photos, logos, numbers, text and map orientation are never mirrored.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Semantic actions → [path, mirrored in RTL]. Same geometry as the SVG files. */
function zxes_dir_icon_paths() {
	return array(
		'arrow-forward'    => 'M5 12h14m-6-6 6 6-6 6',
		'arrow-back'       => 'M19 12H5m6-6-6 6 6 6',
		'chevron-next'     => 'm9 6 6 6-6 6',
		'chevron-previous' => 'm15 6-6 6 6 6',
	);
}

/**
 * Inline SVG for a semantic action in the given direction (default: current component direction).
 * Decorative: aria-hidden; the surrounding control carries the translated name.
 *
 * @param string $action    arrow-forward | arrow-back | chevron-next | chevron-previous.
 * @param string $class     CSS class.
 * @param string $direction ltr | rtl | '' (current).
 * @param string $stroke    Stroke width.
 */
function zxes_dir_icon( $action, $class = 'zxes-di', $direction = '', $stroke = '1.8' ) {
	$p = zxes_dir_icon_paths();
	if ( ! isset( $p[ $action ] ) ) {
		return '';
	}
	$dir = '' !== $direction ? $direction : ( function_exists( 'zxes_direction' ) ? zxes_direction() : 'ltr' );
	$t   = 'rtl' === $dir ? ' transform="translate(24 0) scale(-1 1)"' : '';
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="' . esc_attr( $stroke ) . '" stroke-linecap="round" stroke-linejoin="round" data-dir-icon="' . esc_attr( $action . '-' . $dir ) . '"><path d="' . esc_attr( $p[ $action ] ) . '"' . $t . '/></svg>';
}

/** Allowed markup for wp_kses() around these icons. */
function zxes_dir_icon_kses() {
	return array(
		'svg'  => array( 'class' => true, 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'data-dir-icon' => true ),
		'path' => array( 'd' => true, 'transform' => true ),
	);
}
