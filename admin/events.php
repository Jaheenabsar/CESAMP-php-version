<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Manage Events';

// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $ev = fetchOne("SELECT status FROM events WHERE id=$id");
    $new_status = $ev['status'] === 'active' ? 'draft' : 'active';
    query("UPDATE events SET status='$new_status' WHERE id=$id");
    redirect(BASE_URL . '/admin/events.php?msg=Event+status+updated');
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    query("DELETE FROM events WHERE id=$id");
    redirect(BASE_URL . '/admin/events.php?msg=Event+deleted');
}

$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : '';
$where = $filter ? "WHERE e.status='$filter'" : "";

$events = fetchAll("SELECT e.*, ec.name as cat_name, u.full_name as org_name, 
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status!='cancelled') as reg_count
    FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id
    $where ORDER BY e.created_at DESC");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1>Manage Events</h1>
                <p>Create, edit and control all college events</p>
            </div>
            <a href="create_event.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Event</a>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <!-- Filter Tabs -->
        <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <?php foreach([''=>'All','active'=>'Active','pending'=>'Pending','draft'=>'Draft','completed'=>'Completed','cancelled'=>'Cancelled'] as $f => $label): ?>
            <a href="events.php?filter=<?php echo $f; ?>" class="btn <?php echo $filter==$f?'btn-primary':'btn-outline'; ?> btn-sm"><?php echo $label; ?></a>
            <?php endforeach; ?>
        </div>
        
        <div class="card">
            <div class="table-container">
                <table>
                    <thead><tr><th>Event</th><th>Category</th><th>Date</th><th>Venue</th><th>Registrations</th><th>Organizer</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($events as $ev): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;"><?php echo htmlspecialchars($ev['title']); ?></div>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo ucfirst($ev['event_type']); ?> | <?php echo $ev['fees']>0?'₹'.$ev['fees']:'Free'; ?></div>
                        </td>
                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($ev['cat_name']??'General'); ?></span></td>
                        <td style="font-size:0.85rem;"><?php echo formatDate($ev['event_date']); ?></td>
                        <td style="font-size:0.85rem;color:var(--muted);"><?php echo htmlspecialchars(substr($ev['venue']??'TBA',0,25)); ?></td>
                        <td>
                            <span style="font-weight:600;"><?php echo $ev['reg_count']; ?></span><span style="color:var(--muted);">/<?php echo $ev['max_participants']; ?></span>
                        </td>
                        <td style="font-size:0.85rem;color:var(--muted);"><?php echo htmlspecialchars($ev['org_name']??'N/A'); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $ev['status']=='active'?'success':($ev['status']=='pending'?'warning':($ev['status']=='completed'?'info':'secondary')); ?>">
                                <?php echo ucfirst($ev['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <a href="<?php echo BASE_URL; ?>/event_detail.php?id=<?php echo $ev['id']; ?>" class="btn btn-outline btn-sm" title="View"><i class="fas fa-eye"></i></a>
                                <a href="edit_event.php?id=<?php echo $ev['id']; ?>" class="btn btn-info btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                <a href="events.php?toggle=1&id=<?php echo $ev['id']; ?>" class="btn btn-warning btn-sm" title="Toggle Status" onclick="return confirm('Toggle event status?')"><i class="fas fa-toggle-on"></i></a>
                                <a href="events.php?delete=1&id=<?php echo $ev['id']; ?>" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Delete this event? This cannot be undone.')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($events)): ?><tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--muted);">No events found</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
