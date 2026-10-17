<?php
/**
 * Native admin list ordering. No new stored sort keys or public query changes.
 *
 * @package WPSeedEvents
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'manage_edit-wp_seed_event_sortable_columns', 'wp_seed_events_event_admin_sortable_columns' );
add_filter( 'posts_clauses', 'wp_seed_events_sort_event_admin_columns', 30, 2 );

/** Join at most one metadata row, matching get_post_meta(..., true). */
function wp_seed_events_admin_sort_meta_join( $alias, $key ) {
	global $wpdb;

	return $wpdb->prepare(
		" LEFT JOIN {$wpdb->postmeta} AS {$alias} ON {$alias}.meta_id =
		(SELECT MIN(sort_meta.meta_id) FROM {$wpdb->postmeta} AS sort_meta
		WHERE sort_meta.post_id = {$wpdb->posts}.ID AND sort_meta.meta_key = %s)",
		$key
	);
}

/**
 * Use the first valid displayed type, in stored selection order.
 * Labels come from the same options as the column, not the taxonomy projection.
 * The legacy scalar is used only when the modern value is not an array.
 */
function wp_seed_events_admin_type_sort_expression() {
	global $wpdb;

	$candidates = array();
	$legacy     = array();
	foreach ( wp_seed_events_event_type_options() as $key => $label ) {
		$candidates[] = $wpdb->prepare( 'SELECT %s AS token, %s AS label', serialize( (string) $key ), $label );
		$legacy[] = $wpdb->prepare( 'WHEN %s THEN %s', $key, $label );
	}
	if ( array() === $candidates ) {
		return 'NULL';
	}

	$types = implode( ' UNION ALL ', $candidates );
	return "CASE WHEN wse_sort_types.meta_value LIKE 'a:%' THEN
		(SELECT type_label.label FROM ({$types}) AS type_label
		WHERE LOCATE(type_label.token, wse_sort_types.meta_value) > 0
		ORDER BY LOCATE(type_label.token, wse_sort_types.meta_value) ASC LIMIT 1)
		ELSE CASE wse_sort_legacy.meta_value " . implode( ' ', $legacy ) . ' ELSE NULL END END';
}

/**
 * SQL ordering before LIMIT: one row per event, stable ID tie break.
 * Dates use the date already displayed by the lifecycle summary: earliest active
 * occurrence whose end has not passed, otherwise latest active occurrence.
 * Undated/to-schedule/cancelled-only events have no displayed date and sort last.
 */
function wp_seed_events_sort_event_admin_columns( $clauses, $query ) {
	global $wpdb;

	$orderby = $query->get( 'orderby' );
	if ( ! is_admin() || ! $query->is_main_query() || 'wp_seed_event' !== $query->get( 'post_type' )
		|| ! in_array( $orderby, array( 'wp_seed_event_types', 'wp_seed_event_next_date', 'wp_seed_event_place' ), true ) ) {
		return $clauses;
	}
	$order = 'DESC' === strtoupper( (string) $query->get( 'order' ) ) ? 'DESC' : 'ASC';
	if ( 'wp_seed_event_types' === $orderby ) {
		$clauses['join'] .= wp_seed_events_admin_sort_meta_join( 'wse_sort_types', '_wp_seed_event_types' );
		$clauses['join'] .= wp_seed_events_admin_sort_meta_join( 'wse_sort_legacy', '_wp_seed_event_type' );
		$key = wp_seed_events_admin_type_sort_expression();
	} elseif ( 'wp_seed_event_place' === $orderby ) {
		$clauses['join'] .= wp_seed_events_admin_sort_meta_join( 'wse_sort_place_id', '_wp_seed_event_place_id' );
		$clauses['join'] .= " LEFT JOIN {$wpdb->posts} AS wse_sort_place ON wse_sort_place.ID = CAST(wse_sort_place_id.meta_value AS UNSIGNED)
			AND wse_sort_place.post_type = 'wp_seed_place'";
		$key = 'wse_sort_place.post_title';
	} else {
		$table = wp_seed_events_occurrence_projection_table_name();
		// Same local-minute clock and end-inclusive boundary as normalize_occurrence().
		$clauses['join'] .= $wpdb->prepare(
			" LEFT JOIN (SELECT event_id, COALESCE(
				MIN(CASE WHEN end_sort >= %s THEN NULLIF(LEFT(start_sort, 10), '') END),
				MAX(NULLIF(LEFT(start_sort, 10), ''))
			) AS display_date FROM {$table} WHERE is_cancelled = 0 GROUP BY event_id)
			AS wse_sort_dates ON wse_sort_dates.event_id = {$wpdb->posts}.ID",
			current_time( 'Y-m-d H:i' )
		);
		$key = 'wse_sort_dates.display_date';
	}
	$key = "NULLIF(({$key}), '')";
	$clauses['orderby'] = "({$key} IS NULL) ASC, {$key} {$order}, {$wpdb->posts}.ID ASC";
	return $clauses;
}
