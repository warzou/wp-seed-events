<?php
/**
 * Canonical organization mode of an event.
 *
 * @package WPSeedEvents
 */

defined( 'ABSPATH' ) || exit;

const WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY = '_wp_seed_event_organization_mode';

/** Accept only exact tokens, with a caller-specific fallback. */
function wp_seed_events_normalize_organization_mode( $value, $default = 'organized' ) {
	return in_array( $value, array( 'organized', 'participating' ), true ) ? $value : $default;
}

/** Legacy and unrecognized values keep the default. */
function wp_seed_events_get_event_organization_mode( $event_id ) {
	$values = get_post_meta( $event_id, WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY, false );

	foreach ( (array) $values as $value ) {
		if ( 'participating' === wp_seed_events_normalize_organization_mode( $value ) ) {
			return 'participating';
		}
	}

	return 'organized';
}

/** Filter the parent post in either indexed collection, without duplicating rows. */
function wp_seed_events_event_organization_sql( $mode ) {
	global $wpdb;

	if ( 'all' === $mode ) {
		return '';
	}

	// Keep the indexed key lookup and use the binary checks for PHP parity.
	$participating = $wpdb->prepare(
		"EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} organization_meta
			WHERE organization_meta.post_id = event_posts.ID
				AND organization_meta.meta_key = %s
				AND CAST(organization_meta.meta_key AS BINARY) = %s
				AND CAST(organization_meta.meta_value AS BINARY) = %s
		)",
		WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY,
		WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY,
		'participating'
	);

	return 'organized' === $mode ? 'NOT ' . $participating : $participating;
}

/** Expose the normalized field under the post controller's normal permissions. */
function wp_seed_events_register_organization_mode_rest_field() {
	register_rest_field(
		'wp_seed_event',
		'organization_mode',
		array(
			'get_callback' => static function ( $prepared ) {
				return wp_seed_events_get_event_organization_mode( absint( $prepared['id'] ) );
			},
			'schema'       => array(
				'description' => 'How the site organization is involved in the event.',
				'type'        => 'string',
				'enum'        => array( 'organized', 'participating' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		)
	);
}
