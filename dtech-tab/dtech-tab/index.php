<?php require 'config.php';$u=user();if(!$u){header('Location: login.php');exit;}
if($u['role']==='judge'){header('Location: judge.php');exit;}
if($u['role']==='scorer'){header('Location: sports.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  if(($_POST['a']??'')==='event'){q('INSERT INTO events(event_title,event_type,department) VALUES(?,?,?)',[trim($_POST['title']),$_POST['type']==='Sports_Tournament'?'Sports_Tournament':'Criteria_Judging',trim($_POST['dept'])]);header('Location: event.php?id='.db()->lastInsertId());exit;}
  if($_POST['a']==='user'){
    $name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    if($name===''||$username===''||strlen($_POST['password']??'')<6){flash('Complete all account fields and use a password with at least 6 characters.');}else{
      try{q('INSERT INTO users(full_name,username,password_hash,role,is_active) VALUES(?,?,?,?,1)',[$name,$username,password_hash($_POST['password'],PASSWORD_DEFAULT),$role]);flash('Account created.');}catch(PDOException $e){flash('That username is already taken.');}}
    header('Location: index.php');exit;}
  if($_POST['a']==='edituser'){
    $uid=(int)$_POST['uid'];$name=trim($_POST['name']??'');$username=trim($_POST['username']??'');$role=in_array($_POST['role']??'',['judge','scorer','admin'],true)?$_POST['role']:'judge';
    $target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if($target&&$target['role']==='admin'&&$role!=='admin'&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be demoted.');}
    elseif($name===''||$username===''){flash('Name and username are required.');}
    else{q('UPDATE users SET full_name=?,username=?,role=? WHERE user_id=?',[$name,$username,$role,$uid]);if(trim($_POST['password']??'')!==''){if(strlen($_POST['password'])>=6){q('UPDATE users SET password_hash=? WHERE user_id=?',[password_hash($_POST['password'],PASSWORD_DEFAULT),$uid]);}else{flash('Account updated, but password reset requires at least 6 characters.');header('Location: index.php');exit;}}flash('Account updated.');}
    header('Location: index.php');exit;}
  if($_POST['a']==='toggleuser'){
    $uid=(int)$_POST['uid'];$target=q('SELECT * FROM users WHERE user_id=?',[$uid])->fetch();
    if($target&&$target['role']==='admin'&&(int)$target['is_active']===1&&(int)q("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn()<=1){flash('The last active administrator cannot be deactivated.');}else{q('UPDATE users SET is_active=1-is_active WHERE user_id=?',[$uid]);flash('Account status updated.');}
    header('Location: index.php');exit;}
  if($_POST['a']==='principal'){save_setting('principal_name',trim($_POST['principal']));flash('Principal information saved.');header('Location: index.php');exit;}
  if($_POST['a']==='del'){q('DELETE FROM events WHERE event_id=?',[(int)$_POST['id']]);flash('Event deleted.');header('Location: index.php');exit;}
}
need('admin');
$eventsView=($_GET['view']??'')==='events';
$ev=q('SELECT * FROM events ORDER BY event_id DESC')->fetchAll();
$users=q('SELECT * FROM users ORDER BY role,full_name')->fetchAll();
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
$latestEvent=$ev?$ev[0]:null;
$firstLetter=strtoupper(substr($u['full_name'],0,1));
$rubricLink=$rubricEvent?'event.php?id='.(int)$rubricEvent['event_id'].'#rubric':'#events';
$reportLink=$latestEvent?'report.php?event_id='.(int)$latestEvent['event_id']:'#events';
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
    'search'=>'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    'add'=>'<path d="M12 5v14M5 12h14"/>',
    'check'=>'<path d="m5 12 4 4L19 6"/>',
    'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>'
  ];
  return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$paths[$name].'</svg>';
}
page_head($eventsView?'Events':'Overview',false,'dashboard-page');?>
<div class="dashboard-layout">
<aside class="dashboard-sidebar">
  <a class="dashboard-brand" href="index.php"><img src="assets/logo.png" alt=""><span><strong>DTech</strong><small>Event Tabulation System</small></span></a>
  <nav class="dashboard-nav" aria-label="Administrator navigation">
    <a class="<?=$eventsView?'':'selected'?>" href="index.php" <?=$eventsView?'':'aria-current="page"'?>><?=dashboard_icon('overview')?>Overview</a>
    <a class="<?=$eventsView?'selected':''?>" href="index.php?view=events" <?=$eventsView?'aria-current="page"':''?>><?=dashboard_icon('events')?>Events</a>
    <a href="<?=$eventsView?'index.php#users':'#users'?>"><?=dashboard_icon('judges')?>Judges</a>
    <a href="<?=$rubricLink?>"><?=dashboard_icon('rubric')?>Rubric Builder</a>
    <a href="sports.php"><?=dashboard_icon('sports')?>Sports Standings</a>
    <a href="<?=$reportLink?>"><?=dashboard_icon('reports')?>Reports</a>
  </nav>
  <div class="dashboard-profile">
    <span class="profile-avatar"><?=h($firstLetter)?></span><span class="profile-copy"><strong><?=h($u['full_name'])?></strong><small>Tabulation Chair</small></span>
    <a class="profile-logout" href="logout.php" aria-label="Log out">↗</a>
  </div>
</aside>
<div class="dashboard-main <?=$eventsView?'dashboard-events-view':''?>" id="overview">
  <header class="dashboard-topbar">
    <div class="dashboard-title"><h1><?=$eventsView?'Events':'Dashboard'?></h1></div>
    <div class="dashboard-tools">
      <label class="sr-only" for="event-search">Search events</label>
      <span class="search-control"><?=dashboard_icon('search')?><input id="event-search" type="search" placeholder="Search events..."></span>
      <span class="tool-account"><?=dashboard_icon('user')?><span><?=h($u['full_name'])?></span></span>
    </div>
  </header>
  <div class="dashboard-content">
    <div class="dashboard-intro"><div><h2><?=$eventsView?'All events':'Event overview'?></h2><p><?=$eventsView?'Review event status, participants, and management actions.':'Events, judging progress, and sports results in one place.'?></p></div>
      <?php if($eventsView):?><a class="btn ghost dashboard-primary" href="index.php">&larr; Return to dashboard</a><?php else:?><a class="btn dashboard-primary" href="#create-event"><?=dashboard_icon('add')?>New event</a><?php endif;?>
    </div>
    <section class="dashboard-stats" aria-label="Event summary">
      <article class="summary-card"><?=dashboard_icon('events')?><div><h3>Active Events</h3><strong><?=number_format($activeEventCount)?></strong></div><i></i></article>
      <article class="summary-card"><?=dashboard_icon('contestants')?><div><h3>Registered Entries</h3><strong><?=number_format($registeredEntries)?></strong></div><i></i></article>
      <article class="summary-card"><?=dashboard_icon('judges')?><div><h3>Judges Assigned</h3><strong><?=number_format($judgeAssignments)?></strong></div><i></i></article>
      <article class="summary-card"><?=dashboard_icon('user')?><div><h3>Ballots Locked</h3><strong><?=$judgeStats['locked']?> / <?=$judgeAssignments?></strong></div><i></i></article>
    </section>
    <section class="dashboard-panel event-panel" id="events">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('events')?>Events</h2><?php if($eventsView):?><a href="index.php#event-create-form">Create event <span aria-hidden="true">&rarr;</span></a><?php else:?><a href="index.php?view=events">View all events <span aria-hidden="true">&rarr;</span></a><?php endif;?></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Event</th><th>Type</th><th>Status</th><th>Participants</th><th>Actions</th></tr></thead><tbody id="event-rows">
      <?php foreach($ev as $e):$statusClass=strtolower($e['status']);?><tr>
        <td><a class="event-name" href="event.php?id=<?=$e['event_id']?>"><?=h($e['event_title'])?></a><small><?=h($e['department']?:'No department')?></small></td>
        <td><?=$e['event_type']==='Sports_Tournament'?'Sports tournament':'Criteria judging'?></td>
        <td><span class="dashboard-status <?=$statusClass?>"><i></i><?=$e['status']==='Active'?'Live':($e['status']==='Draft'?'Setup':'Completed')?></span></td>
        <td><?=number_format($entryCounts[$e['event_id']]??0)?></td>
        <td class="dashboard-actions"><div class="dashboard-action-group"><a class="manage-link" href="event.php?id=<?=$e['event_id']?>">Manage <?=dashboard_icon('arrow')?></a>
          <details class="event-more"><summary aria-label="More actions">•••</summary><form method="post" onsubmit="return confirm('Delete this event and all its scores?')"><?=csrf_field()?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$e['event_id']?>"><button class="link">Delete event</button></form></details>
        </div>
        </td>
      </tr><?php endforeach;if(!$ev)echo '<tr><td colspan="5" class="empty-events">No events yet. Use “New event” to get started.</td></tr>';?>
      </tbody></table></div>
    </section>
    <section class="dashboard-insights">
      <article class="dashboard-panel insight-panel">
        <div class="dashboard-panel-heading"><h2><?=dashboard_icon('judges')?>Judge Progress</h2></div>
        <div class="judge-overview">
          <div class="progress-ring" style="--locked-rate:<?=$lockedPercent?>%"><div><strong><?=$judgeStats['locked']?> / <?=$judgeAssignments?></strong><small>Locked</small></div></div>
          <div class="progress-legend">
            <p><i class="locked-dot"></i><span>Locked</span><strong><?=$judgeStats['locked']?></strong></p>
            <p><i class="progress-dot"></i><span>In Progress</span><strong><?=$judgeStats['progress']?></strong></p>
            <p><i class="pending-dot"></i><span>Pending</span><strong><?=$judgeStats['pending']?></strong></p>
          </div>
        </div>
      </article>
      <article class="dashboard-panel insight-panel">
        <div class="dashboard-panel-heading"><h2><?=dashboard_icon('sports')?>Sports Medal Tally</h2><?php if($sportsEvent):?><a href="sports.php?event_id=<?=$sportsEvent['event_id']?>">Open</a><?php endif;?></div>
        <?php if($sportsEvent):?><p class="insight-subtitle"><?=h($sportsEvent['event_title'])?></p><div class="dashboard-table-wrap"><table class="medal-table"><thead><tr><th>Team</th><th>Gold</th><th>Silver</th><th>Bronze</th></tr></thead><tbody>
          <?php foreach($sportsMedals as $medal):?><tr><td><?=h($medal['contestant_name'])?></td><td><?=number_format((int)$medal['g'])?></td><td><?=number_format((int)$medal['s'])?></td><td><?=number_format((int)$medal['b'])?></td></tr><?php endforeach;?>
          <?php if(!$sportsMedals)echo '<tr><td colspan="4" class="empty-events">No teams registered yet.</td></tr>';?>
        </tbody></table></div><?php else:?><p class="empty-insight">No sports event has been activated yet.</p><a class="inline-action" href="sports.php">View sports events <?=dashboard_icon('arrow')?></a><?php endif;?>
      </article>
      <article class="dashboard-panel insight-panel rubric-panel">
        <div class="dashboard-panel-heading"><h2><?=dashboard_icon('check')?>Rubric Validation</h2></div>
        <?php if($rubricEvent):?><div class="rubric-overview"><span class="rubric-check <?=$rubricValid?'valid':'invalid'?>"><?=dashboard_icon('check')?></span><div><strong><?=number_format($rubricWeight,2)?>%</strong><small>Total Weight</small></div></div>
          <p class="<?=$rubricValid?'rubric-valid':'rubric-invalid'?>"><?= $rubricValid?'Rubric is valid and ready for use.':'Weights must total 100% before activation.'?></p><a class="inline-action" href="<?=$rubricLink?>">Review rubric <?=dashboard_icon('arrow')?></a>
        <?php else:?><p class="empty-insight">Create a criteria judging event to configure its rubric.</p><?php endif;?>
      </article>
    </section>
    <section class="dashboard-management" id="create-event">
      <div class="management-heading"><div><h2>Workspace management</h2><p>Create events, manage accounts, and update school settings.</p></div><a class="btn ghost" target="_blank" href="display.php">Open stage display</a></div>
      <div class="management-forms">
        <form method="post" class="management-card" id="event-create-form"><?=csrf_field()?><input type="hidden" name="a" value="event"><h3>Create event</h3>
          <label>Event title<input name="title" required placeholder="e.g. Eco Modelo"></label>
          <label>Event type<select name="type"><option value="Criteria_Judging">Criteria judging</option><option value="Sports_Tournament">Sports tournament</option></select></label>
          <label>Department<input name="dept" placeholder="Senior High School"></label><button class="btn">Create event</button>
        </form>
        <form method="post" class="management-card"><?=csrf_field()?><input type="hidden" name="a" value="user"><h3>Create account</h3>
          <label>Full name<input name="name" required></label><label>Username<input name="username" required></label>
          <label>Password<input type="password" name="password" required minlength="6"></label>
          <label>Role<select name="role"><option value="judge">Judge</option><option value="scorer">Sports scorer</option><option value="admin">Tabulation chair</option></select></label><button class="btn">Create account</button>
        </form>
      </div>
    </section>
    <section class="dashboard-panel user-panel" id="users">
      <div class="dashboard-panel-heading"><h2><?=dashboard_icon('user')?>User management</h2></div>
      <div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Account settings</th></tr></thead><tbody>
      <?php foreach($users as $a):?><tr><td><?=h($a['full_name'])?></td><td><?=h($a['username'])?></td><td><?=h($a['role'])?></td><td><?=((int)$a['is_active']?'Active':'Inactive')?></td>
        <td><details class="user-edit"><summary>Edit account</summary><form method="post" class="stack"><?=csrf_field()?><input type="hidden" name="a" value="edituser"><input type="hidden" name="uid" value="<?=$a['user_id']?>">
          <input name="name" value="<?=h($a['full_name'])?>" aria-label="Full name" required><input name="username" value="<?=h($a['username'])?>" aria-label="Username" required>
          <select name="role" aria-label="Role"><option value="judge" <?=$a['role']==='judge'?'selected':''?>>Judge</option><option value="scorer" <?=$a['role']==='scorer'?'selected':''?>>Sports scorer</option><option value="admin" <?=$a['role']==='admin'?'selected':''?>>Tabulation chair</option></select>
          <input type="password" name="password" minlength="6" placeholder="New password (leave blank to keep)">
          <div class="actions"><button class="btn">Save account</button></div></form>
          <form method="post" onsubmit="return confirm('Change this account status?')"><?=csrf_field()?><input type="hidden" name="a" value="toggleuser"><input type="hidden" name="uid" value="<?=$a['user_id']?>"><button class="btn ghost"><?=((int)$a['is_active']?'Deactivate':'Activate')?></button></form></details></td></tr><?php endforeach;?>
      </tbody></table></div>
    </section>
    <section class="dashboard-panel principal-panel">
      <div class="dashboard-panel-heading"><h2>Principal information</h2></div>
      <form method="post" class="principal-form"><?=csrf_field()?><input type="hidden" name="a" value="principal"><label for="principal-name">School principal&rsquo;s name</label><input id="principal-name" name="principal" value="<?=h(setting('principal_name'))?>" required placeholder="Enter principal name"><button class="btn">Save changes</button></form>
    </section>
  </div>
</div>
</div>
<?php page_foot('<script>(function(){var search=document.getElementById("event-search"),rows=document.querySelectorAll("#event-rows tr");if(search)search.addEventListener("input",function(){var term=search.value.trim().toLowerCase();rows.forEach(function(row){row.hidden=term!==""&&!row.textContent.toLowerCase().includes(term);});});})();</script>');
