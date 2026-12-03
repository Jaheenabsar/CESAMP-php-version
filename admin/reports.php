<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Reports';

// CSV Export
if (isset($_GET['export'])) {
    $type = sanitize($_GET['export']);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($type === 'registrations') {
        fputcsv($out, ['Reg No', 'Participant', 'Email', 'Event', 'Status', 'Payment', 'Amount', 'Date']);
        $rows = fetchAll("SELECT r.reg_number, u.full_name, u.email, e.title, r.status, r.payment_status, r.payment_amount, r.registered_at FROM registrations r JOIN users u ON r.participant_id=u.id JOIN events e ON r.event_id=e.id ORDER BY r.registered_at DESC");
        foreach ($rows as $row) fputcsv($out, [$row['reg_number'],$row['full_name'],$row['email'],$row['title'],$row['status'],$row['payment_status'],$row['payment_amount'],$row['registered_at']]);
    } elseif ($type === 'users') {
        fputcsv($out, ['Name', 'Email', 'Role', 'Department', 'Phone', 'Status', 'Joined']);
        $rows = fetchAll("SELECT full_name, email, role, department, phone, is_approved, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC");
        foreach ($rows as $row) fputcsv($out, [$row['full_name'],$row['email'],$row['role'],$row['department'],$row['phone'],$row['is_approved']?'Active':'Pending',$row['created_at']]);
    } elseif ($type === 'events') {
        fputcsv($out, ['Title', 'Category', 'Type', 'Date', 'Venue', 'Max Participants', 'Registered', 'Fees', 'Status']);
        $rows = fetchAll("SELECT e.title, ec.name as cat, e.event_type, e.event_date, e.venue, e.max_participants, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status!='cancelled') as reg_count, e.fees, e.status FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id ORDER BY e.event_date DESC");
        foreach ($rows as $row) fputcsv($out, [$row['title'],$row['cat'],$row['event_type'],$row['event_date'],$row['venue'],$row['max_participants'],$row['reg_count'],$row['fees'],$row['status']]);
    } elseif ($type === 'attendance') {
        fputcsv($out, ['Participant', 'Event', 'Check-in Time', 'Method']);
        $rows = fetchAll("SELECT u.full_name, e.title, a.check_in_time, a.method FROM attendance a JOIN users u ON a.participant_id=u.id JOIN events e ON a.event_id=e.id ORDER BY a.check_in_time DESC");
        foreach ($rows as $row) fputcsv($out, [$row['full_name'],$row['title'],$row['check_in_time'],$row['method']]);
    }
    fclose($out);
    exit();
}

$summary = [
    'events'       => fetchOne("SELECT COUNT(*) as c FROM events")['c'],
    'participants' => fetchOne("SELECT COUNT(*) as c FROM users WHERE role='participant'")['c'],
    'registrations'=> fetchOne("SELECT COUNT(*) as c FROM registrations")['c'],
    'revenue'      => fetchOne("SELECT COALESCE(SUM(payment_amount),0) as s FROM registrations WHERE payment_status='paid'")['s'],
];

include '../includes/header.php';
?>
<div class="layout">
  <div class="sidebar"><?php include 'sidebar.php';?></div>
  <div class="main-content">
    <div class="page-header"><h1>📄 Reports & Exports</h1><p>Download system data as CSV files</p></div>

    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:1.5rem;">
      <?php
      $exports = [
        ['registrations','fa-ticket-alt','var(--primary)','Registrations Report','All event registrations with payment status','Download Registrations'],
        ['users','fa-users','var(--secondary)','Users Report','All registered users by role and department','Download Users'],
        ['events','fa-calendar','var(--accent)','Events Report','All events with registration counts','Download Events'],
        ['attendance','fa-clipboard-check','var(--warning)','Attendance Report','Attendance records across all events','Download Attendance'],
      ];
      foreach($exports as $ex):?>
      <div class="card" style="border:1px solid rgba(255,255,255,0.05);">
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1rem;">
          <div style="width:48px;height:48px;background:<?php echo $ex[2];?>22;border-radius:12px;display:flex;align-items:center;justify-content:center;">
            <i class="fas <?php echo $ex[1];?>" style="color:<?php echo $ex[2];?>;font-size:1.3rem;"></i>
          </div>
          <div>
            <div style="font-weight:700;"><?php echo $ex[3];?></div>
            <div style="font-size:0.82rem;color:var(--muted);"><?php echo $ex[4];?></div>
          </div>
        </div>
        <a href="reports.php?export=<?php echo $ex[0];?>" class="btn btn-outline" style="width:100%;justify-content:center;">
          <i class="fas fa-download"></i> <?php echo $ex[5];?> (CSV)
        </a>
      </div>
      <?php endforeach;?>
    </div>

    <!-- Summary -->
    <div class="card" style="margin-top:1.5rem;">
      <div class="card-title" style="margin-bottom:1.5rem;">Quick Summary</div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;text-align:center;">
        <div style="padding:1.5rem;background:var(--dark2);border-radius:12px;">
          <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--primary);"><?php echo $summary['events'];?></div>
          <div style="font-size:0.85rem;color:var(--muted);">Total Events</div>
        </div>
        <div style="padding:1.5rem;background:var(--dark2);border-radius:12px;">
          <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--secondary);"><?php echo $summary['participants'];?></div>
          <div style="font-size:0.85rem;color:var(--muted);">Participants</div>
        </div>
        <div style="padding:1.5rem;background:var(--dark2);border-radius:12px;">
          <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--accent);"><?php echo $summary['registrations'];?></div>
          <div style="font-size:0.85rem;color:var(--muted);">Registrations</div>
        </div>
        <div style="padding:1.5rem;background:var(--dark2);border-radius:12px;">
          <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--warning);">₹<?php echo number_format($summary['revenue']);?></div>
          <div style="font-size:0.85rem;color:var(--muted);">Revenue</div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php';?>
