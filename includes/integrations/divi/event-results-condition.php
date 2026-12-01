<?php
/**
 * Divi condition backed by the canonical Events collection query.
 *
 * @package WPSeedEvents
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__, 2 ) . '/public/organization.php';

function wp_seed_events_divi_event_results_condition_name() {
	return 'wpSeedEventsHasResults';
}

function wp_seed_events_divi_event_results_condition_label() {
	return 'WP Seed Events — Événements disponibles';
}

function wp_seed_events_divi_current_event_type_condition_name() {
	return 'wpSeedEventsCurrentEventHasType';
}

function wp_seed_events_divi_current_event_type_condition_label() {
	return 'WPSEvents — Type de l’événement courant';
}

/** Normalize the query controls stored by the custom Divi condition. */
function wp_seed_events_divi_event_results_condition_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$status   = sanitize_key( (string) ( $settings['eventStatus'] ?? 'upcoming' ) );
	$pinned   = sanitize_key( (string) ( $settings['eventPinned'] ?? 'all' ) );
	$types    = wp_seed_events_divi_flatten_term_values( $settings['eventTypes'] ?? array() );
	$operator = sanitize_key( (string) ( $settings['resultCountOperator'] ?? 'at_least' ) );
	$count    = absint( $settings['resultCount'] ?? 1 );

	if ( ! in_array( $status, array( 'upcoming', 'to_schedule', 'past', 'upcoming_or_past', 'all' ), true ) ) {
		$status = 'upcoming';
	}

	if ( ! in_array( $pinned, array( 'all', 'featured_only', 'exclude_featured' ), true ) ) {
		$pinned = 'all';
	}

	if ( ! in_array( $operator, array( 'equals', 'at_least', 'greater_than' ), true ) ) {
		$operator = 'at_least';
	}

	return array(
		'status'   => $status,
		'types'    => $types,
		'pinned'   => $pinned,
		'organization_mode' => wp_seed_events_normalize_organization_mode( $settings['eventOrganizationMode'] ?? 'all', 'all' ),
		'operator' => $operator,
		'count'    => $count,
	);
}

/** Build the canonical collection query used by result-count conditions. */
function wp_seed_events_divi_event_results_condition_query( $settings, $limit ) {
	$args = array(
		'post_type'           => array( 'wp_seed_event' ),
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, absint( $limit ) ),
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'suppress_filters'    => false,
		'meta_query'          => array(
			array(
				'key'     => 'wp_seed_events_status',
				'value'   => $settings['status'],
				'compare' => '=',
			),
		),
	);
	$controls = array(
		'types_present'  => true,
		'types'          => $settings['types'],
		'pinned_present' => true,
		'pinned'         => $settings['pinned'],
		'organization_mode_present' => true,
		'organization_mode' => $settings['organization_mode'],
	);

	return wp_seed_events_divi_apply_collection_query( $args, '', $controls );
}

/** Return the smallest query limit that can decide the requested comparison. */
function wp_seed_events_divi_event_results_condition_query_limit( $operator, $count ) {
	$count = absint( $count );

	if ( 'at_least' === $operator ) {
		return max( 1, $count );
	}

	return max( 1, $count + 1 );
}

/**
 * Count up to the number needed by the condition. Both date scopes use the
 * collection adapter and the union counts distinct event parents.
 */
function wp_seed_events_divi_event_results_condition_count( $settings, $limit ) {
	if ( 'upcoming_or_past' !== $settings['status'] ) {
		$ids = get_posts( wp_seed_events_divi_event_results_condition_query( $settings, $limit ) );
		return is_array( $ids ) ? count( $ids ) : 0;
	}

	$parents = array();
	foreach ( array( 'upcoming', 'past' ) as $status ) {
		$settings['status'] = $status;
		$ids = get_posts( wp_seed_events_divi_event_results_condition_query( $settings, $limit ) );
		foreach ( (array) $ids as $id ) {
			$parents[ $id ] = true;
		}
		if ( count( $parents ) >= $limit ) {
			break;
		}
	}

	return min( $limit, count( $parents ) );
}

/** Evaluate the optional cardinality rule against the canonical collection. */
function wp_seed_events_divi_event_results_condition_matches_count( $settings ) {
	$settings = wp_seed_events_divi_event_results_condition_settings( $settings );

	if ( 'at_least' === $settings['operator'] && 0 === $settings['count'] ) {
		return true;
	}

	$limit  = wp_seed_events_divi_event_results_condition_query_limit( $settings['operator'], $settings['count'] );
	$found  = wp_seed_events_divi_event_results_condition_count( $settings, $limit );

	if ( 'equals' === $settings['operator'] ) {
		return $found === $settings['count'];
	}

	if ( 'greater_than' === $settings['operator'] ) {
		return $found > $settings['count'];
	}

	return $found >= $settings['count'];
}

/**
 * Test whether the condition's Events query has at least one public result.
 *
 * The condition only translates Divi settings. Date, lifecycle and indexed
 * selection remain owned by the canonical collection pipeline.
 */
function wp_seed_events_divi_event_results_condition_has_results( $settings ) {
	$settings = wp_seed_events_divi_event_results_condition_settings( $settings );

	return 0 < wp_seed_events_divi_event_results_condition_count( $settings, 1 );
}

/** Evaluate the custom condition during Divi's server render. */
function wp_seed_events_divi_evaluate_event_results_condition( $result, $condition_name, $condition_settings, $condition_id ) {
	unset( $condition_id );

	if ( wp_seed_events_divi_event_results_condition_name() === $condition_name ) {
		return wp_seed_events_divi_event_results_condition_matches_count( $condition_settings );
	}

	if (wp_seed_events_divi_current_event_status_condition_name() === $condition_name) return wp_seed_events_divi_current_event_status_condition_matches($condition_settings);
	if (wp_seed_events_divi_current_event_dates_condition_name() === $condition_name) return wp_seed_events_divi_current_event_dates_condition_matches($condition_settings);

	if ( wp_seed_events_divi_current_event_type_condition_name() === $condition_name ) {
		return wp_seed_events_divi_current_event_type_condition_matches( $condition_settings );
	}

	return $result;
}
add_filter(
	'divi_module_options_conditions_is_custom_condition_true',
	'wp_seed_events_divi_evaluate_event_results_condition',
	10,
	4
);

/** Return only canonical event types for new Visual Builder conditions. */
function wp_seed_events_divi_event_results_condition_type_options() {
	$options = array();
	$taxonomy = wp_seed_events_event_type_taxonomy();

	foreach ( wp_seed_events_event_type_options() as $type_key => $type_label ) {
		$slug = wp_seed_events_native_event_type_slug( $type_key );
		$term = '' !== $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;

		if ( ! $term instanceof WP_Term ) {
			continue;
		}

		$options[] = array(
			'value' => (string) absint( $term->term_id ),
			'label' => (string) $type_label,
		);
	}

	return $options;
}

/** Return canonical type keys for the current-event condition editor. */
function wp_seed_events_divi_current_event_type_condition_options() {
	$options = array();

	foreach ( wp_seed_events_event_type_options() as $type_key => $type_label ) {
		$type_key = sanitize_key( $type_key );

		if ( '' === $type_key ) {
			continue;
		}

		$options[] = array(
			'value' => $type_key,
			'label' => (string) $type_label,
		);
	}

	return $options;
}

/** Resolve the current Divi item without falling back to an unrelated page. */
function wp_seed_events_divi_current_event_type_condition_event_id() {
	if ( ! function_exists( 'get_the_ID' ) || ! function_exists( 'wp_seed_events_divi_resolve_event_id' ) ) {
		return 0;
	}

	$current_post_id = absint( get_the_ID() );
	$current_type    = $current_post_id && function_exists( 'get_post_type' )
		? sanitize_key( (string) get_post_type( $current_post_id ) )
		: '';

	return wp_seed_events_divi_resolve_event_id(
		array(
			'post_id'     => $current_post_id,
			'post_type'   => $current_type,
			'strict_post' => true,
		)
	);
}

/** Evaluate selected canonical type keys with OR semantics. */
function wp_seed_events_divi_current_event_type_condition_matches( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$selected = wp_seed_events_divi_flatten_term_values( $settings['eventTypes'] ?? array() );
	$selected = array_values( array_unique( array_filter( array_map( 'sanitize_key', $selected ) ) ) );
	$event_id = wp_seed_events_divi_current_event_type_condition_event_id();

	if ( 0 === $event_id || array() === $selected ) {
		return false;
	}

	$current = array_values(
		array_unique(
			array_filter(
				array_map( 'sanitize_key', wp_seed_events_event_type_keys_for_event( $event_id ) )
			)
		)
	);

	return array() !== array_intersect( $selected, $current );
}

/** Status is the canonical Event Data lifecycle, never a new date calculation. */
function wp_seed_events_divi_current_event_status_condition_name() {
	return 'wpSeedEventsCurrentEventHasStatus';
}

function wp_seed_events_divi_current_event_status_condition_options() {
	$options = array();
	foreach ( array( 'upcoming', 'past', 'undated', 'cancelled_only' ) as $status ) {
		$options[] = array(
			'value' => $status,
			'label' => wp_seed_events_public_event_status_label( $status ),
		);
	}
	return $options;
}

/** Preserve strict loop isolation; allow the configured model / TB holder only. */
function wp_seed_events_divi_current_event_status_condition_event_id() {
	$current = absint( get_the_ID() );
	$type    = $current ? get_post_type( $current ) : '';
	if ( 'wp_seed_event' === $type ) {
		return wp_seed_events_divi_resolve_event_id(
			array( 'post_id' => $current, 'post_type' => $type, 'strict_post' => true )
		);
	}
	$model = function_exists( 'wp_seed_events_event_template_page_id' )
		? wp_seed_events_event_template_page_id() : 0;
	$is_holder = ( $model && $current === $model )
		|| in_array( $type, array( 'et_body_layout', 'et_header_layout', 'et_footer_layout' ), true );
	if ( 0 === $current || $is_holder ) {
		return wp_seed_events_divi_resolve_event_id();
	}
	return 0;
}

function wp_seed_events_divi_current_event_status_condition_matches( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$selected = wp_seed_events_divi_flatten_term_values( $settings['eventStatuses'] ?? array() );
	$allowed = array_column( wp_seed_events_divi_current_event_status_condition_options(), 'value' );
	$rule = $settings['displayRule'] ?? 'is';
	if ( ! in_array( $rule, array( 'is', 'not' ), true ) || array_diff( $selected, $allowed ) ) {
		return false;
	}
	$event_id = wp_seed_events_divi_current_event_status_condition_event_id();
	if ( ! $event_id || ! $selected ) {
		return false;
	}
	$event = wp_seed_events_get_event_data( $event_id );
	$status = $event['lifecycle'] ?? '';
	if ( ! in_array( $status, $allowed, true ) ) {
		return false;
	}
	$matches = in_array( $status, $selected, true );
	return 'not' === $rule ? ! $matches : $matches;
}

/** Current event selection, distinct from global collection Has Results. */
function wp_seed_events_divi_current_event_dates_condition_name() {
 return 'wpSeedEventsCurrentEventHasDates';
}
function wp_seed_events_divi_current_event_dates_condition_matches( $settings ) {
 $settings=is_array($settings)?$settings:array();
 $selection=$settings['dateSelection']??'all_upcoming';$rule=$settings['displayRule']??'is';
 $cancelled=$settings['includeCancelled']??'off';
 if(!in_array($selection,array('all','all_upcoming','all_past','next','first','last'),true)
 ||!in_array($rule,array('is','not'),true)||!in_array($cancelled,array('on','off'),true))return false;
 $id=wp_seed_events_divi_current_event_status_condition_event_id();if(!$id)return false;
 $event=wp_seed_events_get_event_data($id);if(!$event)return false;
 $found=wp_seed_events_public_event_select_occurrences($event,array('date_selection'=>$selection,'show_cancelled'=>'on'===$cancelled));
 return 'not'===$rule ? !$found : (bool)$found;
}

function wp_seed_events_divi_event_results_condition_asset_version() {
	$path = __DIR__ . '/event-results-condition/visual-builder.js';
	$hash = is_readable( $path ) ? hash_file( 'sha256', $path ) : false;

	return $hash ? substr( $hash, 0, 16 ) : WP_SEED_EVENTS_VERSION;
}

/** Register the condition editor only in the Divi Visual Builder app. */
function wp_seed_events_divi_register_event_results_condition_assets() {
	static $registered = false;

	if (
		$registered
		|| ! function_exists( 'et_core_is_fb_enabled' )
		|| ! et_core_is_fb_enabled()
		|| ! class_exists( '\\ET\\Builder\\VisualBuilder\\Assets\\PackageBuildManager' )
	) {
		return;
	}

	$registered = true;
	\ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
		array(
			'name'    => 'wp-seed-events-divi-event-results-condition',
			'version' => wp_seed_events_divi_event_results_condition_asset_version(),
			'script'  => array(
				'src'                => plugins_url( 'event-results-condition/visual-builder.js', __FILE__ ),
				'deps'               => array( 'divi-field-library', 'divi-vendor-wp-hooks' ),
				'enqueue_top_window' => false,
				'enqueue_app_window' => true,
				'data_app_window'    => array(
					'eventTypes'        => wp_seed_events_divi_event_results_condition_type_options(),
					'currentEventTypes' => wp_seed_events_divi_current_event_type_condition_options(),
                    'currentEventStatuses' => wp_seed_events_divi_current_event_status_condition_options(),
				),
			),
		)
	);
}
add_action(
	'divi_visual_builder_assets_before_enqueue_scripts',
	'wp_seed_events_divi_register_event_results_condition_assets'
);
