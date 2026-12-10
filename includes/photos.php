<?php
/**
 * Property photography settings, responsive image markup and gallery controls.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

/** Each field stores one of the keys shown in Design. The first choice is the default. */
function zxes_photo_fields() {
	static $fields;
	if ( isset( $fields ) ) {
		return $fields;
	}
	$on_off = array( 'on' => __( 'On', 'zeplanix-estate' ), 'off' => __( 'Off', 'zeplanix-estate' ) );
	$fit    = array( 'cover' => __( 'Fill the frame', 'zeplanix-estate' ), 'contain' => __( 'Show the whole photo', 'zeplanix-estate' ) );
	$fields = array(
		'mode'       => array( __( 'Photo viewing mode', 'zeplanix-estate' ), array( 'both' => __( 'Slider and full-screen viewer', 'zeplanix-estate' ), 'slider' => __( 'Slider only', 'zeplanix-estate' ), 'viewer' => __( 'Full-screen viewer only', 'zeplanix-estate' ) ) ),
		'layout'     => array( __( 'Gallery layout', 'zeplanix-estate' ), array( 'mosaic' => __( 'Mosaic', 'zeplanix-estate' ), 'wide' => __( 'Wide slider', 'zeplanix-estate' ), 'compact' => __( 'Compact slider', 'zeplanix-estate' ) ) ),
		'ratio'      => array( __( 'Gallery photo ratio', 'zeplanix-estate' ), array( '16-10' => '16:10', '16-9' => '16:9', '3-2' => '3:2', '4-3' => '4:3', '1-1' => '1:1' ) ),
		'fit'        => array( __( 'Gallery photo framing', 'zeplanix-estate' ), $fit ),
		'thumbs'     => array( __( 'Thumbnails', 'zeplanix-estate' ), $on_off ),
		'motion'     => array( __( 'Photo transition', 'zeplanix-estate' ), array( 'fade' => __( 'Crossfade', 'zeplanix-estate' ), 'slide' => __( 'Slide', 'zeplanix-estate' ), 'none' => __( 'None', 'zeplanix-estate' ) ) ),
		'autoplay'   => array( __( 'Autoplay on the property page', 'zeplanix-estate' ), array( 'off' => $on_off['off'], '5' => __( 'Every 5 seconds', 'zeplanix-estate' ), '8' => __( 'Every 8 seconds', 'zeplanix-estate' ) ) ),
		'cards'      => array( __( 'Slider on property cards', 'zeplanix-estate' ), $on_off ),
		'card_count' => array( __( 'Photos per card', 'zeplanix-estate' ), array( '5' => '5', '3' => '3', '8' => '8' ) ),
		'card_fit'   => array( __( 'Card photo framing', 'zeplanix-estate' ), $fit ),
	);
	return $fields;
}

/** Clean values from a save, a saved look or a nonce-protected preview. */
function zxes_photo_sanitize( $values ) {
	$clean = array();
	foreach ( zxes_photo_fields() as $key => $field ) {
		if ( is_array( $values ) && isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) && isset( $field[1][ (string) $values[ $key ] ] ) ) {
			$clean[ $key ] = (string) $values[ $key ];
		}
	}
	return $clean;
}

function zxes_photo_options() {
	static $options;
	if ( isset( $options ) ) {
		return $options;
	}
	$options = array();
	foreach ( zxes_photo_fields() as $key => $field ) {
		$options[ $key ] = (string) array_key_first( $field[1] );
	}
	$preview = zxes_preview_state();
	return $options = array_replace( $options, zxes_photo_sanitize( zxes_setting( 'photos' ) ), $preview ? $preview['photos'] : array() );
}

/** Exclude deleted and non-image attachments from the slider. */
function zxes_photo_ids( array $ids, $limit = 0 ) {
	$photos = array();
	foreach ( $ids as $id ) {
		if ( wp_attachment_is_image( $id ) && wp_get_attachment_image_url( $id, 'full' ) ) {
			$photos[] = $id;
			if ( $limit && count( $photos ) >= $limit ) {
				break;
			}
		}
	}
	return $photos;
}

function zxes_photo_icon( $name ) {
	if ( 'previous' === $name || 'next' === $name ) {
		return zxes_dir_icon( 'chevron-' . $name, 'zxps-di', '', '1.7' ); // Chosen per reading direction, never mirrored again.
	}
	$paths = array(
		'previous' => 'M14 6l-6 6 6 6',
		'next'     => 'M10 6l6 6-6 6',
		'expand'   => 'M8 4H4v4m12-4h4v4M4 16v4h4m12-4v4h-4',
		'close'    => 'M6 6l12 12M18 6L6 18',
		'zoom'     => 'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0Zm-2 4 6 6M7.5 10h5M10 7.5v5',
		'play'     => 'm9 5 11 7-11 7V5Z',
		'pause'    => 'M9 5v14m6-14v14',
		'photos'   => 'M3 5h18v14H3zM3 16l6-6 4 4 3-3 5 5m-6-8h.01',
	);
	return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . $paths[ $name ] . '"/></svg>';
}

/** Preserve WordPress sizes, srcset and attachment alt text. Inert templates load only when shown. */
function zxes_photo_image( $id, $variant, $first = false ) {
	$is_card = 'card' === $variant;
	$attrs   = array(
		'class'    => 'zxps-image',
		'decoding' => 'async',
		'loading'  => $is_card && $first ? 'lazy' : 'eager',
		'sizes'    => $is_card ? '(max-width: 680px) calc(100vw - 36px), 480px' : '(max-width: 900px) calc(100vw - 24px), 1180px',
	);
	if ( ! $is_card && $first ) {
		$attrs['fetchpriority'] = 'high';
	}
	$image = wp_get_attachment_image( $id, $is_card ? 'medium_large' : 'large', false, $attrs );
	return $image ?: '<img class="zxps-image" src="' . esc_url( wp_get_attachment_image_url( $id, 'full' ) ) . '" alt="' . esc_attr( get_post_meta( $id, '_wp_attachment_image_alt', true ) ) . '">';
}

function zxes_photo_button( $label, $icon, $control, $extra = '' ) {
	return '<button type="button" class="zxps-button" data-photo-' . $control . ' aria-label="' . esc_attr( $label ) . '"' . $extra . '>' . zxes_photo_icon( $icon ) . '</button>';
}

function zxes_photo_arrows() {
	return '<div class="zxps-arrows" data-photo-controls hidden>' . zxes_photo_button( __( 'Previous photo', 'zeplanix-estate' ), 'previous', 'prev', ' data-sp="-1"' ) . zxes_photo_button( __( 'Next photo', 'zeplanix-estate' ), 'next', 'next', ' data-sp="1"' ) . '</div>';
}

function zxes_photo_templates( array $ids, $variant ) {
	$html = '';
	foreach ( $ids as $index => $id ) {
		$html .= '<template data-photo-frame data-photo-src="' . esc_url( wp_get_attachment_image_url( $id, 'full' ) ) . '">' . ( $index ? zxes_photo_image( $id, $variant ) : '' ) . '</template>';
	}
	return $html;
}

function zxes_photo_counter( $total ) {
	return '<span class="zxps-count" data-photo-controls data-photo-count hidden><b data-photo-number>1</b><span aria-hidden="true">/</span><span>' . (int) $total . '</span></span><span class="screen-reader-text" data-photo-status aria-live="polite"></span>';
}

function zxes_card_photo_html( array $ids, $overlays ) {
	$options = zxes_photo_options();
	$images  = 'on' === $options['cards'] ? array_slice( $ids, 0, (int) $options['card_count'] ) : array_slice( $ids, 0, 1 );
	$count   = count( $images );
	/* translators: %d: the one-based photo number. */
	$attrs   = $count > 1 ? ' data-photo-unavailable="' . esc_attr__( 'Photo unavailable', 'zeplanix-estate' ) . '" data-photo="card" data-photo-effect="' . esc_attr( $options['motion'] ) . '" data-n="' . $count . '" data-i="0" data-photo-label="' . esc_attr__( 'Photo %d', 'zeplanix-estate' ) . '"' : '';
	$html    = '<div class="es-ph zxps-card-photo" data-photo-fit="' . esc_attr( $options['card_fit'] ) . '"' . $attrs . '>';
	$html   .= '<div class="zxps-stage" data-photo-stage>' . ( $count ? zxes_photo_image( $images[0], 'card', true ) : '<span class="zxps-empty" aria-hidden="true">' . zxes_photo_icon( 'photos' ) . '</span>' ) . '</div>';
	if ( $count > 1 ) {
		$html .= zxes_photo_arrows() . '<div class="es-dots zxps-dots" data-photo-controls hidden>';
		foreach ( $images as $index => $id ) {
			/* translators: %d: the one-based photo number. */
			$html .= '<button type="button" class="zxps-dot" data-photo-index="' . (int) $index . '" aria-label="' . esc_attr( sprintf( __( 'Photo %d', 'zeplanix-estate' ), $index + 1 ) ) . '" aria-current="' . ( $index ? 'false' : 'true' ) . '"><i aria-hidden="true"></i></button>';
		}
		$html .= '</div><span class="screen-reader-text" data-photo-status aria-live="polite"></span>' . zxes_photo_templates( $images, 'card' );
	}
	return $html . $overlays . '</div>';
}

function zxes_photo_thumbnail( $id, $index ) {
	$url   = wp_get_attachment_image_url( $id, 'full' );
	$image = wp_get_attachment_image( $id, 'medium', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
	/* translators: %d: the one-based photo number. */
	$label = sprintf( __( 'Photo %d', 'zeplanix-estate' ), $index + 1 );
	return '<a href="' . esc_url( $url ) . '" data-th="' . esc_url( $url ) . '" data-photo-index="' . (int) $index . '" aria-label="' . esc_attr( $label ) . '" aria-current="' . ( $index ? 'false' : 'true' ) . '">' . $image . '</a>';
}

function zxes_property_photo_gallery( array $ids, array $options, $video = '' ) {
	$count = count( $ids );
	$video_link = $video ? '<a class="es-pill zxps-video" href="' . esc_url( $video ) . '" target="_blank" rel="noopener">' . zxes_photo_icon( 'play' ) . esc_html__( 'Video', 'zeplanix-estate' ) . '</a>' : '';
	if ( ! $count ) {
		return $video_link;
	}
	$layout = $count > 1 || 'mosaic' !== $options['layout'] ? $options['layout'] : 'wide';
	$light   = 'slider' !== $options['mode'];
	$inline  = 'viewer' !== $options['mode'];
	$stage   = '<div class="es-ph zxps-main"><div class="zxps-stage" data-photo-stage data-main>';
	$stage  .= $light ? '<a class="zxps-open-image" href="' . esc_url( wp_get_attachment_image_url( $ids[0], 'full' ) ) . '" data-photo-open aria-label="' . esc_attr__( 'Open photos in full screen', 'zeplanix-estate' ) . '">' : '';
	$stage  .= zxes_photo_image( $ids[0], 'detail', true ) . ( $light ? '</a>' : '' ) . '</div>';
	$toolbar = '';
	if ( $count > 1 && $inline ) {
		$toolbar .= zxes_photo_arrows() . zxes_photo_counter( $count );
	}
	if ( $light || ( $count > 1 && $inline && 'off' !== $options['autoplay'] ) ) {
		$toolbar .= '<div class="zxps-actions" data-photo-controls hidden>';
		if ( $count > 1 && $inline && 'off' !== $options['autoplay'] ) {
			$toolbar .= '<button type="button" class="zxps-button" data-photo-play aria-label="' . esc_attr__( 'Pause slideshow', 'zeplanix-estate' ) . '"><span data-photo-play-icon hidden>' . zxes_photo_icon( 'play' ) . '</span><span data-photo-pause-icon>' . zxes_photo_icon( 'pause' ) . '</span></button>';
		}
		if ( $light ) {
			/* translators: %d: number of photos */
			$label = sprintf( _n( 'View %d photo', 'View %d photos', $count, 'zeplanix-estate' ), $count );
			$toolbar .= '<button type="button" class="zxps-button zxps-full-button" data-photo-open>' . zxes_photo_icon( 'expand' ) . esc_html( $label ) . '</button>';
		}
		$toolbar .= '</div>';
	}
	$stage .= $toolbar . $video_link . '</div>';
	$side   = '';
	if ( 'mosaic' === $layout ) {
		$side = '<div class="zxps-mosaic">';
		foreach ( array_slice( $ids, 1, 2, true ) as $index => $id ) {
			$side .= zxes_photo_thumbnail( $id, $index );
		}
		$side .= '</div>';
	}
	$thumbs = '';
	if ( $count > 1 && 'on' === $options['thumbs'] ) {
		$thumbs = '<div class="es-thumbs zxps-thumbs" data-photo-thumbs aria-label="' . esc_attr__( 'Thumbnails', 'zeplanix-estate' ) . '">';
		foreach ( $ids as $index => $id ) {
			$thumbs .= zxes_photo_thumbnail( $id, $index );
		}
		$thumbs .= '</div>';
	}
	$viewer = '';
	if ( $light ) {
		$viewer  = '<template data-photo-viewer><dialog class="zxps-viewer" aria-label="' . esc_attr__( 'Photos', 'zeplanix-estate' ) . '"><div class="zxps-viewer-inner"><div class="zxps-viewer-top"><span>' . esc_html__( 'Photos', 'zeplanix-estate' ) . '</span><div>' . zxes_photo_button( __( 'Zoom in or out', 'zeplanix-estate' ), 'zoom', 'zoom', ' aria-pressed="false"' ) . zxes_photo_button( __( 'Close photo viewer', 'zeplanix-estate' ), 'close', 'close', ' autofocus' ) . '</div></div><div class="zxps-viewer-stage"><div class="zxps-stage" data-photo-stage></div>';
		$viewer .= ( $count > 1 ? zxes_photo_arrows() : '' ) . '</div><div class="zxps-viewer-foot">' . zxes_photo_counter( $count ) . '</div></div></dialog></template>';
	}
	/* translators: %d: the one-based photo number. */
	return '<section id="zxes-property-photos" class="es-gal zxps-gallery" aria-label="' . esc_attr__( 'Photos', 'zeplanix-estate' ) . '" data-photo-unavailable="' . esc_attr__( 'Photo unavailable', 'zeplanix-estate' ) . '" data-photo="detail" data-photo-mode="' . esc_attr( $options['mode'] ) . '" data-photo-layout="' . esc_attr( $layout ) . '" data-photo-ratio="' . esc_attr( $options['ratio'] ) . '" data-photo-fit="' . esc_attr( $options['fit'] ) . '" data-photo-effect="' . esc_attr( $options['motion'] ) . '" data-photo-autoplay="' . ( $inline ? (int) $options['autoplay'] : 0 ) . '" data-photo-play-label="' . esc_attr__( 'Play slideshow', 'zeplanix-estate' ) . '" data-photo-pause-label="' . esc_attr__( 'Pause slideshow', 'zeplanix-estate' ) . '" data-photo-label="' . esc_attr__( 'Photo %d', 'zeplanix-estate' ) . '"><div class="zxps-hero">' . $stage . $side . '</div>' . $thumbs . zxes_photo_templates( $ids, 'detail' ) . $viewer . '</section>';
}

/** Use a published property with images in the Design preview. */
function zxes_photo_preview_property() {
	$ids = get_posts(
		array(
			'post_type'      => 'zxes_property',
			'post_status'    => 'publish',
			'posts_per_page' => 16,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- at most 16 published properties with a photo for the showroom.
				'relation' => 'OR',
				array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
				array( 'key' => '_zxes_gallery', 'value' => '', 'compare' => '!=' ),
			),
		)
	);
	$single = '';
	foreach ( $ids as $id ) {
		$count = count( zxes_photo_ids( zxes_prop_gallery( $id ), 2 ) );
		if ( $count > 1 ) {
			return get_permalink( $id );
		}
		if ( $count && ! $single ) {
			$single = get_permalink( $id );
		}
	}
	return $single;
}

function zxes_photo_settings_html() {
	$options = zxes_photo_options();
	$html    = '<div class="zxes-photo-settings">';
	foreach ( zxes_photo_fields() as $key => $field ) {
		if ( 'mode' === $key || 'cards' === $key ) {
			$heading = 'mode' === $key ? __( 'Property page', 'zeplanix-estate' ) : __( 'Property cards', 'zeplanix-estate' );
			$html   .= '<h3>' . esc_html( $heading ) . '</h3>';
		}
		$html .= '<label><span>' . esc_html( $field[0] ) . '</span><select name="zxes[photos][' . esc_attr( $key ) . ']" data-zxes-photo-option="' . esc_attr( $key ) . '">';
		foreach ( $field[1] as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $options[ $key ], (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></label>';
	}
	return $html . '</div>';
}

/** Global photography controls use the existing Settings capability and nonce. */
function zxes_photo_settings_section( array $settings ) {
	$page = (int) get_option( 'zxes_overview_page' );
	$preview = array(
		'overview' => $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '',
		'property' => zxes_photo_preview_property(),
		'nonce'    => wp_create_nonce( 'zxes_preview' ),
		'state'    => array(
			'theme'      => $settings['theme'],
			'card_style' => $settings['card_style'],
			'look'       => zxes_look(),
			'width'      => $settings['width'] ?? 'full',
		),
	);
	echo '<section class="zxes-card zxes-photo-card" id="zxes-photos" data-zxes-photo-settings><h2>' . esc_html__( 'Photos', 'zeplanix-estate' ) . '</h2><div class="zxes-photo-settings-grid">';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zxes_save_settings">';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'zxes_save_settings' ) ) . '">';
	echo wp_kses( zxes_photo_settings_html(), zxes_kses_admin() );
	echo '<p><button class="zxes-btn is-acc" type="submit">' . esc_html__( 'Save', 'zeplanix-estate' ) . '</button></p></form>';
	if ( $preview['property'] || $preview['overview'] ) {
		echo '<div class="zxes-photo-preview"><div hidden data-photo-preview-data>' . esc_html( (string) wp_json_encode( $preview, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ) . '</div><div class="zxes-photo-preview-tabs" role="group" aria-label="' . esc_attr__( 'Live preview', 'zeplanix-estate' ) . '">';
		if ( $preview['property'] ) {
			echo '<button type="button" data-photo-preview="property" aria-pressed="true">' . esc_html__( 'Property page', 'zeplanix-estate' ) . '</button>';
		}
		if ( $preview['overview'] ) {
			echo '<button type="button" data-photo-preview="overview" aria-pressed="' . ( $preview['property'] ? 'false' : 'true' ) . '">' . esc_html__( 'Overview page', 'zeplanix-estate' ) . '</button>';
		}
		echo '</div><iframe data-photo-preview-frame title="' . esc_attr__( 'Live preview', 'zeplanix-estate' ) . '" loading="lazy"></iframe></div>';
	}
	echo '</div></section>';
}
