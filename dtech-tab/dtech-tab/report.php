<?php
require 'config.php';
$eid=(int)($_GET['event_id']??0);
if(!$eid){
 $u=need('admin');
 $showHidden=($_GET['view']??'')==='hidden';
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $reportId=filter_var($_POST['event_id']??null,FILTER_VALIDATE_INT);
  if($reportId===false||$reportId<1||!q("SELECT 1 FROM events WHERE event_id=? AND status<>'Draft'",[$reportId])->fetchColumn()){
   http_response_code(404);exit('Tabulation sheet not found.');
  }
  $action=$_POST['action']??'';
  if($action==='remove'){
   q('INSERT IGNORE INTO hidden_reports(event_id) VALUES(?)',[$reportId]);
   flash('Tabulation sheet removed from Reports. Its event and scores are unchanged.');
  }elseif($action==='restore'){
   q('DELETE FROM hidden_reports WHERE event_id=?',[$reportId]);
   flash('Tabulation sheet restored to Reports.');
  }else{http_response_code(400);exit('Invalid report action.');}
  header('Location: '.($showHidden?'report.php?view=hidden':'report.php'));exit;
 }
 if($showHidden){
  $events=q("SELECT e.* FROM events e JOIN hidden_reports h ON h.event_id=e.event_id WHERE e.status<>'Draft' ORDER BY e.event_id DESC")->fetchAll();
 }else{
  $events=q("SELECT e.* FROM events e LEFT JOIN hidden_reports h ON h.event_id=e.event_id WHERE e.status<>'Draft' AND h.event_id IS NULL ORDER BY e.event_id DESC")->fetchAll();
 }
 page_head('Reports',true,'reports-page');?>
<section class="report-index">
  <div class="report-index-heading">
    <div><h1><?=$showHidden?'Removed reports':'Tabulation sheets'?></h1><?php if($showHidden):?><p>These sheets are hidden from Reports; event records and scores are retained.</p><?php endif;?></div>
    <nav class="report-tabs" aria-label="Report views"><a class="<?=$showHidden?'':'selected'?>" href="report.php">Available</a><a class="<?=$showHidden?'selected':''?>" href="report.php?view=hidden">Removed</a></nav>
  </div>
  <?php if(!$events):?><p class="report-empty"><?=$showHidden?'No removed reports.':'No tabulation sheets are available yet.'?></p>
  <?php else:foreach($events as $e):$eid=(int)$e['event_id'];$sports=$e['event_type']==='Sports_Tournament';?>
  <article class="report-item" data-report-id="<?=$eid?>">
    <?php include __DIR__.'/report_sheet.php';?>
    <div class="noprint report-actions">
      <button class="btn" type="button" data-print-report <?=!empty($isProvisional)?'disabled aria-disabled="true"':''?>>Print this sheet</button>
      <form method="post" onsubmit="return confirm('Remove this sheet from Reports? The event and scores will be kept.')">
        <?=csrf_field()?><input type="hidden" name="event_id" value="<?=$eid?>"><input type="hidden" name="action" value="<?=$showHidden?'restore':'remove'?>">
        <?php if($showHidden):?><button class="btn ghost" type="submit">Restore to Reports</button><?php else:?><button class="btn danger" type="submit">Remove from Reports</button><?php endif;?>
      </form>
    </div>
  </article>
  <?php endforeach;endif;?>
</section>
<?php
$printScript='<script>(function(){function cleanup(item){document.body.classList.remove("printing-one");if(item)item.classList.remove("printing-selected");}document.querySelectorAll("[data-print-report]").forEach(function(button){button.addEventListener("click",function(){var item=button.closest(".report-item");if(!item)return;item.classList.add("printing-selected");document.body.classList.add("printing-one");var afterPrint=function(){cleanup(item);window.removeEventListener("afterprint",afterPrint);};window.addEventListener("afterprint",afterPrint);window.print();window.setTimeout(afterPrint,1000);});});})();</script>';
page_foot($printScript);exit;
}

$u=need(['admin','scorer']);
$e=get_event($eid);if(!$e){http_response_code(404);exit('Event not found.');}
$sports=$e['event_type']==='Sports_Tournament';
if($u['role']==='scorer'&&(!$sports||$e['status']==='Draft'||!q('SELECT 1 FROM event_scorers WHERE event_id=? AND scorer_id=?',[$eid,$u['id']])->fetchColumn())){
 http_response_code(403);exit('You are not assigned to this sports event.');
}
$returnUrl=$u['role']==='scorer'?'sports.php?event_id='.$eid:'event.php?id='.$eid;
$returnLabel=$u['role']==='scorer'?'Back to sports event':'Return to event';
page_head('Tabulation Sheet',false,'tabulation-sheet-page');?>
<div class="noprint bar"><a class="btn ghost" href="<?=$returnUrl?>">&larr; <?=$returnLabel?></a><button class="btn" type="button" onclick="window.print()">Print</button></div>
<?php include __DIR__.'/report_sheet.php';?>
<?php page_foot();
