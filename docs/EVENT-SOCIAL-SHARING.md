# Event social sharing metadata

`wp_seed_events_get_event_share_metadata($event_id)` returns public `title`,
`description`, `image` (a normalized attachment or null), and `url`. The head
emitter and the existing shared renderer use this same resolver. Event Data,
H1, post_title, the primary media and Schema.org are not modified.

Optional event fields in **Partage & réseaux sociaux** are stored in
`_wp_seed_event_share_title`, `_wp_seed_event_share_description` and
`_wp_seed_event_share_image_id`. Empty means automatic; saving an empty field
removes its override. No calculated values are stored and no media is copied.

Defaults: event title; existing short description, then excerpt, then cleaned
content; first communication visual, then featured image; event permalink.
The media normalizer already places the normal featured image first when it
is the event's communication visual. Invalid image overrides fall back.
Public metadata excludes unpublished and password protected events.

Descriptions are plain text, capped at 200 Unicode grapheme clusters with a
word boundary and ellipsis when needed. Short summaries are kept short. HTML,
script/style/iframe contents, technical comments and shortcode tokens are
removed without running content filters, blocks or shortcodes. Authored event
text is never rewritten; a deliberately identical explicit description is kept.

Native sharing sends title, nonempty description as `text`, and the public
event URL. It never sends files. Copy remains URL-only; email uses title,
bounded description and URL. Existing API error/cancel and focus behavior stays.

With no active SEO provider, the plugin emits OG (`website`) and Twitter cards
on a single public event. A suitable image selects `summary_large_image`,
otherwise `summary`. Only reliable dimensions and nonempty alt text are emitted.
The wp_head output is preserved byte for byte; the emitter adds only missing
tags, including a standard meta description fallback when none was emitted.
It does not change the page title, canonical or JSON-LD. Tags printed outside
wp_head by a custom theme require declaring their owner explicitly.

Loaded Rank Math, Yoast and AIOSEO suppress the standalone emitter. Installation
alone does not. Other integrations can declare ownership with the filter
`wp_seed_events_social_metadata_provider` (default `native`). No SEO plugin is
activated or configured. This first release provides detection/suppression;
transmission through a Rank Math adapter is deferred and not advertised as
implemented. A future adapter must consume this contract, including explicit
WP Seed overrides, rather than introducing a second override UI. While another
provider owns the head, its own tags remain untouched; Web Share still consumes
the WP Seed contract.

The host application ultimately chooses how to display shared text and link
previews. Providing these fields does not certify reception by another app.
