<?php
// Produce the real clauses with minimal WordPress stubs; SQL is executed by the fixture test.
define('ABSPATH',__DIR__);
$admin=true;$hooks=array();
function is_admin(){return $GLOBALS['admin'];}
function current_time($format){return '2026-10-17 12:00';}
function add_filter($hook,$callback,$priority=10,$args=1){$GLOBALS['hooks'][$hook]=$callback;}
function wp_seed_events_event_type_options(){return array('z'=>'Zulu','a'=>'Alpha','q'=>"Quote's type");}
function wp_seed_events_occurrence_projection_table_name(){return 'wp_occurrences';}
class SortWpdb {
 public $posts='wp_posts';public $postmeta='wp_postmeta';
 function prepare($sql,...$values){foreach($values as $v){$sql=preg_replace('/%s/',"'".str_replace("'","''",$v)."'",$sql,1);}return $sql;}
}
class SortQuery {
 public $main=true;public $values=array();
 function get($key){return $this->values[$key]??'';}
 function is_main_query(){return $this->main;}
}
$wpdb=new SortWpdb();
require __DIR__.'/../includes/admin/event-list-sorting.php';
$plugin=file_get_contents(__DIR__.'/../wp-seed-events.php');
preg_match('/function wp_seed_events_event_admin_sortable_columns\( \$columns \) \{.*?\n\}/s',$plugin,$match);eval($match[0]);
$columns=wp_seed_events_event_admin_sortable_columns(array('title'=>'title','date'=>'date'));
if(count($columns)!==5||$columns['title']!=='title'||$columns['date']!=='date')throw new Exception('Other sortable columns changed');
if(($hooks['manage_edit-wp_seed_event_sortable_columns']??'')!=='wp_seed_events_event_admin_sortable_columns')throw new Exception('Missing native hook');
$base=array('fields'=>'wp_posts.*','join'=>'','where'=>" AND wp_posts.post_status='publish'",'groupby'=>'','orderby'=>'wp_posts.post_date DESC','distinct'=>'','limits'=>'LIMIT 2 OFFSET 0');
$sql=array();
foreach(array('wp_seed_event_types','wp_seed_event_next_date','wp_seed_event_place') as $key){
 if(($columns[$key]??'')!==$key)throw new Exception('Missing sortable column');
 foreach(array('ASC','DESC') as $order){
  $query=new SortQuery();$query->values=array('post_type'=>'wp_seed_event','orderby'=>$key,'order'=>$order,'s'=>'needle');
  $clauses=wp_seed_events_sort_event_admin_columns($base,$query);
  foreach(array('where','groupby','distinct','limits','fields') as $part)if($clauses[$part]!==$base[$part])throw new Exception('Filter, count or pagination changed');
  $sql[$key][$order]=$clauses;
 }
}
foreach(array('frontend','secondary','post','title','injection') as $scope){
 $query=new SortQuery();$query->values=array('post_type'=>'wp_seed_event','orderby'=>'wp_seed_event_types','order'=>'DESC; DROP TABLE wp_posts');
 if($scope==='frontend')$admin=false;
 if($scope==='secondary')$query->main=false;
 if($scope==='post')$query->values['post_type']='post';
 if($scope==='title')$query->values['orderby']='title';
 if($scope==='injection')$query->values['orderby']='wp_seed_event_types; DROP';
 if(wp_seed_events_sort_event_admin_columns($base,$query)!==$base)throw new Exception('Scope leak');
 $admin=true;
}
echo json_encode(array('sql'=>$sql,'scope_checks'=>'PASS','native_sortable_columns'=>'PASS','filter_clauses_preserved'=>'PASS'));
