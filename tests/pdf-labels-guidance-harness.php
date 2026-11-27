<?php
/** Compatibility checks for the public PDF alias and the separate Documents surface. */
$root = dirname( __DIR__ );
$paths = array(
	'wp-seed-events.php',
	'templates/event-single.php',
	'includes/public/rendering.php',
	'includes/public/document-renderer.php',
	'includes/public/documents.php',
	'includes/public/event-data.php',
);
foreach ( $paths as $path ) {
	$source[ $path ] = file_get_contents( $root . '/' . $path );
	if ( 1 !== preg_match( '//u', $source[ $path ] ) || str_starts_with( $source[ $path ], "\xEF\xBB\xBF" ) ) {
		throw new RuntimeException( 'Invalid UTF-8 source: ' . $path );
	}
}
$contracts = array(
	'wp-seed-events.php' => array( "add_shortcode( 'wp_seed_event_document'", "add_shortcode( 'wp_seed_event_visuals'", 'Documents complémentaires', 'data-wp-seed-flyer-recto' ),
	'templates/event-single.php' => array( 'wp_seed_events_render_public_event_document_section( $event )' ),
	'includes/public/rendering.php' => array( "case 'flyer':", "\$event['flyer_pdf_id']" ),
	'includes/public/document-renderer.php' => array( 'wp-seed-event-document__link', 'Télécharger le document' ),
	'includes/public/documents.php' => array( '_wp_seed_event_flyer_pdf_id', 'Ajouter des documents', 'wp_seed_events_save_media', 'edit_post' ),
	'includes/public/event-data.php' => array( "'event_document'", "'event_document_filename'", "'event_document_url'", "'flyer_pdf_id'" ),
);
foreach ( $contracts as $path => $tokens ) {
	foreach ( $tokens as $token ) {
		if ( ! str_contains( $source[ $path ], $token ) ) {
			throw new RuntimeException( 'Missing PDF compatibility contract: ' . $token );
		}
	}
}
echo "PDF alias and Documents presentation contracts passed.\n";
