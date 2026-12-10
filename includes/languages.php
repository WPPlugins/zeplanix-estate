<?php
/** Supported language metadata and component direction, independent of theme language packs. */
defined( 'ABSPATH' ) || exit;
function zxes_locales() {
    return array( 'en_US', 'nl_NL', 'fr_FR', 'de_DE', 'es_ES', 'it_IT', 'pl_PL', 'pt_PT', 'cs_CZ', 'ro_RO', 'tr_TR', 'ru_RU', 'hr_HR', 'sv_SE', 'ar', 'zh_CN', 'ja' );
}
function zxes_direction() { return 'ar' === substr( (string) determine_locale(), 0, 2 ) ? 'rtl' : 'ltr'; }
/*
 * 1.0.5: direction.css (and through it the showroom styles) only loads on pages that show Estate content: the property
 * and stay pages, the shortcode and the availability calendar enqueue it. Estate Pro adds forms and blocks that
 * rely on these styles on any page, so with Pro active it keeps loading on every page (filter zxes_front_styles_everywhere).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'zxes-direction', ZXES_URL . 'assets/front/direction.css', array( 'zxes-front' ), ZXES_VERSION );
		if ( apply_filters( 'zxes_front_styles_everywhere', defined( 'ZXESP_VERSION' ) ) ) {
			wp_enqueue_style( 'zxes-direction' );
		}
	},
	21
);
/* 1.0.5: in the admin only on Estate's own screens (its pages and the editors of its post types). */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( false !== strpos( (string) $hook, '_page_zxes' ) || ( $s && 0 === strpos( (string) $s->post_type, 'zxes_' ) ) ) {
			wp_enqueue_style( 'zxes-direction', ZXES_URL . 'assets/front/direction.css', array(), ZXES_VERSION );
		}
	}
);
add_filter( 'body_class', function ( $classes ) { $classes[] = 'zxes-dir-' . zxes_direction(); return $classes; } );
add_filter( 'admin_body_class', function ( $classes ) { return $classes . ' zxes-dir-' . zxes_direction(); } );

/** Main variant of a locale (fr_BE → fr_FR, pt_BR → pt_PT), '' for English and unknown languages. */
function zxes_main_locale( $locale ) {
	$main = array( 'nl' => 'nl_NL', 'fr' => 'fr_FR', 'de' => 'de_DE', 'es' => 'es_ES', 'it' => 'it_IT', 'pl' => 'pl_PL', 'pt' => 'pt_PT', 'cs' => 'cs_CZ', 'ro' => 'ro_RO', 'tr' => 'tr_TR', 'ru' => 'ru_RU', 'hr' => 'hr_HR', 'sv' => 'sv_SE', 'ar' => 'ar', 'zh' => 'zh_CN', 'ja' => 'ja' );
	$lang = substr( (string) $locale, 0, 2 );
	return isset( $main[ $lang ] ) ? $main[ $lang ] : '';
}

/**
 * Translation files for a locale, first file wins: the language pack from translate.wordpress.org (exact locale, then
 * the main variant for fr_BE, de_AT …), then the catalogs bundled in languages/ (1.0.4: the 6 free languages ship with
 * the plugin, so a site has them before or without a language pack).
 *
 * @param string $locale WordPress locale.
 * @return array{pack:string[], bundled:string[]} Paths without extension.
 */
function zxes_translation_bases( $locale ) {
	$main = zxes_main_locale( $locale );
	$list = array_values( array_unique( array_filter( array( (string) $locale, $main ) ) ) );
	$out  = array(
		'pack'    => array(),
		'bundled' => array(),
	);
	foreach ( $list as $l ) {
		$out['pack'][]    = WP_LANG_DIR . '/plugins/zeplanix-estate-' . $l;
		$out['bundled'][] = ZXES_DIR . 'languages/zeplanix-estate-' . $l;
	}
	return $out;
}

/** Does a translation file exist for this base path (.l10n.php or .mo)? */
function zxes_translation_exists( $base ) {
	return is_readable( $base . '.l10n.php' ) || is_readable( $base . '.mo' );
}

/**
 * 1.0.2: language packs from translate.wordpress.org (WordPress loads them on demand); a regional variant without its
 * own pack uses the pack of the main variant. 1.0.4: without any pack, the bundled catalog is loaded.
 * Zeplanix Estate Pro loads its own catalogs earlier; then nothing happens here.
 */
function zxes_load_main_variant() {
	$loc = determine_locale();
	if ( '' === $loc || 0 === strpos( $loc, 'en' ) || '' === zxes_main_locale( $loc ) ) {
		return;
	}
	$bases = zxes_translation_bases( $loc );
	if ( is_textdomain_loaded( 'zeplanix-estate' ) ) {
		/*
		 * 1.0.4: an older Zeplanix Estate Pro (< 1.4.1) loaded its catalogs, which lack the texts that are new in this
		 * version (such as the notice to update Pro). The bundled catalog is added after them and only fills those gaps.
		 */
		if ( zxes_addon_outdated() ) {
			foreach ( $bases['bundled'] as $base ) {
				if ( zxes_translation_exists( $base ) ) {
					load_textdomain( 'zeplanix-estate', $base . '.mo', $loc );
					return;
				}
			}
		}
		return;
	}
	foreach ( $bases['pack'] as $i => $base ) {
		if ( zxes_translation_exists( $base ) ) {
			if ( 0 !== $i ) {
				load_textdomain( 'zeplanix-estate', $base . '.mo', $loc ); // Main variant; the exact locale loads on demand.
			}
			return;
		}
	}
	foreach ( $bases['bundled'] as $base ) {
		if ( zxes_translation_exists( $base ) ) {
			load_textdomain( 'zeplanix-estate', $base . '.mo', $loc );
			return;
		}
	}
}

/**
 * Translated texts of this plugin for any locale, independent of the site language (e-mails in the guest's language).
 * Sources in order of priority come from the filter zxes_catalog_files (Zeplanix Estate Pro adds its catalogs);
 * by default the language pack from translate.wordpress.org.
 *
 * @param string $locale WordPress locale.
 * @return array msgid => translation.
 */
function zxes_catalog_messages( $locale ) {
	static $cache = array();
	$locale = (string) $locale;
	if ( '' === $locale || 0 === strpos( $locale, 'en' ) ) {
		return array();
	}
	if ( ! isset( $cache[ $locale ] ) ) {
		$bases = zxes_translation_bases( $locale );
		$files = array();
		foreach ( array_merge( $bases['pack'], $bases['bundled'] ) as $base ) { // 1.0.4: bundled catalogs as last fallback.
			$files[] = $base . '.l10n.php';
		}
		$files = (array) apply_filters( 'zxes_catalog_files', $files, $locale );
		$msgs  = array();
		foreach ( array_reverse( $files ) as $path ) { // Later entries are fallbacks: read them first, the first file wins.
			$data = is_string( $path ) && is_readable( $path ) ? include $path : null;
			if ( is_array( $data ) && isset( $data['messages'] ) && is_array( $data['messages'] ) ) {
				$msgs = array_merge( $msgs, array_filter( $data['messages'], 'strlen' ) );
			}
		}
		$cache[ $locale ] = $msgs;
	}
	return $cache[ $locale ];
}
