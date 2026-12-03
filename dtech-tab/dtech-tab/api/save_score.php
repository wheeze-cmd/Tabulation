<?php require '../config.php';$u=need('judge');check_csrf();
$d=json_decode(file_get_contents('php://input'),true)?:[];$eid=(int)$d['event_id'];$cid=(int)$d['contestant_id'];$kid=(int)$d['criteria_id'];
$a=q("SELECT ej.is_locked FROM event_judges ej JOIN events e ON e.event_id=ej.event_id WHERE ej.event_id=? AND ej.judge_id=? AND e.status='Active'",[$eid,$u['id']])->fetch();
if(!$a)out(['ok'=>false,'error'=>'Not assigned to this active event'],403);
if($a['is_locked'])out(['ok'=>false,'error'=>'Ballot is locked'],423);
$k=q('SELECT max_score FROM event_criteria WHERE criteria_id=? AND event_id=?',[$kid,$eid])->fetch();
if(!$k||!q('SELECT 1 FROM contestants WHERE contestant_id=? AND event_id=?',[$cid,$eid])->fetch())out(['ok'=>false,'error'=>'Invalid entry'],422);
if($d['raw_score']===''||$d['raw_score']===null){q('DELETE FROM judge_scores WHERE judge_id=? AND contestant_id=? AND criteria_id=?',[$u['id'],$cid,$kid]);out(['ok'=>true]);}
$rawText=(string)$d['raw_score'];
if(!preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)$/',$rawText)){out(['ok'=>false,'error'=>'Enter a valid numerical score'],422);}
$raw=(float)$rawText;if($raw<0||$raw>(float)$k['max_score'])out(['ok'=>false,'error'=>'Score must be 0 to '.$k['max_score']],422);
q('INSERT INTO judge_scores(event_id,judge_id,contestant_id,criteria_id,raw_score) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE raw_score=VALUES(raw_score)',[$eid,$u['id'],$cid,$kid,$raw]);
out(['ok'=>true]);
