<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Manage Users';

// Approve/reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = sanitize($_GET['action']);
    if ($action === 'approve') {
        query("UPDATE users SET is_approved=1 WHERE id=$id");
        $user = fetchOne("SELECT * FROM users WHERE id=$id");
        addNotification($id, 'Account Approved!', 'Your account has been approved. You can now login.', 'success', BASE_URL.'/login.php');
        redirect(BASE_URL . '/admin/users.php?msg=User+approved');
    } elseif ($action === 'reject') {
        query("UPDATE users SET is_active=0 WHERE id=$id");
        redirect(BASE_URL . '/admin/users.php?msg=User+rejected');
    } elseif ($action === 'delete') {
        query("DELETE FROM users WHERE id=$id AND role != 'admin'");
        redirect(BASE_URL . '/admin/users.php?msg=User+deleted');
    } elseif ($action === 'toggle') {
        query("UPDATE users SET is_active = NOT is_active WHERE id=$id");
        redirect(BASE_URL . '/admin/users.php?msg=User+status+updated');
    }
}

$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';

$where = "WHERE role != 'admin'";
if ($filter === 'pending') $where .= " AND is_approved=0 AND is_active=1";
if ($role_filter) $where .= " AND role='$role_filter'";
if ($search) $where .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%')";

$users = fetchAll("SELECT * FROM users $where ORDER BY created_at DESC");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1>Manage Users</h1>
            <p>Approve, manage and oversee all system users</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <!-- Filters -->
        <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center;">
            <a href="users.php" class="btn <?php echo !$filter&&!$role_filter?'btn-primary':'btn-outline'; ?> btn-sm">All</a>
            <a href="users.php?filter=pending" class="btn <?php echo $filter=='pending'?'btn-primary':'btn-outline'; ?> btn-sm">Pending</a>
            <?php foreach(['participant','organizer','faculty','judge'] as $r): ?>
            <a href="users.php?role=<?php echo $r; ?>" class="btn <?php echo $role_filter==$r?'btn-primary':'btn-outline'; ?> btn-sm"><?php echo ucfirst($r); ?></a>
            <?php endforeach; ?>
            <form method="GET" style="display:flex;gap:0.5rem;margin-left:auto;">
                <input type="text" name="q" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>" style="width:200px;">
                <button type="submit" class="btn btn-outline btn-sm">Search</button>
            </form>
        </div>
        
        <div class="card">
            <div class="table-container">
                <table>
                    <thead><tr><th>User</th><th>Role</th><th>Department</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="avatar"><?php echo strtoupper(substr($u['full_name'],0,1)); ?></div>
                                <div>
                                    <div style="font-weight:600;"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                    <div style="font-size:0.78rem;color:var(--muted);"><?php echo htmlspecialchars($u['email']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-primary"><?php echo ucfirst($u['role']); ?></span></td>
                        <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($u['department']??'N/A'); ?></td>
                        <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($u['phone']??'N/A'); ?></td>
                        <td>
                            <?php if(!$u['is_active']): ?>
                            <span class="badge badge-danger">Disabled</span>
                            <?php elseif(!$u['is_approved']): ?>
                            <span class="badge badge-warning">Pending</span>
                            <?php else: ?>
                            <span class="badge badge-success">Active</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.8rem;color:var(--muted);"><?php echo formatDate($u['created_at']); ?></td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <?php if(!$u['is_approved'] && $u['is_active']): ?>
                                <a href="users.php?action=approve&id=<?php echo $u['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                <a href="users.php?action=reject&id=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this user?')">Reject</a>
                                <?php else: ?>
                                <a href="users.php?action=toggle&id=<?php echo $u['id']; ?>" class="btn btn-warning btn-sm"><?php echo $u['is_active']?'Disable':'Enable'; ?></a>
                                <?php endif; ?>
                                <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete this user?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($users)): ?><tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--muted);">No users found</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
