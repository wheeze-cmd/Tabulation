<?php require_once __DIR__.'/config.php';need('admin');
$embedded=defined('DASHBOARD_EVENT_EMBEDDED')&&DASHBOARD_EVENT_EMBEDDED;
$id=(int)($embedded?($_GET['event_id']??0):($_GET['id']??0));$e=get_event($id);if(!$e){if($embedded){http_response_code(404);exit('Event not found.');}header('Location: index.php?view=events');exit;}
$sports=$e['event_type']==='Sports_Tournament';$draft=$e['status']==='Draft';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$a=$_POST['a']??'';$me=$embedded?'Location: index.php?view=events&event_id='.$id:'Location: event.php?id='.$id;
 if($a==='criteria'&&$draft){$rows=[];$sum=0;
  foreach($_POST['portion']??[] as $i=>$p){$n=trim($_POST['cname'][$i]??'');if($n==='')continue;
   $weight=(string)($_POST['weight'][$i]??'');$maximum=(string)($_POST['max'][$i]??'');
   if(!preg_match('/^-?(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/',$weight)||!preg_match('/^-?(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/',$maximum)){flash('Weights and maximum scores must be valid numbers with at most two decimal places.');header($me);exit;}
   $w=(float)$weight;$m=(float)$maximum;
   if($w<1||$w>100||$m<1||$m>100){flash('Weight and maximum score must each be between 1 and 100.');header($me);exit;}$rows[]=[trim($p),$n,$w,$m];$sum+=$w;}
  if($sum>100.00001){flash('Rubric weight cannot exceed 100%. Reduce the weights before saving.');header($me);exit;}
  if(abs($sum-100)>0.001){flash('Weights add up to '.number_format($sum,2).'%. They must total exactly 100.00%. Nothing was saved.');header($me);exit;}
  db()->beginTransaction();q('DELETE FROM event_criteria WHERE event_id=?',[$id]);
  foreach($rows as $r)q('INSERT INTO event_criteria(event_id,portion_name,criteria_name,weight_percent,max_score) VALUES(?,?,?,?,?)',[$id,...$r]);
  db()->commit();flash('Rubric saved (100.00%).');header($me);exit;}
 if($a==='contestant'&&$draft){
  $name=trim($_POST['name']??'');$lrn=(string)($_POST['lrn']??'');$section=trim($_POST['section']??'');
  if($name===''||!preg_match('/[A-Za-z]/',$name)||($lrn!==''&&(!preg_match('/^[0-9]+$/',$lrn)||strlen($lrn)>20))){flash('Enter a valid contestant or team name. LRN must contain 1-20 digits (0-9) only.');header($me);exit;}
  $duplicate=q('SELECT contestant_id FROM contestants WHERE event_id=? AND LOWER(contestant_name)=LOWER(?) AND COALESCE(lrn,\'\')=? AND COALESCE(grade_section,\'\')=?',[$id,$name,$lrn,$section])->fetch();
  if(!$duplicate&&$lrn!=='' )$duplicate=q('SELECT contestant_id FROM contestants WHERE event_id=? AND lrn=?',[$id,$lrn])->fetch();
  if($duplicate){flash('Duplicate contestant rejected: the name/LRN/section combination already exists in this event.');header($me);exit;}
  $next=(int)q('SELECT COALESCE(MAX(entry_number),0)+1 FROM contestants WHERE event_id=?',[$id])->fetchColumn();
  $picture=null;
  if(isset($_FILES['picture'])&&$_FILES['picture']['error']!==UPLOAD_ERR_NO_FILE){
    $f=$_FILES['picture'];
    if($f['error']!==UPLOAD_ERR_OK||$f['size']>5*1024*1024||!in_array(mime_content_type($f['tmp_name']),['image/jpeg','image/png','image/webp'],true)){flash('Contestant picture must be a JPG, PNG, or WebP image up to 5 MB.');header($me);exit;}
    $dir=__DIR__.'/assets/uploads';if(!is_dir($dir))mkdir($dir,0755,true);
    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$safe='contestant_'.$id.'_'.bin2hex(random_bytes(8)).'.'.$ext;
    if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$safe)){flash('The contestant picture could not be uploaded.');header($me);exit;} $picture='assets/uploads/'.$safe;
  }
  q('INSERT INTO contestants(event_id,entry_number,contestant_name,lrn,grade_section,picture_path) VALUES(?,?,?,?,?,?)',[$id,$next,$name,$lrn?:null,$section?:null,$picture]);flash('Contestant registered with entry number '.$next.'.');header($me);exit;}
 if($a==='picture'&&$draft&&isset($_FILES['picture'])){
  $cid=(int)$_POST['cid'];$f=$_FILES['picture'];
  if($f['error']===UPLOAD_ERR_OK&&$f['size']<=5*1024*1024&&in_array(mime_content_type($f['tmp_name']),['image/jpeg','image/png','image/webp'],true)){
    $dir=__DIR__.'/assets/uploads';if(!is_dir($dir))mkdir($dir,0755,true);$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$safe='contestant_'.$id.'_'.bin2hex(random_bytes(8)).'.'.$ext;
    if(move_uploaded_file($f['tmp_name'],$dir.'/'.$safe)){q('UPDATE contestants SET picture_path=? WHERE contestant_id=? AND event_id=?',['assets/uploads/'.$safe,$cid,$id]);flash('Contestant picture updated.');}
  }else{flash('Contestant picture must be a JPG, PNG, or WebP image up to 5 MB.');}header($me);exit;}
 if($a==='delc'&&$draft){q('DELETE FROM contestants WHERE contestant_id=? AND event_id=?',[(int)$_POST['cid'],$id]);header($me);exit;}
 if($a==='judges'&&$draft&&!$sports){$ids=[];$submitted=$_POST['judge']??[];
  if(!is_array($submitted)){flash('Select valid judge accounts only.');header($me);exit;}
  foreach($submitted as $raw){$judgeId=is_scalar($raw)?filter_var($raw,FILTER_VALIDATE_INT):false;
   if($judgeId===false||$judgeId<1||!q("SELECT 1 FROM users WHERE user_id=? AND role='judge'",[$judgeId])->fetchColumn()){flash('Select valid judge accounts only.');header($me);exit;}
   $ids[$judgeId]=$judgeId;}
  db()->beginTransaction();q('DELETE FROM event_judges WHERE event_id=?',[$id]);
  foreach($ids as $judgeId)q('INSERT INTO event_judges(event_id,judge_id) VALUES(?,?)',[$id,$judgeId]);
  db()->commit();flash('Board of judges saved.');header($me);exit;}
 if($a==='scorers'&&$sports){$ids=[];$submitted=$_POST['scorer']??[];
  if(!is_array($submitted)){flash('Select valid scorer accounts only.');header($me);exit;}
  foreach($submitted as $raw){$scorerId=is_scalar($raw)?filter_var($raw,FILTER_VALIDATE_INT):false;
   if($scorerId===false||$scorerId<1||!q("SELECT 1 FROM users WHERE user_id=? AND role='scorer'",[$scorerId])->fetchColumn()){flash('Select valid scorer accounts only.');header($me);exit;}
   $ids[$scorerId]=$scorerId;}
  db()->beginTransaction();q('DELETE FROM event_scorers WHERE event_id=?',[$id]);
  foreach($ids as $scorerId)q('INSERT INTO event_scorers(event_id,scorer_id) VALUES(?,?)',[$id,$scorerId]);
  db()->commit();flash('Sports scorers saved.');header($me);exit;}
 if($a==='unlock'){q('UPDATE event_judges SET is_locked=0,locked_at=NULL WHERE event_id=? AND judge_id=?',[$id,(int)$_POST['jid']]);flash('Ballot unlocked. The judge can edit again.');header($me);exit;}
 if($a==='activate'&&$draft){$err=[];
  if(!q('SELECT COUNT(*) FROM contestants WHERE event_id=?',[$id])->fetchColumn())$err[]='Register at least one contestant.';
  if(!$sports){$weightTotal=weight_sum($id);if($weightTotal>100.00001)$err[]='Criteria weights cannot exceed 100.00%.';
   elseif(abs($weightTotal-100)>0.001)$err[]='Criteria weights must total 100.00%.';
   if(!q('SELECT COUNT(*) FROM event_judges WHERE event_id=?',[$id])->fetchColumn())$err[]='Assign at least one judge.';}
  if($err){flash(implode(' ',$err));}else{q("UPDATE events SET status='Active' WHERE event_id=?",[$id]);flash('Event is active.');}header($me);exit;}
 if($a==='close'){q("UPDATE events SET status='Closed' WHERE event_id=?",[$id]);header($me);exit;}
 if($a==='reveal'){$on=(int)$_POST['on'];
  if($on&&!$sports&&q('SELECT COUNT(*) FROM event_judges WHERE event_id=? AND is_locked=0',[$id])->fetchColumn()){flash('Every judge must finalize their ballot before revealing winners.');header($me);exit;}
  q('UPDATE events SET reveal_winners=? WHERE event_id=?',[$on,$id]);header($me);exit;}
 if($embedded){header($me);exit;}
}
$e=get_event($id);$crit=q('SELECT * FROM event_criteria WHERE event_id=? ORDER BY criteria_id',[$id])->fetchAll();
$con=q('SELECT * FROM contestants WHERE event_id=? ORDER BY entry_number',[$id])->fetchAll();
$nextEntry=(int)q('SELECT COALESCE(MAX(entry_number),0)+1 FROM contestants WHERE event_id=?',[$id])->fetchColumn();
$judges=q("SELECT * FROM users WHERE role='judge' ORDER BY full_name")->fetchAll();
$assigned=array_column(q('SELECT judge_id FROM event_judges WHERE event_id=?',[$id])->fetchAll(),'judge_id');
$scorers=q("SELECT * FROM users WHERE role='scorer' ORDER BY full_name")->fetchAll();
$assignedScorers=array_column(q('SELECT scorer_id FROM event_scorers WHERE event_id=?',[$id])->fetchAll(),'scorer_id');
if(!$embedded)page_head($e['event_title']);?>
<?php if(!$embedded):?>
<p><a class="btn ghost" href="index.php">&larr; Return to dashboard</a></p>
<?php endif;?>
<div class="bar"><h1><?=h($e['event_title'])?> <span class="tag <?=strtolower($e['status'])?>"><?=$e['status']?></span></h1>
<div class="actions">
<?php if($draft):?><form method="post"><?=csrf_field()?><input type="hidden" name="a" value="activate"><button class="btn">Activate event</button></form>
<?php else:?><a class="btn ghost" href="report.php?event_id=<?=$id?>" target="_blank">Print tabulation sheet</a>
<a class="btn ghost" href="display.php?event_id=<?=$id?>" target="_blank">Stage display</a>
<form method="post"><?=csrf_field()?><input type="hidden" name="a" value="reveal"><input type="hidden" name="on" value="<?=$e['reveal_winners']?0:1?>"><button class="btn"><?=$e['reveal_winners']?'Hide winners':'Reveal Top 3'?></button></form>
<?php if($e['status']==='Active'):?><form method="post" onsubmit="return confirm('Close this event?')"><?=csrf_field()?><input type="hidden" name="a" value="close"><button class="btn danger">Close event</button></form><?php endif;endif;?></div></div>
<?php if(!$sports):?>
<section class="card" id="rubric"><h2>Judging rubric</h2>
<form method="post" id="rubric" data-locked="<?=$draft?0:1?>"><?=csrf_field()?><input type="hidden" name="a" value="criteria">
<table><thead><tr><th>Portion</th><th>Criterion</th><th>Weight %</th><th>Max score</th><th></th></tr></thead><tbody id="rows">
<?php foreach($crit?:[['portion_name'=>'','criteria_name'=>'','weight_percent'=>'','max_score'=>100]] as $c):?>
<tr><td><input name="portion[]" value="<?=h($c['portion_name'])?>" placeholder="e.g. Runway"></td><td><input name="cname[]" value="<?=h($c['criteria_name'])?>" required></td>
<td><input type="number" class="w" name="weight[]" step="0.01" min="1" max="100" value="<?=h($c['weight_percent'])?>" required></td>
<td><input type="number" name="max[]" step="0.01" min="1" max="100" value="<?=h($c['max_score'])?>" required></td><td><button type="button" class="link danger rm">Remove</button></td></tr>
<?php endforeach;?></tbody><tfoot><tr><td colspan="2"><button type="button" class="btn ghost" id="addrow">Add criterion</button></td><td colspan="3"><strong id="total">0.00%</strong> <span id="totalmsg" aria-live="polite"></span></td></tr></tfoot></table>
<?php if($draft):?><button class="btn" id="saverubric">Save rubric</button><?php else:?><p class="muted">The rubric is locked while the event is <?=strtolower($e['status'])?>.</p><?php endif;?></form></section>
<section class="card"><h2>Board of judges</h2>
<form method="post"><?=csrf_field()?><input type="hidden" name="a" value="judges"><div class="checks">
<?php foreach($judges as $j):?><label><input type="checkbox" name="judge[]" value="<?=$j['user_id']?>" <?=in_array($j['user_id'],$assigned)?'checked':''?> <?=$draft?'':'disabled'?>> <?=h($j['full_name'])?></label><?php endforeach;?></div>
<?php if($draft)echo '<button class="btn">Save judges</button>';?></form></section>
<?php else:?>
<section class="card"><h2>Sports scorers</h2><p class="muted">Selected scorer accounts appear on the sports tabulation sheet. Assignments can be updated by the Tabulation Chair.</p>
<form method="post"><?=csrf_field()?><input type="hidden" name="a" value="scorers"><div class="checks">
<?php foreach($scorers as $s):?><label><input type="checkbox" name="scorer[]" value="<?=$s['user_id']?>" <?=in_array($s['user_id'],$assignedScorers)?'checked':''?>> <?=h($s['full_name'])?></label><?php endforeach;?>
<?php if(!$scorers):?><p class="muted">No scorer accounts are available. Create an account with the Sports scorer role first.</p><?php endif;?></div>
<button class="btn">Save scorers</button></form></section>
<?php endif;?>
<section class="card" id="entries"><h2><?=$sports?'Participating teams / sections':'Contestants'?></h2>
<table><thead><tr><th>Photo</th><th>No.</th><th>Name</th><th>LRN</th><th>Grade &amp; section</th><th></th></tr></thead><tbody>
<?php foreach($con as $c):?><tr><td><img class="avatar" src="<?=h($c['picture_path']?$c['picture_path']:picture_placeholder())?>" alt=""></td><td><?=$c['entry_number']?></td><td><?=h($c['contestant_name'])?></td><td><?=h($c['lrn'])?></td><td><?=h($c['grade_section'])?></td>
<td class="r"><?php if($draft):?><details><summary>Photo</summary><form method="post" enctype="multipart/form-data" class="stack"><?=csrf_field()?><input type="hidden" name="a" value="picture"><input type="hidden" name="cid" value="<?=$c['contestant_id']?>"><input type="file" name="picture" accept="image/jpeg,image/png,image/webp" required><button class="btn ghost">Upload</button></form></details><form method="post" onsubmit="return confirm('Remove this participant?')"><?=csrf_field()?><input type="hidden" name="a" value="delc"><input type="hidden" name="cid" value="<?=$c['contestant_id']?>"><button class="link danger">Remove</button></form><?php endif;?></td></tr>
<?php endforeach;?></tbody></table>
<?php if($draft):?><form method="post" enctype="multipart/form-data" class="register-form" id="contestant-form"><?=csrf_field()?><input type="hidden" name="a" value="contestant">
<div class="register-fields">
<label>Entry number<input type="text" value="<?=$nextEntry?>" readonly aria-label="Automatically generated entry number"><small>Generated automatically when registered.</small></label>
<label>Contestant or team name<input name="name" pattern=".*[A-Za-z].*" placeholder="Individual, pair, or group name" required></label>
<label>LRN <span class="muted">(optional)</span><input id="lrn-input" name="lrn" inputmode="numeric" pattern="[0-9]*" maxlength="20" placeholder="Digits 0-9 only" aria-describedby="lrn-message"><small id="lrn-message" class="field-message" aria-live="polite">Keep leading zeros if present.</small></label>
<label>Grade and section<input name="section" placeholder="e.g. Grade 12 - DTech"></label>
<label class="photo-field">Contestant photo <span class="muted">(optional, JPG/PNG/WebP)</span><input type="file" name="picture" accept="image/jpeg,image/png,image/webp"></label>
</div><div class="register-actions"><button class="btn">Add contestant</button></div></form><?php endif;?></section>
<?php if($sports):?><p><a class="btn" href="index.php?view=sports&amp;event_id=<?=$id?>">View medal standings</a></p>
<?php elseif($e['status']!=='Draft'):?><section class="card"><h2>Judge progress</h2><div id="progress" data-event="<?=$id?>" data-token="<?=csrf()?>"<?=$embedded?' data-post-url="index.php?view=events&amp;event_id='.$id.'"':''?>></div></section><?php endif;?>
<?php if(!$embedded)page_foot();
