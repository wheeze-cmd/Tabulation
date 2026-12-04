<?php
$isProvisional=false;
$schoolLogo=setting('school_logo','');
$hasSchoolLogo=$schoolLogo&&preg_match('#^assets/uploads/school_logo_[a-f0-9]{24}\.(?:jpg|png|webp)$#',$schoolLogo)&&is_file(__DIR__.'/'.$schoolLogo);
$schoolLogoPath=$hasSchoolLogo?BASE.$schoolLogo:BASE.'assets/logo.png?v=3';
$regulatingAgencies=['DepEd'=>'Department of Education','CHED'=>'Commission on Higher Education'];
$regulatingAgency=setting('regulating_agency','DepEd');
$regulatingAgencyName=$regulatingAgencies[$regulatingAgency]??$regulatingAgencies['DepEd'];
?>
<div class="sheet report-sheet"><div class="letter"><img src="<?=h($schoolLogoPath)?>" alt="<?=$hasSchoolLogo?'School logo':'DTech logo'?>"><div><p><?=h(setting('school_name','Republic of the Philippines'))?> &middot; <?=h($regulatingAgencyName)?></p><h1>Consolidated Tabulation Sheet</h1>
<h2><?=h($e['event_title'])?><?=$e['department']?' &mdash; '.h($e['department']):''?></h2></div></div>
<?php if($sports):$m=medals($eid);$scorers=q("SELECT u.full_name FROM event_scorers es JOIN users u ON u.user_id=es.scorer_id WHERE es.event_id=? AND u.role='scorer' ORDER BY u.full_name",[$eid])->fetchAll();?>
<div class="report-table-wrap"><table><thead><tr><th>Rank</th><th>Team / section</th><th>Gold</th><th>Silver</th><th>Bronze</th><th>Points</th></tr></thead><tbody>
<?php foreach($m as $i=>$r)echo '<tr><td>'.($i+1).'</td><td>'.h($r['contestant_name']).'</td><td>'.(int)$r['g'].'</td><td>'.(int)$r['s'].'</td><td>'.(int)$r['b'].'</td><td>'.(int)$r['pts'].'</td></tr>';?></tbody></table>
</div>
<div class="sign"><?php foreach($scorers as $s):?><div><strong class="sign-name"><?=h($s['full_name'])?></strong><span></span><small>Signature &middot; Scorer</small></div><?php endforeach;?><div><strong class="sign-name"><?=h(setting('principal_name','School Principal'))?></strong><span></span><small>Signature &middot; School Principal</small></div></div>
<?php else:$rk=ranking($eid);$js=q("SELECT u.user_id,u.full_name,ej.is_locked FROM event_judges ej JOIN users u ON u.user_id=ej.judge_id WHERE ej.event_id=? AND u.role='judge' ORDER BY u.full_name",[$eid])->fetchAll();
$crit=q('SELECT * FROM event_criteria WHERE event_id=? ORDER BY criteria_id',[$eid])->fetchAll();$pending=array_filter($js,fn($j)=>!$j['is_locked']);?>
<?php $isProvisional=(bool)$pending;?>
<p class="rubric"><strong>Rubric:</strong> <?php foreach($crit as $c)echo h(($c['portion_name']?$c['portion_name'].': ':'').$c['criteria_name']).' ('.(float)$c['weight_percent'].'%); ';?></p>
<?php if($pending)echo '<p class="notice noprint">Provisional: '.count($pending).' judge(s) have not finalized their ballot.</p>';?>
<div class="report-table-wrap"><table><thead><tr><th>Rank</th><th>No.</th><th>Contestant</th><?php foreach($js as $j)echo '<th>'.h($j['full_name']).'</th>';?><th>Average</th></tr></thead><tbody>
<?php foreach($rk as $r){echo '<tr><td><strong>'.$r['rank'].'</strong></td><td>'.$r['entry_number'].'</td><td>'.h($r['contestant_name']).'<br><small>'.h($r['grade_section']).'</small></td>';
 foreach($js as $j)echo '<td>'.(isset($r['by_judge'][$j['user_id']])?number_format($r['by_judge'][$j['user_id']],2):'&ndash;').'</td>';echo '<td><strong>'.number_format($r['average'],2).'</strong></td></tr>';}?></tbody></table></div>
<div class="sign"><?php foreach($js as $j)echo '<div><strong class="sign-name">'.h($j['full_name']).'</strong><span></span><small>Signature &middot; Judge</small></div>';?><div><strong class="sign-name"><?=h(setting('principal_name','School Principal'))?></strong><span></span><small>Signature &middot; School Principal</small></div></div>
<?php endif;?><p class="muted">Printed <?=date('F j, Y g:i A')?></p></div>
