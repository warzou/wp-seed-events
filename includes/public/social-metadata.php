<?php
/** One social emitter; SEO providers retain ownership when active. No schema changes. */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/share-metadata.php';

function wp_seed_events_social_metadata_provider() {
	$provider = defined( 'RANK_MATH_VERSION' ) ? 'rank_math' : ( defined( 'WPSEO_VERSION' ) ? 'yoast' : ( defined( 'AIOSEO_VERSION' ) ? 'aioseo' : 'native' ) );
	return apply_filters( 'wp_seed_events_social_metadata_provider', $provider );
}

function wp_seed_events_social_metadata_context() {
	if ( is_admin() || ! is_singular( 'wp_seed_event' ) || is_preview() || is_feed() || wp_doing_ajax() || wp_is_json_request() ) {
		return array();
	}
	return wp_seed_events_get_event_share_metadata( get_queried_object_id() );
}

/** Preserve existing head bytes, including Divi descriptions and any JSON-LD. */
function wp_seed_events_social_head_start() {
	if ( ! empty( $GLOBALS['wp_seed_events_social_head_rendered'] ) || 'native' !== wp_seed_events_social_metadata_provider() || empty( wp_seed_events_social_metadata_context() ) || isset( $GLOBALS['wp_seed_events_social_head_level'] ) ) {
		return;
	}
	ob_start();
	$GLOBALS['wp_seed_events_social_head_level'] = ob_get_level();
}

function wp_seed_events_social_metadata_tags( $metadata, $existing = '' ) {
	if ( empty( $metadata ) ) {
		return '';
	}
	$present = array();
	preg_match_all( '/<meta\b[^>]*>/i', $existing, $tags );
	foreach ( $tags[0] as $tag ) {
		if ( preg_match( '/\b(?:name|property)\s*=\s*(?:"([^"]*)"|\x27([^\x27]*)\x27|([^\s>]+))/i', $tag, $match ) ) {
			$present[ strtolower( $match[1] ?: ( $match[2] ?: ( $match[3] ?? '' ) ) ) ] = true;
		}
	}
	$image = $metadata['image'];
	$values = array(
		'og:type' => 'website', 'og:title' => $metadata['title'], 'og:description' => $metadata['description'], 'og:url' => $metadata['url'],
		'twitter:card' => $image && $image['width'] >= 300 && $image['height'] >= 157 ? 'summary_large_image' : 'summary',
		'twitter:title' => $metadata['title'], 'twitter:description' => $metadata['description'],
		'description' => $metadata['description'],
	);
	if ( $image ) {
		$values += array( 'og:image' => $image['url'], 'og:image:width' => $image['width'], 'og:image:height' => $image['height'], 'og:image:alt' => $image['alt'], 'twitter:image' => $image['url'], 'twitter:image:alt' => $image['alt'] );
	}
	$html = '';
	foreach ( $values as $name => $value ) {
		if ( '' === (string) $value || 0 === $value || isset( $present[ $name ] )
			|| ( isset( $present['og:image'] ) && 0 === strpos( $name, 'og:image:' ) )
			|| ( isset( $present['twitter:image'] ) && 'twitter:image:alt' === $name ) ) {
			continue;
		}
		$html .= '<meta ' . ( 0 === strpos( $name, 'og:' ) ? 'property' : 'name' ) . '="' . esc_attr( $name ) . '" content="' . esc_attr( (string) $value ) . '" />' . "\n";
	}
	return $html;
}

function wp_seed_events_social_head_end() {
	if ( ! isset( $GLOBALS['wp_seed_events_social_head_level'] ) || ob_get_level() !== $GLOBALS['wp_seed_events_social_head_level'] ) {
		return;
	}
	$existing = ob_get_clean();
	unset( $GLOBALS['wp_seed_events_social_head_level'] );
	$GLOBALS['wp_seed_events_social_head_rendered'] = true;
	// Do not infer absence from configuration: inspect what the head actually emitted.
	if ( 'native' === wp_seed_events_social_metadata_provider() ) {
		echo wp_seed_events_social_metadata_tags( wp_seed_events_social_metadata_context(), $existing ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped at construction.
	}
	// Put missing social tags before captured styles/scripts; keep all original bytes intact.
	echo $existing; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- original head bytes.
}

// Inspect the whole hook for duplicates, then prefix new tags at its earliest output boundary.
add_action( 'wp_head', 'wp_seed_events_social_head_start', -PHP_INT_MAX );
add_action( 'wp_head', 'wp_seed_events_social_head_end', PHP_INT_MAX );
