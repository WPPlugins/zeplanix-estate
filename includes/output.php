<?php
/**
 * 1.0.2: Output helpers for WordPress.org rules.
 * - Inline JavaScript/CSS only through the script/style queue (never printed as raw tags).
 * - Admin markup that is built from already escaped pieces is echoed through wp_kses() with one fixed list.
 * - JSON for scripts goes into a hidden element as escaped text (readable with textContent).
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Queue inline JavaScript. Printed in the footer, after its dependencies.
 *
 * @param string $js   Script.
 * @param array  $deps Script handles it needs (for example jquery).
 */
function zxes_inline_js( $js, array $deps = array() ) {
	static $n = 0;
	$handle = 'zxes-inline-' . ( ++$n );
	wp_register_script( $handle, false, $deps, ZXES_VERSION, true );
	wp_enqueue_script( $handle );
	wp_add_inline_script( $handle, $js );
}

/**
 * Hidden element with JSON as escaped text. Scripts read it with JSON.parse( element.textContent ).
 *
 * @param mixed  $data Data.
 * @param string $attr Attribute that marks the element, e.g. 'id="zxes-dz-data"' or 'data-map-pts'.
 * @return string
 */
function zxes_json_holder( $data, $attr ) {
	$json = (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	return '<div hidden ' . $attr . '>' . esc_html( $json ) . '</div>';
}

/**
 * Allowed markup for admin screens (forms, tables, icons). Used with wp_kses() on markup that was built from escaped parts.
 *
 * @return array
 */
function zxes_kses_admin() {
	static $allowed = null;
	if ( null !== $allowed ) {
		return $allowed;
	}
	$common = array(
		'class' => true, 'id' => true, 'style' => true, 'title' => true, 'role' => true, 'dir' => true, 'lang' => true, 'hidden' => true, 'tabindex' => true,
		'aria-current' => true, 'aria-describedby' => true, 'aria-hidden' => true, 'aria-label' => true, 'aria-labelledby' => true, 'aria-live' => true,
		'aria-pressed' => true, 'aria-expanded' => true, 'aria-controls' => true, 'aria-invalid' => true, 'aria-required' => true, 'data-*' => true,
	);
	$tags = array(
		'a'        => array( 'href' => true, 'target' => true, 'rel' => true, 'download' => true ),
		'abbr'     => array(),
		'article'  => array(),
		'aside'    => array(),
		'b'        => array(),
		'bdi'      => array(),
		'br'       => array(),
		'button'   => array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true, 'form' => true, 'formaction' => true ),
		'caption'  => array(),
		'code'     => array(),
		'details'  => array( 'open' => true ),
		'dialog'   => array( 'open' => true ),
		'div'      => array(),
		'em'       => array(),
		'fieldset' => array( 'disabled' => true ),
		'form'     => array( 'method' => true, 'action' => true, 'enctype' => true, 'novalidate' => true, 'target' => true ),
		'h1'       => array(),
		'h2'       => array(),
		'h3'       => array(),
		'h4'       => array(),
		'h5'       => array(),
		'header'   => array(),
		'hr'       => array(),
		'i'        => array(),
		'iframe'   => array( 'src' => true, 'loading' => true, 'width' => true, 'height' => true ),
		'img'      => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true, 'decoding' => true, 'srcset' => true, 'sizes' => true ),
		'input'    => array( 'type' => true, 'name' => true, 'value' => true, 'checked' => true, 'disabled' => true, 'readonly' => true, 'required' => true, 'placeholder' => true, 'min' => true, 'max' => true, 'step' => true, 'maxlength' => true, 'minlength' => true, 'pattern' => true, 'inputmode' => true, 'autocomplete' => true, 'size' => true, 'list' => true, 'accept' => true, 'multiple' => true, 'form' => true ),
		'label'    => array( 'for' => true ),
		'legend'   => array(),
		'li'       => array(),
		'main'     => array(),
		'nav'      => array(),
		'ol'       => array( 'start' => true ),
		'optgroup' => array( 'label' => true, 'disabled' => true ),
		'option'   => array( 'value' => true, 'selected' => true, 'disabled' => true, 'label' => true ),
		'output'   => array( 'for' => true, 'name' => true ),
		'p'        => array(),
		'section'  => array(),
		'select'   => array( 'name' => true, 'multiple' => true, 'disabled' => true, 'required' => true, 'size' => true, 'autocomplete' => true, 'form' => true ),
		'small'    => array(),
		'span'     => array(),
		'strong'   => array(),
		'summary'  => array(),
		'table'    => array(),
		'tbody'    => array(),
		'td'       => array( 'colspan' => true, 'rowspan' => true, 'scope' => true ),
		'template' => array(),
		'textarea' => array( 'name' => true, 'rows' => true, 'cols' => true, 'disabled' => true, 'readonly' => true, 'required' => true, 'placeholder' => true, 'maxlength' => true ),
		'tfoot'    => array(),
		'th'       => array( 'colspan' => true, 'rowspan' => true, 'scope' => true ),
		'thead'    => array(),
		'time'     => array( 'datetime' => true ),
		'tr'       => array(),
		'u'        => array(),
		'ul'       => array(),
	);
	foreach ( $tags as $t => $a ) {
		$tags[ $t ] = $a + $common;
	}
	$svg = array(
		'svg'    => array( 'viewbox' => true, 'xmlns' => true, 'focusable' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'width' => true, 'height' => true ),
		'g'      => array( 'fill' => true, 'stroke' => true, 'transform' => true ),
		'path'   => array( 'd' => true, 'transform' => true, 'fill' => true, 'fill-rule' => true, 'stroke' => true ),
		'circle' => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true ),
		'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true ),
		'line'   => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
	);
	foreach ( $svg as $t => $a ) {
		$tags[ $t ] = $a + array( 'class' => true, 'aria-hidden' => true, 'data-*' => true );
	}
	$allowed = $tags;
	return $allowed;
}

/**
 * 1.0.5: allowed markup for everything the plugin outputs on the front end (shortcodes, the availability check, the
 * property page, REST HTML). Post HTML + forms + our icons + global attributes. Scripts and on* attributes are never allowed.
 *
 * @return array
 */
function zxes_kses_front() {
	static $a = null;
	if ( null !== $a ) {
		return $a;
	}
	$a = zxes_kses_admin();
	foreach ( wp_kses_allowed_html( 'post' ) as $t => $attrs ) {
		$a[ $t ] = ( isset( $a[ $t ] ) ? $a[ $t ] : array() ) + ( is_array( $attrs ) ? $attrs : array() );
	}
	$g = array( 'class' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'transform' => true, 'opacity' => true, 'aria-hidden' => true, 'data-*' => true );
	foreach ( array(
		'svg'      => array( 'viewbox' => true, 'xmlns' => true, 'width' => true, 'height' => true, 'focusable' => true, 'role' => true, 'aria-label' => true ),
		'g'        => array(),
		'path'     => array( 'd' => true, 'fill-rule' => true, 'clip-rule' => true ),
		'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true ),
		'ellipse'  => array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ),
		'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ),
		'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
		'polyline' => array( 'points' => true ),
		'polygon'  => array( 'points' => true ),
	) as $t => $attrs ) {
		$a[ $t ] = ( isset( $a[ $t ] ) ? $a[ $t ] : array() ) + $attrs + $g;
	}
	$a['picture']  = array();
	$a['noscript'] = array();
	$a['button']   = $a['button'] + array( 'autofocus' => true, 'popovertarget' => true );
	$a['source']  = array( 'srcset' => true, 'sizes' => true, 'media' => true, 'type' => true, 'src' => true );
	$a['img']     = $a['img'] + array( 'fetchpriority' => true );
	$a['a']       = $a['a'] + array( 'hreflang' => true );
	$a['iframe']  = $a['iframe'] + array( 'title' => true, 'allow' => true, 'allowfullscreen' => true, 'referrerpolicy' => true, 'frameborder' => true );
	$global       = array( 'class', 'id', 'style', 'title', 'role', 'hidden', 'tabindex', 'lang', 'dir', 'data-*', 'inert', 'aria-current', 'aria-describedby', 'aria-hidden', 'aria-label', 'aria-labelledby', 'aria-live', 'aria-pressed', 'aria-expanded', 'aria-controls', 'aria-invalid', 'aria-required', 'aria-busy', 'aria-modal', 'aria-selected', 'aria-valuemin', 'aria-valuemax', 'aria-valuenow', 'aria-atomic', 'aria-haspopup' );
	foreach ( $a as $t => $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();
		foreach ( $global as $k ) {
			$attrs[ $k ] = true;
		}
		$a[ $t ] = $attrs;
	}
	$a = (array) apply_filters( 'zxes_kses_front', $a );
	return $a;
}

/**
 * 1.0.6: may a visitor see this post through a public form, shortcode or REST route?
 * Published, not password-protected, and of one of the given post types. A room type is only public when its
 * accommodation is public too (a published room type under a draft or private accommodation stays hidden).
 *
 * @param int|WP_Post $post  Post or ID.
 * @param string[]    $types Allowed post types.
 * @return bool
 */
function zxes_is_public_post( $post, array $types ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	if ( ! in_array( $post->post_type, $types, true ) ) {
		return false;
	}
	if ( 'publish' !== $post->post_status ) {
		return false;
	}
	if ( '' !== (string) $post->post_password ) {
		return false;
	}
	if ( 'zxes_unit_type' === $post->post_type ) {
		return zxes_is_public_post( (int) $post->post_parent, array( 'zxes_accommodation' ) );
	}
	return true;
}

/**
 * Front-end HTML through wp_kses() as the last step. Raw pieces that are not ours (the post content of a property,
 * which WordPress already filtered for its author) are kept out of the filter and put back afterwards.
 *
 * @param string $html Markup; may contain the tokens of $raw.
 * @param array  $raw  Token => original markup.
 * @return string
 */
function zxes_front_out( $html, array $raw = array() ) {
	$out = wp_kses( (string) $html, zxes_kses_front() );
	return $raw ? strtr( $out, $raw ) : $out;
}

/**
 * The design variables of the plugin (zxes_design_attrs()) may stay on a style attribute, but only with a safe value:
 * colours, numbers, units, color-mix()/radial-gradient()/rgba() and font names.
 *
 * @param bool   $allow Allowed so far.
 * @param string $css   One declaration.
 * @return bool
 */
function zxes_kses_allow_design_vars( $allow, $css ) {
	if ( $allow ) {
		return $allow;
	}
	if ( ! preg_match( '/^\s*--(bg|card|ink|mut|line|field|acc|acc-ink|hero|hero-ink|glow|rad|radb|hf|bf|hw|ls|pf|pw|cs-ratio|cs-rad|cs-inset|cs-ts|cs-tw)\s*:\s*(.+)$/i', (string) $css, $m ) ) {
		return $allow;
	}
	$val = $m[2];
	if ( preg_match( '/url\s*\(|expression|javascript|[\\\\{}<>;=&@]/i', $val ) ) {
		return $allow;
	}
	return (bool) preg_match( '/^[#a-z0-9 ,.%"\'()\/-]+$/i', $val );
}
add_filter( 'safecss_filter_attr_allow_css', 'zxes_kses_allow_design_vars', 10, 2 );
