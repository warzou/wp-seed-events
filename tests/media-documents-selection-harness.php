<?php
/** Simulated WP primitives: collection persistence, missing files and canonical occurrence selection. */
define('ABSPATH',__DIR__.'/');define('WP_SEED_EVENTS_VERSION','test');
$posts=[];$meta=[];$paths=[];$events=[];$current=7;$assertions=0;
function absint($v){return abs((int)$v);} function sanitize_text_field($v){return trim(strip_tags((string)$v));}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$v));}
function sanitize_file_name($v){return basename($v);} function wp_basename($v){return basename($v);}
function wp_strip_all_tags($v,$unused=false){return strip_tags($v);} function wp_parse_url($v,$c=-1){return parse_url($v,$c);}
function wp_parse_args($a,$b=[]){return array_merge($b,$a);} function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);} function esc_url($v){return esc_html($v);} function esc_url_raw($v,$p=null){return preg_match('~^https?://~',$v)?$v:'';}
function get_post($id){return $GLOBALS['posts'][$id]??null;} function get_option($key,$default=0){return $default;}
function get_post_type($id){return get_post($id)->post_type??'';}
function get_post_mime_type($id){return get_post($id)->post_mime_type??'';}
function wp_get_attachment_url($id){return get_post($id)->url??false;}
function wp_get_attachment_caption($id){return '';} function wp_get_attachment_metadata($id){return [];}
function get_post_meta($id,$key,$single=false){return $GLOBALS['meta'][$id][$key]??'';}
function metadata_exists($type,$id,$key){return array_key_exists($key,$GLOBALS['meta'][$id]??[]);}
function wp_slash($value){return $value;} // Fixture preserves the unserialized value.
function add_post_meta($id,$key,$value,$unique=false){
  if (($unique && metadata_exists('post',$id,$key)) || !update_post_meta($id,$key,$value)) return false;
  return 1;
}
function update_post_meta($id,$key,$value){
  if (($GLOBALS['fail_write_key']??null)===$key) return false;
  $GLOBALS['meta'][$id][$key]=$value;return true;
}
function delete_post_meta($id,$key){unset($GLOBALS['meta'][$id][$key]);return true;}
function get_attached_file($id){return $GLOBALS['paths'][$id]??'';}
function wp_get_upload_dir(){return ['baseurl'=>'https://test.invalid/uploads'];}
function get_post_thumbnail_id($id){return $GLOBALS['meta'][$id]['_thumbnail_id']??0;}
function get_allowed_mime_types(){return ['pdf'=>'application/pdf','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','jpg'=>'image/jpeg'];}
function wp_verify_nonce($n,$a){return $n==='valid';}function wp_unslash($v){return $v;}
function wp_is_post_revision($id){return false;}function current_user_can(...$args){return $GLOBALS['can']??true;}
function add_action(...$args){}function add_filter(...$args){}function get_the_ID(){return $GLOBALS['current'];}
function wp_seed_events_get_event_data($id){return $GLOBALS['events'][$id]??[];}
function wp_seed_events_divi_flatten_term_values($v){return (array)$v;}
function wp_seed_events_divi_resolve_event_id($ctx=[]){$id=$ctx['post_id']??$GLOBALS['current'];return get_post_type($id)==='wp_seed_event'?$id:0;}
function wp_seed_events_public_event_status_label($s){return $s;}
require dirname(__DIR__).'/includes/public/media.php';
require dirname(__DIR__).'/includes/public/rendering.php';
require dirname(__DIR__).'/includes/integrations/divi/event-results-condition.php';
function check($test,$name){$GLOBALS['assertions']++;if(!$test)throw new RuntimeException($name);}
function document($id,$mime='application/pdf'){$GLOBALS['posts'][$id]=(object)['post_type'=>'attachment','post_title'=>'Document '.$id,'post_mime_type'=>$mime,'url'=>'https://test.invalid/uploads/doc-'.$id.'.'.($mime==='application/pdf'?'pdf':'docx')];$GLOBALS['paths'][$id]=__FILE__;}
function save_documents($rows){$_POST=['wp_seed_events_media_nonce'=>'valid','wp_seed_event_documents_changed'=>'1','wp_seed_event_documents'=>$rows];wp_seed_events_save_document_collection(7);$_POST=[];}
$posts[7]=(object)['post_type'=>'wp_seed_event'];document(1);document(2);document(3,'application/vnd.openxmlformats-officedocument.wordprocessingml.document');document(4,'application/x-executable');
check(wp_seed_events_get_event_documents(7)===[],'Empty');
$meta[7]['_wp_seed_event_flyer_pdf_id']=1;$meta[7]['_wp_seed_event_document_display_name']='Programme';
check(wp_seed_events_get_event_documents(7)[0]['display_name']==='Programme','Legacy editorial name');
$before=$meta[7];
$GLOBALS['fail_write_key']=WP_SEED_EVENTS_DOCUMENTS_META_KEY;
check(!wp_seed_events_migrate_event_documents(7) && $meta[7]===$before,'Failed migration leaves old metadata intact');
$GLOBALS['fail_write_key']=null;
check(wp_seed_events_migrate_event_documents(7),'Migration success');check(!wp_seed_events_migrate_event_documents(7),'Idempotent');check($meta[7]['_wp_seed_event_flyer_pdf_id']===1,'Legacy retained');
save_documents([['id'=>2,'display_name'=>'Inscription'],['id'=>1,'display_name'=>''],['id'=>2],['id'=>3,'display_name'=>'Programme Word']]);
$d=wp_seed_events_get_event_documents(7);check(array_column($d,'id')===[2,1,3],'Ordered/dedup');check($d[2]['format']==='DOCX','Format');check((int)$meta[7]['_wp_seed_event_flyer_pdf_id']===2,'Legacy first PDF');
$html=wp_seed_events_render_public_event_document_section(['event_documents'=>$d],['show_format'=>true]);check(substr_count($html,'class="wp-seed-event-document__link"')===3,'All docs');check(strpos($html,'DOCX')!==false,'Format visible');
$documents=['event_documents'=>$d];
$without_format=wp_seed_events_render_public_event_document_section($documents);
check($without_format===wp_seed_events_render_public_event_document_section($documents,['show_format'=>'off']),'Omitted format matches explicit off');
check(substr_count($html,'wp-seed-event-document__format')===3,'Enabled format appends exactly one badge per document');
check(preg_replace('~<span class="wp-seed-event-document__format">[^<]*</span>~','',$html)===$without_format,'Format toggle preserves names, destinations and order');
$legacy_document=['event_document'=>$d[0]];
$legacy_output=wp_seed_events_render_public_event_document_section($legacy_document,['link_text'=>'Télécharger le PDF']);
check(substr_count($legacy_output,'class="wp-seed-event-document__link"')===1 && strpos($legacy_output,'Télécharger le PDF')!==false && strpos($legacy_output,'wp-seed-event-document__format')===false,'Legacy singleton keeps its saved label without a format badge');
check(strpos(wp_seed_events_render_public_event_document_section($legacy_document,['show_format'=>'on']),'wp-seed-event-document__format')!==false,'Legacy singleton supports explicit format display');
$before=$meta[7];
$GLOBALS['fail_write_key']=WP_SEED_EVENTS_DOCUMENTS_META_KEY;
save_documents([['id'=>1]]);
check($meta[7]===$before,'Failed collection write leaves projection and collection intact');
$GLOBALS['fail_write_key']=WP_SEED_EVENTS_DOCUMENT_DISPLAY_NAME_META_KEY;
save_documents([['id'=>1,'display_name'=>'New legacy name']]);
check($meta[7]===$before,'Failed projection restores prior collection and PDF ID');
$GLOBALS['fail_write_key']=null;
$legacy=$meta[7]['_wp_seed_event_flyer_pdf_id'];
check((int)$legacy===2,'Old runtime sees the projected first PDF only');
$meta[7]['_wp_seed_event_flyer_pdf_id']=1;
check(array_column(wp_seed_events_get_event_documents(7),'id')===[2,1,3],'Return from old runtime leaves canonical collection authoritative');
$meta[7]=$before;
check($meta[7]['_wp_seed_event_flyer_pdf_id']===$legacy,'Targeted metadatum rollback restores projection');
save_documents([['id'=>4]]);check($meta[7]===$before,'Disallowed format refused atomically');
$GLOBALS['can']=false;save_documents([]);check($meta[7]===$before,'Capability');$GLOBALS['can']=true;
$paths[2]=__DIR__.'/nonexistent-document.pdf';$d=wp_seed_events_get_event_documents(7);check($d[0]['availability']==='missing','Physical missing');
$html=wp_seed_events_render_public_event_document_section(['event_documents'=>$d]);check(strpos($html,'Document temporairement indisponible')!==false,'Placeholder');check(strpos($html,'href="https://test.invalid/uploads/doc-2.pdf"')===false,'No broken download');check(count($meta[7]['_wp_seed_event_documents'])===3,'Retain association');
save_documents([['id'=>2],['id'=>3]]);check(array_column(wp_seed_events_get_event_documents(7),'id')===[2,3],'Individual removal');
save_documents([]);check(wp_seed_events_get_event_documents(7)===[],'Intentional empty authoritative');check(!isset($meta[7]['_wp_seed_event_flyer_pdf_id']),'Legacy cleared on deliberate empty');
$posts[1]->url='https://cdn.test.invalid/document.pdf';$paths[1]=__DIR__.'/absent.pdf';check(wp_seed_events_get_media_object(1)['availability']==='remote','Offload not probed');
$paths[1]='s3://bucket/document.pdf';check(wp_seed_events_get_media_object(1)['availability']==='unknown','No stream stat');
$occ=[['start_date'=>'2025-01-01','is_date_past'=>true,'is_active'=>true],['start_date'=>'2027-01-01','is_date_future'=>true,'is_active'=>true],['start_date'=>'2027-02-01','is_date_future'=>true,'is_cancelled'=>true],['start_date'=>'2027-02-31','is_date_future'=>true]];
$event=['occurrences'=>$occ,'lifecycle'=>'upcoming'];$events[7]=$event;
foreach(['all'=>3,'all_past'=>1,'all_upcoming'=>2,'next'=>1,'first'=>1,'last'=>1]as$key=>$count)check(count(wp_seed_events_public_event_select_occurrences($event,['date_selection'=>$key]))===$count,'Selection '.$key);
check(count(wp_seed_events_public_event_select_occurrences($event,['date_selection'=>'all_upcoming','show_cancelled'=>false]))===1,'Cancelled filter');
check(wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'all_upcoming']),'Dates condition true');
$events[7]=['occurrences'=>[$occ[0]],'lifecycle'=>'past'];check(!wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'all_upcoming']),'Past excludes future');check(wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'all_upcoming','displayRule'=>'not']),'Inverse');
check(wp_seed_events_divi_current_event_status_condition_matches(['eventStatuses'=>['past']]),'V2 retained');
$events[7]=['occurrences'=>[$occ[2]],'lifecycle'=>'cancelled_only'];check(!wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'all_upcoming']),'Cancelled excluded');check(wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'all_upcoming','includeCancelled'=>'on']),'Cancelled selected');
$events[7]=['occurrences'=>[],'lifecycle'=>'undated'];check(!wp_seed_events_divi_current_event_dates_condition_matches([]),'Undated');
$current=99;$posts[99]=(object)['post_type'=>'page'];check(!wp_seed_events_divi_current_event_dates_condition_matches(['displayRule'=>'not']),'No unrelated context even inverse');$current=7;
check(!wp_seed_events_divi_current_event_dates_condition_matches(['dateSelection'=>'garbage']),'Invalid selection');check(!wp_seed_events_divi_current_event_dates_condition_matches(['displayRule'=>'bad']),'Invalid inverse');
echo json_encode(['ok'=>true,'assertions'=>$assertions,'kind'=>'simulated primitives; no browser']).PHP_EOL;
