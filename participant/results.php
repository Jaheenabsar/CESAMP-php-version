<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'My Results';
$uid = $_SESSION['user_id'];

$results = fetchAll("SELECT res.*, e.title, e.event_date, ec.name as cat_name FROM results res JOIN events e ON res.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE res.participant_id=$uid ORDER BY res.created_at DESC");

include '../includes/header.php';
?>
<div class="layout">
  <div class="sidebar">
    <?php
    $cur = basename($_SERVER['PHP_SELF']);
    $links = [
      'My Account'=>[['dashboard.php','fa-home','Dashboard'],['profile.php','fa-user','My Profile']],
      'Events'=>[['../events.php','fa-search','Browse Events'],['my_events.php','fa-ticket-alt','My Registrations']],
      'Records'=>[['results.php','fa-trophy','My Results'],['certificates.php','fa-certificate','Certificates'],['attendance.php','fa-clipboard-check','Attendance']],
      'Other'=>[['feedback.php','fa-star','Give Feedback'],['../logout.php','fa-sign-out-alt','Logout']],
    ];
    foreach($links as $sec=>$ls):?>
    <div class="sidebar-section">
      <div class="sidebar-label"><?php echo $sec;?></div>
      <?php foreach($ls as $l):?>
      <a href="<?php echo $l[0];?>" class="sidebar-link <?php echo $cur==$l[0]?'active':'';?>"><i class="fas <?php echo $l[1];?>"></i> <?php echo $l[2];?></a>
      <?php endforeach;?>
    </div>
    <?php endforeach;?>
  </div>

  <div class="main-content">
    <div class="page-header">
      <h1>🏆 My Results</h1>
      <p>Your performance across all events</p>
    </div>

    <?php if(empty($results)):?>
    <div style="text-align:center;padding:4rem;color:var(--muted);">
      <div style="font-size:4rem;margin-bottom:1rem;">🏅</div>
      <h3>No results yet</h3>
      <p>Results will appear here once events you participated in are completed.</p>
    </div>
    <?php else:?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.5rem;">
      <?php foreach($results as $res):
        $rank_emoji = $res['rank']==1?'🥇':($res['rank']==2?'🥈':($res['rank']==3?'🥉':'🏅'));
        $rank_color = $res['rank']==1?'var(--warning)':($res['rank']==2?'#c0c0c0':($res['rank']==3?'#cd7f32':'var(--primary)'));
      ?>
      <div class="card" style="text-align:center;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:<?php echo $rank_color;?>;"></div>
        <div style="font-size:3.5rem;margin:1rem 0 0.5rem;"><?php echo $rank_emoji;?></div>
        <div style="font-weight:700;font-size:1rem;"><?php echo htmlspecialchars($res['title']);?></div>
        <div style="font-size:0.8rem;color:var(--muted);margin:4px 0;"><?php echo formatDate($res['event_date']);?></div>
        <?php if($res['cat_name']):?>
        <span class="badge badge-primary" style="margin-top:6px;"><?php echo htmlspecialchars($res['cat_name']);?></span>
        <?php endif;?>
        <?php if($res['rank']):?>
        <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:<?php echo $rank_color;?>;margin:1rem 0 0.5rem;">Rank #<?php echo $res['rank'];?></div>
        <?php endif;?>
        <?php if($res['score']):?>
        <div style="background:var(--dark2);border-radius:8px;padding:10px;margin:0.5rem 0;">
          <div style="font-size:0.75rem;color:var(--muted);">Score</div>
          <div style="font-weight:800;font-size:1.4rem;color:var(--accent);"><?php echo $res['score'];?></div>
        </div>
        <?php endif;?>
        <?php if($res['remarks']):?>
        <p style="font-size:0.82rem;color:var(--muted);margin:0.75rem 0;font-style:italic;">"<?php echo htmlspecialchars($res['remarks']);?>"</p>
        <?php endif;?>
        <?php if($res['certificate_generated']):?>
        <a href="certificates.php" class="btn btn-success btn-sm" style="margin-top:0.5rem;"><i class="fas fa-certificate"></i> Download Certificate</a>
        <?php else:?>
        <span style="font-size:0.78rem;color:var(--muted);display:block;margin-top:0.75rem;">Certificate pending</span>
        <?php endif;?>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
  </div>
</div>
<?php include '../includes/footer.php';?>
