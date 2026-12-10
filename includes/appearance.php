<?php
/** Shared appearance contracts; add-ons supply customisation through filters. */
defined( 'ABSPATH' ) || exit;
function zxes_preview_state() {
    $state = null;
    /* 1.0.5: separate, simple checks: the nonce first, then the capability, then the values. */
    if ( ! isset( $_GET['zxes_preview'] ) || ! is_user_logged_in() ) {
        return apply_filters( 'zxes_preview_state', $state );
    }
    $nonce = sanitize_key( wp_unslash( $_GET['zxes_preview'] ) );
    if ( ! wp_verify_nonce( $nonce, 'zxes_preview' ) ) {
        return apply_filters( 'zxes_preview_state', $state );
    }
    if ( ! current_user_can( 'zxes_manage_settings' ) ) {
        return apply_filters( 'zxes_preview_state', $state );
    }
    $raw   = isset( $_GET['zxes_state'] ) ? json_decode( sanitize_text_field( wp_unslash( $_GET['zxes_state'] ) ), true ) : array();
    $raw   = is_array( $raw ) ? $raw : array();
    $state = array(
        'theme' => isset( $raw['theme'] ) && is_string( $raw['theme'] ) && isset( zxes_themes()[ $raw['theme'] ] ) ? $raw['theme'] : zxes_setting( 'theme' ),
        'card_style' => '', 'look' => array(),
        'photos' => zxes_photo_sanitize( $raw['photos'] ?? array() ),
        'width' => isset( $raw['width'] ) && 'theme' === $raw['width'] ? 'theme' : 'full',
    );
    return apply_filters( 'zxes_preview_state', $state );
}
function zxes_look() { return (array) apply_filters( 'zxes_look', array() ); }
function zxes_effective_theme() { return apply_filters( 'zxes_effective_theme', zxes_active_theme() ); }
add_action( 'template_redirect', function () { if ( zxes_preview_state() ) { nocache_headers(); add_filter( 'show_admin_bar', '__return_false' ); } } );
