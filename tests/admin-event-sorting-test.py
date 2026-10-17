"""Execute generated production SQL against adversarial fixtures; no WP/database writes."""
import json,sqlite3,subprocess,os
from pathlib import Path
root=Path(__file__).resolve().parent
php=os.environ.get('PHP_BINARY','php')
result=json.loads(subprocess.check_output([php,str(root/'admin-event-sorting-harness.php')]))
db=sqlite3.connect(':memory:')
db.create_function('LOCATE',2,lambda needle,value:0 if not value else value.find(needle)+1)
db.create_function('LEFT',2,lambda value,n:None if value is None else value[:n])
db.executescript('CREATE TABLE wp_posts(ID INTEGER PRIMARY KEY,post_type TEXT,post_title TEXT,post_status TEXT); CREATE TABLE wp_postmeta(meta_id INTEGER PRIMARY KEY,post_id INTEGER,meta_key TEXT,meta_value TEXT); CREATE TABLE wp_occurrences(event_id INTEGER,start_raw TEXT,start_sort TEXT,end_sort TEXT,is_cancelled INTEGER);')
db.executemany('INSERT INTO wp_posts VALUES (?,?,?,?)',[(i,'wp_seed_event','needle '+str(i),'publish') for i in range(1,7)]+[(101,'wp_seed_place','Zulu place','publish'),(102,'wp_seed_place','Alpha place','publish'),(103,'post','Wrong entity','publish')])
metadata=[(1,'_wp_seed_event_types','a:2:{i:0;s:1:"z";i:1;s:1:"a";}'),(2,'_wp_seed_event_types','a:1:{i:0;s:1:"a";}'),(3,'_wp_seed_event_types','a:0:{}'),(3,'_wp_seed_event_type','a'),(4,'_wp_seed_event_type','a'),(5,'_wp_seed_event_types','a:1:{i:0;s:1:"q";}'),(6,'_wp_seed_event_types','a:2:{i:0;s:3:"bad";i:1;s:1:"z";}'),(1,'_wp_seed_event_place_id','101'),(2,'_wp_seed_event_place_id','102'),(3,'_wp_seed_event_place_id','103'),(4,'_wp_seed_event_place_id','102'),(5,'_wp_seed_event_place_id','999'),(1,'_wp_seed_event_types','a:1:{i:0;s:1:"a";}')]
db.executemany('INSERT INTO wp_postmeta VALUES (?,?,?,?)',[(i+1,*row) for i,row in enumerate(metadata)])
db.executemany('INSERT INTO wp_occurrences VALUES (?,?,?,?,?)',[(i,date,date,date,0) for i,date in [(1,'2027-01-01 12:00'),(1,'2020-01-01 12:00'),(1,'2020-01-01 12:00'),(2,'2024-01-01 12:00'),(4,'2024-01-01 17:00'),(5,''),(6,'2030-01-01 12:00')]])
expected={'wp_seed_event_types':{'ASC':[2,4,5,1,6,3],'DESC':[1,6,5,2,4,3]},'wp_seed_event_next_date':{'ASC':[2,4,1,6,3,5],'DESC':[6,1,2,4,3,5]},'wp_seed_event_place':{'ASC':[2,4,1,3,5,6],'DESC':[1,2,4,3,5,6]}}
checks=0
for key,orders in result['sql'].items():
 for order,c in orders.items():
  base='SELECT wp_posts.ID FROM wp_posts '+c['join']+' WHERE wp_posts.post_type=\'wp_seed_event\''+c['where']
  ordered=base+' ORDER BY '+c['orderby']
  ids=[r[0] for r in db.execute(ordered)]
  assert ids==expected[key][order],(key,order,ids)
  assert len(ids)==len(set(ids))==6
  pages=[[r[0] for r in db.execute(ordered+f' LIMIT 2 OFFSET {offset}')] for offset in [0,2,4]]
  assert sum(pages,[])==ids
  filtered=ordered.replace(c['where'],c['where']+" AND wp_posts.post_title LIKE '%needle%' AND wp_posts.ID IN (1,2,6)")
  assert [r[0] for r in db.execute(filtered)]==[i for i in ids if i in [1,2,6]]
  assert db.execute('SELECT COUNT(*) FROM ('+base+')').fetchone()[0]==6
  checks+=5
# Actual HUMAN PASS regression: B has an older occurrence on 13/10 but displays
# its next occurrence, 03/11. Sorting by MIN(all) must fail these assertions.
db.executescript('DELETE FROM wp_posts; DELETE FROM wp_occurrences; DELETE FROM wp_postmeta;')
db.executemany('INSERT INTO wp_posts VALUES (?,?,?,?)',[(i,'wp_seed_event',name,'publish') for i,name in [(20,'A: 15/10/2026'),(21,'B: next 03/11/2026'),(22,'Historical across years'),(23,'In progress'),(24,'Cancelled-only'),(25,'No date'),(26,'End boundary inclusive'),(27,'Next across years')]])
occurrences=[(20,'2026-10-15 19:00','2026-10-15 21:00',0),(21,'2026-10-13 20:00','2026-10-13 21:00',0),(21,'2026-11-03 20:00','2026-11-03 21:00',0),(21,'2026-12-01 20:00','2026-12-01 21:00',0),(21,'2026-10-18 20:00','2026-10-18 21:00',1),(22,'2024-12-31 00:00','2024-12-31 23:59',0),(22,'2025-02-01 00:00','2025-02-01 23:59',0),(23,'2026-10-01 00:00','2026-10-20 23:59',0),(23,'2026-11-15 00:00','2026-11-15 23:59',0),(24,'2027-12-31 00:00','2027-12-31 23:59',1),(26,'2026-10-17 11:00','2026-10-17 12:00',0),(26,'2026-12-31 11:00','2026-12-31 12:00',0),(27,'2025-01-01 00:00','2025-01-01 23:59',0),(27,'2027-01-02 00:00','2027-01-02 23:59',0),(27,'2027-02-01 00:00','2027-02-01 23:59',0)]
db.executemany('INSERT INTO wp_occurrences VALUES (?,?,?,?,?)',[(i,start,start,end,cancelled) for i,start,end,cancelled in occurrences])
for order,wanted in [('ASC',[22,23,20,26,21,27,24,25]),('DESC',[27,21,26,20,23,22,24,25])]:
 c=result['sql']['wp_seed_event_next_date'][order]
 sql='SELECT wp_posts.ID FROM wp_posts '+c['join']+" WHERE wp_posts.post_type='wp_seed_event' ORDER BY "+c['orderby']
 ids=[r[0] for r in db.execute(sql)]
 assert ids==wanted,(order,ids)
 assert (ids.index(21)<ids.index(20))==(order=='DESC')
 checks+=2
print(f'Admin native sorting: {checks} SQL assertions PASS; HUMAN PASS October/November regression, historical multi-year, ongoing, cancellation and end-boundary cases PASS; hooks, scope, filters, pagination and Type/Place non-regression PASS.')
