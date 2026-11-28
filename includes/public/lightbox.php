<?php
/** Native WordPress image lightbox integration. @package WPSeedEvents */
defined( 'ABSPATH' ) || exit;

/** Get the registered Image block, letting a lazy block parser load it first. */
function wp_seed_events_get_image_block_registry( $block ) {
	$registry = WP_Block_Type_Registry::get_instance();
	if ( $registry->is_registered( 'core/image' ) ) {
		return $registry;
	}

	static $attempted = false;
	static $fallback_registry = null;
	if ( ! $attempted ) {
		$attempted = true;
		// Let block-aware themes initialize Core just as they do for post content.
		parse_blocks( serialize_block( $block ) );
		if ( $registry->is_registered( 'core/image' ) ) {
			return $registry;
		}

		if ( function_exists( 'register_block_core_image' ) ) {
			// Reuse Core's metadata and assets without occupying the global registry
			// if another integration will register the block later in the request.
			register_block_core_image();
			$image = $registry->get_registered( 'core/image' );
			if ( $image ) {
				$registry->unregister( 'core/image' );
				$fallback_registry = new WP_Block_Type_Registry();
				$fallback_registry->register( $image );
			}
		}
	}

	return $fallback_registry;
}

/**
 * Render a real core/image block: Core owns assets, directives, overlay and focus.
 * The plain source link remains available without JS or on older WordPress.
 */
function wp_seed_events_render_wordpress_lightbox_figure( $figure_html, $attachment_id, $gallery_id = '', $source_url = '' ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id || ! is_string( $figure_html ) || '' === trim( $figure_html ) ) {
		return $figure_html;
	}
	$source_url = esc_url( $source_url );
	$fallback = '' !== $source_url ? '<a class="wp-seed-event-visuals__source-link" href="' . $source_url . '">Voir l’image en taille originale</a>' : '';
	if ( ! function_exists( 'block_core_image_render_lightbox' ) || ! class_exists( 'WP_Block' ) || ! class_exists( 'WP_Block_Type_Registry' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $figure_html . $fallback;
	}
	$block_html = str_replace( 'class="wp-seed-event-visuals__figure"', 'class="wp-block-image wp-seed-event-visuals__figure"', $figure_html );
	$block = array(
		'blockName' => 'core/image',
		'attrs' => array( 'id' => $attachment_id, 'linkDestination' => 'none', 'scale' => 'contain', 'lightbox' => array( 'enabled' => true ) ),
		'innerBlocks' => array(),
		'innerHTML' => $block_html,
		'innerContent' => array( $block_html ),
	);
	$registry = wp_seed_events_get_image_block_registry( $block );
	if ( ! $registry ) {
		return $figure_html . $fallback;
	}

	$instance = new WP_Block( $block, array( 'galleryId' => sanitize_key( (string) $gallery_id ) ), $registry );
	$html = $instance->render();
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( array( 'tag_name' => 'BUTTON', 'class_name' => 'lightbox-trigger' ) ) ) {
		return ( '' !== trim( $html ) ? $html : $figure_html ) . $fallback;
	}

	// Classic themes can render the model after wp_head; print late image styles.
	wp_enqueue_style( 'wp-block-image' );
	wp_enqueue_script( 'wp-seed-events-native-image-focus', plugins_url( 'event-visuals-lightbox.js', __FILE__ ), array(), substr( hash_file( 'sha256', __DIR__ . '/event-visuals-lightbox.js' ), 0, 12 ), true );
	add_action( 'wp_footer', 'wp_seed_events_print_native_image_style', 1 );
	return $html . ( '' !== $fallback ? '<noscript>' . $fallback . '</noscript>' : '' );
}

function wp_seed_events_print_native_image_style() {
	wp_print_styles( 'wp-block-image' );
}
