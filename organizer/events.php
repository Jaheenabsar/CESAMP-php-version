<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('organizer');
$page_title = 'My Events';
$uid = $_SESSION['user_id'];

$events = fetchAll("SELECT e.*, ec.name as cat_name, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status!='cancelled') as reg_count FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE e.organizer_id=$uid ORDER BY e.created_at DESC");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:start;">
            <div><h1>My Events</h1><p>Events you have created and are managing</p></div>
            <a href="create_event.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create New</a>
        </div>
        
        <div class="card">
            <div class="table-container">
                <table>
                    <thead><tr><th>Event</th><th>Date</th><th>Registrations</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($events as $ev): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;"><?php echo htmlspecialchars($ev['title']); ?></div>
                            <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($ev['cat_name']??''); ?> | <?php echo htmlspecialchars($ev['venue']??'TBA'); ?></div>
                        </td>
                        <td><?php echo formatDate($ev['event_date']); ?></td>
                        <td>
                            <span style="font-weight:700;"><?php echo $ev['reg_count']; ?></span>
                            <span style="color:var(--muted);">/<?php echo $ev['max_participants']; ?></span>
                            <?php $pct = $ev['max_participants']>0?($ev['reg_count']/$ev['max_participants'])*100:0; ?>
                            <div style="background:var(--dark2);border-radius:3px;height:4px;margin-top:4px;"><div style="width:<?php echo $pct; ?>%;background:var(--primary);height:100%;border-radius:3px;"></div></div>
                        </td>
                        <td><span class="badge badge-<?php echo $ev['status']=='active'?'success':($ev['status']=='pending'?'warning':'secondary'); ?>"><?php echo ucfirst($ev['status']); ?></span></td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <a href="registrations.php?event_id=<?php echo $ev['id']; ?>" class="btn btn-info btn-sm"><i class="fas fa-users"></i></a>
                                <a href="create_event.php?id=<?php echo $ev['id']; ?>" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></a>
                                <a href="attendance.php?event_id=<?php echo $ev['id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-clipboard-check"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($events)): ?><tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--muted);">No events yet. <a href="create_event.php" style="color:var(--primary);">Create one</a></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
