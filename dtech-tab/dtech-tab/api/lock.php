<?php require '../config.php';$u=need('judge');check_csrf();
$d=json_decode(file_get_contents('php://input'),true)?:[];$eid=(int)$d['event_id'];
$need=(int)q('SELECT COUNT(*) FROM contestants WHERE event_id=?',[$eid])->fetchColumn()*(int)q('SELECT COUNT(*) FROM event_criteria WHERE event_id=?',[$eid])->fetchColumn();
$done=(int)q('SELECT COUNT(*) FROM judge_scores WHERE event_id=? AND judge_id=?',[$eid,$u['id']])->fetchColumn();
if($done<$need)out(['ok'=>false,'error'=>'Complete every score first ('.$done.' of '.$need.' filled).'],422);
$invalid=q('SELECT COUNT(*) FROM judge_scores s JOIN event_criteria k ON k.criteria_id=s.criteria_id WHERE s.event_id=? AND s.judge_id=? AND (s.raw_score<0 OR s.raw_score>k.max_score)',[$eid,$u['id']])->fetchColumn();
if((int)$invalid>0)out(['ok'=>false,'error'=>'A score exceeds its configured maximum.'],422);
$n=q("UPDATE event_judges ej JOIN events e ON e.event_id=ej.event_id SET ej.is_locked=1,ej.locked_at=NOW() WHERE ej.event_id=? AND ej.judge_id=? AND e.status='Active'",[$eid,$u['id']])->rowCount();
out(['ok'=>$n>0]);
