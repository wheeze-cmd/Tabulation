<?php require 'config.php';$u=user();if(!$u){header('Location: login.php');exit;}
if($u['role']==='judge'){header('Location: judge.php');exit;}
if($u['role']==='scorer'){header('Location: sports.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  if(($_POST['a']??'')==='event'){q('INSERT INTO events(event_title,event_type,department) VALUES(?,?,?)',[trim($_POST['title']),$_POST['type']==='Sports_Tournament'?'Sports_Tournament':'Criteria_Judging',trim($_POST['dept'])]);header('Location: event.php?id='.db()->lastInsertId());exit;}
  if($_POST['a']==='user'){
    $name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    if($name===''||$username===''||strlen($_POST['password']??'')<6){flash('Complete all account fields and use a password with at least 6 characters.');}else{
      try{q('INSERT INTO users(full_name,username,password_hash,role,is_active) VALUES(?,?,?,?,1)',[$name,$username,password_hash($_POST['password'],PASSWORD_DEFAULT),$role]);flash('Account created.');}catch(PDOException $e){flash('That username is already taken.');}}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='edituser'){
    $uid=(int)$_POST['uid'];$name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    $target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if($target&&$target['role']==='admin'&&$role!=='admin'&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be demoted.');}
    elseif($name===''||$username===''){flash('Name and username are required.');}
    else{q('UPDATE users SET full_name=?,username=?,role=? WHERE user_id=?',[$name,$username,$role,$uid]);if(trim($_POST['password']??'')!==''){if(strlen($_POST['password'])>=6){q('UPDATE users SET password_hash=? WHERE user_id=?',[password_hash($_POST['password'],PASSWORD_DEFAULT),$uid]);}else{flash('Account updated, but password reset requires at least 6 characters.');header('Location: index.php?view=users');exit;}}flash('Account updated.');}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='deleteuser'||$_POST['a']==='restoreuser'){
    $uid=(int)$_POST['uid'];$target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if(!$target){flash('Account not found.');}
    elseif($_POST['a']==='deleteuser'&&$uid===(int)$u['id']){flash('You cannot delete the account currently in use.');}
    elseif($_POST['a']==='deleteuser'&&$target['role']==='admin'&&(int)$target['is_active']===1&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be deleted.');}
    else{$active=$_POST['a']==='restoreuser'?1:0;q('UPDATE users SET is_active=? WHERE user_id=?',[$active,$uid]);flash($active?'Account restored.':'Account deleted. It is now inactive; event assignments and scores were preserved.');}
    header('Location: index.php?view=users');exit;}
  if($_POST['a']==='organization'){
    $schoolName=trim($_POST['school_name']??'');$principalName=trim($_POST['principal']??'');$regulatingAgency=$_POST['regulating_agency']??'';
    if($schoolName===''||$principalName===''){flash('School name and principal name are required.');header('Location: index.php?view=organization');exit;}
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
    save_setting('school_name',$schoolName);save_setting('principal_name',$principalName);save_setting('regulating_agency',$regulatingAgency);
    if($schoolLogo!=='')save_setting('school_logo',$schoolLogo);
    flash('Organization information saved.');header('Location: index.php?view=organization');exit;
  }
  if($_POST['a']==='del'){q('DELETE FROM events WHERE event_id=?',[(int)$_POST['id']]);flash('Event deleted.');header('Location: index.php?view=events');exit;}
}
need('admin');
$eventsView=($_GET['view']??'')==='events';
$usersView=($_GET['view']??'')==='users';
$organizationView=($_GET['view']??'')==='organization';
$ev=q('SELECT * FROM events ORDER BY event_id DESC')->fetchAll();
$users=$usersView?q('SELECT * FROM users ORDER BY role,full_name')->fetchAll():[];
$entryCounts=[];foreach(q('SELECT event_id,COUNT(*) entries FROM contestants GROUP BY event_id')->fetchAll() as $row)$entryCounts[$row['event_id']]=(int)$row['entries'];
$assignments=q("SELECT ej.assignment_id,ej.is_locked,COUNT(s.score_id) done
  FROM event_judges ej JOIN events e ON e.event_id=ej.event_id
  LEFT JOIN judge_scores s ON s.event_id=ej.event_id AND s.judge_id=ej.judge_id
  WHERE e.status='Active' GROUP BY ej.assignment_id,ej.is_locked")->fetchAll();
$judgeStats=['locked'=>0,'progress'=>0,'pending'=>0];
foreach($assignments as $assignment){
  if((int)$assignment['is_locked'])$judgeStats['locked']++;
  elseif((int)$assignment['done']>0)$judgeStats['progress']++;
  else $judgeStats['pending']++;
}
$judgeAssignments=count($assignments);$lockedPercent=$judgeAssignments?(int)round(100*$judgeStats['locked']/$judgeAssignments):0;
$activeEventCount=(int)q("SELECT COUNT(*) FROM events WHERE status='Active'")->fetchColumn();
$registeredEntries=(int)q('SELECT COUNT(*) FROM contestants')->fetchColumn();
$rubricEvent=q("SELECT event_id,event_title,status FROM events WHERE event_type='Criteria_Judging' ORDER BY event_id DESC LIMIT 1")->fetch();
$rubricWeight=$rubricEvent?weight_sum($rubricEvent['event_id']):0;
$rubricCriteria=$rubricEvent?(int)q('SELECT COUNT(*) FROM event_criteria WHERE event_id=?',[$rubricEvent['event_id']])->fetchColumn():0;
$rubricValid=$rubricCriteria>0&&abs($rubricWeight-100)<0.001;
$sportsEvent=q("SELECT event_id,event_title FROM events WHERE event_type='Sports_Tournament' AND status<>'Draft' ORDER BY event_id DESC LIMIT 1")->fetch();
$sportsMedals=$sportsEvent?array_slice(medals($sportsEvent['event_id']),0,3):[];
$firstLetter=strtoupper(substr($u['full_name'],0,1));
$rubricLink=$rubricEvent?'event.php?id='.(int)$rubricEvent['event_id'].'#rubric':'#events';
$reportLink='report.php';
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
page_head($eventsView?'Events':($usersView?'User Management':($organizationView?'Organization':'Overview')),false,'dashboard-page');?>
<div class="dashboard-layout">
<aside class="dashboard-sidebar">
  <a class="dashboard-brand" href="index.php"><img src="assets/logo.png?v=3" alt=""><span><strong>DTech</strong><small>Event Tabulation System</small></span></a>
  <nav class="dashboard-nav" aria-label="Administrator navigation">
    <a class="<?=$eventsView||$usersView||$organizationView?'':'selected'?>" href="index.php" <?=$eventsView||$usersView||$organizationView?'':'aria-current="page"'?>><?=dashboard_icon('overview')?>Overview</a>
    <a class="<?=$eventsView?'selected':''?>" href="index.php?view=events" <?=$eventsView?'aria-current="page"':''?>><?=dashboard_icon('events')?>Events</a>
    <a class="<?=$usersView?'selected':''?>" href="index.php?view=users" <?=$usersView?'aria-current="page"':''?>><?=dashboard_icon('user')?>User Management</a>
    <a class="<?=$organizationView?'selected':''?>" href="index.php?view=organization" <?=$organizationView?'aria-current="page"':''?>><?=dashboard_icon('organization')?>Organization</a>
    <a href="sports.php"><?=dashboard_icon('sports')?>Sports Standings</a>
    <a href="<?=$reportLink?>"><?=dashboard_icon('reports')?>Reports</a>
  </nav>
  <div class="dashboard-profile">
    <span class="profile-avatar"><?=h($firstLetter)?></span><span class="profile-copy"><strong><?=h($u['full_name'])?></strong><small>Tabulation Chair</small></span>
    <a class="profile-logout" href="logout.php" aria-label="Log out" title="Log out"><?=dashboard_icon('logout')?></a>
  </div>
</aside>
<div class="dashboard-main <?=$eventsView?'dashboard-events-view':($usersView?'dashboard-users-view':($organizationView?'dashboard-organization-view':''))?>" id="overview">
  <header class="dashboard-topbar">
    <div class="dashboard-title"><h1><?=$eventsView?'Events':($usersView?'User Management':($organizationView?'Organization':'Dashboard'))?></h1></div>
    <div class="dashboard-tools">
      <?php if($eventsView):?>
      <label class="sr-only" for="event-search">Search events</label>
      <span class="search-control"><?=dashboard_icon('search')?><input id="event-search" type="search" placeholder="Search events..."></span>
      <?php endif;?>
      <span class="tool-account"><?=dashboard_icon('user')?><span><?=h($u['full_name'])?></span></span>
    </div>
  </header>
  <div class="dashboard-content">
    <?php if(!$eventsView&&!$usersView&&!$organizationView):?>
    <section class="overview-hero">
      <div class="overview-hero-heading"><h2>Event Overview</h2><a class="btn ghost dashboard-primary" href="index.php?view=events">View all events <?=dashboard_icon('arrow')?></a></div>
      <section class="dashboard-stats" aria-label="Event summary">
        <article class="summary-card summary-card-primary"><?=dashboard_icon('events')?><div><h3>Active Events</h3><strong><?=number_format($activeEventCount)?></strong></div><i></i></article>
        <article class="summary-card"><?=dashboard_icon('contestants')?><div><h3>Registered Entries</h3><strong><?=number_format($registeredEntries)?></strong></div><i></i></article>
        <article class="summary-card"><?=dashboard_icon('judges')?><div><h3>Judges Assigned</h3><strong><?=number_format($judgeAssignments)?></strong></div><i></i></article>
        <article class="summary-card"><?=dashboard_icon('user')?><div><h3>Ballots Locked</h3><strong><?=$judgeStats['locked']?> / <?=$judgeAssignments?></strong></div><i></i></article>
      </section>
    </section>
    <?php else:?><div class="dashboard-intro"><div><h2><?=$eventsView?'All events':($usersView?'User Management':'Organization')?></h2></div>
      <?php if($eventsView):?>
      <div class="dashboard-intro-actions"><a class="btn ghost dashboard-primary" href="index.php">&larr; Return to dashboard</a>
        <details class="create-event-dropdown"><summary class="btn dashboard-primary"><?=dashboard_icon('add')?>Create event</summary>
          <form method="post" class="create-event-form"><?=csrf_field()?><input type="hidden" name="a" value="event">
            <label>Event title<input name="title" required placeholder="e.g. Eco Modelo"></label>
            <label>Event type<select name="type"><option value="Criteria_Judging">Criteria judging</option><option value="Sports_Tournament">Sports tournament</option></select></label>
            <label>Department<input name="dept" placeholder="Senior High School"></label><button class="btn">Create event</button>
          </form>
        </details>
      </div>
      <?php elseif($usersView):?><button class="btn dashboard-primary" type="button" id="open-create-user"><?=dashboard_icon('add')?>Create account</button><?php endif;?>
    </div><?php endif;?>
    <?php if($eventsView):?><section class="dashboard-panel event-panel" id="events">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('events')?>Events</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Event</th><th>Type</th><th>Status</th><th>Participants</th><th>Actions</th></tr></thead><tbody id="event-rows">
      <?php foreach($ev as $e):$statusClass=strtolower($e['status']);?><tr>
        <td><a class="event-name" href="event.php?id=<?=$e['event_id']?>"><?=h($e['event_title'])?></a><small><?=h($e['department']?:'No department')?></small></td>
        <td><?=$e['event_type']==='Sports_Tournament'?'Sports tournament':'Criteria judging'?></td>
        <td><span class="dashboard-status <?=$statusClass?>"><i></i><?=$e['status']==='Active'?'Live':($e['status']==='Draft'?'Setup':'Completed')?></span></td>
        <td><?=number_format($entryCounts[$e['event_id']]??0)?></td>
        <td class="dashboard-actions"><div class="dashboard-action-group"><a class="manage-link" href="event.php?id=<?=$e['event_id']?>">Manage <?=dashboard_icon('arrow')?></a>
          <details class="event-more"><summary aria-label="More actions">•••</summary><form method="post" onsubmit="return confirm('Delete this event and all its scores?')"><?=csrf_field()?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$e['event_id']?>"><button class="link danger">Delete event</button></form></details>
        </div>
        </td>
      </tr><?php endforeach;if(!$ev)echo '<tr><td colspan="5" class="empty-events">No events yet. Use Create event in All events to get started.</td></tr>';?>
      </tbody></table></div>
    </section><?php endif;?>
    <?php if(!$eventsView&&!$usersView&&!$organizationView):?>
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
        <div class="judge-overview">
          <div class="progress-ring" style="--locked-rate:<?=$lockedPercent?>%"><div><strong><?=$judgeStats['locked']?> / <?=$judgeAssignments?></strong><small>Locked</small></div></div>
          <div class="progress-legend">
            <p><i class="locked-dot"></i><span>Locked</span><strong><?=$judgeStats['locked']?></strong></p>
            <p><i class="progress-dot"></i><span>In Progress</span><strong><?=$judgeStats['progress']?></strong></p>
            <p><i class="pending-dot"></i><span>Pending</span><strong><?=$judgeStats['pending']?></strong></p>
          </div>
        </div>
      </section>
    </section>
    <section class="dashboard-panel medal-panel">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('sports')?>Sports Medal Tally</h2><?php if($sportsEvent):?><a href="sports.php?event_id=<?=$sportsEvent['event_id']?>">Open</a><?php endif;?></div>
      <?php if($sportsEvent):?><p class="insight-subtitle"><?=h($sportsEvent['event_title'])?></p><div class="dashboard-table-wrap"><table class="medal-table"><thead><tr><th>Team</th><th>Gold</th><th>Silver</th><th>Bronze</th></tr></thead><tbody>
        <?php foreach($sportsMedals as $medal):?><tr><td><?=h($medal['contestant_name'])?></td><td><?=number_format((int)$medal['g'])?></td><td><?=number_format((int)$medal['s'])?></td><td><?=number_format((int)$medal['b'])?></td></tr><?php endforeach;?>
        <?php if(!$sportsMedals)echo '<tr><td colspan="4" class="empty-events">No teams registered yet.</td></tr>';?>
      </tbody></table></div><?php else:?><p class="empty-insight">No sports event has been activated yet.</p><a class="inline-action" href="sports.php">View sports events <?=dashboard_icon('arrow')?></a><?php endif;?>
    </section>
    <?php endif;?>
    <?php if($usersView):?>
    <section class="dashboard-panel user-panel" id="users">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('user')?>User management</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Account settings</th><th>Account actions</th></tr></thead><tbody>
      <?php foreach($users as $a):?><tr><td><?=h($a['full_name'])?></td><td><?=h($a['username'])?></td><td><?=h($a['role'])?></td><td><?=((int)$a['is_active']?'Active':'Inactive')?></td>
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
    <?php if($organizationView):$schoolLogo=setting('school_logo','');$hasSchoolLogo=$schoolLogo&&preg_match('#^assets/uploads/school_logo_[a-f0-9]{24}\.(?:jpg|png|webp)$#',$schoolLogo)&&is_file(__DIR__.'/'.$schoolLogo);$logoPreview=$hasSchoolLogo?$schoolLogo:'assets/logo.png?v=3';$regulatingAgency=setting('regulating_agency','DepEd');?>
    <section class="dashboard-panel organization-panel">
      <div class="dashboard-panel-heading"><h2>Organization information</h2></div>
      <form method="post" enctype="multipart/form-data" class="organization-form"><?=csrf_field()?><input type="hidden" name="a" value="organization">
        <label for="regulating-agency">Regulating agency<select id="regulating-agency" name="regulating_agency" required>
          <option value="DepEd" <?=$regulatingAgency==='DepEd'?'selected':''?>>DepEd &mdash; Department of Education</option>
          <option value="CHED" <?=$regulatingAgency==='CHED'?'selected':''?>>CHED &mdash; Commission on Higher Education</option>
        </select></label>
        <label for="school-name">School name<input id="school-name" name="school_name" value="<?=h(setting('school_name'))?>" required placeholder="Enter school name"></label>
        <label for="principal-name">School principal&rsquo;s name<input id="principal-name" name="principal" value="<?=h(setting('principal_name'))?>" required placeholder="Enter principal name"></label>
        <label for="school-logo">School logo <small>PNG, JPG, or WebP up to 5 MB</small><input id="school-logo" name="school_logo" type="file" accept="image/png,image/jpeg,image/webp"></label>
        <div class="organization-logo-preview"><img src="<?=h($logoPreview)?>" alt="<?=$hasSchoolLogo?'Current school logo':'DTech logo'?>"><span><?=$hasSchoolLogo?'Custom logo will appear on tabulation sheets.':'DTech logo is currently used on tabulation sheets.'?></span></div>
        <button class="btn">Save changes</button>
      </form>
    </section><?php endif;?>
  </div>
</div>
</div>
<?php page_foot('<script>(function(){var search=document.getElementById("event-search"),rows=document.querySelectorAll("#event-rows tr");if(search)search.addEventListener("input",function(){var term=search.value.trim().toLowerCase();rows.forEach(function(row){row.hidden=term!==""&&!row.textContent.toLowerCase().includes(term);});});var createDialog=document.getElementById("create-user-modal"),openCreate=document.getElementById("open-create-user");if(createDialog&&openCreate){openCreate.addEventListener("click",function(){createDialog.showModal();});["close-create-user","cancel-create-user"].forEach(function(id){var button=document.getElementById(id);if(button)button.addEventListener("click",function(){createDialog.close();});});createDialog.addEventListener("click",function(event){if(event.target===createDialog)createDialog.close();});}var editDialog=document.getElementById("edit-user-modal"),editForm=document.getElementById("edit-user-form");if(editDialog&&editForm){document.querySelectorAll("[data-edit-account]").forEach(function(button){button.addEventListener("click",function(){editForm.elements.uid.value=button.dataset.userId;editForm.elements.name.value=button.dataset.userName;editForm.elements.username.value=button.dataset.userUsername;editForm.elements.role.value=button.dataset.userRole;editForm.elements.password.value="";editDialog.showModal();});});["close-edit-user","cancel-edit-user"].forEach(function(id){var button=document.getElementById(id);if(button)button.addEventListener("click",function(){editDialog.close();});});editDialog.addEventListener("click",function(event){if(event.target===editDialog)editDialog.close();});}})();</script>');
