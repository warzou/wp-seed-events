<?php
define('ABSPATH', __DIR__);
function absint($v){return abs((int)$v);}
function wp_strip_all_tags($v){return strip_tags($v);}
function esc_url_raw($v){return $v;}
function esc_url($v){return htmlspecialchars($v,ENT_QUOTES);}
function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES);}
function esc_html($v){return esc_attr($v);}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower((string)$v));}
function wp_parse_args($v,$defaults){return array_merge($defaults,$v);}
function esc_html__($v,$domain){return htmlspecialchars($v,ENT_QUOTES);}
function shortcode_atts($defaults,$atts,$name){return array_merge($defaults,$atts);}
function wp_seed_events_get_event_data($id){return array('id'=>(int)$id,'title'=>'Titre','url'=>'https://example.org/event/'.$id,'event_documents'=>$GLOBALS['document_fixture']??array());}
function get_option($key,$default){return 9;}
function get_the_ID(){return $GLOBALS['current_post_id']??9;}
function get_post_type($id){return $id===42?'wp_seed_event':($id===30?'et_body_layout':'page');}
function add_filter(...$args){}
function add_action(...$args){}
function get_queried_object_id(){return $GLOBALS['queried_post_id']??0;}
function get_post_status($id){return $id===42?'publish':false;}
function get_post($id){return (object)array('ID'=>$id,'post_type'=>get_post_type($id),'post_status'=>'publish','post_password'=>'','post_title'=>'Titre','post_content'=>$id===9?($GLOBALS['model_body']??'CONTENT'):'CONTENT','post_excerpt'=>'');}
function get_the_title($id){return 'Titre';}
function get_permalink($id){return 'https://example.org/event/'.$id;}
function get_post_meta($id,$key,$single=true){return '';}
function wp_seed_events_get_event_media($id){return array('communication_visual'=>null,'featured_image'=>null);}
function apply_filters($name,$value){
 if(!empty($GLOBALS['fail']))throw new RuntimeException('render failed');
  $inline = !empty($GLOBALS['inline']) ? wp_seed_events_event_share_shortcode(array()) : '';
 if (!empty($GLOBALS['duplicate'])) {
  $inline .= wp_seed_events_event_share_shortcode(array('id'=>42));
 }
 return str_replace('[wp_seed_event_document]', wp_seed_events_event_document_shortcode(array()), $value).$inline;
}
require __DIR__.'/../includes/public/rendering.php';
require __DIR__.'/../includes/public/sharing.php';
require __DIR__.'/../includes/integrations/divi/context.php';
function check($condition,$label){if(!$condition)throw new RuntimeException($label);echo "PASS $label\n";}
$GLOBALS['inline']=true;
$html=wp_seed_events_render_public_event_single(42,true);
check(substr_count($html,'data-wp-seed-event-share>')===1 && !str_contains($html,'<details'),'template inline share rendered exactly once');
check(!isset($GLOBALS['wp_seed_events_template_share_context']),'temporary share context cleaned');
$GLOBALS['inline']=false;
$html=wp_seed_events_render_public_event_single(42,true);
check(!str_contains($html,'<details') && str_contains($html,'data-wp-seed-event-share-native'),'unconfigured templates use the same primary share default');
$GLOBALS['inline']=true;
$html=wp_seed_events_render_public_event_single(42,true);
check(substr_count($html,'data-wp-seed-event-share>')===1,'repeated render does not suppress explicit share');
$previous=array('event_id'=>7,'rendered'=>false);
$GLOBALS['wp_seed_events_template_share_context']=$previous;
$GLOBALS['fail']=true;
try{wp_seed_events_render_public_event_single(42,true);}catch(RuntimeException $e){}
check($GLOBALS['wp_seed_events_template_share_context']===$previous,'outer share context restored on exception');

unset($GLOBALS['fail'],$GLOBALS['wp_seed_events_template_share_context']);
check((int)($GLOBALS['wp_seed_events_public_event_id']??0)===0,'error did not leave the event context active');
check(wp_seed_events_event_share_shortcode(array('id'=>'bad'))==='','malformed explicit ID cannot fall back');
$GLOBALS['queried_post_id']=42;
check(wp_seed_events_event_share_shortcode(array())==='','ordinary page cannot borrow the queried event');
$GLOBALS['current_post_id']=30;
check(str_contains(wp_seed_events_event_share_shortcode(array()),'data-wp-seed-event-share-native'),'Theme Builder holder shares the queried event');
$GLOBALS['current_post_id']=9;
$GLOBALS['queried_post_id']=0;
$explicit=wp_seed_events_event_share_shortcode(array('id'=>42,'layout'=>'dropdown','secondary_actions'=>'both'));
check(str_contains($explicit,'data-wp-seed-event-share-native')&&str_contains($explicit,'data-wp-seed-event-share-copy'),'explicit ID and historical options use the canonical renderer');
$GLOBALS['duplicate']=true;
$html=wp_seed_events_render_public_event_single(42,true);
check(substr_count($html,'data-wp-seed-event-share>')===1,'two placements inside the same full model produce one menu');

// Composition-only fixture: this does not invoke Divi's native style/asset pipeline.
$GLOBALS['document_fixture'] = array(
 array('id'=>501,'url'=>'https://example.org/manual.pdf','mime_type'=>'application/pdf','display_name'=>'Manual'),
 array('id'=>502,'url'=>'https://example.org/program.pdf','mime_type'=>'application/pdf','display_name'=>'Programme'),
 array('id'=>503,'url'=>'https://example.org/info.pdf','mime_type'=>'application/pdf','display_name'=>'Information'),
);
$GLOBALS['model_body']='LEGACY COMPOSITION';
$html=wp_seed_events_render_public_event_single(42,true);
check(str_contains($html,'LEGACY COMPOSITION')&&!str_contains($html,'wp-seed-event-document__link'),'historical full model does not implicitly insert Documents');
$GLOBALS['model_body']='LEGACY [wp_seed_event_document]';
$html=wp_seed_events_render_public_event_single(42,true);
check(substr_count($html,'class="wp-seed-event-document__link"')===3,'full model with explicit shortcode renders all three documents');
