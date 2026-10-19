<?php
/** Builder-independent event sharing data. No SEO plugin or rendering side effects. */
defined( 'ABSPATH' ) || exit;

/** Plain public text, without executing content filters, blocks or shortcodes. */
function wp_seed_events_share_plain_text( $value ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$value = preg_replace( '#<!--.*?-->|<(script|style|noscript|iframe)\b[^>]*>.*?</\1\s*>#is', ' ', $value );
	$value = preg_replace( '#</(?:p|div|li|h[1-6])\s*>|<br\s*/?>#i', ' ', $value );
	$value = wp_strip_all_tags( (string) $value, true );
	// Also remove tokens of unregistered legacy shortcodes, without executing them.
	$value = preg_replace( '/\[\/?[a-zA-Z_][a-zA-Z0-9_:\-]*(?:\s[^\]]*)?\/?\]/u', ' ', $value );
	return trim( (string) preg_replace( '/[\s\x{00a0}]+/u', ' ', (string) $value ) );
}

/** Bound the shared representation, never the authored event content. */
function wp_seed_events_share_description_text( $value ) {
	$text = wp_seed_events_share_plain_text( $value );
	preg_match_all( '/\X/u', $text, $characters );
	if ( count( $characters[0] ) <= 200 ) {
		return $text;
	}
	$prefix = implode( '', array_slice( $characters[0], 0, 199 ) );
	$prefix = preg_replace( '/\s+\S*$/u', '', $prefix );
	return rtrim( $prefix, " \t\n\r\0\x0B,;:" ) . '…';
}

function wp_seed_events_share_public_url( $value ) {
	$url = esc_url_raw( is_scalar( $value ) ? (string) $value : '', array( 'http', 'https' ) );
	$parts = parse_url( $url );
	return is_array( $parts ) && ! empty( $parts['host'] ) && empty( $parts['user'] ) && empty( $parts['pass'] )
		&& in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) ? $url : '';
}

function wp_seed_events_share_image( $image ) {
	if ( ! is_array( $image ) || empty( $image['id'] ) ) {
		return null;
	}
	if ( function_exists( 'get_post' ) ) {
		$attachment = get_post( (int) $image['id'] );
		if ( ! $attachment || 'attachment' !== $attachment->post_type || ! in_array( $attachment->post_status, array( 'inherit', 'publish' ), true ) || '' !== (string) $attachment->post_password ) {
			return null;
		}
	}
	$url = wp_seed_events_share_public_url( $image['url'] ?? '' );
	if ( '' === $url || ! in_array( $image['mime_type'] ?? '', array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true ) ) {
		return null;
	}
	return array(
		'id' => (int) $image['id'], 'url' => $url,
		'width' => max( 0, (int) ( $image['width'] ?? 0 ) ),
		'height' => max( 0, (int) ( $image['height'] ?? 0 ) ),
		'alt' => wp_seed_events_share_plain_text( $image['alt'] ?? '' ),
		'mime_type' => $image['mime_type'],
	);
}

/** The sole fallback resolver, usable with Event Data by every renderer. */
function wp_seed_events_resolve_event_share_metadata( $event, $overrides = array() ) {
	if ( ! is_array( $event ) ) {
		return array();
	}
	$title = wp_seed_events_share_plain_text( $overrides['title'] ?? '' );
	$title = '' !== $title ? $title : wp_seed_events_share_plain_text( $event['title'] ?? '' );
	$url = wp_seed_events_share_public_url( $event['url'] ?? '' );
	if ( '' === $title || '' === $url ) {
		return array();
	}
	$description = wp_seed_events_share_description_text( $overrides['description'] ?? '' );
	foreach ( array( $event['short_description'] ?? '', $event['excerpt'] ?? $event['short_description_effective'] ?? '', $event['description'] ?? '' ) as $candidate ) {
		if ( '' !== $description ) {
			break;
		}
		$candidate = wp_seed_events_share_description_text( $candidate );
		if ( '' !== $candidate && $candidate !== $title ) {
			$description = $candidate;
			break;
		}
	}
	$image = null;
	foreach ( array( $overrides['image'] ?? null, $event['communication_visual'] ?? null, $event['featured_image'] ?? null ) as $candidate ) {
		$image = wp_seed_events_share_image( $candidate );
		if ( null !== $image ) {
			break;
		}
	}
	return array( 'title' => $title, 'description' => $description, 'image' => $image, 'url' => $url );
}

function wp_seed_events_event_share_overrides( $event_id ) {
	if ( ! $event_id || ! function_exists( 'get_post_meta' ) ) {
		return array();
	}
	$image_id = (int) get_post_meta( $event_id, '_wp_seed_event_share_image_id', true );
	return array(
		'title' => get_post_meta( $event_id, '_wp_seed_event_share_title', true ),
		'description' => get_post_meta( $event_id, '_wp_seed_event_share_description', true ),
		'image' => $image_id && function_exists( 'wp_seed_events_get_media_object' ) ? wp_seed_events_get_media_object( $image_id, 'image/' ) : null,
	);
}

/** Public API: no draft/password data, no dependency on lifecycle/rendering APIs. */
function wp_seed_events_get_event_share_metadata( $event_id ) {
	$post = get_post( (int) $event_id );
	if ( ! $post || 'wp_seed_event' !== $post->post_type || 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
		return array();
	}
	$media = wp_seed_events_get_event_media( $post->ID );
	$event = array(
		'id' => $post->ID, 'title' => get_the_title( $post->ID ), 'url' => get_permalink( $post->ID ),
		'short_description' => get_post_meta( $post->ID, '_wp_seed_event_short_description', true ),
		'excerpt' => $post->post_excerpt, 'description' => $post->post_content,
		'communication_visual' => $media['communication_visual'], 'featured_image' => $media['featured_image'],
	);
	return wp_seed_events_resolve_event_share_metadata( $event, wp_seed_events_event_share_overrides( $post->ID ) );
}
