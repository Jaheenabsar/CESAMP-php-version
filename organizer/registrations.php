<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('organizer');
$page_title = 'Registrations';
$uid = $_SESSION['user_id'];

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if (in_array($action, ['approved','rejected'])) {
        query("UPDATE registrations SET status='$action' WHERE id=$id");
        $reg = fetchOne("SELECT r.participant_id, e.title FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.id=$id");
        if ($reg) addNotification($reg['participant_id'], 'Registration ' . ucfirst($action), 'Your registration for "' . $reg['title'] . '" has been ' . $action . '.', $action==='approved'?'success':'warning');
        redirect(BASE_URL . '/organizer/registrations.php?msg=Updated');
    }
}

$event_filter = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$my_events = fetchAll("SELECT id, title FROM events WHERE organizer_id=$uid ORDER BY event_date DESC");

$where = "WHERE e.organizer_id=$uid";
if ($event_filter) $where .= " AND r.event_id=$event_filter";

$regs = fetchAll("SELECT r.*, e.title as event_title, u.full_name as p_name, u.email as p_email, u.department FROM registrations r JOIN events e ON r.event_id=e.id JOIN users u ON r.participant_id=u.id $where ORDER BY r.registered_at DESC");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header"><h1>Registrations</h1><p>Manage participant registrations for your events</p></div>
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success">Updated successfully</div><?php endif; ?>
        
        <div style="margin-bottom:1.5rem;">
            <select onchange="location='registrations.php?event_id='+this.value" style="width:300px;">
                <option value="">All My Events</option>
                <?php foreach($my_events as $ev): ?>
                <option value="<?php echo $ev['id']; ?>" <?php echo $event_filter==$ev['id']?'selected':''; ?>><?php echo htmlspecialchars($ev['title']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="card">
            <div style="margin-bottom:1rem;color:var(--muted);font-size:0.9rem;"><?php echo count($regs); ?> registration(s)</div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Participant</th><th>Event</th><th>Reg No.</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($regs as $r): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="avatar"><?php echo strtoupper(substr($r['p_name'],0,1)); ?></div>
                                <div>
                                    <div style="font-weight:600;font-size:0.88rem;"><?php echo htmlspecialchars($r['p_name']); ?></div>
                                    <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($r['department']??''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:0.85rem;"><?php echo htmlspecialchars(substr($r['event_title'],0,30)); ?></td>
                        <td style="font-size:0.75rem;font-family:monospace;color:var(--accent);"><?php echo htmlspecialchars($r['reg_number']); ?></td>
                        <td><span class="badge badge-<?php echo $r['status']=='approved'?'success':($r['status']=='pending'?'warning':($r['status']=='waitlist'?'info':'danger')); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                        <td style="font-size:0.8rem;color:var(--muted);"><?php echo timeAgo($r['registered_at']); ?></td>
                        <td>
                            <?php if($r['status']==='pending'): ?>
                            <a href="registrations.php?action=approved&id=<?php echo $r['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                            <a href="registrations.php?action=rejected&id=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm">Reject</a>
                            <?php else: ?>
                            <span style="color:var(--muted);font-size:0.8rem;">No action</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($regs)): ?><tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--muted);">No registrations found</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
