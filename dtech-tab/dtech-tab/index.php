<?php require 'config.php';$u=user();if(!$u){header('Location: login.php');exit;}
if($u['role']==='judge'){header('Location: judge.php');exit;}
if($u['role']==='scorer'){header('Location: sports.php');exit;}
$eventActions=['criteria','contestant','picture','delc','judges','scorers','unlock','activate','close','reveal'];
if($_SERVER['REQUEST_METHOD']==='POST'&&($_GET['view']??'')==='events'&&array_key_exists('event_id',$_GET)&&in_array($_POST['a']??'',$eventActions,true)){
  define('DASHBOARD_EVENT_EMBEDDED',true);require __DIR__.'/event.php';exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  if(($_POST['a']??'')==='event'){
    $title=is_string($_POST['title']??null)?trim($_POST['title']):'';
    $type=$_POST['type']??'';
    $department=is_string($_POST['dept']??null)?trim($_POST['dept']):'';
    if($title===''||mb_strlen($title)>150||!in_array($type,['Criteria_Judging','Sports_Tournament'],true)||mb_strlen($department)>100){
      flash('Enter an event title up to 150 characters, choose a valid event type, and keep the department to 100 characters or fewer.');
      header('Location: index.php?view=events');exit;
    }
    q('INSERT INTO events(event_title,event_type,department) VALUES(?,?,?)',[$title,$type,$department]);
    header('Location: index.php?view=events&event_id='.db()->lastInsertId());exit;
  }
  if($_POST['a']==='user'){
    $name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    if($name===''||$username===''||strlen($_POST['password']??'')<6){flash('Complete all account fields and use a password with at least 6 characters.');}else{
      try{q('INSERT INTO users(full_name,username,password_hash,role,is_active) VALUES(?,?,?,?,1)',[$name,$username,password_hash($_POST['password'],PASSWORD_DEFAULT),$role]);flash('Account created.');}catch(PDOException $e){if((int)($e->errorInfo[1]??0)!==1062)throw $e;flash('That username is already taken.');}}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='edituser'){
    $uid=(int)$_POST['uid'];$name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    $target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if($target&&$target['role']==='admin'&&$role!=='admin'&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be demoted.');}
    elseif($name===''||$username===''){flash('Name and username are required.');}
    else{
      try{q('UPDATE users SET full_name=?,username=?,role=? WHERE user_id=?',[$name,$username,$role,$uid]);}
      catch(PDOException $e){if((int)($e->errorInfo[1]??0)!==1062)throw $e;flash('That username is already taken.');header('Location: index.php?view=users');exit;}
      if(trim($_POST['password']??'')!==''){if(strlen($_POST['password'])>=6){q('UPDATE users SET password_hash=? WHERE user_id=?',[password_hash($_POST['password'],PASSWORD_DEFAULT),$uid]);}else{flash('Account updated, but password reset requires at least 6 characters.');header('Location: index.php?view=users');exit;}}flash('Account updated.');}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='deleteuser'||$_POST['a']==='restoreuser'){
    $uid=(int)$_POST['uid'];$target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if(!$target){flash('Account not found.');}
    elseif($_POST['a']==='deleteuser'&&$uid===(int)$u['id']){flash('You cannot delete the account currently in use.');}
    elseif($_POST['a']==='deleteuser'&&$target['role']==='admin'&&(int)$target['is_active']===1&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be deleted.');}
    else{$active=$_POST['a']==='restoreuser'?1:0;q('UPDATE users SET is_active=? WHERE user_id=?',[$active,$uid]);flash($active?'Account restored.':'Account deleted. It is now inactive; event assignments and scores were preserved.');}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='organization'){
    $schoolName=trim($_POST['school_name']??'');$schoolAcronym=trim($_POST['school_acronym']??'');$principalName=trim($_POST['principal']??'');$regulatingAgency=$_POST['regulating_agency']??'';
    if($schoolName===''||$schoolAcronym===''||$principalName===''){flash('School name, school acronym, and principal name are required.');header('Location: index.php?view=organization');exit;}
    if(!in_array($regulatingAgency,['DepEd','CHED'],true)){flash('Select DepEd or CHED as the regulating agency.');header('Location: index.php?view=organization');exit;}
    $schoolLogo=setting('school_logo','');
    if(isset($_FILES['school_logo'])&&$_FILES['school_logo']['error']!==UPLOAD_ERR_NO_FILE){
      $file=$_FILES['school_logo'];
      if($file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024||!is_uploaded_file($file['tmp_name'])){flash('School logo must be a PNG, JPG, or WebP image up to 5 MB.');header('Location: index.php?view=organization');exit;}
      $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$mime=mime_content_type($file['tmp_name']);
      if(!isset($extensions[$mime])){flash('School logo must be a PNG, JPG, or WebP image up to 5 MB.');header('Location: index.php?view=organization');exit;}
      $dir=__DIR__.'/assets/uploads';
      if(!is_dir($dir)&&!mkdir($dir,0755,true)){flash('The school logo upload folder could not be created.');header('Location: index.php?view=organization');exit;}
      $filename='school_logo_'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];
      if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename)){flash('The school logo could not be uploaded.');header('Location: index.php?view=organization');exit;}
      $schoolLogo='assets/uploads/'.$filename;
    }
    save_setting('school_name',$schoolName);save_setting('school_acronym',$schoolAcronym);save_setting('principal_name',$principalName);save_setting('regulating_agency',$regulatingAgency);
    if($schoolLogo!=='')save_setting('school_logo',$schoolLogo);
    flash('Organization information saved.');header('Location: index.php?view=organization');exit;
  }
  if(($_POST['a']??'')==='report_action'){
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
    header('Location: index.php?view=reports'.(($_POST['reports_view']??'')==='hidden'?'&reports=hidden':''));exit;
  }
  if($_POST['a']==='del'){q('DELETE FROM events WHERE event_id=?',[(int)$_POST['id']]);flash('Event deleted.');header('Location: index.php?view=events');exit;}
}
need('admin');
$eventsView=($_GET['view']??'')==='events';
$eventDetailView=$eventsView&&array_key_exists('event_id',$_GET);
$usersView=($_GET['view']??'')==='users';
$organizationView=($_GET['view']??'')==='organization';
$sportsView=($_GET['view']??'')==='sports';
$reportsView=($_GET['view']??'')==='reports';
$reportsHidden=($_GET['reports']??'')==='hidden';
$ev=q('SELECT * FROM events ORDER BY event_id DESC')->fetchAll();
$users=$usersView?q('SELECT * FROM users ORDER BY role,full_name')->fetchAll():[];
$sportsEvents=$sportsView?q("SELECT * FROM events WHERE event_type='Sports_Tournament' AND status<>'Draft' ORDER BY event_id DESC")->fetchAll():[];
$sportsSelectedEvent=null;$sportsSelectedMedals=[];$sportsRecentEntries=[];
if($sportsView&&isset($_GET['event_id'])){
  $sportsSelectedEvent=q("SELECT * FROM events WHERE event_id=? AND event_type='Sports_Tournament'",[(int)$_GET['event_id']])->fetch();
  if(!$sportsSelectedEvent){http_response_code(404);exit('Sports event not found.');}
  $sportsSelectedMedals=medals((int)$sportsSelectedEvent['event_id']);
  $sportsRecentEntries=q('SELECT s.*,c.contestant_name FROM sports_standings s JOIN contestants c USING(contestant_id) WHERE s.event_id=? ORDER BY standing_id DESC LIMIT 30',[(int)$sportsSelectedEvent['event_id']])->fetchAll();
}
$reportEvents=[];
if($reportsView){
  $reportEvents=$reportsHidden
    ?q("SELECT e.* FROM events e JOIN hidden_reports h ON h.event_id=e.event_id WHERE e.status<>'Draft' ORDER BY e.event_id DESC")->fetchAll()
    :q("SELECT e.* FROM events e LEFT JOIN hidden_reports h ON h.event_id=e.event_id WHERE e.status<>'Draft' AND h.event_id IS NULL ORDER BY e.event_id DESC")->fetchAll();
}
$entryCounts=[];foreach(q('SELECT event_id,COUNT(*) entries FROM contestants GROUP BY event_id')->fetchAll() as $row)$entryCounts[$row['event_id']]=(int)$row['entries'];
$progressEvent=q("SELECT event_id,event_title FROM events WHERE event_type='Criteria_Judging' AND status='Active' ORDER BY event_id DESC LIMIT 1")->fetch();
$assignments=$progressEvent?q("SELECT ej.assignment_id,ej.is_locked,COUNT(s.score_id) done
  FROM event_judges ej
  LEFT JOIN judge_scores s ON s.event_id=ej.event_id AND s.judge_id=ej.judge_id
  WHERE ej.event_id=? GROUP BY ej.assignment_id,ej.is_locked",[(int)$progressEvent['event_id']])->fetchAll():[];
$judgeStats=['locked'=>0,'progress'=>0,'pending'=>0];
foreach($assignments as $assignment){
  if((int)$assignment['is_locked'])$judgeStats['locked']++;
  elseif((int)$assignment['done']>0)$judgeStats['progress']++;
  else $judgeStats['pending']++;
}
$judgeAssignments=count($assignments);$lockedPercent=$judgeAssignments?(int)round(100*$judgeStats['locked']/$judgeAssignments):0;
$activeJudgingEvents=(int)q("SELECT COUNT(*) FROM events WHERE status='Active' AND event_type='Criteria_Judging'")->fetchColumn();
$activeSportsEvents=(int)q("SELECT COUNT(*) FROM events WHERE status='Active' AND event_type='Sports_Tournament'")->fetchColumn();
$judgingParticipants=(int)q("SELECT COUNT(*) FROM contestants c JOIN events e USING(event_id) WHERE e.event_type='Criteria_Judging'")->fetchColumn();
$sportsParticipants=(int)q("SELECT COUNT(*) FROM contestants c JOIN events e USING(event_id) WHERE e.event_type='Sports_Tournament'")->fetchColumn();
$trackedSportsEvent=q("SELECT event_id,event_title,status FROM events WHERE event_type='Sports_Tournament' AND status='Active' ORDER BY event_id DESC LIMIT 1")->fetch();
if(!$trackedSportsEvent)$trackedSportsEvent=q("SELECT event_id,event_title,status FROM events WHERE event_type='Sports_Tournament' AND status<>'Draft' ORDER BY event_id DESC LIMIT 1")->fetch();
$sportsTrendRows=$trackedSportsEvent?q("SELECT COALESCE(NULLIF(TRIM(c.grade_section),''),'Unassigned') section,s.points_earned
  FROM sports_standings s JOIN contestants c ON c.contestant_id=s.contestant_id AND c.event_id=s.event_id
  WHERE s.event_id=? ORDER BY s.standing_id",[(int)$trackedSportsEvent['event_id']])->fetchAll():[];
$sportsSectionPoints=[];
foreach($sportsTrendRows as $row){$section=(string)$row['section'];$sportsSectionPoints[$section]=($sportsSectionPoints[$section]??0)+(int)$row['points_earned'];}
$sportsLeader=null;$sportsLeaderTrend=[];$sportsChartPoints=[];$sportsChartGrid=[];$sportsChartEnd=['x'=>0,'y'=>0];$sportsChartMax=1;$sportsTrendResultCount=count($sportsTrendRows);
foreach($sportsSectionPoints as $section=>$points){
  $points=(int)$points;
  if($sportsLeader===null||$points>$sportsLeader['points']||($points===$sportsLeader['points']&&strcasecmp((string)$section,$sportsLeader['section'])<0))$sportsLeader=['section'=>(string)$section,'points'=>$points];
}
if($sportsLeader){
  $runningPoints=0;$sportsLeaderTrend=[0];
  foreach($sportsTrendRows as $row){if((string)$row['section']===$sportsLeader['section'])$runningPoints+=(int)$row['points_earned'];$sportsLeaderTrend[]=$runningPoints;}
  $sportsChartMax=max(1,$sportsLeader['points']);$plotLeft=48;$plotRight=616;$plotTop=18;$plotBottom=164;$trendSteps=max(1,count($sportsLeaderTrend)-1);
  foreach($sportsLeaderTrend as $index=>$points){
    $x=$plotLeft+$index*($plotRight-$plotLeft)/$trendSteps;$y=$plotBottom-$points/$sportsChartMax*($plotBottom-$plotTop);
    $sportsChartPoints[]=number_format($x,1,'.','').','.number_format($y,1,'.','');$sportsChartEnd=['x'=>$x,'y'=>$y];
  }
  $sportsChartGrid=[['y'=>$plotTop,'label'=>(string)$sportsChartMax],['y'=>($plotTop+$plotBottom)/2,'label'=>number_format($sportsChartMax/2,$sportsChartMax%2?1:0)],['y'=>$plotBottom,'label'=>'0']];
}
$rubricEvent=q("SELECT event_id,event_title,status FROM events WHERE event_type='Criteria_Judging' ORDER BY event_id DESC LIMIT 1")->fetch();
$rubricWeight=$rubricEvent?weight_sum($rubricEvent['event_id']):0;
$rubricCriteria=$rubricEvent?(int)q('SELECT COUNT(*) FROM event_criteria WHERE event_id=?',[$rubricEvent['event_id']])->fetchColumn():0;
$rubricValid=$rubricCriteria>0&&abs($rubricWeight-100)<0.001;
$firstLetter=strtoupper(substr($u['full_name'],0,1));
$rubricLink=$rubricEvent?'index.php?view=events&event_id='.(int)$rubricEvent['event_id'].'#rubric':'#events';
$reportLink='index.php?view=reports';
function dashboard_icon($name){
  $paths=[
    'overview'=>'<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'events'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
    'contestants'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'judges'=>'<path d="m14 7 3-3 4 4-3 3M5 19l9-9M3 21l4-4M13 5l6 6M4 13l7 7"/>',
    'rubric'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'sports'=>'<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0zM7 7H4v2a4 4 0 0 0 4 4M17 7h3v2a4 4 0 0 1-4 4"/>',
    'reports'=>'<path d="M3 3v18h18"/><path d="M8 15v3M13 10v8M18 5v13"/>',
    'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'organization'=>'<path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h1m4 0h1M9 14h1m4 0h1M10 21v-4h4v4"/>',
    'search'=>'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    'add'=>'<path d="M12 5v14M5 12h14"/>',
    'check'=>'<path d="m5 12 4 4L19 6"/>',
    'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>',
    'logout'=>'<path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>'
  ];
  return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$paths[$name].'</svg>';
}
page_head($eventsView?'Events':($usersView?'User Management':($organizationView?'Organization':($sportsView?'Sports events':($reportsView?'Reports':'Overview')))),false,'dashboard-page'.($reportsView?' dashboard-reports-view':''));?>
<div class="dashboard-layout">
<aside class="dashboard-sidebar">
  <a class="dashboard-brand" href="index.php"><img src="assets/logo.png?v=3" alt=""><span><strong><?=h(setting('school_acronym','DTech'))?></strong><small>Event Tabulation System</small></span></a>
  <nav class="dashboard-nav" aria-label="Administrator navigation">
    <a class="<?=$eventsView||$usersView||$organizationView||$sportsView||$reportsView?'':'selected'?>" href="index.php" <?=$eventsView||$usersView||$organizationView||$sportsView||$reportsView?'':'aria-current="page"'?>><?=dashboard_icon('overview')?>Overview</a>
    <a class="<?=$eventsView?'selected':''?>" href="index.php?view=events" <?=$eventsView?'aria-current="page"':''?>><?=dashboard_icon('events')?>Events Manager</a>
    <a class="<?=$usersView?'selected':''?>" href="index.php?view=users" <?=$usersView?'aria-current="page"':''?>><?=dashboard_icon('user')?>User Management</a>
    <a class="<?=$organizationView?'selected':''?>" href="index.php?view=organization" <?=$organizationView?'aria-current="page"':''?>><?=dashboard_icon('organization')?>Organization</a>
    <a class="<?=$sportsView?'selected':''?>" href="index.php?view=sports" <?=$sportsView?'aria-current="page"':''?>><?=dashboard_icon('sports')?>Sports Events</a>
    <a class="<?=$reportsView?'selected':''?>" href="<?=$reportLink?>" <?=$reportsView?'aria-current="page"':''?>><?=dashboard_icon('reports')?>Reports</a>
  </nav>
  <div class="dashboard-profile">
    <span class="profile-avatar"><?=h($firstLetter)?></span><span class="profile-copy"><strong><?=h($u['full_name'])?></strong><small>Tabulation Chair</small></span>
    <a class="profile-logout" href="logout.php" aria-label="Log out" title="Log out"><?=dashboard_icon('logout')?></a>
  </div>
</aside>
<div class="dashboard-main <?=$eventsView?'dashboard-events-view':($usersView?'dashboard-users-view':($organizationView?'dashboard-organization-view':($sportsView?'dashboard-sports-view':($reportsView?'dashboard-reports-view':''))))?>" id="overview">
  <header class="dashboard-topbar">
    <div class="dashboard-title"><h1><?=$eventsView?'Events':($usersView?'User Management':($organizationView?'Organization':($sportsView?'Sports events':($reportsView?'Reports':'Dashboard'))))?></h1></div>
    <div class="dashboard-tools">
      <?php if($eventsView&&$eventDetailView):?><a class="btn ghost" href="index.php?view=events">&larr; Return to all events</a>
      <?php elseif($eventsView):?>
      <label class="sr-only" for="event-search">Search events</label>
      <span class="search-control"><?=dashboard_icon('search')?><input id="event-search" type="search" placeholder="Search events..."></span>
      <details class="create-event-dropdown"><summary class="btn dashboard-primary"><?=dashboard_icon('add')?>Create event</summary>
        <form method="post" class="create-event-form"><?=csrf_field()?><input type="hidden" name="a" value="event">
          <label>Event title<input name="title" required maxlength="150" placeholder="e.g. Eco Modelo"></label>
          <label>Event type<select name="type"><option value="Criteria_Judging">Criteria judging</option><option value="Sports_Tournament">Sports tournament</option></select></label>
          <label>Department<input name="dept" maxlength="100" placeholder="Senior High School"></label><button class="btn">Create event</button>
        </form>
      </details>
      <?php elseif($usersView):?><button class="btn dashboard-primary" type="button" id="open-create-user"><?=dashboard_icon('add')?>Create account</button>
      <?php elseif($organizationView):?><button class="btn dashboard-primary" type="submit" form="organization-form">Save changes</button>
      <?php elseif($sportsView&&$sportsSelectedEvent):?><a class="btn ghost" href="index.php?view=sports">&larr; Back to sports events</a>
      <?php elseif(!$sportsView&&!$reportsView):?><span class="tool-account"><?=dashboard_icon('user')?><span><?=h($u['full_name'])?></span></span><?php endif;?>
    </div>
  </header>
  <div class="dashboard-content">
    <?php if(!$eventsView&&!$usersView&&!$organizationView&&!$sportsView&&!$reportsView):?>
    <section class="overview-hero">
      <div class="overview-hero-heading"><h2>Event Overview</h2></div>
      <section class="dashboard-stats" aria-label="Event summary">
        <article class="summary-card summary-card-primary"><?=dashboard_icon('rubric')?><div><h3>Active Judging Events</h3><strong><?=number_format($activeJudgingEvents)?></strong></div><i></i></article>
        <article class="summary-card"><?=dashboard_icon('contestants')?><div><h3>Judging Participants</h3><strong><?=number_format($judgingParticipants)?></strong></div><i></i></article>
        <article class="summary-card summary-card-primary"><?=dashboard_icon('sports')?><div><h3>Active Sports Events</h3><strong><?=number_format($activeSportsEvents)?></strong></div><i></i></article>
        <article class="summary-card"><?=dashboard_icon('contestants')?><div><h3>Sports Participants</h3><strong><?=number_format($sportsParticipants)?></strong></div><i></i></article>
      </section>
    </section>
    <?php endif;?>
    <?php if($eventsView):?>
    <?php if($eventDetailView):define('DASHBOARD_EVENT_EMBEDDED',true);require __DIR__.'/event.php';else:?><section class="dashboard-panel event-panel" id="events">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('events')?>All events</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Event</th><th>Type</th><th>Status</th><th>Participants</th><th>Actions</th></tr></thead><tbody id="event-rows">
      <?php foreach($ev as $e):$statusClass=strtolower($e['status']);?><tr>
        <td><a class="event-name" href="index.php?view=events&amp;event_id=<?=$e['event_id']?>"><?=h($e['event_title'])?></a><small><?=h($e['department']?:'No department')?></small></td>
        <td><?=$e['event_type']==='Sports_Tournament'?'Sports tournament':'Criteria judging'?></td>
        <td><span class="dashboard-status <?=$statusClass?>"><i></i><?=$e['status']==='Active'?'Live':($e['status']==='Draft'?'Setup':'Completed')?></span></td>
        <td><?=number_format($entryCounts[$e['event_id']]??0)?></td>
        <td class="dashboard-actions"><details class="event-more">
          <summary aria-label="More actions for <?=h($e['event_title'])?>" title="More actions">•••</summary>
          <div class="event-more-menu">
            <a href="index.php?view=events&amp;event_id=<?=$e['event_id']?>">Manage</a>
            <form method="post" onsubmit="return confirm('Delete this event and all its scores?')"><?=csrf_field()?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$e['event_id']?>"><button class="link danger">Delete event</button></form>
          </div>
        </details></td>
      </tr><?php endforeach;if(!$ev)echo '<tr><td colspan="5" class="empty-events">No events yet. Use Create event in All events to get started.</td></tr>';?>
      </tbody></table></div>
    </section><?php endif;?>
    <?php endif;?>
    <?php if(!$eventsView&&!$usersView&&!$organizationView&&!$sportsView&&!$reportsView):?>
    <section class="dashboard-panel overview-judging-panel" aria-label="Criteria judging and judge progress">
      <section class="overview-judging-column criteria-panel">
        <div class="overview-column-heading"><h3><?=dashboard_icon('check')?>Criteria Judging</h3></div>
        <div class="overview-column-content">
          <?php if($rubricEvent):?>
            <div class="overview-event-meta"><strong><?=h($rubricEvent['event_title'])?></strong><span class="dashboard-status <?=strtolower($rubricEvent['status'])?>"><i></i><?=$rubricEvent['status']==='Active'?'Live':($rubricEvent['status']==='Draft'?'Setup':'Completed')?></span></div>
            <div class="rubric-overview"><div><strong><?=number_format($rubricWeight,2)?>%</strong><small>Rubric weight</small></div></div>
            <p class="criteria-note <?=$rubricValid?'rubric-valid':'rubric-invalid'?>"><?=$rubricValid?'Rubric is valid and ready for use.':'Weights must total 100% before activation.'?></p>
            <a class="inline-action" href="<?=$rubricLink?>">Manage criteria event <?=dashboard_icon('arrow')?></a>
          <?php else:?><p class="empty-insight">No criteria judging event has been created yet.</p><a class="inline-action" href="index.php?view=events">Create a criteria event <?=dashboard_icon('arrow')?></a><?php endif;?>
        </div>
      </section>
      <section class="overview-judging-column judge-progress-panel">
        <div class="overview-column-heading"><h3><?=dashboard_icon('judges')?>Judge Progress</h3></div>
        <?php if($progressEvent):?>
          <p class="judge-progress-event">Tracking: <a href="index.php?view=events&amp;event_id=<?=(int)$progressEvent['event_id']?>#progress"><?=h($progressEvent['event_title'])?></a></p>
          <div class="judge-overview">
            <div class="progress-ring" style="--locked-rate:<?=$lockedPercent?>%"><div><strong><?=$judgeStats['locked']?> / <?=$judgeAssignments?></strong><small>Locked</small></div></div>
            <div class="progress-legend">
              <p><i class="locked-dot"></i><span>Locked</span><strong><?=$judgeStats['locked']?></strong></p>
              <p><i class="progress-dot"></i><span>In Progress</span><strong><?=$judgeStats['progress']?></strong></p>
              <p><i class="pending-dot"></i><span>Pending</span><strong><?=$judgeStats['pending']?></strong></p>
            </div>
          </div>
        <?php else:?><p class="empty-insight judge-progress-empty">No active criteria judging event to track.</p><?php endif;?>
      </section>
    </section>
    <?php endif;?>
    <?php if(!$eventsView&&!$usersView&&!$organizationView&&!$sportsView&&!$reportsView):?>
    <section class="dashboard-panel sports-tracker-panel" aria-label="Sports leader tracking">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('sports')?>Sports Leader Tracking</h2>
        <?php if($trackedSportsEvent):?><span class="dashboard-status <?=strtolower($trackedSportsEvent['status'])?>"><i></i><?=$trackedSportsEvent['status']==='Active'?'Live':'Completed'?></span><?php endif;?>
      </div>
      <?php if($trackedSportsEvent):?>
      <div class="sports-tracker-content">
        <div class="sports-tracker-summary">
          <p class="sports-tracker-label">Tracking event</p>
          <a class="sports-tracker-event" href="index.php?view=sports&amp;event_id=<?=(int)$trackedSportsEvent['event_id']?>"><?=h($trackedSportsEvent['event_title'])?></a>
          <?php if($sportsLeader):?>
            <span class="sports-leader-label">Leading section</span>
            <strong class="sports-leader-name"><?=h($sportsLeader['section'])?></strong>
            <p class="sports-leader-points"><strong><?=number_format($sportsLeader['points'])?></strong> points</p>
          <?php else:?><p class="sports-tracker-empty-copy">No medal results have been recorded for this event yet.</p><?php endif;?>
          <a class="inline-action" href="index.php?view=sports&amp;event_id=<?=(int)$trackedSportsEvent['event_id']?>">View sports standings <?=dashboard_icon('arrow')?></a>
        </div>
        <?php if($sportsLeader):?>
        <div class="sports-trend">
          <svg viewBox="0 0 640 210" role="img" aria-label="Cumulative points trend for <?=h($sportsLeader['section'])?>">
            <title>Leading section points over recorded medal results</title>
            <desc><?=h($sportsLeader['section'])?> has <?=number_format($sportsLeader['points'])?> points after <?=number_format($sportsTrendResultCount)?> results.</desc>
            <?php foreach($sportsChartGrid as $tick):?><line class="sports-trend-gridline" x1="48" x2="616" y1="<?=$tick['y']?>" y2="<?=$tick['y']?>"/><text class="sports-trend-axis" x="40" y="<?=$tick['y']+4?>" text-anchor="end"><?=h($tick['label'])?></text><?php endforeach;?>
            <polyline class="sports-trend-line" points="<?=h(implode(' ',$sportsChartPoints))?>"/>
            <circle class="sports-trend-point" cx="<?=$sportsChartEnd['x']?>" cy="<?=$sportsChartEnd['y']?>" r="5"/>
            <text class="sports-trend-axis" x="48" y="194">0</text><text class="sports-trend-axis" x="616" y="194" text-anchor="end"><?=number_format($sportsTrendResultCount)?> results</text>
          </svg>
          <p class="sports-trend-caption">Cumulative section points by medal result</p>
        </div>
        <?php else:?><div class="sports-trend sports-trend-empty">The line graph will appear when medal results are recorded.</div><?php endif;?>
      </div>
      <?php else:?><p class="empty-events">No sports event is available to track.</p><?php endif;?>
    </section>
    <?php endif;?>
    <?php if($sportsView):?>
    <?php if($sportsSelectedEvent):?>
    <section class="dashboard-panel sports-dashboard-panel">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('sports')?><?=h($sportsSelectedEvent['event_title'])?></h2><span class="dashboard-status <?=strtolower($sportsSelectedEvent['status'])?>"><i></i><?=$sportsSelectedEvent['status']==='Active'?'Live':($sportsSelectedEvent['status']==='Draft'?'Setup':'Completed')?></span></div>
      <div class="sports-dashboard-detail">
        <p class="muted">Read-only standings. Assigned sports scorers manage medal results.</p>
        <div class="sports-dashboard-grid">
          <section><h3>Medal standings</h3><div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Rank</th><th>Team / section</th><th>Gold</th><th>Silver</th><th>Bronze</th><th>Points</th></tr></thead><tbody>
            <?php foreach($sportsSelectedMedals as $rank=>$medal):?><tr><td><?=$rank+1?></td><td><?=h($medal['contestant_name'])?><small><?=h($medal['grade_section'])?></small></td><td><?=number_format((int)$medal['g'])?></td><td><?=number_format((int)$medal['s'])?></td><td><?=number_format((int)$medal['b'])?></td><td><?=number_format((int)$medal['pts'])?></td></tr><?php endforeach;?>
            <?php if(!$sportsSelectedMedals):?><tr><td colspan="6" class="empty-events">No teams are registered for this event.</td></tr><?php endif;?>
          </tbody></table></div></section>
          <section><h3>Recent entries</h3><div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Sport / category</th><th>Team</th><th>Medal</th><th>Points</th></tr></thead><tbody>
            <?php foreach($sportsRecentEntries as $entry):?><tr><td><?=h($entry['sport_category'])?></td><td><?=h($entry['contestant_name'])?></td><td><span class="medal <?=strtolower($entry['medal'])?>"><?=$entry['medal']?></span></td><td><?=number_format((int)$entry['points_earned'])?></td></tr><?php endforeach;?>
            <?php if(!$sportsRecentEntries):?><tr><td colspan="4" class="empty-events">No medals recorded yet.</td></tr><?php endif;?>
          </tbody></table></div></section>
        </div>
      </div>
    </section>
    <?php else:?>
    <section class="dashboard-panel sports-dashboard-panel">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('sports')?>Sports events</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Event</th><th>Status</th><th>Participants</th><th>Actions</th></tr></thead><tbody>
        <?php foreach($sportsEvents as $event):?><tr><td><?=h($event['event_title'])?><small><?=h($event['department']?:'No department')?></small></td><td><span class="dashboard-status <?=strtolower($event['status'])?>"><i></i><?=$event['status']==='Active'?'Live':'Completed'?></span></td><td><?=number_format($entryCounts[$event['event_id']]??0)?></td><td><a class="manage-link" href="index.php?view=sports&event_id=<?=$event['event_id']?>">View standings <?=dashboard_icon('arrow')?></a></td></tr><?php endforeach;?>
        <?php if(!$sportsEvents):?><tr><td colspan="4" class="empty-events">No active sports tournaments.</td></tr><?php endif;?>
      </tbody></table></div>
    </section>
    <?php endif;?>
    <?php endif;?>
    <?php if($reportsView):?>
    <section class="dashboard-report-view">
      <div class="report-view-heading">
        <div><h2><?=$reportsHidden?'Removed reports':'Tabulation sheets'?></h2><?php if($reportsHidden):?><p>These sheets are hidden from Reports; event records and scores are retained.</p><?php endif;?></div>
        <nav class="report-tabs" aria-label="Report views"><a class="<?=$reportsHidden?'':'selected'?>" href="index.php?view=reports">Available</a><a class="<?=$reportsHidden?'selected':''?>" href="index.php?view=reports&amp;reports=hidden">Removed</a></nav>
      </div>
      <?php if(!$reportEvents):?><p class="report-empty"><?=$reportsHidden?'No removed reports.':'No tabulation sheets are available yet.'?></p>
      <?php else:foreach($reportEvents as $e):$eid=(int)$e['event_id'];$sports=$e['event_type']==='Sports_Tournament';?>
      <article class="report-item" id="report-<?=$eid?>" data-report-id="<?=$eid?>">
        <?php include __DIR__.'/report_sheet.php';?>
        <div class="noprint report-actions">
          <button class="btn" type="button" data-print-report <?=!empty($isProvisional)?'disabled aria-disabled="true"':''?>>Print this sheet</button>
          <form method="post" onsubmit="return confirm('<?=$reportsHidden?'Restore this sheet to Reports?':'Remove this sheet from Reports? The event and scores will be kept.'?>')">
            <?=csrf_field()?><input type="hidden" name="a" value="report_action"><input type="hidden" name="event_id" value="<?=$eid?>"><input type="hidden" name="action" value="<?=$reportsHidden?'restore':'remove'?>"><input type="hidden" name="reports_view" value="<?=$reportsHidden?'hidden':'available'?>">
            <?php if($reportsHidden):?><button class="btn ghost" type="submit">Restore to Reports</button><?php else:?><button class="btn danger" type="submit">Remove from Reports</button><?php endif;?>
          </form>
        </div>
      </article>
      <?php endforeach;endif;?>
    </section>
    <?php endif;?>
    <?php if($usersView):?>
    <section class="dashboard-panel user-panel" id="users">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('user')?>All Users</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Account settings</th><th>Account actions</th></tr></thead><tbody>
      <?php foreach($users as $a):?><tr><td><?=h($a['full_name'])?></td><td><?=h($a['username'])?></td><td><?=h($a['role'])?></td><td><?=(int)$a['is_active']?'Active':'Inactive'?></td>
        <td><div class="user-settings-action"><button class="btn ghost" type="button" data-edit-account data-user-id="<?=$a['user_id']?>" data-user-name="<?=h($a['full_name'])?>" data-user-username="<?=h($a['username'])?>" data-user-role="<?=h($a['role'])?>">Edit account</button></div></td>
        <td><div class="user-account-actions">
          <?php if((int)$a['is_active']):?><form method="post" onsubmit="return confirm('Delete this account? It will be deactivated, and its event assignments and scores will be preserved.')"><?=csrf_field()?><input type="hidden" name="a" value="deleteuser"><input type="hidden" name="uid" value="<?=$a['user_id']?>"><button class="btn danger" <?=$a['user_id']==$u['id']?'disabled title="The signed-in account cannot be deleted here."':''?>>Delete account</button></form>
          <?php else:?><form method="post" onsubmit="return confirm('Restore this account and allow it to sign in again?')"><?=csrf_field()?><input type="hidden" name="a" value="restoreuser"><input type="hidden" name="uid" value="<?=$a['user_id']?>"><button class="btn ghost">Restore account</button></form><?php endif;?>
        </div></td></tr><?php endforeach;?>
      </tbody></table></div>
    </section>
    <dialog class="dashboard-modal" id="edit-user-modal" aria-labelledby="edit-user-title">
      <div class="dashboard-modal-heading"><h2 id="edit-user-title">Edit account</h2><button class="modal-close" type="button" id="close-edit-user" aria-label="Close dialog">&times;</button></div>
      <form method="post" class="dashboard-modal-form" id="edit-user-form"><?=csrf_field()?><input type="hidden" name="a" value="edituser"><input type="hidden" name="uid">
          <label>Full name<input name="name" required></label>
          <label>Username<input name="username" required></label>
          <label>New password<input type="password" name="password" minlength="6" placeholder="Leave blank to keep current password"></label>
          <label>Role<select name="role"><option value="judge">Judge</option><option value="scorer">Sports scorer</option><option value="admin">Tabulation chair</option></select></label>
          <div class="dashboard-modal-actions"><button class="btn ghost" type="button" id="cancel-edit-user">Cancel</button><button class="btn">Save changes</button></div>
      </form>
    </dialog>
    <dialog class="dashboard-modal" id="create-user-modal" aria-labelledby="create-user-title">
      <div class="dashboard-modal-heading"><h2 id="create-user-title">Create account</h2><button class="modal-close" type="button" id="close-create-user" aria-label="Close dialog">&times;</button></div>
      <form method="post" class="dashboard-modal-form"><?=csrf_field()?><input type="hidden" name="a" value="user">
          <label>Full name<input name="name" required></label>
          <label>Username<input name="username" required></label>
          <label>Password<input type="password" name="password" required minlength="6"></label>
          <label>Role<select name="role"><option value="judge">Judge</option><option value="scorer">Sports scorer</option><option value="admin">Tabulation chair</option></select></label>
          <div class="dashboard-modal-actions"><button class="btn ghost" type="button" id="cancel-create-user">Cancel</button><button class="btn">Create account</button></div>
      </form>
    </dialog>
    <?php endif;?>
    <?php if($organizationView):$schoolLogo=setting('school_logo','');$hasSchoolLogo=$schoolLogo&&preg_match('#^assets/uploads/school_logo_[a-f0-9]{24}\.(?:jpg|png|webp)$#',$schoolLogo)&&is_file(__DIR__.'/'.$schoolLogo);$regulatingAgency=setting('regulating_agency','DepEd');?>
    <section class="dashboard-panel organization-panel">
      <div class="dashboard-panel-heading"><h2>Organization information</h2></div>
      <form method="post" enctype="multipart/form-data" class="organization-form" id="organization-form"><?=csrf_field()?><input type="hidden" name="a" value="organization">
        <label for="regulating-agency">Regulating agency<select id="regulating-agency" name="regulating_agency" required>
          <option value="DepEd" <?=$regulatingAgency==='DepEd'?'selected':''?>>DepEd &mdash; Department of Education</option>
          <option value="CHED" <?=$regulatingAgency==='CHED'?'selected':''?>>CHED &mdash; Commission on Higher Education</option>
        </select></label>
        <label for="school-name">School name<input id="school-name" name="school_name" value="<?=h(setting('school_name'))?>" required placeholder="Enter school name"></label>
        <label for="school-acronym">School acronym<input id="school-acronym" name="school_acronym" value="<?=h(setting('school_acronym'))?>" required placeholder="Enter school acronym"></label>
        <label for="principal-name">School principal&rsquo;s name<input id="principal-name" name="principal" value="<?=h(setting('principal_name'))?>" required placeholder="Enter principal name"></label>
        <label for="school-logo">School logo <small>PNG, JPG, or WebP up to 5 MB</small><input id="school-logo" name="school_logo" type="file" accept="image/png,image/jpeg,image/webp"></label>
      </form>
    </section><?php endif;?>
  </div>
</div>
</div>
<?php
$pageScripts='<script>(function(){var search=document.getElementById("event-search"),rows=document.querySelectorAll("#event-rows tr");if(search)search.addEventListener("input",function(){var term=search.value.trim().toLowerCase();rows.forEach(function(row){row.hidden=term!==""&&!row.textContent.toLowerCase().includes(term);});});var createDialog=document.getElementById("create-user-modal"),openCreate=document.getElementById("open-create-user");if(createDialog&&openCreate){openCreate.addEventListener("click",function(){createDialog.showModal();});["close-create-user","cancel-create-user"].forEach(function(id){var button=document.getElementById(id);if(button)button.addEventListener("click",function(){createDialog.close();});});createDialog.addEventListener("click",function(event){if(event.target===createDialog)createDialog.close();});}var editDialog=document.getElementById("edit-user-modal"),editForm=document.getElementById("edit-user-form");if(editDialog&&editForm){document.querySelectorAll("[data-edit-account]").forEach(function(button){button.addEventListener("click",function(){editForm.elements.uid.value=button.dataset.userId;editForm.elements.name.value=button.dataset.userName;editForm.elements.username.value=button.dataset.userUsername;editForm.elements.role.value=button.dataset.userRole;editForm.elements.password.value="";editDialog.showModal();});});["close-edit-user","cancel-edit-user"].forEach(function(id){var button=document.getElementById(id);if(button)button.addEventListener("click",function(){editDialog.close();});});editDialog.addEventListener("click",function(event){if(event.target===editDialog)editDialog.close();});}})();</script>';
if($reportsView)$pageScripts.='<script>(function(){function cleanup(item){document.body.classList.remove("printing-one");if(item)item.classList.remove("printing-selected");}document.querySelectorAll("[data-print-report]").forEach(function(button){button.addEventListener("click",function(){var item=button.closest(".report-item");if(!item)return;item.classList.add("printing-selected");document.body.classList.add("printing-one");var afterPrint=function(){cleanup(item);window.removeEventListener("afterprint",afterPrint);};window.addEventListener("afterprint",afterPrint);window.print();window.setTimeout(afterPrint,1000);});});})();</script>';
page_foot($pageScripts);
