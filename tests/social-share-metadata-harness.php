<?php
/** Execute the real contract and head hooks against existing editorial fields. */
define('ABSPATH', __DIR__.'/');
$GLOBALS['meta']=array();$GLOBALS['provider']='native';$GLOBALS['context']=true;
$GLOBALS['posts']=array(1=>(object)array('ID'=>1,'post_type'=>'wp_seed_event','post_status'=>'publish','post_password'=>'','post_title'=>'Concert & rencontre','post_content'=>'This must not become share text.','post_excerpt'=>'Nor this excerpt.'));
function add_action($hook,$callback,$priority=10,...$args){$GLOBALS['hooks'][$hook][$callback]=$priority;}
function apply_filters($name,$value){return $name==='wp_seed_events_social_metadata_provider'?($GLOBALS['provider']??$value):$value;}
function wp_strip_all_tags($s,$remove=false){return strip_tags($s);}
function esc_url_raw($s,$protocols=null){return $s;}
function esc_url($s){return esc_attr($s);}function esc_html__($s,$domain=''){return esc_attr($s);}
function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function get_post($id){return $GLOBALS['posts'][$id]??null;}
function get_the_title($id){return get_post($id)->post_title;}
function get_permalink($id){return 'https://example.test/event/'.$id.'/';}
function get_post_meta($id,$key,$single=true){if($key!=='_wp_seed_event_short_description')throw new RuntimeException('Unexpected sharing data source');return $GLOBALS['meta'][$id][$key]??'';}
function wp_seed_events_get_event_media($id){return array('communication_visual'=>$GLOBALS['primary']??null,'featured_image'=>$GLOBALS['featured']??null);}
function is_admin(){return false;}function is_singular($type){return $GLOBALS['context'];}
function is_preview(){return false;}function is_feed(){return false;}function wp_doing_ajax(){return false;}function wp_is_json_request(){return false;}
function get_queried_object_id(){return 1;}
require __DIR__.'/../includes/public/share-metadata.php';
require __DIR__.'/../includes/public/social-metadata.php';
require __DIR__.'/../includes/public/sharing.php';
$checks=0;
function check($ok,$name){global $checks;if(!$ok){fwrite(STDERR,"FAIL: $name\n");exit(1);}++$checks;}
function image($id){return array('id'=>$id,'url'=>'https://example.test/'.$id.'.jpg','mime_type'=>'image/jpeg','width'=>842,'height'=>1264,'alt'=>'Flyer & rencontre');}
$GLOBALS['posts'][10]=(object)array('ID'=>10,'post_type'=>'attachment','post_status'=>'inherit','post_password'=>'');
$event=array('id'=>1,'title'=>'Concert & rencontre','url'=>get_permalink(1),'short_description'=>'Résumé existant.','excerpt'=>'Ignore excerpt','short_description_effective'=>'Ignore generated text','description'=>'Ignore content','communication_visual'=>image(10),'featured_image'=>image(10));
$r=wp_seed_events_resolve_event_share_metadata($event);
check($r['title']===$event['title']&&$r['description']==='Résumé existant.'&&$r['image']['id']===10&&$r['url']===get_permalink(1),'existing editorial contract');
$empty=$event;$empty['short_description']='';$r=wp_seed_events_resolve_event_share_metadata($empty);
check($r['description']===''&&$r['image']['id']===10,'no text from content, excerpt or generated description');
$empty['short_description']=" \n ";check(wp_seed_events_resolve_event_share_metadata($empty)['description']==='','whitespace short description absent');
$empty['short_description']=$empty['title'];check(wp_seed_events_resolve_event_share_metadata($empty)['description']===$empty['title'],'authored short description is not editorially rewritten');
$empty['communication_visual']=null;check(wp_seed_events_resolve_event_share_metadata($empty)['image']===null,'no independent featured fallback');
$GLOBALS['posts'][10]->post_status='private';check(wp_seed_events_resolve_event_share_metadata($event)['image']===null,'private attachment excluded');$GLOBALS['posts'][10]->post_status='inherit';
check(wp_seed_events_resolve_event_share_metadata(array('title'=>'x','url'=>'https://user:pass@example.test/'))===array(),'credential URL refused');
$clean=$event;$clean['short_description']='<!-- wp:block {"secret":"never"} --><p>Bonjour <strong>tout le monde</strong></p>[et_pb_text x="secret"]Texte public[/et_pb_text]<script>danger()</script>';
check(wp_seed_events_resolve_event_share_metadata($clean)['description']==='Bonjour tout le monde Texte public','plain authored description without technical markup');
$clean['short_description']=str_repeat('Écoute corporelle et bienveillance ',20);$r=wp_seed_events_resolve_event_share_metadata($clean);
preg_match_all('/\X/u',$r['description'],$chars);check(count($chars[0])<=200&&str_ends_with($r['description'],'…')&&!str_contains($r['description'],'bienve…'),'bounded representation and word boundary');
check(wp_seed_events_share_description_text('Invitation courte.')==='Invitation courte.','no artificial padding');
$GLOBALS['primary']=image(10);$GLOBALS['meta'][1]['_wp_seed_event_short_description']='Résumé API.';
$metadata=wp_seed_events_get_event_share_metadata(1);check($metadata['description']==='Résumé API.','public API reads existing short description only');
foreach(array('draft','private') as $status){$GLOBALS['posts'][1]->post_status=$status;check(wp_seed_events_get_event_share_metadata(1)===array()&&wp_seed_events_event_share_data($event)===array(),'private publication guard '.$status);}
$GLOBALS['posts'][1]->post_status='publish';$GLOBALS['posts'][1]->post_password='secret';check(wp_seed_events_get_event_share_metadata(1)===array(),'password guard');$GLOBALS['posts'][1]->post_password='';
$tags=wp_seed_events_social_metadata_tags($metadata);
foreach(array('og:title','og:description','og:url','og:image','og:image:width','og:image:height','og:image:alt','twitter:card','twitter:title','twitter:description','twitter:image','twitter:image:alt','description') as $key)check(substr_count($tags,'="'.$key.'"')===1,'one tag '.$key);
check(str_contains($tags,'summary_large_image')&&str_contains($tags,'content="website"'),'standard OG type and Twitter card');
$existing='<META content="SEO exists" NAME=description><meta content="Other" property=og:title><script type="application/ld+json">{"@type":"Event"}</script>';
$extra=wp_seed_events_social_metadata_tags($metadata,$existing);
check(!str_contains($extra,'name="description"')&&!str_contains($extra,'property="og:title"'),'existing head tags win');
check(wp_seed_events_social_metadata_tags($metadata,$tags)==='','idempotent tags');
$foreign=wp_seed_events_social_metadata_tags($metadata,'<meta property="og:image" content="https://example.test/foreign.jpg"><meta name="twitter:image" content="https://example.test/foreign.jpg">');
check(!str_contains($foreign,'og:image:')&&!str_contains($foreign,'twitter:image:alt'),'no unrelated dimensions for a preexisting image');
$GLOBALS['meta'][1]['_wp_seed_event_short_description']='';$without=wp_seed_events_get_event_share_metadata(1);$noDescription=wp_seed_events_social_metadata_tags($without);
check($without['description']===''&&!str_contains($noDescription,'description"')&&str_contains($noDescription,'og:image'),'empty description omits three description tags but keeps flyer');
$withoutHtml=wp_seed_events_render_event_share_menu($event);
$GLOBALS['primary']=null;$noImage=wp_seed_events_social_metadata_tags(wp_seed_events_get_event_share_metadata(1));check(!str_contains($noImage,'og:image')&&str_contains($noImage,'content="summary"'),'no flyer omits image tags');
$GLOBALS['meta'][1]['_wp_seed_event_short_description']='Résumé API.';$noImageShare=wp_seed_events_render_event_share_menu($event);$GLOBALS['primary']=image(10);
check($GLOBALS['hooks']['wp_head']['wp_seed_events_social_head_start']===-PHP_INT_MAX&&$GLOBALS['hooks']['wp_head']['wp_seed_events_social_head_end']===PHP_INT_MAX,'capture spans all head priorities for duplicate detection');
ob_start();wp_seed_events_social_head_start();echo $existing;wp_seed_events_social_head_end();$head=ob_get_clean();check($head===wp_seed_events_social_metadata_tags($metadata,$existing).$existing&&substr_count($head,'application/ld+json')===1,'early tags keep original head and schema bytes unchanged');
ob_start();wp_seed_events_social_head_start();wp_seed_events_social_head_end();check(ob_get_clean()==='','repeated head hook emits no duplicate social tags');
unset($GLOBALS['wp_seed_events_social_head_rendered']);$largeHead='<title>Original title</title><style id="divi-critical">'.str_repeat('a',100000).'</style><script type="application/ld+json">{"@type":"Event"}</script>';
ob_start();wp_seed_events_social_head_start();echo $largeHead;wp_seed_events_social_head_end();$earlyHead=ob_get_clean();
check($earlyHead===wp_seed_events_social_metadata_tags($metadata,$largeHead).$largeHead,'values and original head bytes preserved with large Divi CSS');
check(strpos($earlyHead,'property="og:title"')<strpos($earlyHead,'<style')&&strpos($earlyHead,'property="og:image"')<strpos($earlyHead,'<style'),'OG before large Divi CSS');
check(strpos($earlyHead,'name="twitter:card"')<strpos($earlyHead,'<style')&&substr_count($earlyHead,'property="og:image"')===1,'Twitter early and image emitted once');
unset($GLOBALS['wp_seed_events_social_head_rendered']);$GLOBALS['provider']='rank_math';ob_start();wp_seed_events_social_head_start();echo $existing;wp_seed_events_social_head_end();check(ob_get_clean()===$existing,'active SEO suppresses standalone emitter');
$GLOBALS['provider']='native';$GLOBALS['context']=false;check(wp_seed_events_social_metadata_context()===array(),'singular scope');$GLOBALS['context']=true;
$share=wp_seed_events_event_share_data($event);parse_str(parse_url($share['email_url'],PHP_URL_QUERY),$mail);check(str_contains($mail['body'],'Résumé API.')&&str_ends_with($mail['body'],$event['url']),'email uses the same editorial text and permalink');
define('RANK_MATH_VERSION','1.0.280');unset($GLOBALS['provider']);check(wp_seed_events_social_metadata_provider()==='rank_math','loaded Rank Math detected without configuration writes');
echo json_encode(array('checks'=>$checks,'share_html'=>wp_seed_events_render_event_share_menu($event),'no_description_html'=>$withoutHtml,'no_image_html'=>$noImageShare),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
