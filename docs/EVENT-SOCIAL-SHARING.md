# Event social sharing metadata

`wp_seed_events_get_event_share_metadata($event_id)` returns public `title`,
`description`, `image` (a normalized attachment or null), and `url`.
The head emitter and shared renderer use this same resolver. There is no
separate sharing editor, storage, title or image.

Sources: event title, existing authored **Description courte**, first
communication visual (Flyer recto), and public event permalink. The established
media normalizer supplies that first visual; sharing adds no independent
featured-image fallback or media copy. H1, post_title, primary media and
Schema.org remain unchanged.

An empty short description means no native `text`, OG/Twitter description or
fallback HTML meta description. Sharing does not use post_content, post_excerpt
or the calculated short description. The pre-existing 40-word/content fallback
continues to serve lists and cards, whose behavior is unchanged.

Shared descriptions are plain text, at most 200 Unicode grapheme clusters with
a word boundary and ellipsis when needed. Short descriptions stay short; no
text is generated or padded. Markup, technical comments and shortcode tokens
are removed without executing content filters, blocks or shortcodes. Authored
event text is never changed, including when the short description equals the
event title. Drafts and password-protected events are excluded.

Native sharing sends title, nonempty description as `text`, and event URL,
never files. Copy remains URL-only; email uses title, description if present,
and URL. Existing API error/cancel and focus behavior is preserved.

Without an active SEO provider, the plugin emits OG (`website`) and Twitter
cards on a single public event. A suitable image selects `summary_large_image`,
otherwise `summary`. Only reliable dimensions and nonempty alt are emitted.
Original wp_head bytes are preserved; only missing tags are added, including
standard meta description when a short description exists. Page title,
canonical and JSON-LD are untouched. A custom theme emitting tags outside
wp_head must declare its metadata owner explicitly.

The capture spans priorities `-PHP_INT_MAX` to `PHP_INT_MAX` to inspect the
whole hook for existing tags. At finalization, missing social tags are prefixed
before the captured output, ahead of large Divi styles and scripts. Original
head bytes and their relative order remain intact; this changes placement only.

Loaded Rank Math, Yoast and AIOSEO suppress the standalone emitter; installation
alone does not. Other integrations can declare ownership through
`wp_seed_events_social_metadata_provider` (default `native`). No SEO plugin is
activated or configured, and none is required. A future optional adapter must
consume this same contract, without adding editorial fields.

Recipient applications choose how to display shared text and link previews;
providing these fields does not certify delivery.
