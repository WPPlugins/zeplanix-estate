<?php
/** Explicit opt-in for erasing Estate data on uninstall. */
defined( 'ABSPATH' ) || exit;
add_action( 'zxes_settings_sections', function () {
    echo '<section class="zxes-card"><input type="hidden" name="zxes[delete_data]" value="0"><label><input type="checkbox" name="zxes[delete_data]" value="1"' . checked( '1', get_option( 'zxes_delete_data' ), false ) . '> ' . esc_html__( 'Delete all data when uninstalling', 'zeplanix-estate' ) . '</label></section>';
} );
add_filter( 'zxes_sanitize_settings', function ( $settings, $input ) {
    if ( isset( $input['delete_data'] ) && current_user_can( 'zxes_manage_settings' ) ) {
        update_option( 'zxes_delete_data', '1' === (string) $input['delete_data'] ? '1' : '0', false );
    }
    return $settings;
}, 10, 2 );
