<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'My Attendance';
$uid = $_SESSION['user_id'];

$attendance = fetchAll("SELECT a.*, e.title, e.event_date, e.venue, ec.name as cat_name FROM attendance a JOIN events e ON a.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE a.participant_id=$uid ORDER BY a.check_in_time DESC");

$total_reg = fetchOne("SELECT COUNT(*) as c FROM registrations WHERE participant_id=$uid AND status='approved'")['c'];
$total_attended = count($attendance);
$rate = $total_reg > 0 ? round(($total_attended/$total_reg)*100) : 0;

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
      <h1>📋 My Attendance</h1>
      <p>Track your event attendance history</p>
    </div>

    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:2rem;">
      <div class="stat-card blue"><div class="stat-icon">📅</div><div class="stat-number"><?php echo $total_reg;?></div><div class="stat-label">Events Registered</div></div>
      <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-number"><?php echo $total_attended;?></div><div class="stat-label">Events Attended</div></div>
      <div class="stat-card purple">
        <div class="stat-icon">📊</div>
        <div class="stat-number"><?php echo $rate;?>%</div>
        <div class="stat-label">Attendance Rate</div>
      </div>
    </div>

    <div class="card">
      <div class="card-title" style="margin-bottom:1.5rem;">Attendance History</div>
      <?php if(empty($attendance)):?>
      <div style="text-align:center;padding:2rem;color:var(--muted);">
        <i class="fas fa-clipboard" style="font-size:2.5rem;opacity:0.3;margin-bottom:1rem;"></i>
        <p>No attendance records found.</p>
      </div>
      <?php else:?>
      <div class="table-container">
        <table>
          <thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Check-in Time</th><th>Method</th></tr></thead>
          <tbody>
          <?php foreach($attendance as $a):?>
          <tr>
            <td>
              <div style="font-weight:600;"><?php echo htmlspecialchars($a['title']);?></div>
              <?php if($a['cat_name']):?><div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($a['cat_name']);?></div><?php endif;?>
            </td>
            <td style="font-size:0.85rem;"><?php echo formatDate($a['event_date']);?></td>
            <td style="font-size:0.85rem;color:var(--muted);"><?php echo htmlspecialchars($a['venue']??'N/A');?></td>
            <td style="font-size:0.85rem;color:var(--accent);"><?php echo date('h:i A', strtotime($a['check_in_time']));?></td>
            <td><span class="badge badge-<?php echo $a['method']=='qr'?'success':'info';?>"><?php echo strtoupper($a['method']);?></span></td>
          </tr>
          <?php endforeach;?>
          </tbody>
        </table>
      </div>
      <?php endif;?>
    </div>
  </div>
</div>
<?php include '../includes/footer.php';?>
