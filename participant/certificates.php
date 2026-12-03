<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'My Certificates';
$uid = $_SESSION['user_id'];

$certs = fetchAll("SELECT res.*, e.title as event_title, e.event_date, ec.name as cat_name FROM results res JOIN events e ON res.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE res.participant_id=$uid AND res.certificate_generated=1 ORDER BY res.created_at DESC");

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
      <h1>🎓 My Certificates</h1>
      <p>Download and share your achievement certificates</p>
    </div>

    <?php if(empty($certs)):?>
    <div style="text-align:center;padding:4rem;color:var(--muted);">
      <div style="font-size:4rem;margin-bottom:1rem;">🎓</div>
      <h3>No certificates yet</h3>
      <p>Certificates will be issued after event results are announced.</p>
      <a href="../events.php" class="btn btn-primary" style="margin-top:1rem;">Participate in Events</a>
    </div>
    <?php else:?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.5rem;">
      <?php foreach($certs as $cert):?>
      <div class="card" style="overflow:hidden;border:1px solid rgba(108,99,255,0.3);">
        <!-- Certificate Preview -->
        <div style="background:linear-gradient(135deg,#1a1a3e,#2d1b69);padding:2rem;text-align:center;position:relative;">
          <div style="position:absolute;top:10px;left:10px;right:10px;bottom:10px;border:2px solid rgba(255,255,255,0.1);border-radius:8px;pointer-events:none;"></div>
          <div style="font-size:2.5rem;margin-bottom:0.5rem;">🏆</div>
          <div style="font-family:'Syne',sans-serif;font-size:0.75rem;letter-spacing:3px;color:rgba(255,255,255,0.6);text-transform:uppercase;margin-bottom:0.5rem;">Certificate of Achievement</div>
          <div style="font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:800;color:white;"><?php echo htmlspecialchars($_SESSION['full_name']);?></div>
          <div style="font-size:0.8rem;color:rgba(255,255,255,0.6);margin:0.5rem 0;">has successfully participated in</div>
          <div style="font-weight:700;color:var(--accent);font-size:0.95rem;"><?php echo htmlspecialchars($cert['event_title']);?></div>
          <div style="margin-top:0.75rem;">
            <?php if($cert['rank']):?>
            <span style="background:rgba(255,209,102,0.2);color:var(--warning);padding:4px 12px;border-radius:20px;font-size:0.78rem;font-weight:700;">Rank #<?php echo $cert['rank'];?></span>
            <?php endif;?>
          </div>
        </div>
        <div style="padding:1rem;display:flex;justify-content:space-between;align-items:center;">
          <div>
            <div style="font-size:0.85rem;font-weight:600;"><?php echo htmlspecialchars($cert['event_title']);?></div>
            <div style="font-size:0.75rem;color:var(--muted);"><?php echo formatDate($cert['event_date']);?></div>
          </div>
          <a href="download_cert.php?result_id=<?php echo $cert['id'];?>" class="btn btn-primary btn-sm"><i class="fas fa-download"></i> Download</a>
        </div>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
  </div>
</div>
<?php include '../includes/footer.php';?>
