<?php
/** Shared public document renderer. */
defined( 'ABSPATH' ) || exit;

function wp_seed_events_public_document_name_display_option( $value ) {
	$value = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';

	return in_array( $value, array( 'text', 'name', 'text_name' ), true ) ? $value : 'text_name';
}

function wp_seed_events_public_document_name_position_option( $value ) {
	return 'next_line' === sanitize_key( is_scalar( $value ) ? (string) $value : '' ) ? 'next_line' : 'inline';
}

/** A registered thumbnail may be hard-cropped; use full when its ratio differs. */
function wp_seed_events_public_event_document_media_is_valid( $media ) {
	if ( ! is_array( $media ) ) {
		return false;
	}

	$attachment_id = isset( $media['id'] ) ? absint( $media['id'] ) : 0;
	$url           = isset( $media['url'] ) && is_scalar( $media['url'] ) ? trim( (string) $media['url'] ) : '';
	$mime_type     = isset( $media['mime_type'] ) && is_scalar( $media['mime_type'] ) ? strtolower( trim( (string) $media['mime_type'] ) ) : '';

	return $attachment_id > 0 && '' !== $url && ( 'application/pdf' === $mime_type || ( function_exists( 'wp_seed_events_document_mime_types' ) && in_array( $mime_type, wp_seed_events_document_mime_types(), true ) ) );
}

function wp_seed_events_render_public_event_document_section( $event, $options = array() ) {
	if ( ! is_array( $event ) || ! wp_seed_events_public_boolean_option( $options['show_document'] ?? true, true ) ) {
		return '';
	}
	$documents = array_key_exists( 'event_documents', $event )
		? $event['event_documents']
		: array( $event['event_document'] ?? null );
	$items = array();
	foreach ( is_array( $documents ) ? $documents : array() as $document ) {
		$id = is_array( $document ) ? absint( $document['id'] ?? 0 ) : 0;
		if ( ! $id || isset( $items[ $id ] ) ) {
			continue;
		}
		if ( 'missing' === ( $document['availability'] ?? '' ) ) {
			$name = sanitize_text_field( (string) ( $document['display_name'] ?? '' ) );
			$items[ $id ] = '<p class="wp-seed-event-media-unavailable" role="status">Document temporairement indisponible'
				. ( '' === $name ? '.' : ' : ' . esc_html( $name ) ) . '</p>';
		} else {
			$items[ $id ] = wp_seed_events_render_public_event_document_item_section( $document, $options );
		}
	}

	$items = array_filter( $items );
	if ( count( $items ) < 2 ) {
		return $items ? reset( $items ) : '';
	}

	return '<div class="wp-seed-event-documents" role="list" aria-label="Documents associés">'
		. implode( '', array_map( static function ( $item ) {
			return '<div class="wp-seed-event-documents__item" role="listitem">' . $item . '</div>';
		}, $items ) ) . '</div>';
}

function wp_seed_events_render_public_event_document_item_section( $document, $options = array() ) {
	$options = wp_parse_args(
		is_array( $options ) ? $options : array(),
		array(
			'show_document' => true,
			'link_text'     => 'Télécharger le document',
			'name_display'  => 'text_name',
			'name_position' => 'inline',
		)
	);


	if (
		! wp_seed_events_public_boolean_option( $options['show_document'], true )
		|| ! wp_seed_events_public_event_document_media_is_valid( $document )
	) {
		return '';
	}

	$url = esc_url( (string) ( $document['url'] ?? '' ) );

	if ( '' === $url ) {
		return '';
	}

	$link_text = sanitize_text_field( is_scalar( $options['link_text'] ) ? (string) $options['link_text'] : '' );
	$name      = sanitize_text_field( (string) ( $document['display_name'] ?? '' ) );
	$display   = wp_seed_events_public_document_name_display_option( $options['name_display'] );
	$position  = wp_seed_events_public_document_name_position_option( $options['name_position'] );
	$parts     = array();

	if ( in_array( $display, array( 'text', 'text_name' ), true ) && '' !== $link_text ) {
		$parts[] = '<span class="wp-seed-event-document__link-text">' . esc_html( $link_text ) . '</span>';
	}

	if ( in_array( $display, array( 'name', 'text_name' ), true ) && '' !== $name ) {
		$parts[] = '<span class="wp-seed-event-document__name">' . esc_html( $name ) . '</span>';
	}

	if ( array() === $parts ) {
		return '';
	}

	$separator = 'text_name' === $display && 'inline' === $position && 2 === count( $parts )
		? '<span class="wp-seed-event-document__separator" aria-hidden="true"> — </span>'
		: '';
	$content   = 2 === count( $parts ) ? $parts[0] . $separator . $parts[1] : $parts[0];
	if ( wp_seed_events_public_boolean_option( $options['show_format'] ?? false, false ) && ! empty( $document['format'] ) ) {
		$content .= '<span class="wp-seed-event-document__format"> (' . esc_html( $document['format'] ) . ')</span>';
	}
	$classes   = 'wp-seed-event-document is-name-' . $position;

	return '<section class="wp-seed-event-section wp-seed-event-section--document ' . esc_attr( $classes ) . '" aria-label="Document associé">'
		. '<a class="wp-seed-event-document__link" href="' . $url . '">' . $content . '</a>'
		. '</section>';
}
