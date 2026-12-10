<?php
/** Estate supplies its own heading and details on single-property pages. */
defined( 'ABSPATH' ) || exit;
function zxes_block_has_byline( $block ) {
    if ( in_array( $block['blockName'] ?? '', array( 'core/post-author', 'core/post-author-name', 'core/post-date', 'core/post-terms' ), true ) ) { return true; }
    foreach ( $block['innerBlocks'] ?? array() as $child ) { if ( zxes_block_has_byline( $child ) ) { return true; } }
    return false;
}
/* 1.0.6: only on a single Estate page, so blocks elsewhere on the site are never touched. */
add_action( 'wp', function () {
    if ( ! is_singular( zxes_single_types() ) ) { return; }
    add_filter( 'render_block_core/group', function ( $html, $block, $instance = null ) {
        if ( ! is_singular( zxes_single_types() ) ) { return $html; }
        $pid = is_object( $instance ) && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_queried_object_id();
        if ( $pid !== (int) get_queried_object_id() ) { return $html; }
        // Only a metadata group: never remove a layout containing the content or a query.
        $has_content = function ( $b ) use ( &$has_content ) {
            if ( in_array( $b['blockName'] ?? '', array( 'core/post-content', 'core/query', 'core/template-part', 'core/shortcode' ), true ) ) { return true; }
            foreach ( $b['innerBlocks'] ?? array() as $c ) { if ( $has_content( $c ) ) { return true; } }
            return false;
        };
        return zxes_block_has_byline( $block ) && ! $has_content( $block ) ? '' : $html;
    }, 10, 3 );
    add_filter( 'render_block_core/post-terms', function ( $html ) { return is_singular( zxes_single_types() ) ? '' : wp_kses( (string) $html, zxes_kses_front() ); } );
} );
