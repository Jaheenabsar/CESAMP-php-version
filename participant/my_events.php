<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'My Registrations';

$uid = $_SESSION['user_id'];

// Cancel registration
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $reg_id = (int)$_GET['cancel'];
    $reg = fetchOne("SELECT r.*, e.title FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.id=$reg_id AND r.participant_id=$uid");
    if ($reg) {
        query("UPDATE registrations SET status='cancelled' WHERE id=$reg_id AND participant_id=$uid");
        redirect(BASE_URL . '/participant/my_events.php?msg=Registration+cancelled');
    }
}

$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : '';
$where = "WHERE r.participant_id=$uid";
if ($filter) $where .= " AND r.status='$filter'";

$regs = fetchAll("SELECT r.*, e.title, e.event_date, e.venue, e.event_type, e.event_time, e.fees, ec.name as cat_name, ec.color as cat_color FROM registrations r JOIN events e ON r.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id $where ORDER BY e.event_date DESC");

$event_imgs = ['techfest1.jpg','cultural1.jpg','sports1.jpg','seminar1.jpg','workshop1.jpg','conference1.jpg'];

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar">
        <?php include_once '../participant/dashboard.php'; /* reuse sidebar via inline */ ?>
        <?php 
        // Inline sidebar
        $links = [
            'My Account'=>[['dashboard.php','fa-home','Dashboard'],['profile.php','fa-user','My Profile']],
            'Events'=>[['../events.php','fa-search','Browse Events'],['my_events.php','fa-ticket-alt','My Registrations']],
            'Records'=>[['results.php','fa-trophy','My Results'],['certificates.php','fa-certificate','Certificates'],['attendance.php','fa-clipboard-check','Attendance']],
            'Other'=>[['feedback.php','fa-star','Give Feedback'],['../logout.php','fa-sign-out-alt','Logout']],
        ];
        // Don't double-include; sidebar is here:
        ?>
    </div>
    <div class="main-content">
        <div class="page-header">
            <h1>My Registrations</h1>
            <p>All your event registrations in one place</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <!-- Filter Tabs -->
        <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <?php foreach([''=>'All','approved'=>'Approved','pending'=>'Pending','waitlist'=>'Waitlist','cancelled'=>'Cancelled'] as $f=>$l): ?>
            <a href="my_events.php?filter=<?php echo $f; ?>" class="btn <?php echo $filter==$f?'btn-primary':'btn-outline'; ?> btn-sm"><?php echo $l; ?></a>
            <?php endforeach; ?>
        </div>
        
        <?php if(empty($regs)): ?>
        <div style="text-align:center;padding:4rem;color:var(--muted);">
            <div style="font-size:4rem;margin-bottom:1rem;">🎪</div>
            <h3>No registrations yet</h3>
            <p>Browse events and register to get started!</p>
            <a href="../events.php" class="btn btn-primary" style="margin-top:1rem;">Browse Events</a>
        </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <?php foreach($regs as $i => $reg): 
                $img = $event_imgs[$i % count($event_imgs)];
            ?>
            <div class="card" style="display:flex;gap:1.5rem;align-items:center;padding:1.2rem;">
                <img src="<?php echo BASE_URL; ?>/images/<?php echo $img; ?>" style="width:100px;height:70px;object-fit:cover;border-radius:10px;flex-shrink:0;" alt="event">
                <div style="flex:1;">
                    <div style="display:flex;align-items:start;justify-content:space-between;gap:1rem;">
                        <div>
                            <div style="font-size:0.75rem;color:<?php echo $reg['cat_color']??'var(--accent)'; ?>;font-weight:700;text-transform:uppercase;"><?php echo htmlspecialchars($reg['cat_name']??''); ?></div>
                            <a href="../event_detail.php?id=<?php echo $reg['event_id']; ?>" style="text-decoration:none;"><div style="font-weight:700;font-size:1rem;color:var(--text);"><?php echo htmlspecialchars($reg['title']); ?></div></a>
                            <div style="font-size:0.82rem;color:var(--muted);margin-top:4px;">
                                <i class="fas fa-calendar"></i> <?php echo formatDate($reg['event_date']); ?> <?php echo $reg['event_time']?date('h:i A',strtotime($reg['event_time'])):''; ?>
                                &nbsp;|&nbsp; <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($reg['venue']??'TBA'); ?>
                            </div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <span class="badge badge-<?php echo $reg['status']=='approved'?'success':($reg['status']=='pending'?'warning':($reg['status']=='waitlist'?'info':'danger')); ?>">
                                <?php echo ucfirst($reg['status']); ?>
                            </span>
                            <div style="font-size:0.72rem;color:var(--muted);margin-top:4px;">Reg# <?php echo htmlspecialchars($reg['reg_number']); ?></div>
                        </div>
                    </div>
                    
                    <div style="display:flex;gap:0.75rem;margin-top:1rem;align-items:center;flex-wrap:wrap;">
                        <span class="badge badge-<?php echo $reg['payment_status']=='free'?'info':($reg['payment_status']=='paid'?'success':'warning'); ?>">
                            <?php echo $reg['payment_status']==='free'?'Free':ucfirst($reg['payment_status']); ?>
                            <?php echo $reg['fees']>0?' ₹'.$reg['fees']:''; ?>
                        </span>
                        
                        <?php if($reg['status'] === 'approved'): ?>
                        <a href="entry_pass.php?reg_id=<?php echo $reg['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-qrcode"></i> Entry Pass</a>
                        <?php endif; ?>
                        
                        <?php if(in_array($reg['status'],['pending','approved','waitlist']) && strtotime($reg['event_date']) > time()): ?>
                        <a href="my_events.php?cancel=<?php echo $reg['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this registration?')">Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
