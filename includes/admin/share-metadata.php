<?php
/** Optional sharing overrides. Empty fields always inherit the event data. */
defined( 'ABSPATH' ) || exit;

function wp_seed_events_add_share_metadata_meta_box() {
	add_meta_box( 'wp-seed-event-share-metadata', 'Partage & réseaux sociaux', 'wp_seed_events_render_share_metadata_meta_box', 'wp_seed_event', 'normal', 'default' );
}

function wp_seed_events_render_share_metadata_meta_box( $post ) {
	$media = wp_seed_events_get_event_media( $post->ID );
	$automatic = wp_seed_events_resolve_event_share_metadata( array(
		'title' => $post->post_title, 'url' => get_permalink( $post->ID ),
		'short_description' => get_post_meta( $post->ID, '_wp_seed_event_short_description', true ),
		'excerpt' => $post->post_excerpt, 'description' => $post->post_content,
		'communication_visual' => $media['communication_visual'], 'featured_image' => $media['featured_image'],
	) );
	$override = wp_seed_events_event_share_overrides( $post->ID );
	wp_nonce_field( 'wp_seed_events_save_share_metadata', 'wp_seed_events_share_metadata_nonce' );
	?>
	<p class="description">Tous les champs sont facultatifs. Un champ vide utilise automatiquement les données de l’événement.</p>
	<p><label for="wp-seed-share-title"><strong>Titre de partage</strong></label><br>
	<input class="widefat" type="text" id="wp-seed-share-title" name="wp_seed_event_share_title" value="<?php echo esc_attr( $override['title'] ); ?>" placeholder="<?php echo esc_attr( $automatic['title'] ?? '' ); ?>"></p>
	<p><label for="wp-seed-share-description"><strong>Description de partage</strong></label><br>
	<textarea class="widefat" rows="3" maxlength="200" id="wp-seed-share-description" name="wp_seed_event_share_description" placeholder="<?php echo esc_attr( $automatic['description'] ?? '' ); ?>"><?php echo esc_textarea( $override['description'] ); ?></textarea>
	<span class="description">Texte simple et concis, jusqu’à 200 caractères. Automatique : <?php echo esc_html( $automatic['description'] ?? 'aucun résumé disponible' ); ?></span></p>
	<p><strong>Image de partage</strong></p>
	<div data-wp-seed-share-image><?php if ( ! empty( $override['image']['id'] ) ) { echo wp_get_attachment_image( $override['image']['id'], array( 100, 100 ) ); } ?></div>
	<input type="hidden" name="wp_seed_event_share_image_id" data-wp-seed-share-image-id value="<?php echo esc_attr( $override['image']['id'] ?? '' ); ?>">
	<p><button type="button" class="button" data-wp-seed-share-image-select>Choisir une image</button> <button type="button" class="button-link" data-wp-seed-share-image-clear>Utiliser l’image automatique</button></p>
	<p class="description">Image automatique : <?php echo esc_html( ! empty( $automatic['image'] ) ? 'premier visuel de communication' : 'aucune image disponible' ); ?>. L’image principale de l’événement reste inchangée.</p>
	<script>
	(function(){var box=document.currentScript.closest('.inside');function init(){if(!box||!window.wp||!wp.media)return;
	var input=box.querySelector('[data-wp-seed-share-image-id]'),preview=box.querySelector('[data-wp-seed-share-image]');
	box.querySelector('[data-wp-seed-share-image-select]').addEventListener('click',function(){var frame=wp.media({title:'Image de partage',library:{type:'image'},multiple:false});frame.on('select',function(){var image=frame.state().get('selection').first().toJSON();input.value=image.id;preview.replaceChildren();var img=document.createElement('img');img.src=image.url;img.alt='';img.style.maxWidth='100px';img.style.maxHeight='100px';preview.appendChild(img);});frame.open();});
	box.querySelector('[data-wp-seed-share-image-clear]').addEventListener('click',function(){input.value='';preview.replaceChildren();});}
	if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init,{once:true});}else{init();}})();
	</script>
	<?php
}

function wp_seed_events_save_share_metadata( $post_id ) {
	if ( ! isset( $_POST['wp_seed_events_share_metadata_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wp_seed_events_share_metadata_nonce'] ) ), 'wp_seed_events_save_share_metadata' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || 'wp_seed_event' !== get_post_type( $post_id ) ) {
		return;
	}
	foreach ( array( 'title', 'description', 'image_id' ) as $field ) {
		$name = 'wp_seed_event_share_' . $field;
		if ( ! isset( $_POST[ $name ] ) || ! is_scalar( $_POST[ $name ] ) ) {
			continue;
		}
		$value = wp_unslash( $_POST[ $name ] );
		if ( 'image_id' === $field ) {
			$id = absint( $value );
			$value = $id && wp_seed_events_share_image( wp_seed_events_get_media_object( $id, 'image/' ) ) ? $id : '';
		} else {
			$value = wp_seed_events_share_plain_text( $value );
		}
		$key = '_wp_seed_event_share_' . $field;
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}

add_action( 'add_meta_boxes_wp_seed_event', 'wp_seed_events_add_share_metadata_meta_box' );
add_action( 'save_post_wp_seed_event', 'wp_seed_events_save_share_metadata' );

function wp_seed_events_enqueue_share_metadata_media() {
	$screen = get_current_screen();
	if ( $screen && 'wp_seed_event' === $screen->post_type && 'post' === $screen->base ) {
		wp_enqueue_media();
	}
}
add_action( 'admin_enqueue_scripts', 'wp_seed_events_enqueue_share_metadata_media' );
