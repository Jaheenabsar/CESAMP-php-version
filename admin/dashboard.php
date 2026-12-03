<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Admin Dashboard';

$stats = [
    'total_events' => fetchOne("SELECT COUNT(*) as c FROM events")['c'],
    'active_events' => fetchOne("SELECT COUNT(*) as c FROM events WHERE status='active'")['c'],
    'total_users' => fetchOne("SELECT COUNT(*) as c FROM users WHERE role != 'admin'")['c'],
    'participants' => fetchOne("SELECT COUNT(*) as c FROM users WHERE role='participant'")['c'],
    'organizers' => fetchOne("SELECT COUNT(*) as c FROM users WHERE role='organizer'")['c'],
    'total_reg' => fetchOne("SELECT COUNT(*) as c FROM registrations WHERE status != 'cancelled'")['c'],
    'pending_approvals' => fetchOne("SELECT COUNT(*) as c FROM users WHERE is_approved=0")['c'],
    'revenue' => fetchOne("SELECT COALESCE(SUM(payment_amount),0) as s FROM registrations WHERE payment_status='paid'")['s'],
];

$recent_regs = fetchAll("SELECT r.*, e.title as event_title, u.full_name as p_name FROM registrations r JOIN events e ON r.event_id=e.id JOIN users u ON r.participant_id=u.id ORDER BY r.registered_at DESC LIMIT 8");
$recent_events = fetchAll("SELECT e.*, ec.name as cat_name, u.full_name as org_name FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id ORDER BY e.created_at DESC LIMIT 5");
$pending_users = fetchAll("SELECT * FROM users WHERE is_approved=0 ORDER BY created_at DESC LIMIT 5");

// Category stats
$cat_stats = fetchAll("SELECT ec.name, ec.color, COUNT(e.id) as count FROM event_categories ec LEFT JOIN events e ON ec.id=e.category_id GROUP BY ec.id ORDER BY count DESC");

include '../includes/header.php';
?>
<div class="layout">
    <!-- SIDEBAR -->
    <div class="sidebar">
        <?php include 'sidebar.php'; ?>
    </div>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-tachometer-alt" style="color:var(--primary);"></i> Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Here's what's happening.</p>
        </div>
        
        <?php if($stats['pending_approvals'] > 0): ?>
        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> <strong><?php echo $stats['pending_approvals']; ?> account(s)</strong> pending approval. <a href="users.php?filter=pending" style="color:inherit;font-weight:700;text-decoration:underline;">Review now →</a></div>
        <?php endif; ?>
        
        <!-- STATS -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">🎪</div>
                <div class="stat-number"><?php echo $stats['total_events']; ?></div>
                <div class="stat-label">Total Events</div>
                <div style="font-size:0.75rem;color:var(--info);margin-top:4px;"><?php echo $stats['active_events']; ?> active</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
                <div style="font-size:0.75rem;color:var(--primary);margin-top:4px;"><?php echo $stats['organizers']; ?> organizers</div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">🎫</div>
                <div class="stat-number"><?php echo $stats['total_reg']; ?></div>
                <div class="stat-label">Registrations</div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon">💰</div>
                <div class="stat-number">₹<?php echo number_format($stats['revenue']); ?></div>
                <div class="stat-label">Revenue</div>
            </div>
        </div>
        
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;">
            <!-- Recent Registrations -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Recent Registrations</div>
                    <a href="<?php echo BASE_URL; ?>/admin/registrations.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Participant</th><th>Event</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach($recent_regs as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['p_name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($r['event_title'],0,30)); ?></td>
                            <td><span class="badge badge-<?php echo $r['status']=='approved'?'success':($r['status']=='pending'?'warning':'danger'); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                            <td style="color:var(--muted);font-size:0.8rem;"><?php echo timeAgo($r['registered_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($recent_regs)): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);">No registrations yet</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Category Stats + Pending Users -->
            <div>
                <div class="card">
                    <div class="card-title" style="margin-bottom:1rem;">Events by Category</div>
                    <?php foreach($cat_stats as $cs): ?>
                    <div style="margin-bottom:1rem;">
                        <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px;">
                            <span><?php echo htmlspecialchars($cs['name']); ?></span>
                            <span style="color:var(--muted);"><?php echo $cs['count']; ?></span>
                        </div>
                        <?php $pct = $stats['total_events'] > 0 ? ($cs['count']/$stats['total_events'])*100 : 0; ?>
                        <div style="background:var(--dark2);border-radius:4px;height:6px;"><div style="width:<?php echo $pct; ?>%;background:<?php echo $cs['color']??'var(--primary)'; ?>;height:100%;border-radius:4px;"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if(!empty($pending_users)): ?>
                <div class="card">
                    <div class="card-header"><div class="card-title">Pending Approvals</div><a href="users.php?filter=pending" class="btn btn-warning btn-sm"><?php echo count($pending_users); ?> Pending</a></div>
                    <?php foreach($pending_users as $pu): ?>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--border);">
                        <div class="avatar"><?php echo strtoupper(substr($pu['full_name'],0,1)); ?></div>
                        <div style="flex:1;">
                            <div style="font-size:0.88rem;font-weight:600;"><?php echo htmlspecialchars($pu['full_name']); ?></div>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo ucfirst($pu['role']); ?></div>
                        </div>
                        <a href="approve_user.php?id=<?php echo $pu['id']; ?>&action=approve" class="btn btn-success btn-sm">✓</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Events -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Recent Events</div>
                <div style="display:flex;gap:0.5rem;">
                    <a href="create_event.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Create Event</a>
                    <a href="events.php" class="btn btn-outline btn-sm">Manage All</a>
                </div>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Event</th><th>Category</th><th>Date</th><th>Organizer</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($recent_events as $ev): ?>
                    <tr>
                        <td><a href="<?php echo BASE_URL; ?>/event_detail.php?id=<?php echo $ev['id']; ?>" style="color:var(--text);font-weight:600;"><?php echo htmlspecialchars($ev['title']); ?></a></td>
                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($ev['cat_name']??'General'); ?></span></td>
                        <td style="font-size:0.85rem;"><?php echo formatDate($ev['event_date']); ?></td>
                        <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($ev['org_name']??'N/A'); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $ev['status']=='active'?'success':
                                    ($ev['status']=='pending'?'warning':
                                    ($ev['status']=='completed'?'info':'danger')); 
                            ?>"><?php echo ucfirst($ev['status']); ?></span>
                        </td>
                        <td>
                            <a href="edit_event.php?id=<?php echo $ev['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                            <a href="toggle_event.php?id=<?php echo $ev['id']; ?>" class="btn btn-warning btn-sm btn-sm">Toggle</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
