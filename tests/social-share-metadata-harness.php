<?php
/** Execute the real resolver, public head hooks and save handler with bounded WP fixtures. */
define('ABSPATH', __DIR__.'/');
$GLOBALS['meta']=array();$GLOBALS['provider']='native';$GLOBALS['context']=true;$GLOBALS['can_edit']=true;$GLOBALS['nonce']=true;
$GLOBALS['posts']=array(1=>(object)array('ID'=>1,'post_type'=>'wp_seed_event','post_status'=>'publish','post_password'=>'','post_title'=>'Concert & rencontre','post_content'=>'<p>Un contenu public.</p>','post_excerpt'=>''));
function add_action(...$args){}
function apply_filters($name,$value){return $name==='wp_seed_events_social_metadata_provider'?($GLOBALS['provider']??$value):$value;}
function wp_strip_all_tags($s,$remove=false){return strip_tags($s);}
function esc_url_raw($s,$protocols=null){return $s;}
function esc_url($s){return esc_attr($s);}function esc_html__($s,$domain=''){return esc_attr($s);}
function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function esc_html($s){return esc_attr($s);}
function esc_textarea($s){return esc_attr($s);}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function get_post_type($id){return get_post($id)->post_type??null;}
function get_the_title($id){return get_post($id)->post_title;}
function get_permalink($id){return 'https://example.test/event/'.$id.'/';}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function delete_post_meta($id,$key){unset($GLOBALS['meta'][$id][$key]);}
function wp_seed_events_get_media_object($id,$mime=''){return $GLOBALS['images'][$id]??null;}
function wp_seed_events_get_event_media($id){return array('communication_visual'=>$GLOBALS['primary']??null,'featured_image'=>$GLOBALS['featured']??null);}
function is_admin(){return false;} function is_singular($type){return $GLOBALS['context'];}
function is_preview(){return false;}function is_feed(){return false;}function wp_doing_ajax(){return false;}function wp_is_json_request(){return false;}
function get_queried_object_id(){return 1;}
function sanitize_text_field($s){return strip_tags($s);} function wp_unslash($s){return stripslashes($s);}
function wp_verify_nonce($n,$a){return $GLOBALS['nonce'];}function wp_is_post_revision($id){return false;}
function current_user_can(...$args){return $GLOBALS['can_edit'];}function absint($v){return abs((int)$v);}
function wp_nonce_field(...$args){}function wp_get_attachment_image($id,$size){return '<img data-id="'.$id.'">';}
require __DIR__.'/../includes/public/share-metadata.php';
require __DIR__.'/../includes/public/social-metadata.php';
require __DIR__.'/../includes/public/sharing.php';
require __DIR__.'/../includes/admin/share-metadata.php';
$checks=0;
function check($condition,$name){global $checks;if(!$condition){fwrite(STDERR,"FAIL: $name\n");exit(1);}++$checks;}
function image($id){return array('id'=>$id,'url'=>'https://example.test/'.$id.'.jpg','mime_type'=>'image/jpeg','width'=>842,'height'=>1264,'alt'=>'Flyer & rencontre');}
$GLOBALS['images']=array(10=>image(10),11=>image(11),12=>image(12));
foreach(array(10,11,12) as $id)$GLOBALS['posts'][$id]=(object)array('ID'=>$id,'post_type'=>'attachment','post_status'=>'inherit','post_password'=>'');
$event=array('id'=>1,'title'=>'Concert & rencontre','url'=>get_permalink(1),'short_description'=>'Résumé existant.','description'=>'Autre contenu','communication_visual'=>image(10),'featured_image'=>image(11));
$r=wp_seed_events_resolve_event_share_metadata($event);
check($r['title']===$event['title']&&$r['description']==='Résumé existant.'&&$r['image']['id']===10&&$r['url']===get_permalink(1),'automatic contract');
$override=array('title'=>'Titre social','description'=>'Description choisie.','image'=>image(12));
$r=wp_seed_events_resolve_event_share_metadata($event,$override);
check($r['title']==='Titre social'&&$r['description']==='Description choisie.'&&$r['image']['id']===12,'independent explicit overrides');
check(wp_seed_events_resolve_event_share_metadata($event,array('description'=>$event['title']))['description']===$event['title'],'explicit description is not editorially rewritten');
$fallback=$event;unset($fallback['communication_visual']);check(wp_seed_events_resolve_event_share_metadata($fallback)['image']['id']===11,'featured fallback');
unset($fallback['featured_image']);check(wp_seed_events_resolve_event_share_metadata($fallback)['image']===null,'no image');
check(wp_seed_events_resolve_event_share_metadata($event,array('image'=>array('id'=>99,'url'=>'javascript:x','mime_type'=>'image/jpeg')))['image']['id']===10,'invalid override falls back');
$GLOBALS['posts'][12]->post_status='private';check(wp_seed_events_resolve_event_share_metadata($event,array('image'=>image(12)))['image']['id']===10,'private attachment never used');$GLOBALS['posts'][12]->post_status='inherit';
unset($fallback['short_description']);$fallback['description']='<!-- wp:block {"secret":"never"} --><p>Bonjour <strong>tout le monde</strong></p>[et_pb_text x="secret"]Texte public[/et_pb_text]<script>danger()</script>';
$r=wp_seed_events_resolve_event_share_metadata($fallback);
check($r['description']==='Bonjour tout le monde Texte public','HTML comments, shortcode attrs and scripts removed');
$fallback['description']=str_repeat('Écoute corporelle et bienveillance ',20);$r=wp_seed_events_resolve_event_share_metadata($fallback);
preg_match_all('/\X/u',$r['description'],$chars);check(count($chars[0])<=200&&str_ends_with($r['description'],'…')&&!str_contains($r['description'],'bienve…'),'bounded unicode, word boundary');
check(wp_seed_events_share_description_text('Invitation courte.')==='Invitation courte.','short description is not padded');
$fallback['short_description']=$fallback['title'];$fallback['description']='Une vraie description.';check(wp_seed_events_resolve_event_share_metadata($fallback)['description']==='Une vraie description.','avoid exact duplicate title');
check(wp_seed_events_resolve_event_share_metadata(array('title'=>'x','url'=>'https://user:pass@example.test/'))===array(),'credential URL refused');
$GLOBALS['primary']=image(10);$GLOBALS['meta'][1]['_wp_seed_event_short_description']='Résumé API.';
check(wp_seed_events_get_event_share_metadata(1)['description']==='Résumé API.','public API summary');
foreach(array('draft','private') as $status){$GLOBALS['posts'][1]->post_status=$status;check(wp_seed_events_get_event_share_metadata(1)===array()&&wp_seed_events_event_share_data($event)===array(),'private publication guard '.$status);}
$GLOBALS['posts'][1]->post_status='publish';$GLOBALS['posts'][1]->post_password='secret';check(wp_seed_events_get_event_share_metadata(1)===array(),'password guard');$GLOBALS['posts'][1]->post_password='';
$metadata=wp_seed_events_get_event_share_metadata(1);$tags=wp_seed_events_social_metadata_tags($metadata);
foreach(array('og:title','og:description','og:url','og:image','og:image:width','og:image:height','og:image:alt','twitter:card','twitter:title','twitter:description','twitter:image','twitter:image:alt') as $key){check(substr_count($tags,'="'.$key.'"')===1,'one tag '.$key);}
check(str_contains($tags,'summary_large_image')&&str_contains($tags,'content="website"'),'standard card and OG type');
$existing='<META content="SEO exists" NAME=description><meta content="Other" property=og:title><script type="application/ld+json">{"@type":"Event"}</script>';
$extra=wp_seed_events_social_metadata_tags($metadata,$existing);
check(!str_contains($extra,'name="description"')&&!str_contains($extra,'property="og:title"'),'existing tags win, any attribute order/case/unquoted values');
check(wp_seed_events_social_metadata_tags($metadata,$tags)==='','idempotent tags');
$foreign=wp_seed_events_social_metadata_tags($metadata,'<meta property="og:image" content="https://example.test/foreign.jpg"><meta name="twitter:image" content="https://example.test/foreign.jpg">');
check(!str_contains($foreign,'og:image:')&&!str_contains($foreign,'twitter:image:alt'),'foreign image never receives unrelated dimensions or alt');
$noimage=$metadata;$noimage['image']=null;$tagsNoImage=wp_seed_events_social_metadata_tags($noimage);check(!str_contains($tagsNoImage,'og:image')&&str_contains($tagsNoImage,'content="summary"'),'no blank image tags');
ob_start();wp_seed_events_social_head_start();echo $existing;wp_seed_events_social_head_end();$head=ob_get_clean();check(str_starts_with($head,$existing)&&substr_count($head,'application/ld+json')===1,'head bytes and schema preserved');
unset($GLOBALS['wp_seed_events_social_head_rendered']);$GLOBALS['provider']='rank_math';ob_start();wp_seed_events_social_head_start();echo $existing;wp_seed_events_social_head_end();check(ob_get_clean()===$existing,'active SEO suppresses standalone emitter');
$GLOBALS['provider']='native';$GLOBALS['context']=false;check(wp_seed_events_social_metadata_context()===array(),'singular scope');$GLOBALS['context']=true;
$_POST=array('wp_seed_events_share_metadata_nonce'=>'valid','wp_seed_event_share_title'=>'<b>Choisi</b>','wp_seed_event_share_description'=>'Texte <i>simple</i>.','wp_seed_event_share_image_id'=>'12');
wp_seed_events_save_share_metadata(1);$r=wp_seed_events_get_event_share_metadata(1);check($r['title']==='Choisi'&&$r['description']==='Texte simple.'&&$r['image']['id']===12,'save sanitized overrides');
check($GLOBALS['primary']['id']===10,'override does not mutate main image');
$before=$GLOBALS['meta'];$GLOBALS['can_edit']=false;$_POST['wp_seed_event_share_title']='Forbidden';wp_seed_events_save_share_metadata(1);check($GLOBALS['meta']===$before,'save capability guard');$GLOBALS['can_edit']=true;
$GLOBALS['nonce']=false;wp_seed_events_save_share_metadata(1);check($GLOBALS['meta']===$before,'save nonce guard');$GLOBALS['nonce']=true;
foreach(array('title','description','image_id') as $field)$_POST['wp_seed_event_share_'.$field]='';wp_seed_events_save_share_metadata(1);
$r=wp_seed_events_get_event_share_metadata(1);check($r['title']==='Concert & rencontre'&&$r['image']['id']===10&&$r['description']==='Résumé API.','reset returns to automatic');
$share=wp_seed_events_event_share_data($event);parse_str(parse_url($share['email_url'],PHP_URL_QUERY),$mail);check(str_contains($mail['body'],'Résumé API.')&&str_ends_with($mail['body'],$event['url']),'bounded email consumes public API contract');
ob_start();wp_seed_events_render_share_metadata_meta_box(get_post(1));$admin=ob_get_clean();
foreach(array('Titre de partage','Description de partage','Image de partage') as $label)check(str_contains($admin,$label),'admin field '.$label);
check(!str_contains($admin,'type="checkbox"')&&str_contains($admin,'data-wp-seed-share-image-clear'),'optional fields without opt-in checkbox');
define('RANK_MATH_VERSION','1.0.280');unset($GLOBALS['provider']);check(wp_seed_events_social_metadata_provider()==='rank_math','loaded Rank Math detected without activation/config writes');
echo json_encode(array('checks'=>$checks,'admin_html'=>$admin,'share_html'=>wp_seed_events_render_event_share_menu($event),'head'=>$head),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
