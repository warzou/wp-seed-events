<?php
/**
 * Contract for the parent event's organization mode and normal admin save.
 *
 * @package WPSeedEvents
 */

define( 'ABSPATH', __DIR__ . '/' );
if ( in_array( 'autosave', $argv, true ) ) {
	define( 'DOING_AUTOSAVE', true );
}

const LEGACY_EVENT = 9;
const SECOND_EVENT = 10;
$data   = array();
$writes = 0;
$may_edit = true;
$is_revision = false;

function get_post_meta( $id, $key, $single ) {
	return $GLOBALS['data'][ $id ][ $key ] ?? array();
}
function update_post_meta( $id, $key, $value ) {
	$GLOBALS['writes']++;
	$GLOBALS['data'][ $id ][ $key ] = array( $value );
}
function delete_post_meta( $id, $key ) {
	$GLOBALS['writes']++;
	unset( $GLOBALS['data'][ $id ][ $key ] );
}
function get_post_type( $id ) {
	return in_array( $id, array( LEGACY_EVENT, SECOND_EVENT ), true ) ? 'wp_seed_event' : 'page';
}
function current_user_can( $cap, $id ) {
	return 'edit_post' === $cap && LEGACY_EVENT === $id && $GLOBALS['may_edit'];
}
function wp_is_post_revision( $id ) {
	return $GLOBALS['is_revision'] ? $id : false;
}
function wp_verify_nonce( $nonce, $action ) {
	return 'valid-for-' . LEGACY_EVENT === $nonce && 'wp_seed_events_save_organization_' . LEGACY_EVENT === $action;
}
function wp_unslash( $value ) {
	return stripslashes( $value );
}
function wp_nonce_field( $action, $name ) {
	echo '<input type="hidden" name="', $name, '" value="', $action, '">';
}
function checked( $actual, $expected ) {
	if ( $actual === $expected ) {
		echo 'checked="checked"';
	}
}
function esc_html_e( $text, $domain ) {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

require dirname( __DIR__ ) . '/includes/public/organization.php';
require dirname( __DIR__ ) . '/includes/admin/event-organization.php';

function check_organization( $result, $name ) {
	if ( ! $result ) {
		throw new RuntimeException( $name );
	}
	echo 'PASS ', $name, PHP_EOL;
}

function submit_organization( $value = null, $nonce = 'valid-for-' . LEGACY_EVENT ) {
	$_POST = array();
	if ( null !== $nonce ) {
		$_POST['wp_seed_events_organization_nonce'] = $nonce;
	}
	if ( null !== $value ) {
		$_POST['wp_seed_event_organization_mode'] = $value;
	}
	wp_seed_events_save_event_organization_mode( LEGACY_EVENT );
	$_POST = array();
}

function check_organization_checkbox( $id, $is_checked, $label ) {
	ob_start();
	wp_seed_events_render_event_organization_meta_box( (object) array( 'ID' => $id ) );
	$html = ob_get_clean();
	check_organization(
		1 === substr_count( $html, 'type="checkbox"' )
		&& str_contains( $html, 'value="participating"' )
		&& $is_checked === str_contains( $html, 'checked="checked"' )
		&& str_contains( $html, 'Simple participation' )
		&& str_contains( html_entity_decode( $html, ENT_QUOTES, 'UTF-8' ), "Cochez cette case si l'événement est organisé par un tiers et que votre structure y participe." )
		&& ! str_contains( $html, 'type="radio"' )
		&& ! str_contains( $html, 'Organisé par nous' )
		&& ! str_contains( $html, 'Nous participons' ),
		$label
	);
}

$key = WP_SEED_EVENTS_ORGANIZATION_MODE_META_KEY;
if ( defined( 'DOING_AUTOSAVE' ) ) {
	submit_organization( 'participating' );
	check_organization( 0 === $writes && array() === $data, 'Autosave does not write' );
	$data[ LEGACY_EVENT ][ $key ] = array( 'participating' );
	submit_organization();
	check_organization( 0 === $writes && 'participating' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Autosave without checkbox does not clear participation' );
	exit;
}
check_organization( 'organized' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ) && 0 === $writes, 'Implicit legacy default' );
check_organization( 'organized' === wp_seed_events_get_event_organization_mode( SECOND_EVENT ), 'New event defaults to organized' );
check_organization_checkbox( LEGACY_EVENT, false, 'Historical default renders one unchecked checkbox' );
check_organization_checkbox( SECOND_EVENT, false, 'New event renders one unchecked checkbox' );
submit_organization();
check_organization( 0 === $writes, 'Saving implicit default does not materialize meta' );

$data[ LEGACY_EVENT ][ $key ] = array( 'PARTICIPATING', 'participating ', '', 'unknown' );
check_organization( 'organized' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Unrecognized historical values have the default' );
submit_organization();
check_organization( 0 === $writes, 'Reopening and saving a legacy value does not rewrite it' );
wp_seed_events_save_event_organization_mode( LEGACY_EVENT );
submit_organization( 'participating', 'wrong-nonce' );
submit_organization( 'participating', array( 'invalid' ) );
submit_organization( array( 'participating' ) );
submit_organization( 'PARTICIPATING' );
$may_edit = false;
submit_organization( 'participating' );
$may_edit = true;
$is_revision = true;
submit_organization( 'participating' );
$is_revision = false;
check_organization( 0 === $writes && 'organized' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Missing input, nonce, invalid values, permissions and revision leave storage untouched' );

submit_organization( 'participating' );
check_organization( 1 === $writes && 'participating' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Explicit participation is persisted' );
check_organization_checkbox( LEGACY_EVENT, true, 'Saved participation renders checked' );
submit_organization( 'participating' );
check_organization( 1 === $writes, 'Resaving participation is idempotent' );
submit_organization( null, null );
submit_organization( null, 'wrong-nonce' );
submit_organization( 'invalid' );
$may_edit = false;
submit_organization();
$may_edit = true;
$is_revision = true;
submit_organization();
$is_revision = false;
check_organization( 1 === $writes && 'participating' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Missing or invalid nonce, invalid value, permissions and revision cannot clear participation' );
submit_organization();
check_organization( 2 === $writes && ! isset( $data[ LEGACY_EVENT ][ $key ] ) && 'organized' === wp_seed_events_get_event_organization_mode( LEGACY_EVENT ), 'Return to implicit organized removes the marker' );
check_organization_checkbox( LEGACY_EVENT, false, 'Removed participation renders unchecked after reload' );
check_organization( 'all' === wp_seed_events_normalize_organization_mode( array( 'unknown' ), 'all' ) && '' === wp_seed_events_event_organization_sql( 'all' ), 'Unrestricted collection adds no predicate' );
