<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer']);
$page_title = 'Volunteers';
$uid = $_SESSION['user_id'];

// Update volunteer status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if (in_array($action, ['approved','rejected'])) {
        query("UPDATE volunteers SET status='$action' WHERE id=$id");
        $vol = fetchOne("SELECT v.participant_id, e.title FROM volunteers v JOIN events e ON v.event_id=e.id WHERE v.id=$id");
        if ($vol) addNotification($vol['participant_id'], 'Volunteer Application ' . ucfirst($action), 'Your volunteer application for "' . $vol['title'] . '" has been ' . $action . '.', $action==='approved'?'success':'warning');
        redirect(BASE_URL . '/organizer/volunteers.php?msg=Status+updated');
    }
}

$where = $_SESSION['role']==='admin' ? "" : "AND e.organizer_id=$uid";
$volunteers = fetchAll("SELECT v.*, e.title as event_title, u.full_name, u.email, u.department FROM volunteers v JOIN events e ON v.event_id=e.id JOIN users u ON v.participant_id=u.id WHERE 1=1 $where ORDER BY v.created_at DESC");

include '../includes/header.php';
$sidebar = $_SESSION['role']==='admin' ? '../admin/sidebar.php' : 'sidebar.php';
?>
<div class="layout">
  <div class="sidebar"><?php include $sidebar;?></div>
  <div class="main-content">
    <div class="page-header"><h1><i class="fas fa-hands-helping" style="color:var(--accent);"></i> Volunteers</h1><p>Manage event volunteers</p></div>

    <?php if(isset($_GET['msg'])):?><div class="alert alert-success"><?php echo sanitize($_GET['msg']);?></div><?php endif;?>

    <div class="card">
      <div class="table-container">
        <table>
          <thead><tr><th>Volunteer</th><th>Event</th><th>Task</th><th>Status</th><th>Applied</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($volunteers as $v):?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px;">
                <div class="avatar"><?php echo strtoupper(substr($v['full_name'],0,1));?></div>
                <div>
                  <div style="font-weight:600;font-size:0.88rem;"><?php echo htmlspecialchars($v['full_name']);?></div>
                  <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($v['department']??'');?></div>
                </div>
              </div>
            </td>
            <td style="font-size:0.85rem;"><?php echo htmlspecialchars(substr($v['event_title'],0,30));?></td>
            <td style="font-size:0.85rem;color:var(--muted);"><?php echo htmlspecialchars($v['task']??'General');?></td>
            <td><span class="badge badge-<?php echo $v['status']=='approved'?'success':($v['status']=='pending'?'warning':'danger');?>"><?php echo ucfirst($v['status']);?></span></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?php echo timeAgo($v['created_at']);?></td>
            <td>
              <?php if($v['status']==='pending'):?>
              <a href="volunteers.php?action=approved&id=<?php echo $v['id'];?>" class="btn btn-success btn-sm">Approve</a>
              <a href="volunteers.php?action=rejected&id=<?php echo $v['id'];?>" class="btn btn-danger btn-sm">Reject</a>
              <?php else:?>
              <span style="color:var(--muted);font-size:0.8rem;"><?php echo ucfirst($v['status']);?></span>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach;?>
          <?php if(empty($volunteers)):?><tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--muted);">No volunteers found</td></tr><?php endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php';?>
