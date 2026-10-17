# Event admin list sorting

Only the main WordPress admin query for `wp_seed_event` and one of the three explicit sortable keys is changed. Native header links, arrows, `orderby`/`order`, search, status/author/date/type filters and pagination remain owned by WordPress. No frontend/REST/secondary-query ordering changes.

- **Type(s)**: first valid label in the displayed selection order. Canonical `_wp_seed_event_types` array and `wp_seed_events_event_type_options()` labels; legacy scalar `_wp_seed_event_type` only when the modern array is absent/not an array. SQL locates complete serialized string tokens from the finite configured type catalogue, preserving selection order without duplicating labels in metadata. The taxonomy is a projection, not the source for this column.
- **Dates**: minimum start **date** of all occurrences in the existing structured occurrence projection, including cancelled occurrences. This deliberately differs from next upcoming date and last historical date: the displayed lifecycle summary remains unchanged. Events marked “to schedule” have no projected dates, as defined by the existing programming contract.
- **Lieu**: canonical `post_title` of the related `wp_seed_place`, through `_wp_seed_event_place_id`. Missing, deleted and wrong-post-type references have no sort key.

All empty keys sort last in ASC **and** DESC. Ties use ascending event ID, making pagination deterministic. Text order follows the database's normal collation (including its accent/case rules).

The occurrence aggregate returns at most one row per event. Metadata joins select the first metadata ID, matching `get_post_meta(..., true)` and tolerating legacy duplicate rows without multiplying results. Existing WHERE/GROUP BY/DISTINCT/LIMIT/count clauses are preserved. There is one SQL query for sorting before pagination, no all-event PHP load/usort, no per-row query loop and no new persistent index or migration. Type catalogue size bounds the generated constant label map.

Tests: `PHP_BINARY=/path/to/php python3 tests/admin-event-sorting-test.py` (use `python` on Windows). The PHP harness generates production SQL; SQLite fixtures supply the MySQL `LOCATE` and `LEFT` functions. A separate DEV WordPress/MySQL check is required before release.
