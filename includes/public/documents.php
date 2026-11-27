<?php
/**
 * Canonical, ordered event documents.
 * Association is an editorial publication decision; this is not private storage.
 *
 * @package WPSeedEvents
 */
defined( 'ABSPATH' ) || exit;

const WP_SEED_EVENTS_DOCUMENTS_META_KEY = '_wp_seed_event_documents';

/** Intersect existing WordPress upload permissions; never enable new MIME types. */
function wp_seed_events_document_mime_types() {
	$documents = array(
		'application/pdf', 'text/plain', 'text/csv', 'application/rtf', 'text/rtf',
		'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'application/vnd.oasis.opendocument.text', 'application/vnd.ms-excel',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'application/vnd.oasis.opendocument.spreadsheet', 'application/vnd.ms-powerpoint',
		'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'application/vnd.oasis.opendocument.presentation',
	);
	$allowed = function_exists( 'get_allowed_mime_types' )
		? array_values( get_allowed_mime_types() ) : array( 'application/pdf' );
	return array_values( array_intersect( $documents, $allowed ) );
}

/** An explicit empty collection is authoritative and must not resurrect a legacy PDF. */
function wp_seed_events_document_entries( $event_id ) {
	$stored = get_post_meta( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, true );
	$explicit = function_exists( 'metadata_exists' )
		? metadata_exists( 'post', $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY ) : is_array( $stored );
	if ( $explicit ) {
		return is_array( $stored ) ? $stored : array();
	}
	$legacy = absint( get_post_meta( $event_id, '_wp_seed_event_flyer_pdf_id', true ) );
	return $legacy ? array( array(
		'id' => $legacy,
		'display_name' => wp_seed_events_event_document_explicit_display_name( $event_id ),
	) ) : array();
}

/** Normalize once for all consumers, preserving order and unavailable references. */
function wp_seed_events_get_event_documents( $event_id ) {
	$documents = array();
	$seen = array();
	foreach ( wp_seed_events_document_entries( $event_id ) as $row ) {
		$row = is_scalar( $row ) ? array( 'id' => absint( $row ) ) : $row;
		if ( ! is_array( $row ) || ! is_scalar( $row['id'] ?? null ) ) {
			continue;
		}
		$id = absint( $row['id'] );
		if ( ! $id || isset( $seen[ $id ] ) ) {
			continue;
		}
		$seen[ $id ] = true;
		$name = is_scalar( $row['display_name'] ?? null )
			? sanitize_text_field( (string) $row['display_name'] ) : '';
		$media = wp_seed_events_get_media_object( $id );
		if ( ! $media ) {
			$documents[] = array(
				'id' => $id, 'url' => '', 'mime_type' => '', 'title' => '', 'filename' => '',
				'display_name' => $name ?: 'Document indisponible',
				'display_name_explicit' => $name, 'format' => '', 'availability' => 'missing',
			);
			continue;
		}
		if ( ! in_array( $media['mime_type'], wp_seed_events_document_mime_types(), true ) ) {
			continue;
		}
		$media['display_name_explicit'] = $name;
		$media['display_name'] = $name ?: wp_seed_events_document_filename_display_name( $media['filename'] );
		$extension = strtolower( pathinfo( $media['filename'], PATHINFO_EXTENSION ) );
		$media['format'] = preg_match( '/^[a-z0-9]{1,8}$/', $extension ) ? strtoupper( $extension )
			: ( 'application/pdf' === $media['mime_type'] ? 'PDF' : '' );
		$documents[] = $media;
	}
	return $documents;
}

/** Explicit, idempotent, per-event migration. Original metadata is retained. */
function wp_seed_events_migrate_event_documents( $event_id ) {
	if ( 'wp_seed_event' !== get_post_type( $event_id )
		|| metadata_exists( 'post', $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY ) ) {
		return false;
	}
	$rows = wp_seed_events_document_entries( $event_id );
	$created = add_post_meta( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, wp_slash( $rows ), true );
	return false !== $created && metadata_exists( 'post', $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY )
		&& get_post_meta( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, true ) === $rows;
}

/** Persist only a deliberate, authorized admin edit; validate before writing. */
function wp_seed_events_save_document_collection( $event_id ) {
	if ( ! isset( $_POST['wp_seed_events_media_nonce'] )
		|| ! is_scalar( $_POST['wp_seed_events_media_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wp_seed_events_media_nonce'] ) ), 'wp_seed_events_save_media' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $event_id )
		|| 'wp_seed_event' !== get_post_type( $event_id ) || ! current_user_can( 'edit_post', $event_id ) ) {
		return;
	}
	if ( '1' !== ( $_POST['wp_seed_event_documents_changed'] ?? '' )
		|| ! isset( $_POST['wp_seed_event_documents'] ) || ! is_array( $_POST['wp_seed_event_documents'] ) ) {
		return;
	}
	$submitted = wp_unslash( $_POST['wp_seed_event_documents'] );
	$rows = array();
	$seen = array();
	$existing = array();
	foreach ( wp_seed_events_document_entries( $event_id ) as $row ) {
		$id = absint( is_array( $row ) ? ( $row['id'] ?? 0 ) : $row );
		if ( $id ) {
			$existing[ $id ] = true;
		}
	}
	foreach ( $submitted as $row ) {
		if ( ! is_array( $row ) || ! is_scalar( $row['id'] ?? null ) || ! is_scalar( $row['display_name'] ?? '' ) ) {
			return;
		}
		$id = absint( $row['id'] );
		if ( ! $id || isset( $seen[ $id ] ) ) {
			continue;
		}
		$post = get_post( $id );
		$mime = $post ? (string) get_post_mime_type( $id ) : '';
		if ( ! isset( $existing[ $id ] ) && ( ! $post || 'attachment' !== $post->post_type
			|| ! current_user_can( 'read_post', $id )
			|| ! in_array( $mime, wp_seed_events_document_mime_types(), true ) ) ) {
			return;
		}
		$seen[ $id ] = true;
		$rows[] = array( 'id' => $id, 'display_name' => sanitize_text_field( (string) ( $row['display_name'] ?? '' ) ) );
	}
	$state = array();
	foreach ( array( WP_SEED_EVENTS_DOCUMENTS_META_KEY, '_wp_seed_event_flyer_pdf_id', WP_SEED_EVENTS_DOCUMENT_DISPLAY_NAME_META_KEY ) as $key ) {
		$state[ $key ] = array( metadata_exists( 'post', $event_id, $key ), get_post_meta( $event_id, $key, true ) );
	}
	if ( ! wp_seed_events_write_document_meta( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, true, $rows ) ) {
		return false;
	}

	// A legacy projection supports old PDF consumers without ever selecting a non-PDF.
	$first_pdf = null;
	foreach ( $rows as $row ) {
		if ( 'application/pdf' === get_post_mime_type( $row['id'] ) ) {
			$first_pdf = $row;
			break;
		}
	}
	$legacy_id_key = '_wp_seed_event_flyer_pdf_id';
	$legacy_name_key = WP_SEED_EVENTS_DOCUMENT_DISPLAY_NAME_META_KEY;
	$projects_pdf = null !== $first_pdf;
	$projected = array(
		$legacy_id_key => $projects_pdf ? (string) $first_pdf['id'] : '',
		$legacy_name_key => $projects_pdf ? $first_pdf['display_name'] : '',
	);
	$written = array();
	foreach ( $projected as $key => $value ) {
		if ( ! wp_seed_events_write_document_meta( $event_id, $key, $projects_pdf, $value ) ) {
			// Restore only our values. A concurrent edit must not be overwritten.
			foreach ( $written as $written_key ) {
				if ( wp_seed_events_document_meta_matches( $event_id, $written_key, $projects_pdf, $projected[ $written_key ] ) ) {
					wp_seed_events_write_document_meta( $event_id, $written_key, ...$state[ $written_key ] );
				}
			}
			if ( wp_seed_events_document_meta_matches( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, true, $rows ) ) {
				wp_seed_events_write_document_meta( $event_id, WP_SEED_EVENTS_DOCUMENTS_META_KEY, ...$state[ WP_SEED_EVENTS_DOCUMENTS_META_KEY ] );
			}
			return false;
		}
		$written[] = $key;
	}
	return true;
}

/** WordPress stores scalar post meta as strings. Collections retain their structure. */
function wp_seed_events_document_meta_matches( $event_id, $key, $exists, $value ) {
	if ( $exists !== metadata_exists( 'post', $event_id, $key ) ) {
		return false;
	}
	if ( ! $exists ) {
		return true;
	}
	$current = get_post_meta( $event_id, $key, true );
	return is_array( $value ) ? $value === $current : (string) $value === (string) $current;
}

function wp_seed_events_write_document_meta( $event_id, $key, $exists, $value ) {
	if ( ! wp_seed_events_document_meta_matches( $event_id, $key, $exists, $value ) ) {
		if ( $exists ) {
			update_post_meta( $event_id, $key, wp_slash( $value ) );
		} else {
			delete_post_meta( $event_id, $key );
		}
	}
	return wp_seed_events_document_meta_matches( $event_id, $key, $exists, $value );
}

/** Ordered WordPress media-library UI, no custom upload permissions. */
function wp_seed_events_render_document_collection_admin( $event_id ) {
	$index = 0;
	?>
	<div data-wp-seed-documents>
		<p>Les documents associés sont destinés au public. Aucun contrôle d’accès aux fichiers n’est créé.</p>
		<input type="hidden" name="wp_seed_event_documents_changed" value="0" data-wp-seed-documents-changed>
		<input type="hidden" name="wp_seed_event_documents[empty][id]" value="0">
		<div data-wp-seed-documents-list>
		<?php foreach ( wp_seed_events_document_entries( $event_id ) as $row ) :
			$row = is_array( $row ) ? $row : array( 'id' => $row );
			$id = absint( $row['id'] ?? 0 );
			if ( ! $id ) {
				continue;
			}
			$media = wp_seed_events_get_media_object( $id );
			$name = sanitize_text_field( (string) ( $row['display_name'] ?? '' ) );
			?>
			<div data-wp-seed-document-item data-id="<?php echo esc_attr( $id ); ?>">
				<p><strong data-wp-seed-document-label><?php echo esc_html( $media['filename'] ?? ( 'Document indisponible #' . $id ) ); ?></strong>
					<button type="button" class="button-link" data-document-up>Monter</button>
					<button type="button" class="button-link" data-document-down>Descendre</button>
					<button type="button" class="button-link" data-document-remove>Retirer</button>
				</p>
				<input type="hidden" name="wp_seed_event_documents[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $id ); ?>">
				<label>Nom d’affichage <input type="text" name="wp_seed_event_documents[<?php echo esc_attr( $index ); ?>][display_name]" value="<?php echo esc_attr( $name ); ?>" data-document-name></label>
			</div>
			<?php $index++; endforeach; ?>
		</div>
		<p data-wp-seed-documents-empty <?php echo $index ? 'hidden' : ''; ?>>Aucun document associé.</p>
		<p><button type="button" class="button" data-wp-seed-documents-add>Ajouter des documents</button></p>
	</div>
	<?php
	wp_enqueue_media();
	wp_enqueue_script( 'wp-seed-events-documents-admin', plugins_url( 'documents-admin.js', __FILE__ ), array( 'jquery', 'media-views' ), substr( hash_file( 'sha256', __DIR__ . '/documents-admin.js' ), 0, 12 ), true );
	wp_localize_script( 'wp-seed-events-documents-admin', 'WpSeedEventsDocuments', array( 'mimeTypes' => wp_seed_events_document_mime_types() ) );
}
