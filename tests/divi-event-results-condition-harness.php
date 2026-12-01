<?php
/** Standalone assertions for the Divi event-result condition adapter. */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_SEED_EVENTS_VERSION', 'test' );

$GLOBALS['event_condition_filters'] = array();
$GLOBALS['event_condition_actions'] = array();
$GLOBALS['event_condition_count']   = 0;
$GLOBALS['event_condition_queries'] = array();
$GLOBALS['event_condition_results'] = array();
$GLOBALS['event_condition_current_post_id'] = 0;
$GLOBALS['event_condition_post_types'] = array();
$GLOBALS['event_condition_event_types'] = array();
$GLOBALS['event_condition_types']   = array(
	'atelier'  => 'Atelier',
	'rencontre' => 'Rencontre',
);
$GLOBALS['event_condition_terms']   = array(
	'atelier'              => null,
	'rencontre'             => null,
	'journee-decouverte'    => null,
);

class WP_Term {
	public $term_id;
	public $name;
	public $slug;
	public function __construct( $term_id, $name, $slug ) {
		$this->term_id = $term_id;
		$this->name    = $name;
		$this->slug    = $slug;
	}
}
$GLOBALS['event_condition_terms']['atelier']           = new WP_Term( 11, 'Atelier', 'atelier' );
$GLOBALS['event_condition_terms']['rencontre']          = new WP_Term( 12, 'Rencontre', 'rencontre' );
$GLOBALS['event_condition_terms']['journee-decouverte'] = new WP_Term( 99, 'Journée découverte', 'journee-decouverte' );

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['event_condition_filters'][ $hook ][] = compact( 'callback', 'priority', 'accepted_args' );
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['event_condition_actions'][ $hook ][] = compact( 'callback', 'priority', 'accepted_args' );
}

function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function absint( $value ) {
	return abs( (int) $value );
}

function is_wp_error( $value ) {
	return false;
}

function get_terms() {
	return array();
}

function get_term_by( $field, $value ) {
	return 'slug' === $field ? ( $GLOBALS['event_condition_terms'][ $value ] ?? false ) : false;
}

function wp_seed_events_event_type_taxonomy() {
	return 'wp_seed_event_type';
}

function wp_seed_events_event_type_options() {
	return $GLOBALS['event_condition_types'];
}

function wp_seed_events_native_event_type_slug( $key ) {
	return str_replace( '_', '-', sanitize_key( $key ) );
}

function plugins_url( $path ) {
	return $path;
}

function wp_seed_events_divi_flatten_term_values( $values ) {
	return array_values( array_unique( array_map( 'strval', is_array( $values ) ? $values : array( $values ) ) ) );
}

function wp_seed_events_divi_apply_collection_query( $args, $orderby, $controls ) {
	$GLOBALS['event_condition_queries'][] = compact( 'args', 'orderby', 'controls' );
	if ( isset( $GLOBALS['event_condition_matrix'] ) ) {
		$status = $args['meta_query'][0]['value'];
		$mode   = $controls['organization_mode'];
		$GLOBALS['event_condition_results'] = $GLOBALS['event_condition_matrix'][ $status ][ $mode ] ?? array();
	}
	$args['post__in'] = array( 101, 102 );
	return $args;
}

function get_posts( $args ) {
	$GLOBALS['event_condition_last_get_posts'] = $args;
	return array_slice( $GLOBALS['event_condition_results'], 0, (int) $args['posts_per_page'] );
}

function get_the_ID() {
	return $GLOBALS['event_condition_current_post_id'];
}

function get_post_type( $post_id ) {
	return $GLOBALS['event_condition_post_types'][ absint( $post_id ) ] ?? '';
}

function wp_seed_events_divi_resolve_event_id( $context ) {
	$post_id = absint( $context['post_id'] ?? 0 );

	return 'wp_seed_event' === ( $context['post_type'] ?? '' ) ? $post_id : 0;
}

function wp_seed_events_event_type_keys_for_event( $event_id ) {
	return $GLOBALS['event_condition_event_types'][ absint( $event_id ) ] ?? array();
}

require dirname( __DIR__ ) . '/includes/integrations/divi/event-results-condition.php';

function event_condition_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function event_condition_case( $label, $callback ) {
	$GLOBALS['event_condition_count']++;
	$callback();
	echo 'ok ' . $GLOBALS['event_condition_count'] . ' - ' . $label . PHP_EOL;
}

$settings = array(
	'eventStatus' => 'upcoming',
	'eventTypes'  => array( '13', '14' ),
	'eventPinned' => 'featured_only',
);

event_condition_case( 'official Divi condition hooks are registered', function () {
	event_condition_assert( 1 === count( $GLOBALS['event_condition_filters']['divi_module_options_conditions_is_custom_condition_true'] ?? array() ), 'Evaluator hook missing.' );
	event_condition_assert( 1 === count( $GLOBALS['event_condition_actions']['divi_visual_builder_assets_before_enqueue_scripts'] ?? array() ), 'Builder asset hook missing.' );
} );

event_condition_case( 'two matching results evaluate true', function () use ( $settings ) {
	$GLOBALS['event_condition_results'] = array( 101, 102 );
	event_condition_assert( wp_seed_events_divi_event_results_condition_has_results( $settings ), 'Two results evaluated false.' );
} );

event_condition_case( 'one matching result evaluates true', function () use ( $settings ) {
	$GLOBALS['event_condition_results'] = array( 101 );
	event_condition_assert( wp_seed_events_divi_event_results_condition_has_results( $settings ), 'One result evaluated false.' );
} );

event_condition_case( 'zero matching results evaluate false', function () use ( $settings ) {
	$GLOBALS['event_condition_results'] = array();
	event_condition_assert( ! wp_seed_events_divi_event_results_condition_has_results( $settings ), 'Zero results evaluated true.' );
} );

event_condition_case( 'condition delegates all criteria to the shared adapter', function () {
	$call = end( $GLOBALS['event_condition_queries'] );
	event_condition_assert( 'wp_seed_event' === $call['args']['post_type'][0], 'Event post type missing.' );
	event_condition_assert( 'publish' === $call['args']['post_status'], 'Public visibility boundary missing.' );
	event_condition_assert( 'upcoming' === $call['args']['meta_query'][0]['value'], 'Temporal status diverged.' );
	event_condition_assert( array( '13', '14' ) === $call['controls']['types'], 'Event types diverged.' );
	event_condition_assert( 'featured_only' === $call['controls']['pinned'], 'Pinned filter diverged.' );
	event_condition_assert( 1 === $GLOBALS['event_condition_last_get_posts']['posts_per_page'], 'Existence query is not bounded.' );
} );

event_condition_case( 'historical settings default to at least one result', function () use ( $settings ) {
	$normalized = wp_seed_events_divi_event_results_condition_settings( $settings );
	event_condition_assert( 'at_least' === $normalized['operator'], 'Legacy operator default changed.' );
	event_condition_assert( 1 === $normalized['count'], 'Legacy count default changed.' );
	$GLOBALS['event_condition_results'] = array( 101 );
	event_condition_assert( wp_seed_events_divi_event_results_condition_matches_count( $settings ), 'Legacy condition no longer matches one result.' );
} );

event_condition_case( 'exactly one distinguishes one from multiple results', function () use ( $settings ) {
	$exactly_one = array_merge( $settings, array( 'resultCountOperator' => 'equals', 'resultCount' => 1 ) );
	$GLOBALS['event_condition_results'] = array( 101 );
	event_condition_assert( wp_seed_events_divi_event_results_condition_matches_count( $exactly_one ), 'One result did not match exactly one.' );
	event_condition_assert( 2 === $GLOBALS['event_condition_last_get_posts']['posts_per_page'], 'Exact comparison did not request the sentinel result.' );
	$GLOBALS['event_condition_results'] = array( 101, 102 );
	event_condition_assert( ! wp_seed_events_divi_event_results_condition_matches_count( $exactly_one ), 'Two results matched exactly one.' );
} );

event_condition_case( 'at least two distinguishes zero and one from two and three', function () use ( $settings ) {
	$at_least_two = array_merge( $settings, array( 'resultCountOperator' => 'at_least', 'resultCount' => 2 ) );
	foreach ( array( 0 => false, 1 => false, 2 => true, 3 => true ) as $count => $expected ) {
		$GLOBALS['event_condition_results'] = array_slice( array( 101, 102, 103 ), 0, $count );
		event_condition_assert(
			$expected === wp_seed_events_divi_event_results_condition_matches_count( $at_least_two ),
			'At-least-two comparison differs for count ' . $count . '.'
		);
	}
	event_condition_assert( 2 === $GLOBALS['event_condition_last_get_posts']['posts_per_page'], 'Minimum comparison queried beyond its decision threshold.' );
} );

event_condition_case( 'greater-than comparison supports reusable cardinality thresholds', function () use ( $settings ) {
	$greater_than_two = array_merge( $settings, array( 'resultCountOperator' => 'greater_than', 'resultCount' => 2 ) );
	$GLOBALS['event_condition_results'] = array( 101, 102 );
	event_condition_assert( ! wp_seed_events_divi_event_results_condition_matches_count( $greater_than_two ), 'Two results matched greater than two.' );
	$GLOBALS['event_condition_results'] = array( 101, 102, 103, 104 );
	event_condition_assert( wp_seed_events_divi_event_results_condition_matches_count( $greater_than_two ), 'Three or more results did not match greater than two.' );
	event_condition_assert( 3 === $GLOBALS['event_condition_last_get_posts']['posts_per_page'], 'Greater-than comparison did not stop at the decision threshold.' );
} );

event_condition_case( 'zero cardinality is explicit and does not require an inverse display rule', function () use ( $settings ) {
	$exactly_zero = array_merge( $settings, array( 'resultCountOperator' => 'equals', 'resultCount' => 0 ) );
	$GLOBALS['event_condition_results'] = array();
	event_condition_assert( wp_seed_events_divi_event_results_condition_matches_count( $exactly_zero ), 'Zero results did not match exactly zero.' );
	$GLOBALS['event_condition_results'] = array( 101 );
	event_condition_assert( ! wp_seed_events_divi_event_results_condition_matches_count( $exactly_zero ), 'One result matched exactly zero.' );
} );

event_condition_case( 'organization filters independently follow selection changes', function () use ( $settings ) {
	foreach ( array( array(), array( 101 ), array( 102 ), array( 101, 102 ), array() ) as $ids ) {
		$GLOBALS['event_condition_matrix']['upcoming'] = array(
			'all' => $ids,
			'organized' => array_values( array_intersect( $ids, array( 101 ) ) ),
			'participating' => array_values( array_intersect( $ids, array( 102 ) ) ),
		);
		foreach ( array( 'organized' => 101, 'participating' => 102 ) as $mode => $id ) {
			$condition = array_merge( $settings, array( 'eventOrganizationMode' => $mode ) );
			event_condition_assert( in_array( $id, $ids, true ) === wp_seed_events_divi_event_results_condition_matches_count( $condition ), 'Wrong selection for ' . $mode );
			$query = end( $GLOBALS['event_condition_queries'] );
			event_condition_assert( $mode === $query['controls']['organization_mode'], 'Mode was not passed to the collection adapter.' );
			event_condition_assert( 'publish' === $query['args']['post_status'], 'Public collection must exclude drafts.' );
		}
	}
	unset( $GLOBALS['event_condition_matrix'] );
	event_condition_assert( 'all' === wp_seed_events_divi_event_results_condition_settings( $settings )['organization_mode'], 'Legacy setting must include both modes.' );
} );

event_condition_case( 'dated union keeps both queries canonical and counts each parent once', function () {
	$GLOBALS['event_condition_matrix'] = array(
		'upcoming' => array( 'participating' => array( 101 ) ),
		'past' => array( 'participating' => array( 101, 102 ) ),
		'to_schedule' => array( 'participating' => array( 103 ) ),
	);
	$settings = array(
		'eventStatus' => 'upcoming_or_past',
		'eventOrganizationMode' => 'participating',
		'eventPinned' => 'featured_only',
		'eventTypes' => array( '11' ),
		'resultCountOperator' => 'equals',
		'resultCount' => 2,
	);
	event_condition_assert( wp_seed_events_divi_event_results_condition_matches_count( $settings ), 'Wrong union cardinality.' );
	$queries = array_slice( $GLOBALS['event_condition_queries'], -2 );
	event_condition_assert( 'upcoming' === $queries[0]['args']['meta_query'][0]['value'] && 'past' === $queries[1]['args']['meta_query'][0]['value'], 'Temporal scopes differ.' );
	foreach ( $queries as $query ) {
		$controls = $query['controls'];
		event_condition_assert( 'featured_only' === $controls['pinned'] && array( '11' ) === $controls['types'], 'Other filters were dropped.' );
	}
	unset( $GLOBALS['event_condition_matrix'] );
} );
event_condition_case( 'other custom conditions remain untouched', function () {
	event_condition_assert(
		null === wp_seed_events_divi_evaluate_event_results_condition( null, 'otherCondition', array(), 'x' ),
		'Unrelated condition changed.'
	);
} );

event_condition_case( 'current loop event type condition uses canonical event keys', function () {
	$GLOBALS['event_condition_current_post_id'] = 201;
	$GLOBALS['event_condition_post_types'][201] = 'wp_seed_event';
	$GLOBALS['event_condition_event_types'][201] = array( 'stage' );
	event_condition_assert( wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'stage' ) ) ), 'Stage did not match.' );
	event_condition_assert( ! wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'atelier' ) ) ), 'Stage matched atelier.' );
} );

event_condition_case( 'current event type condition supports atelier and excludes rencontre', function () {
	$GLOBALS['event_condition_current_post_id'] = 202;
	$GLOBALS['event_condition_post_types'][202] = 'wp_seed_event';
	$GLOBALS['event_condition_event_types'][202] = array( 'atelier' );
	event_condition_assert( wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'atelier' ) ) ), 'Atelier did not match.' );

	$GLOBALS['event_condition_current_post_id'] = 203;
	$GLOBALS['event_condition_post_types'][203] = 'wp_seed_event';
	$GLOBALS['event_condition_event_types'][203] = array( 'rencontre' );
	event_condition_assert( ! wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'stage', 'atelier' ) ) ), 'Rencontre matched stage or atelier.' );
} );

event_condition_case( 'primary and secondary types use OR semantics', function () {
	$GLOBALS['event_condition_current_post_id'] = 204;
	$GLOBALS['event_condition_post_types'][204] = 'wp_seed_event';
	$GLOBALS['event_condition_event_types'][204] = array( 'stage', 'atelier' );
	event_condition_assert( wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'rencontre', 'atelier' ) ) ), 'Secondary type did not satisfy OR selection.' );
} );

event_condition_case( 'empty invalid and non-event contexts fail safely', function () {
	$GLOBALS['event_condition_current_post_id'] = 204;
	event_condition_assert( ! wp_seed_events_divi_current_event_type_condition_matches( array() ), 'Empty selection matched.' );
	event_condition_assert( ! wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'unknown' ) ) ), 'Unknown type matched.' );
	$GLOBALS['event_condition_current_post_id'] = 1901;
	$GLOBALS['event_condition_post_types'][1901] = 'page';
	event_condition_assert( ! wp_seed_events_divi_current_event_type_condition_matches( array( 'eventTypes' => array( 'stage' ) ) ), 'Non-event context matched.' );
} );

event_condition_case( 'current type evaluator is registered under a stable public name', function () {
	$GLOBALS['event_condition_current_post_id'] = 201;
	event_condition_assert(
		true === wp_seed_events_divi_evaluate_event_results_condition( null, 'wpSeedEventsCurrentEventHasType', array( 'eventTypes' => array( 'stage' ) ), 'x' ),
		'Current type evaluator did not dispatch.'
	);
} );

event_condition_case( 'new choices use only the canonical active type registry', function () {
	$options = wp_seed_events_divi_event_results_condition_type_options();
	event_condition_assert(
		array( '11', '12' ) === array_column( $options, 'value' ),
		'A historical deleted taxonomy term remains selectable.'
	);
	event_condition_assert( array( 'Atelier', 'Rencontre' ) === array_column( $options, 'label' ), 'Canonical labels differ.' );
} );

event_condition_case( 'create appears immediately from the canonical registry', function () {
	$GLOBALS['event_condition_types']['conference'] = 'Conférence';
	$GLOBALS['event_condition_terms']['conference'] = new WP_Term( 13, 'Conférence', 'conference' );
	$options = wp_seed_events_divi_event_results_condition_type_options();
	event_condition_assert( '13' === end( $options )['value'], 'Created canonical type is missing.' );
	event_condition_assert( 'Conférence' === end( $options )['label'], 'Created canonical label differs.' );
} );

event_condition_case( 'rename updates the offered label without remapping the saved term ID', function () {
	$GLOBALS['event_condition_types']['rencontre'] = 'Cercle de rencontre';
	$options = wp_seed_events_divi_event_results_condition_type_options();
	event_condition_assert( '12' === $options[1]['value'], 'Rename changed the stable term ID.' );
	event_condition_assert( 'Cercle de rencontre' === $options[1]['label'], 'Rename was not reflected.' );
} );

event_condition_case( 'delete disappears while a historical saved term remains untouched', function () {
	unset( $GLOBALS['event_condition_types']['conference'] );
	$options = wp_seed_events_divi_event_results_condition_type_options();
	event_condition_assert( ! in_array( '13', array_column( $options, 'value' ), true ), 'Deleted type remains selectable.' );
	event_condition_assert( 13 === $GLOBALS['event_condition_terms']['conference']->term_id, 'Historical term identity was rewritten.' );
} );

event_condition_case( 'current-event choices expose canonical keys rather than term IDs', function () {
	$GLOBALS['event_condition_types']['stage'] = 'Stage';
	$options = wp_seed_events_divi_current_event_type_condition_options();
	event_condition_assert( in_array( 'stage', array_column( $options, 'value' ), true ), 'Canonical Stage key is missing.' );
	event_condition_assert( ! in_array( '11', array_column( $options, 'value' ), true ), 'Technical term ID leaked into current-event choices.' );
} );

event_condition_case( 'Visual Builder registers settings without frontend behavior', function () {
	$source = file_get_contents( dirname( __DIR__ ) . '/includes/integrations/divi/event-results-condition/visual-builder.js' );
	foreach ( array( 'conditionsStore', 'initialCustomItemEdit', 'customSettingsComponent', 'resultCountOperator', 'resultCount', 'at_least', 'equals', 'greater_than', 'wpSeedEventsCurrentEventHasType', 'currentEventTypes' ) as $contract ) {
		event_condition_assert( false !== strpos( $source, $contract ), 'Builder hook missing: ' . $contract );
	}
	foreach ( array( 'DOMContentLoaded', 'MutationObserver', 'querySelector', 'display:none' ) as $forbidden ) {
		event_condition_assert( false === strpos( $source, $forbidden ), 'Frontend workaround found: ' . $forbidden );
	}
} );

echo 'Divi event results condition harness: ' . $GLOBALS['event_condition_count'] . '/' . $GLOBALS['event_condition_count'] . ' OK' . PHP_EOL;
