<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer','faculty']);
$page_title = 'Announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $message = sanitize($_POST['message']);
    $event_id = (int)$_POST['event_id'];
    $target_role = sanitize($_POST['target_role']);
    
    query("INSERT INTO announcements (event_id, title, message, posted_by, target_role) VALUES ('" . ($event_id?:'NULL') . "','$title','$message','{$_SESSION['user_id']}','$target_role')");
    
    // Send notifications to relevant users
    $role_where = $target_role === 'all' ? "" : "AND role='$target_role'";
    $notif_users = fetchAll("SELECT id FROM users WHERE is_approved=1 AND is_active=1 $role_where");
    foreach($notif_users as $nu) {
        addNotification($nu['id'], $title, $message, 'info');
    }
    
    redirect(BASE_URL . '/admin/announcements.php?msg=Announcement+posted');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    query("DELETE FROM announcements WHERE id=$id");
    redirect(BASE_URL . '/admin/announcements.php?msg=Announcement+deleted');
}

$announcements = fetchAll("SELECT a.*, e.title as event_title, u.full_name as posted_by_name FROM announcements a LEFT JOIN events e ON a.event_id=e.id LEFT JOIN users u ON a.posted_by=u.id ORDER BY a.created_at DESC");
$events_list = fetchAll("SELECT id, title FROM events WHERE status='active'");

include '../includes/header.php';
$sidebar = $_SESSION['role'] === 'admin' ? 'sidebar.php' : ($_SESSION['role']==='organizer' ? '../organizer/sidebar.php' : '../faculty/sidebar.php');
?>
<div class="layout">
    <div class="sidebar"><?php include $sidebar; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-bullhorn" style="color:var(--primary);"></i> Announcements</h1>
            <p>Post announcements to all users or specific roles</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;align-items:start;">
            <!-- Form -->
            <div class="card" style="position:sticky;top:90px;">
                <div class="card-title" style="margin-bottom:1.5rem;">Post Announcement</div>
                <form method="POST">
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" required placeholder="Announcement title">
                    </div>
                    <div class="form-group">
                        <label>Message *</label>
                        <textarea name="message" required rows="4" placeholder="Write your announcement..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Related Event (optional)</label>
                        <select name="event_id">
                            <option value="">General Announcement</option>
                            <?php foreach($events_list as $ev): ?>
                            <option value="<?php echo $ev['id']; ?>"><?php echo htmlspecialchars($ev['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Target Audience</label>
                        <select name="target_role">
                            <option value="all">All Users</option>
                            <option value="participant">Participants Only</option>
                            <option value="organizer">Organizers Only</option>
                            <option value="faculty">Faculty Only</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-paper-plane"></i> Post Announcement</button>
                </form>
            </div>
            
            <!-- List -->
            <div>
                <?php foreach($announcements as $ann): ?>
                <div class="card" style="margin-bottom:1rem;">
                    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:0.75rem;">
                        <div>
                            <div style="font-weight:700;font-size:1rem;"><?php echo htmlspecialchars($ann['title']); ?></div>
                            <div style="font-size:0.78rem;color:var(--muted);margin-top:2px;">
                                By <?php echo htmlspecialchars($ann['posted_by_name']??'System'); ?> • <?php echo timeAgo($ann['created_at']); ?>
                                <?php if($ann['event_title']): ?> • <span style="color:var(--accent);"><?php echo htmlspecialchars($ann['event_title']); ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <span class="badge badge-<?php echo $ann['target_role']==='all'?'primary':($ann['target_role']==='participant'?'success':($ann['target_role']==='organizer'?'warning':'info')); ?>">
                                <?php echo ucfirst($ann['target_role']); ?>
                            </span>
                            <a href="announcements.php?delete=<?php echo $ann['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this announcement?')"><i class="fas fa-trash"></i></a>
                        </div>
                    </div>
                    <p style="color:var(--muted);font-size:0.9rem;"><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                </div>
                <?php endforeach; ?>
                <?php if(empty($announcements)): ?>
                <div style="text-align:center;padding:3rem;color:var(--muted);">
                    <i class="fas fa-bullhorn" style="font-size:3rem;opacity:0.3;margin-bottom:1rem;"></i>
                    <p>No announcements yet. Post your first one!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
