<?php
/**
 * Editorial organization mode control.
 *
 * @package WPSeedEvents
 */

defined( 'ABSPATH' ) || exit;

function wp_seed_events_add_event_organization_meta_box() {
	add_meta_box(
		'wp_seed_events_organization',
		__( 'Organisation de l’événement', 'wp-seed-events' ),
		'wp_seed_events_render_event_organization_meta_box',
		'wp_seed_event',
		'side'
	);
}

function wp_seed_events_render_event_organization_meta_box( $post ) {
	$mode = wp_seed_events_get_event_organization_mode( $post->ID );
	wp_nonce_field( 'wp_seed_events_save_organization_' . $post->ID, 'wp_seed_events_organization_nonce' );
	?>
	<p><label><input type="checkbox" name="wp_seed_event_organization_mode" value="participating" aria-describedby="wp-seed-events-organization-help" <?php checked( $mode, 'participating' ); ?>> <?php esc_html_e( 'Simple participation', 'wp-seed-events' ); ?></label></p>
	<p id="wp-seed-events-organization-help" class="description"><?php esc_html_e( "Cochez cette case si l'événement est organisé par un tiers et que votre structure y participe.", 'wp-seed-events' ); ?></p>
	<?php
}

function wp_seed_events_save_event_organization_mode( $post_id ) {
	$nonce = $_POST['wp_seed_events_organization_nonce'] ?? null;

	if ( ! is_string( $nonce )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| wp_is_post_revision( $post_id )
		|| 'wp_seed_event' !== get_post_type( $post_id )
		|| ! current_user_can( 'edit_post', $post_id )
		|| ! wp_verify_nonce( wp_unslash( $nonce ), 'wp_seed_events_save_organization_' . $post_id ) ) {
		return;
	}

	// A validated metabox submits no checkbox value when the box is unchecked.
	$raw_mode = $_POST['wp_seed_event_organization_mode'] ?? 'organized';
	if ( ! is_string( $raw_mode ) ) {
		return;
	}

	$mode = wp_seed_events_normalize_organization_mode( wp_unslash( $raw_mode ), '' );

	if ( '' === $mode || $mode === wp_seed_events_get_event_organization_mode( $post_id ) ) {
		return;
	}

	if ( 'participating' === $mode ) {
		update_post_meta( $post_id, WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY, $mode );
	} else {
		delete_post_meta( $post_id, WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY );
	}
}
