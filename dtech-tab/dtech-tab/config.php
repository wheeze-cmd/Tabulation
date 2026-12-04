<?php
session_start();
const DB_HOST='localhost', DB_NAME='dtech_tabulation', DB_USER='root', DB_PASS='';
function db(){static $p;if(!$p)$p=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);return $p;}
function ensure_schema(){
  $db=db();
  $columns=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'")->fetchAll(PDO::FETCH_COLUMN);
  if(!in_array('is_active',$columns,true))$db->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role");
  $columns=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contestants'")->fetchAll(PDO::FETCH_COLUMN);
  if(!in_array('picture_path',$columns,true))$db->exec("ALTER TABLE contestants ADD COLUMN picture_path VARCHAR(255) DEFAULT NULL AFTER grade_section");
  $db->exec("CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NULL) ENGINE=InnoDB");
  $db->exec("CREATE TABLE IF NOT EXISTS event_scorers (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    scorer_id INT NOT NULL,
    UNIQUE KEY uq_event_scorer (event_id, scorer_id),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (scorer_id) REFERENCES users(user_id) ON DELETE CASCADE
  ) ENGINE=InnoDB");
  $db->exec("CREATE TABLE IF NOT EXISTS hidden_reports (
    event_id INT PRIMARY KEY,
    hidden_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
  ) ENGINE=InnoDB");
}
ensure_schema();
function q($sql,$a=[]){$s=db()->prepare($sql);$s->execute($a);return $s;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function user(){return $_SESSION['u']??null;}
function need($roles){$u=user();if(!$u||!in_array($u['role'],(array)$roles,true)){header('Location: '.BASE.'login.php');exit;}return $u;}
define('BASE',substr(dirname($_SERVER['SCRIPT_NAME']),-4)==='/api'?'../':'');
function csrf(){return $_SESSION['t']??($_SESSION['t']=bin2hex(random_bytes(16)));}
function csrf_field(){return '<input type="hidden" name="_t" value="'.csrf().'">';}
function check_csrf(){$t=$_POST['_t']??($_SERVER['HTTP_X_CSRF']??'');if(!hash_equals(csrf(),$t)){http_response_code(419);exit('Session expired. Reload the page.');}}
function out($d,$c=200){http_response_code($c);header('Content-Type: application/json');echo json_encode($d);exit;}
function flash($m=null){if($m!==null){$_SESSION['f']=$m;return;}$f=$_SESSION['f']??'';unset($_SESSION['f']);return $f;}
function get_event($id){return q('SELECT * FROM events WHERE event_id=?',[$id])->fetch();}
function setting($key,$default=''){return q('SELECT setting_value FROM app_settings WHERE setting_key=?',[$key])->fetchColumn()?:$default;}
function save_setting($key,$value){q('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]);}
function picture_placeholder(){return BASE.'assets/logo.png?v=3';}

/* Ranking: each judge's total = sum of weighted scores (max 100); final = average of judges; ties share a rank. */
function ranking($eid){
  $c=q('SELECT * FROM contestants WHERE event_id=? ORDER BY entry_number',[$eid])->fetchAll();
  $t=[];foreach(q('SELECT contestant_id,judge_id,SUM(weighted_score) t FROM judge_scores WHERE event_id=? GROUP BY contestant_id,judge_id',[$eid]) as $r)$t[$r['contestant_id']][$r['judge_id']]=(float)$r['t'];
  foreach($c as &$x){$j=$t[$x['contestant_id']]??[];$x['by_judge']=$j;$x['average']=$j?array_sum($j)/count($j):0;}unset($x);
  usort($c,fn($a,$b)=>$b['average']<=>$a['average']);
  $rank=0;$prev=null;foreach($c as $i=>&$x){if($prev===null||round($x['average'],4)!=round($prev,4))$rank=$i+1;$x['rank']=$rank;$prev=$x['average'];}unset($x);
  return $c;
}
function medals($eid){return q("SELECT c.contestant_id,c.contestant_name,c.grade_section,
  SUM(s.medal='Gold') g,SUM(s.medal='Silver') s,SUM(s.medal='Bronze') b,SUM(s.points_earned) pts
  FROM contestants c LEFT JOIN sports_standings s ON s.contestant_id=c.contestant_id
  WHERE c.event_id=? GROUP BY c.contestant_id ORDER BY g DESC,s DESC,b DESC,pts DESC",[$eid])->fetchAll();}
function judge_progress($eid){
  $need=(int)q('SELECT COUNT(*) FROM contestants WHERE event_id=?',[$eid])->fetchColumn()*(int)q('SELECT COUNT(*) FROM event_criteria WHERE event_id=?',[$eid])->fetchColumn();
  $rows=q('SELECT ej.judge_id,u.full_name,ej.is_locked,ej.locked_at,(SELECT COUNT(*) FROM judge_scores s WHERE s.event_id=ej.event_id AND s.judge_id=ej.judge_id) done
    FROM event_judges ej JOIN users u ON u.user_id=ej.judge_id WHERE ej.event_id=? ORDER BY u.full_name',[$eid])->fetchAll();
  foreach($rows as &$r){$r['needed']=$need;$r['is_locked']=(int)$r['is_locked'];}return $rows;
}
function weight_sum($eid){return (float)q('SELECT COALESCE(SUM(weight_percent),0) FROM event_criteria WHERE event_id=?',[$eid])->fetchColumn();}

function page_head($title,$nav=true,$bodyClass=''){$u=user();?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> | DTech Tabulation</title><link rel="stylesheet" href="<?=BASE?>assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>"></head><body class="<?=h($bodyClass)?>">
<?php if($nav):?><header class="top"><a class="brand" href="<?=BASE?>index.php"><img src="<?=BASE?>assets/logo.png?v=3" alt="DTech"><span>Event Tabulation</span></a>
<nav><?php if($u):?><span class="who"><?=h($u['full_name'])?> (<?=h($u['role'])?>)</span><a class="logout-link" href="<?=BASE?>logout.php" aria-label="Log out" title="Log out"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></a><?php endif;?></nav></header><?php endif;?><main><?php
$f=flash();if($f)echo '<p class="notice auto-dismiss">'.h($f).'</p>';}
function page_foot($js=''){echo '</main><script src="'.BASE.'assets/app.js?v='.filemtime(__DIR__.'/assets/app.js').'"></script>'.$js.'</body></html>';}
