<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('organizer');
$page_title = 'Organizer Dashboard';

$uid = $_SESSION['user_id'];

$stats = [
    'my_events' => fetchOne("SELECT COUNT(*) as c FROM events WHERE organizer_id=$uid")['c'],
    'active_events' => fetchOne("SELECT COUNT(*) as c FROM events WHERE organizer_id=$uid AND status='active'")['c'],
    'total_reg' => fetchOne("SELECT COUNT(*) as c FROM registrations r JOIN events e ON r.event_id=e.id WHERE e.organizer_id=$uid AND r.status !='cancelled'")['c'],
    'pending_reg' => fetchOne("SELECT COUNT(*) as c FROM registrations r JOIN events e ON r.event_id=e.id WHERE e.organizer_id=$uid AND r.status='pending'")['c'],
];

$my_events = fetchAll("SELECT e.*, ec.name as cat_name, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status!='cancelled') as reg_count FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE e.organizer_id=$uid ORDER BY e.created_at DESC LIMIT 5");
$recent_regs = fetchAll("SELECT r.*, e.title as event_title, u.full_name as p_name FROM registrations r JOIN events e ON r.event_id=e.id JOIN users u ON r.participant_id=u.id WHERE e.organizer_id=$uid ORDER BY r.registered_at DESC LIMIT 6");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1>Organizer Dashboard 🎤</h1>
                <p>Manage your events and participants</p>
            </div>
            <a href="create_event.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Event</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card blue"><div class="stat-icon">🎪</div><div class="stat-number"><?php echo $stats['my_events']; ?></div><div class="stat-label">My Events</div></div>
            <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-number"><?php echo $stats['active_events']; ?></div><div class="stat-label">Active Events</div></div>
            <div class="stat-card purple"><div class="stat-icon">👥</div><div class="stat-number"><?php echo $stats['total_reg']; ?></div><div class="stat-label">Total Registrations</div></div>
            <div class="stat-card pink"><div class="stat-icon">⏳</div><div class="stat-number"><?php echo $stats['pending_reg']; ?></div><div class="stat-label">Pending Approvals</div></div>
        </div>
        
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">My Events</div>
                    <a href="events.php" class="btn btn-outline btn-sm">Manage All</a>
                </div>
                <?php foreach($my_events as $ev): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);">
                    <div>
                        <div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($ev['title']); ?></div>
                        <div style="font-size:0.78rem;color:var(--muted);"><?php echo formatDate($ev['event_date']); ?> | <?php echo $ev['reg_count']; ?>/<?php echo $ev['max_participants']; ?> registered</div>
                    </div>
                    <span class="badge badge-<?php echo $ev['status']=='active'?'success':($ev['status']=='pending'?'warning':'secondary'); ?>"><?php echo ucfirst($ev['status']); ?></span>
                </div>
                <?php endforeach; ?>
                <?php if(empty($my_events)): ?><p style="color:var(--muted);text-align:center;padding:1rem;">No events created yet</p><?php endif; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Recent Registrations</div>
                    <a href="registrations.php" class="btn btn-outline btn-sm">All</a>
                </div>
                <?php foreach($recent_regs as $r): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">
                    <div class="avatar"><?php echo strtoupper(substr($r['p_name'],0,1)); ?></div>
                    <div style="flex:1;">
                        <div style="font-size:0.88rem;font-weight:600;"><?php echo htmlspecialchars($r['p_name']); ?></div>
                        <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars(substr($r['event_title'],0,30)); ?></div>
                    </div>
                    <span class="badge badge-<?php echo $r['status']=='approved'?'success':($r['status']=='pending'?'warning':'danger'); ?>"><?php echo ucfirst($r['status']); ?></span>
                </div>
                <?php endforeach; ?>
                <?php if(empty($recent_regs)): ?><p style="color:var(--muted);text-align:center;padding:1rem;">No registrations yet</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
