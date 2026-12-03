<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('faculty');
$page_title = 'Faculty Dashboard';
$uid = $_SESSION['user_id'];

$my_events = fetchAll("SELECT e.*, ec.name as cat_name, u.full_name as org_name, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status!='cancelled') as reg_count FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id WHERE e.faculty_id=$uid ORDER BY e.event_date DESC");

$pending_events = fetchAll("SELECT e.*, u.full_name as org_name FROM events e LEFT JOIN users u ON e.organizer_id=u.id WHERE e.status='pending' ORDER BY e.created_at DESC LIMIT 5");

$stats = [
    'assigned_events' => count($my_events),
    'pending_approvals' => fetchOne("SELECT COUNT(*) as c FROM events WHERE status='pending'")['c'],
    'total_participants' => fetchOne("SELECT COUNT(*) as c FROM registrations r JOIN events e ON r.event_id=e.id WHERE e.faculty_id=$uid AND r.status='approved'")['c'],
];

// Handle event approval
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $eid = (int)$_GET['approve'];
    query("UPDATE events SET status='active' WHERE id=$eid");
    $ev = fetchOne("SELECT organizer_id, title FROM events WHERE id=$eid");
    if ($ev && $ev['organizer_id']) addNotification($ev['organizer_id'], 'Event Approved!', '"' . $ev['title'] . '" has been approved by faculty.', 'success');
    redirect(BASE_URL . '/faculty/dashboard.php?msg=Event+approved');
}

if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $eid = (int)$_GET['reject'];
    query("UPDATE events SET status='cancelled' WHERE id=$eid");
    redirect(BASE_URL . '/faculty/dashboard.php?msg=Event+rejected');
}

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar">
        <?php 
        $cur = basename($_SERVER['PHP_SELF']);
        $links = [
            'Overview'=>[['dashboard.php','fa-home','Dashboard']],
            'Events'=>[['my_events.php','fa-calendar','Assigned Events'],['approve_events.php','fa-check-circle','Approve Events']],
            'Reports'=>[['../admin/analytics.php','fa-chart-bar','Analytics']],
            'Account'=>[['profile.php','fa-user','Profile'],['../logout.php','fa-sign-out-alt','Logout']],
        ];
        foreach($links as $sec=>$ls):?>
        <div class="sidebar-section">
            <div class="sidebar-label"><?php echo $sec; ?></div>
            <?php foreach($ls as $l): ?>
            <a href="<?php echo $l[0]; ?>" class="sidebar-link <?php echo $cur==$l[0]?'active':''; ?>"><i class="fas <?php echo $l[1]; ?>"></i> <?php echo $l[2]; ?></a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Faculty Dashboard 👩‍🏫</h1>
            <p>Coordinate and oversee college events</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card blue"><div class="stat-icon">🎪</div><div class="stat-number"><?php echo $stats['assigned_events']; ?></div><div class="stat-label">Assigned Events</div></div>
            <div class="stat-card pink"><div class="stat-icon">⏳</div><div class="stat-number"><?php echo $stats['pending_approvals']; ?></div><div class="stat-label">Pending Approvals</div></div>
            <div class="stat-card green"><div class="stat-icon">👥</div><div class="stat-number"><?php echo $stats['total_participants']; ?></div><div class="stat-label">Total Participants</div></div>
        </div>
        
        <?php if(!empty($pending_events)): ?>
        <div class="card" style="border:1px solid rgba(255,209,102,0.3);">
            <div class="card-header">
                <div class="card-title">⏳ Events Awaiting Approval</div>
                <span class="badge badge-warning"><?php echo count($pending_events); ?> Pending</span>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Event</th><th>Organizer</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($pending_events as $ev): ?>
                    <tr>
                        <td>
                            <a href="../event_detail.php?id=<?php echo $ev['id']; ?>" style="font-weight:600;color:var(--text);"><?php echo htmlspecialchars($ev['title']); ?></a>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($ev['venue']??''); ?></div>
                        </td>
                        <td style="font-size:0.85rem;"><?php echo htmlspecialchars($ev['org_name']??'N/A'); ?></td>
                        <td style="font-size:0.85rem;"><?php echo formatDate($ev['event_date']); ?></td>
                        <td>
                            <a href="dashboard.php?approve=<?php echo $ev['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve this event?')">Approve</a>
                            <a href="dashboard.php?reject=<?php echo $ev['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this event?')">Reject</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card" style="margin-top:1.5rem;">
            <div class="card-header">
                <div class="card-title">My Assigned Events</div>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Event</th><th>Organizer</th><th>Date</th><th>Registrations</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach($my_events as $ev): ?>
                    <tr>
                        <td>
                            <a href="../event_detail.php?id=<?php echo $ev['id']; ?>" style="font-weight:600;color:var(--text);"><?php echo htmlspecialchars($ev['title']); ?></a>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($ev['cat_name']??''); ?></div>
                        </td>
                        <td style="font-size:0.85rem;"><?php echo htmlspecialchars($ev['org_name']??'N/A'); ?></td>
                        <td style="font-size:0.85rem;"><?php echo formatDate($ev['event_date']); ?></td>
                        <td><span style="font-weight:700;"><?php echo $ev['reg_count']; ?></span><span style="color:var(--muted);">/<?php echo $ev['max_participants']; ?></span></td>
                        <td><span class="badge badge-<?php echo $ev['status']=='active'?'success':($ev['status']=='pending'?'warning':($ev['status']=='completed'?'info':'danger')); ?>"><?php echo ucfirst($ev['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($my_events)): ?><tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--muted);">No events assigned to you yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
