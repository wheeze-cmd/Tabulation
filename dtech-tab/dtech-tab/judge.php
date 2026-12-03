<?php require 'config.php';$u=need('judge');$jid=$u['id'];$eid=(int)($_GET['event_id']??0);
if(!$eid){$ev=q("SELECT e.*,ej.is_locked FROM events e JOIN event_judges ej ON ej.event_id=e.event_id WHERE ej.judge_id=? AND e.status='Active' ORDER BY e.event_id DESC",[$jid])->fetchAll();
 page_head('My events',true,'judge-page');?>
 <section class="judge-event-list">
   <div class="judge-section-kicker">JUDGE WORKSPACE</div>
   <div class="judge-list-heading"><div><h1>My events</h1><p>Choose an assigned event to continue scoring.</p></div><span class="judge-event-count"><?=count($ev)?> assigned</span></div>
   <div class="judge-event-grid">
   <?php foreach($ev as $e):?><a class="judge-event-card" href="judge.php?event_id=<?=$e['event_id']?>">
     <span class="judge-event-icon" aria-hidden="true">&#9733;</span>
     <span class="judge-event-copy"><strong><?=h($e['event_title'])?></strong><small><?=h($e['department']?:'Department not set')?></small></span>
     <span class="judge-event-status <?=$e['is_locked']?'locked':'open'?>"><i></i><?=$e['is_locked']?'Ballot locked':'Open for scoring'?></span>
     <span class="judge-event-arrow" aria-hidden="true">&rarr;</span>
   </a><?php endforeach;?>
   <?php if(!$ev):?><div class="judge-empty-state"><strong>No active events assigned</strong><p>When the Tabulation Chair assigns you to an active event, it will appear here.</p></div><?php endif;?>
   </div>
 </section>
 <?php page_foot();exit;}
$a=q("SELECT e.*,ej.is_locked FROM events e JOIN event_judges ej ON ej.event_id=e.event_id WHERE e.event_id=? AND ej.judge_id=? AND e.status='Active'",[$eid,$jid])->fetch();
if(!$a){header('Location: judge.php');exit;}
$crit=q('SELECT * FROM event_criteria WHERE event_id=? ORDER BY criteria_id',[$eid])->fetchAll();
$con=q('SELECT * FROM contestants WHERE event_id=? ORDER BY entry_number',[$eid])->fetchAll();
$sc=[];$scoreDone=0;foreach(q('SELECT contestant_id,criteria_id,raw_score FROM judge_scores WHERE judge_id=? AND event_id=?',[$jid,$eid]) as $r){$sc[$r['contestant_id']][$r['criteria_id']]=$r['raw_score'];$scoreDone++;}
$groups=[];foreach($crit as $c)$groups[$c['portion_name']][]=$c;$locked=(int)$a['is_locked'];
page_head($a['event_title'],true,'judge-page');
$scoreNeeded=count($con)*count($crit);$scorePercent=$scoreNeeded?(int)round(100*$scoreDone/$scoreNeeded):0;?>
<div class="judge-workspace">
  <div class="judge-breadcrumb"><a href="judge.php">&larr; My events</a><span>/</span><span><?=h($a['event_title'])?></span></div>
  <header class="judge-workspace-heading">
    <div><span class="judge-section-kicker">SCORING SESSION</span><h1><?=h($a['event_title'])?></h1><p>Enter a score for every contestant and criterion. Changes save automatically.</p></div>
    <div class="judge-finalize-area"><span id="savestate" class="saved" aria-live="polite">Checking scores...</span>
      <button class="btn judge-finalize" id="finalize" <?=$locked?'disabled':''?>><?=$locked?'Ballot locked':'Finalize &amp; Lock Scores'?></button>
    </div>
  </header>
  <?php if($locked):?><p class="notice judge-locked-notice">Your ballot is sealed. Ask the Tabulation Chair to unlock it if a correction is needed.</p><?php endif;?>
  <section class="judge-progress-card" aria-label="Score completion">
    <div class="judge-progress-copy"><span>Score progress</span><strong id="score-progress-count"><?=$scoreDone?> / <?=$scoreNeeded?> scores entered</strong></div>
    <div class="judge-progress-track" role="progressbar" aria-label="Scores entered" aria-valuemin="0" aria-valuemax="<?=$scoreNeeded?>" aria-valuenow="<?=$scoreDone?>"><i id="score-progress-bar" style="width:<?=$scorePercent?>%"></i></div>
    <p>Score range for each criterion is shown in its column heading. Use decimals when needed.</p>
  </section>
  <section class="judge-scorecard">
    <div class="judge-scorecard-heading"><div><h2>Scorecard</h2><p><?=count($con)?> contestants <span>&middot;</span> <?=count($crit)?> criteria</p></div><span class="autosave-note">Auto-save enabled</span></div>
    <div class="scroll score-scroll"><table class="score" id="card" data-event="<?=$eid?>" data-token="<?=csrf()?>" data-locked="<?=$locked?>" data-score-total="<?=$scoreNeeded?>">
<thead><tr><th rowspan="2">No.</th><th rowspan="2">Contestant</th>
<?php foreach($groups as $p=>$cs)echo '<th colspan="'.count($cs).'">'.h($p?:'Criteria').'</th>';?><th rowspan="2">Total</th></tr>
<tr><?php foreach($crit as $c)echo '<th class="sub">'.h($c['criteria_name']).'<br><small>'.rtrim(rtrim($c['weight_percent'],'0'),'.').'% &middot; max '.rtrim(rtrim($c['max_score'],'0'),'.').'</small></th>';?></tr></thead><tbody>
<?php foreach($con as $c):?><tr data-c="<?=$c['contestant_id']?>"><td><?=$c['entry_number']?></td><td class="name"><?=h($c['contestant_name'])?><br><small><?=h($c['grade_section'])?></small></td>
<?php foreach($crit as $k):?><td><input type="number" inputmode="decimal" step="0.01" min="0" max="<?=$k['max_score']?>" data-k="<?=$k['criteria_id']?>" data-max="<?=$k['max_score']?>" data-w="<?=$k['weight_percent']?>"
 value="<?=isset($sc[$c['contestant_id']][$k['criteria_id']])?h($sc[$c['contestant_id']][$k['criteria_id']]+0):''?>" aria-label="<?=h($c['contestant_name'].' - '.$k['criteria_name'])?>" <?=$locked?'disabled':''?>></td><?php endforeach;?>
<td class="tot">0.00</td></tr><?php endforeach;?></tbody></table></div>
  </section>
</div>
<?php page_foot('<script src="'.BASE.'assets/judge.js"></script>');
