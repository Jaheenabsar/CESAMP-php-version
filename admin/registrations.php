<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Registrations';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if (in_array($action, ['approved','rejected','cancelled'])) {
        query("UPDATE registrations SET status='$action' WHERE id=$id");
        $reg = fetchOne("SELECT r.*, u.full_name, e.title FROM registrations r JOIN users u ON r.participant_id=u.id JOIN events e ON r.event_id=e.id WHERE r.id=$id");
        if ($reg) addNotification($reg['participant_id'], 'Registration ' . ucfirst($action), 'Your registration for "' . $reg['title'] . '" has been ' . $action . '.', $action==='approved'?'success':'warning');
        redirect(BASE_URL . '/admin/registrations.php?msg=Registration+updated');
    }
}

$event_filter = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$where = $event_filter ? "WHERE r.event_id=$event_filter" : "";

$regs = fetchAll("SELECT r.*, e.title as event_title, u.full_name as p_name, u.email as p_email, u.department FROM registrations r JOIN events e ON r.event_id=e.id JOIN users u ON r.participant_id=u.id $where ORDER BY r.registered_at DESC");
$events_list = fetchAll("SELECT id, title FROM events ORDER BY title");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1>All Registrations</h1>
            <p>View and manage participant registrations</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center;">
            <select onchange="location='registrations.php?event_id='+this.value" style="width:250px;">
                <option value="">All Events</option>
                <?php foreach($events_list as $ev): ?>
                <option value="<?php echo $ev['id']; ?>" <?php echo $event_filter==$ev['id']?'selected':''; ?>><?php echo htmlspecialchars($ev['title']); ?></option>
                <?php endforeach; ?>
            </select>
            <div style="margin-left:auto;color:var(--muted);font-size:0.9rem;"><?php echo count($regs); ?> registration(s)</div>
        </div>
        
        <div class="card">
            <div class="table-container">
                <table>
                    <thead><tr><th>Reg No.</th><th>Participant</th><th>Event</th><th>Status</th><th>Payment</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($regs as $r): ?>
                    <tr>
                        <td style="font-size:0.8rem;font-family:monospace;color:var(--accent);"><?php echo htmlspecialchars($r['reg_number']); ?></td>
                        <td>
                            <div style="font-weight:600;"><?php echo htmlspecialchars($r['p_name']); ?></div>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($r['department']??''); ?></div>
                        </td>
                        <td style="font-size:0.88rem;"><?php echo htmlspecialchars(substr($r['event_title'],0,35)); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $r['status']=='approved'?'success':($r['status']=='pending'?'warning':($r['status']=='waitlist'?'info':'danger')); ?>">
                                <?php echo ucfirst($r['status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $r['payment_status']=='paid'?'success':($r['payment_status']=='free'?'info':'warning'); ?>">
                                <?php echo ucfirst($r['payment_status']); ?>
                                <?php echo $r['payment_amount']>0?' ₹'.$r['payment_amount']:''; ?>
                            </span>
                        </td>
                        <td style="font-size:0.8rem;color:var(--muted);"><?php echo timeAgo($r['registered_at']); ?></td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <?php if($r['status']==='pending'): ?>
                                <a href="registrations.php?action=approved&id=<?php echo $r['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                <a href="registrations.php?action=rejected&id=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm">Reject</a>
                                <?php endif; ?>
                                <a href="registrations.php?action=cancelled&id=<?php echo $r['id']; ?>" class="btn btn-outline btn-sm" onclick="return confirm('Cancel this registration?')">Cancel</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($regs)): ?><tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--muted);">No registrations found</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
