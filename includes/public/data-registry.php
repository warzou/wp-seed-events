<?php
/**
 * Dynamic data registry for WP Seed Events.
 *
 * @package WPSeedEvents
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/organization.php';

add_action( 'save_post_wp_seed_event', 'wp_seed_events_dynamic_data_invalidate_event_cache', 100 );
add_action( 'added_post_meta', 'wp_seed_events_dynamic_data_invalidate_description_meta_cache', 10, 3 );
add_action( 'updated_post_meta', 'wp_seed_events_dynamic_data_invalidate_description_meta_cache', 10, 3 );
add_action( 'deleted_post_meta', 'wp_seed_events_dynamic_data_invalidate_description_meta_cache', 10, 3 );

function wp_seed_events_dynamic_data_fields() {
	$fields = array(
		'title'       => array(
			'key'         => 'title',
			'label'       => 'Titre',
			'type'        => 'text',
			'description' => 'Titre de l\'evenement.',
		),
		'types'       => array(
			'key'         => 'types',
			'label'       => 'Types',
			'type'        => 'text',
			'description' => 'Types associes a l\'evenement.',
		),
		'status'      => array(
			'key'         => 'status',
			'label'       => 'Statut',
			'type'        => 'text',
			'description' => 'Statut metier public de l\'evenement.',
		),
		'organization_mode' => array(
			'key'         => 'organization_mode',
			'label'       => 'Mode d’organisation',
			'type'        => 'text',
			'description' => 'Valeur de l’événement courant (organized ou participating).',
		),
		'programming_status' => array(
			'key'         => 'programming_status',
			'label'       => 'État de programmation',
			'type'        => 'text',
			'description' => 'État de programmation canonique de l’événement.',
		),
		'programming_text' => array(
			'key'         => 'programming_text',
			'label'       => 'Texte de programmation',
			'type'        => 'text',
			'description' => 'Information publique affichée quand les dates restent à programmer.',
		),
		'next_date'   => array(
			'key'         => 'next_date',
			'label'       => 'Prochaine date',
			'type'        => 'text',
			'description' => 'Prochaine date active aujourd\'hui ou dans le futur.',
		),
		'next_time'   => array(
			'key'         => 'next_time',
			'label'       => 'Prochaine heure',
			'type'        => 'text',
			'description' => 'Horaire de la prochaine date active.',
		),
		'display_date' => array(
			'key'         => 'display_date',
			'label'       => 'Date affichée',
			'type'        => 'text',
			'description' => 'Prochaine date active, sinon derniere date active.',
		),
		'display_time' => array(
			'key'         => 'display_time',
			'label'       => 'Heure affichée',
			'type'        => 'text',
			'description' => 'Horaire associe a la date de reference.',
		),
		'place'       => array(
			'key'         => 'place',
			'label'       => 'Lieu',
			'type'        => 'text',
			'description' => 'Nom du lieu de l\'evenement.',
		),
		'place_address' => array(
			'key'         => 'place_address',
			'label'       => 'Adresse du lieu',
			'type'        => 'text',
			'description' => 'Adresse seule du lieu de l\'evenement.',
		),
		'contact'     => array(
			'key'         => 'contact',
			'label'       => 'Contact',
			'type'        => 'text',
			'description' => 'Contact public de l\'événement.',
		),
		'description' => array(
			'key'         => 'description',
			'label'       => 'Description complète',
			'type'        => 'text',
			'description' => 'Description complète de l\'événement.',
		),
		'excerpt'     => array(
			'key'         => 'excerpt',
			'label'       => 'Description courte effective',
			'type'        => 'text',
			'description' => 'Description courte effective de l\'événement.',
		),
		'description_excerpt' => array(
			'key'         => 'description_excerpt',
			'label'       => 'Extrait du contenu',
			'type'        => 'text',
			'description' => 'Les 28 premiers mots du contenu, sans modifier le résumé manuel.',
		),
		'practical_info' => array(
			'key'         => 'practical_info',
			'label'       => 'Informations pratiques',
			'type'        => 'text',
			'description' => 'Informations pratiques propres a l\'evenement.',
		),
		'event_documents' => array('key'=>'event_documents','label'=>'Documents associés','type'=>'text','description'=>'Liste HTML des documents associés.'),
		'event_documents_count' => array('key'=>'event_documents_count','label'=>'Nombre de documents','type'=>'text','description'=>'Nombre de documents canoniques associés.'),
		'event_document_filename' => array(
			'key'         => 'event_document_filename',
			'label'       => 'Nom du fichier',
			'type'        => 'text',
			'description' => 'Nom technique du fichier PDF complementaire.',
		),
		'event_document_display_name' => array(
			'key'         => 'event_document_display_name',
			'label'       => 'Nom du document',
			'type'        => 'text',
			'description' => 'Nom editorial du document, avec repli sur le nom de fichier nettoye.',
		),
		'url'         => array(
			'key'         => 'url',
			'label'       => 'URL de l’événement',
			'type'        => 'url',
			'description' => 'URL publique canonique de l\'evenement.',
		),
		'place_url'   => array(
			'key'         => 'place_url',
			'label'       => 'URL du lieu',
			'type'        => 'url',
			'description' => 'URL publique associee au lieu.',
		),
		'event_document_url' => array(
			'key'         => 'event_document_url',
			'label'       => 'URL du document',
			'type'        => 'url',
			'description' => 'URL du premier document associé disponible.',
		),
		'calendar_all_occurrences_url' => array(
			'key'         => 'calendar_all_occurrences_url',
			'label'       => 'Ajouter toutes les dates au calendrier',
			'type'        => 'url',
			'description' => 'URL publique du fichier calendrier contenant toutes les occurrences futures actives.',
		),
		'communication_visual' => array(
			'key'         => 'communication_visual',
			'label'       => 'Visuel de communication',
			'type'        => 'image',
			'description' => 'Premier visuel de communication normalise.',
		),
	);

	$formats = array(
		'title'                          => 'plain_text',
		'types'                          => 'plain_text',
		'status'                         => 'plain_text',
		'programming_status'             => 'plain_text',
		'organization_mode'              => 'plain_text',
		'programming_text'               => 'multiline_text',
		'next_date'                      => 'plain_text',
		'next_time'                      => 'plain_text',
		'display_date'                   => 'plain_text',
		'display_time'                   => 'plain_text',
		'place'                          => 'plain_text',
		'place_address'                  => 'plain_text',
		'contact'                        => 'multiline_text',
		'description'                    => 'rich_html',
		'excerpt'                        => 'multiline_text',
		'description_excerpt'            => 'plain_text',
		'practical_info'                 => 'multiline_text',
		'event_documents'                => 'rich_html',
		'event_documents_count'          => 'plain_text',
		'event_document_filename'        => 'plain_text',
		'event_document_display_name'    => 'plain_text',
		'url'                            => 'url',
		'place_url'                      => 'url',
		'event_document_url'             => 'url',
		'calendar_all_occurrences_url'   => 'url',
		'communication_visual'           => 'image',
	);

	foreach ( $formats as $field => $format ) {
		$fields[ $field ]['format'] = $format;
	}

	return $fields;
}

function wp_seed_events_dynamic_data_field_format( $field ) {
	$fields = wp_seed_events_dynamic_data_fields();
	$field  = sanitize_key( (string) $field );

	return isset( $fields[ $field ]['format'] ) ? (string) $fields[ $field ]['format'] : '';
}

/**
 * Read Event Data once per event during the current PHP request.
 *
 * Empty results are cached deliberately so repeated invalid contexts do not
 * trigger additional Event Data work.
 *
 * @internal
 *
 * @param int $event_id Event post ID.
 * @return array
 */
function &wp_seed_events_dynamic_data_event_cache() {
	static $event_cache = array();

	return $event_cache;
}

function wp_seed_events_dynamic_data_get_event_data( $event_id ) {
	$event_cache =& wp_seed_events_dynamic_data_event_cache();
	$event_id     = absint( $event_id );

	if ( 0 === $event_id ) {
		return array();
	}

	if ( ! array_key_exists( $event_id, $event_cache ) ) {
		$event_cache[ $event_id ] = wp_seed_events_get_event_data( $event_id );
	}

	return $event_cache[ $event_id ];
}

function wp_seed_events_dynamic_data_invalidate_event_cache( $event_id = 0 ) {
	$event_cache =& wp_seed_events_dynamic_data_event_cache();
	$event_id     = absint( $event_id );

	if ( 0 === $event_id ) {
		$event_cache = array();
		return;
	}

	unset( $event_cache[ $event_id ] );
}

function wp_seed_events_dynamic_data_invalidate_description_meta_cache( $meta_id, $event_id, $meta_key ) {
	unset( $meta_id );

	if (
		in_array(
			(string) $meta_key,
			array(
				'_wp_seed_event_documents',
				'_wp_seed_event_flyer_pdf_id',
				'_wp_seed_event_document_display_name',
				'_wp_seed_event_illustration_ids',
				'_thumbnail_id',
				WP_SEED_EVENTS_SHORT_DESCRIPTION_META_KEY,
				WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY,
				WP_SEED_EVENTS_PROGRAMMING_STATUS_META_KEY,
				WP_SEED_EVENTS_PROGRAMMING_TEXT_META_KEY,
				WP_SEED_EVENTS_PROGRAMMING_VISIBLE_UNTIL_META_KEY,
			),
			true
		)
	) {
		wp_seed_events_dynamic_data_invalidate_event_cache( $event_id );
	}
}

/**
 * Normalize a public multiline value without flattening useful line breaks.
 *
 * @param mixed $value Raw public value.
 * @return string
 */
function wp_seed_events_dynamic_data_multiline_text( $value ) {
	$value = wp_strip_all_tags( strip_shortcodes( (string) $value ) );
	$value = str_replace( array( "\r\n", "\r" ), "\n", $value );
	$lines = array_map(
		static function ( $line ) {
			return trim( preg_replace( '/[ \t]+/', ' ', $line ) );
		},
		explode( "\n", $value )
	);

	return trim( implode( "\n", $lines ) );
}

function wp_seed_events_dynamic_data_contact_text( $contacts ) {
	$lines = array();

	foreach ( is_array( $contacts ) ? $contacts : array() as $contact ) {
		if ( ! is_array( $contact ) ) {
			continue;
		}

		$parts = array_filter(
			array(
				trim( wp_strip_all_tags( (string) ( $contact['name'] ?? '' ) ) ),
				wp_seed_events_normalize_person_phone( $contact['public_phone'] ?? '' ),
				wp_seed_events_normalize_person_email( $contact['public_email'] ?? '' ),
				wp_seed_events_normalize_person_link( $contact['public_url'] ?? '' ),
			)
		);

		if ( array() !== $parts ) {
			$lines[] = implode( ' · ', $parts );
		}
	}

	return implode( "\n", $lines );
}

/**
 * Validate and normalize a public image object supplied by Event Data.
 *
 * @param mixed $value Candidate Event Data media object.
 * @return array
 */
function wp_seed_events_dynamic_data_image_value( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	if ('missing' === ($value['availability'] ?? '')) return null;
	$attachment_id = absint( $value['id'] ?? 0 );
	$mime_type     = strtolower( trim( (string) ( $value['mime_type'] ?? '' ) ) );
	$url           = wp_seed_events_sanitize_public_http_url( $value['url'] ?? '' );

	if ( 0 === $attachment_id || 0 !== strpos( $mime_type, 'image/' ) || '' === $url ) {
		return array();
	}

	return array(
		'id'        => $attachment_id,
		'url'       => $url,
		'mime_type' => $mime_type,
		'title'     => trim( wp_strip_all_tags( (string) ( $value['title'] ?? '' ), true ) ),
		'alt'       => trim( wp_strip_all_tags( (string) ( $value['alt'] ?? '' ), true ) ),
		'caption'   => trim( wp_strip_all_tags( (string) ( $value['caption'] ?? '' ), true ) ),
		'width'     => isset( $value['width'] ) && is_numeric( $value['width'] ) ? absint( $value['width'] ) : null,
		'height'    => isset( $value['height'] ) && is_numeric( $value['height'] ) ? absint( $value['height'] ) : null,
		'filename'  => sanitize_file_name( wp_basename( str_replace( '\\', '/', (string) ( $value['filename'] ?? '' ) ) ) ),
	);
}

/**
 * Project one supported image attribute for a Dynamic Data consumer.
 *
 * @param string $field          Registry image field.
 * @param string $attribute_name Consumer attribute name.
 * @param int    $event_id       Event post ID.
 * @param array  $context        Optional resolution context.
 * @return int|string
 */
function wp_seed_events_dynamic_data_get_image_attribute( $field, $attribute_name, $event_id = 0, $context = array() ) {
	$field          = sanitize_key( (string) $field );
	$attribute_name = sanitize_key( (string) $attribute_name );
	$fields         = wp_seed_events_dynamic_data_fields();

	if (
		! isset( $fields[ $field ] )
		|| 'image' !== ( $fields[ $field ]['type'] ?? '' )
		|| ! in_array( $attribute_name, array( 'id', 'url', 'alt', 'title', 'caption' ), true )
	) {
		return 'id' === $attribute_name ? 0 : '';
	}

	$image = wp_seed_events_dynamic_data_get_value( $field, $event_id, $context );

	if ( ! is_array( $image ) || array() === $image ) {
		return 'id' === $attribute_name ? 0 : '';
	}

	return 'id' === $attribute_name
		? absint( $image['id'] ?? 0 )
		: (string) ( $image[ $attribute_name ] ?? '' );
}

// Values are neutral registry projections; final escaping belongs to each rendering consumer.
function wp_seed_events_dynamic_data_get_value( $field, $event_id = 0, $context = array() ) {
	$field = sanitize_key( (string) $field );

	if ( ! array_key_exists( $field, wp_seed_events_dynamic_data_fields() ) ) {
		return '';
	}

	$event_id = wp_seed_events_dynamic_data_event_id( $event_id, $context );

	if ( 0 === $event_id ) {
		return '';
	}

	$event = wp_seed_events_dynamic_data_get_event_data( $event_id );

	if ( array() === $event ) {
		return '';
	}

	switch ( $field ) {
		case 'title':
			return trim( wp_strip_all_tags( (string) ( $event['title'] ?? '' ) ) );
		case 'types':
			return empty( $event['types'] ) || ! is_array( $event['types'] ) ? '' : implode( ', ', array_map( 'wp_strip_all_tags', $event['types'] ) );
		case 'status':
			return wp_seed_events_public_event_status_label( $event['lifecycle'] ?? '' );
		case 'organization_mode':
			return $event['organization_mode'] ?? '';
		case 'programming_status':
			return wp_seed_events_programming_status_label( $event['programming_status'] ?? '' );
		case 'programming_text':
			return wp_seed_events_dynamic_data_multiline_text( $event['programming_text'] ?? '' );
		case 'next_date':
			return trim( wp_strip_all_tags( wp_seed_events_public_event_next_date_line( $event ) ) );
		case 'next_time':
			return trim( wp_strip_all_tags( wp_seed_events_public_event_next_time_line( $event ) ) );
		case 'display_date':
			return trim( wp_strip_all_tags( wp_seed_events_public_event_display_date_line( $event ) ) );
		case 'display_time':
			return trim( wp_strip_all_tags( wp_seed_events_public_event_display_time_line( $event ) ) );
		case 'place':
			return empty( $event['place']['name'] ) ? '' : trim( wp_strip_all_tags( (string) $event['place']['name'] ) );
		case 'place_address':
			return trim( wp_strip_all_tags( (string) ( $event['place_address'] ?? '' ) ) );
		case 'contact':
			return wp_seed_events_dynamic_data_contact_text( $event['contact'] ?? array() );
		case 'description':
			return wp_seed_events_render_rich_content( $event['description'] ?? '' );
		case 'excerpt':
			return wp_seed_events_dynamic_data_multiline_text( $event['excerpt'] ?? '' );
		case 'description_excerpt':
			return wp_seed_events_trim_multiline_words( wp_seed_events_description_content_to_text( $event['description'] ?? '' ), 28 );
		case 'practical_info':
			return wp_seed_events_dynamic_data_multiline_text( $event['practical_info'] ?? '' );
		case 'event_documents':
			return wp_seed_events_render_public_event_document_section($event);
		case 'event_documents_count':
			return (string) count($event['event_documents'] ?? (is_array($event['event_document']??null)?array($event['event_document']):array()));
		case 'event_document_filename':
			return trim( wp_strip_all_tags( (string) ( $event['event_document_filename'] ?? '' ) ) );
		case 'event_document_display_name':
			return trim( wp_strip_all_tags( (string) ( $event['event_document_display_name'] ?? '' ) ) );
		case 'url':
			return wp_seed_events_sanitize_public_http_url( $event['url'] ?? '' );
		case 'place_url':
			return wp_seed_events_sanitize_public_http_url( $event['place_url'] ?? '' );
		case 'event_document_url':
			return wp_seed_events_sanitize_public_http_url( $event['event_document_url'] ?? '' );
		case 'calendar_all_occurrences_url':
			return wp_seed_events_sanitize_public_http_url( $event['calendar_all_occurrences_url'] ?? '' );
		case 'communication_visual':
			return wp_seed_events_dynamic_data_image_value( $event['communication_visual'] ?? null );
		default:
			return '';
	}
}

function wp_seed_events_dynamic_data_event_id( $event_id = 0, $context = array() ) {
	$event_id = absint( $event_id );

	if ( 0 !== $event_id ) {
		return $event_id;
	}

	if ( isset( $context['event_id'] ) ) {
		$event_id = absint( $context['event_id'] );
	}

	if ( 0 === $event_id && isset( $context['post_id'] ) ) {
		$event_id = absint( $context['post_id'] );
	}

	if ( 0 !== $event_id ) {
		return $event_id;
	}

	global $wp_seed_events_public_event_id;

	$event_id = absint( $wp_seed_events_public_event_id ?? 0 );

	if ( 0 !== $event_id ) {
		return $event_id;
	}

	$current_id = get_the_ID();

	if ( $current_id && 'wp_seed_event' === get_post_type( $current_id ) ) {
		return absint( $current_id );
	}

	return 0;
}
