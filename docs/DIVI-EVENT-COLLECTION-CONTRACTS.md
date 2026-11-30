# Divi event collection contracts

## Event organization and one card per event

Use the Divi Loop Builder with the **Événements** post type when each card
represents an event. **Organisation des événements** offers **Tous**,
**Organisés par nous** and **Nous participons**. The saved loop field is
`wpSeedEventOrganizationMode` and the preview parameter is
`wp_seed_event_organization_mode`. Their values are `all`, `organized`
and `participating`.

The frontend and preview use the canonical parent-event collection.
An explicit selection takes precedence over the virtual meta query key
`wp_seed_events_organization_mode` used by existing test compositions.
With neither field, the organization filter defaults to `all`. Selecting
`all` alone preserves a loop's regular WordPress order.

For chronologically sorted cards, use the business date order and set pinned
priority to **Aucune priorité**. Separate `upcoming` and `past` loops to
keep upcoming and ongoing events above the archives. Use the public fields
`display_date` and `display_time` for the card's next or last relevant
session. The event detail and the Collection d’occurrences module retain
their individual sessions.

## Pinned ranking priority

The canonical event collection accepts `pinned_priority`:

- `first` keeps the historical behavior and ranks pinned events before other
  events. This is the default when the argument is absent or invalid.
- `none` removes only the pinned ranking partition. All selected events then
  follow the collection's canonical business ordering.

The existing `pinned` argument continues to control inclusion independently.
For example, `pinned=all&pinned_priority=none` includes pinned and unpinned
events in one canonical chronological order.

Divi exposes the same contract as `wpSeedEventPinnedPriority` in saved Loop
attributes and `wp_seed_event_pinned_priority` in Visual Builder REST previews.
Frontend and Visual Builder therefore use the same canonical selector.

## Current event type condition

The public Divi condition `wpSeedEventsCurrentEventHasType` displays an element
when the current loop event or event detail page has at least one selected
canonical event type.

- choices come from the active event type registry;
- saved values are canonical type keys, not term or event IDs;
- multiple selected types use OR semantics;
- no selection, an unknown type, or a non-event context evaluates to false;
- deleted historical values remain readable and are never remapped, but are no
  longer offered for new selections.

The condition reuses the shared Divi event resolver and
`wp_seed_events_event_type_keys_for_event()`. Consumer sites remain responsible
for button labels and destination URLs.

## Compatibility

Loops without `wpSeedEventPinnedPriority` retain pinned-first ordering.
The `wpSeedEventsHasResults` condition retains its existing contract.
