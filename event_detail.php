<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
$page_title = 'Event Details';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$event = fetchOne("SELECT e.*, ec.name as cat_name, ec.color as cat_color, u.full_name as org_name, u.email as org_email, f.full_name as faculty_name FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id LEFT JOIN users f ON e.faculty_id=f.id WHERE e.id=$id");

if (!$event) { redirect(BASE_URL . '/events.php'); }

$reg_count = fetchOne("SELECT COUNT(*) as cnt FROM registrations WHERE event_id=$id AND status != 'cancelled'")['cnt'];
$judges = fetchAll("SELECT u.full_name, u.department FROM event_judges ej JOIN users u ON ej.judge_id=u.id WHERE ej.event_id=$id");

// Check if user already registered
$user_registered = false;
if (isLoggedIn()) {
    $user_registered = fetchOne("SELECT id,status FROM registrations WHERE event_id=$id AND participant_id=".$_SESSION['user_id']);
}

// Handle registration
$reg_error = ''; $reg_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    requireLogin();
    if ($_SESSION['role'] !== 'participant') {
        $reg_error = 'Only participants can register for events.';
    } elseif ($user_registered) {
        $reg_error = 'You are already registered.';
    } elseif ($reg_count >= $event['max_participants']) {
        $reg_error = 'Event is full. You have been added to the waitlist.';
    } elseif (strtotime($event['registration_deadline']) < time()) {
        $reg_error = 'Registration deadline has passed.';
    } else {
        $uid = $_SESSION['user_id'];
        $reg_no = generateRegNumber($id, $uid);
        $qr = 'QR_' . $reg_no;
        $status = $reg_count >= $event['max_participants'] ? 'waitlist' : 'approved';
        $pay_status = $event['fees'] > 0 ? 'pending' : 'free';
        query("INSERT INTO registrations (event_id, participant_id, reg_number, qr_code, status, payment_status, payment_amount) VALUES ('$id','$uid','$reg_no','$qr','$status','$pay_status','{$event['fees']}')");
        addNotification($uid, 'Registration Confirmed!', 'You are registered for ' . $event['title'], 'success', BASE_URL.'/participant/my_events.php');
        if ($event['organizer_id']) addNotification($event['organizer_id'], 'New Registration', $_SESSION['full_name'] . ' registered for ' . $event['title'], 'info');
        $reg_success = 'Successfully registered! Check your dashboard.';
        $user_registered = fetchOne("SELECT id,status FROM registrations WHERE event_id=$id AND participant_id=$uid");
    }
}

$event_imgs = ['techfest1.jpg','cultural1.jpg','sports1.jpg','seminar1.jpg','workshop1.jpg','conference1.jpg','event1.jpg','event2.jpg'];
$img = $event_imgs[$id % count($event_imgs)];
$poster_url = $event['poster'] ? BASE_URL.'/uploads/posters/'.$event['poster'] : BASE_URL.'/images/'.$img;

include 'includes/header.php';
?>
<div style="max-width:1100px;margin:0 auto;padding:2rem;">
    <!-- Breadcrumb -->
    <div style="color:var(--muted);font-size:0.85rem;margin-bottom:1.5rem;">
        <a href="<?php echo BASE_URL; ?>/events.php" style="color:var(--muted);">Events</a> / <?php echo htmlspecialchars($event['title']); ?>
    </div>
    
    <div style="display:grid;grid-template-columns:1fr 340px;gap:2rem;align-items:start;">
        <!-- LEFT -->
        <div>
            <img src="<?php echo $poster_url; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width:100%;height:350px;object-fit:cover;border-radius:16px;margin-bottom:1.5rem;">
            
            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem;">
                <span class="badge badge-primary"><?php echo htmlspecialchars($event['cat_name'] ?? 'General'); ?></span>
                <span class="badge badge-info"><?php echo ucfirst($event['event_type']); ?></span>
                <span class="badge <?php echo $event['fees']>0 ? 'badge-warning' : 'badge-success'; ?>"><?php echo $event['fees']>0 ? '₹'.$event['fees'] : 'FREE'; ?></span>
            </div>
            
            <h1 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:0.5rem;"><?php echo htmlspecialchars($event['title']); ?></h1>
            <p style="color:var(--muted);margin-bottom:2rem;"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
            
            <?php if($event['rules']): ?>
            <div class="card">
                <h3 style="font-weight:700;margin-bottom:1rem;"><i class="fas fa-list-ul" style="color:var(--primary);"></i> Rules & Guidelines</h3>
                <div style="color:var(--muted);font-size:0.9rem;"><?php echo nl2br(htmlspecialchars($event['rules'])); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if($event['prizes']): ?>
            <div class="card">
                <h3 style="font-weight:700;margin-bottom:1rem;"><i class="fas fa-trophy" style="color:var(--warning);"></i> Prizes</h3>
                <div style="color:var(--muted);font-size:0.9rem;"><?php echo nl2br(htmlspecialchars($event['prizes'])); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if(!empty($judges)): ?>
            <div class="card">
                <h3 style="font-weight:700;margin-bottom:1rem;"><i class="fas fa-gavel" style="color:var(--accent);"></i> Judges</h3>
                <?php foreach($judges as $j): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <div class="avatar"><?php echo strtoupper(substr($j['full_name'],0,1)); ?></div>
                    <div>
                        <div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($j['full_name']); ?></div>
                        <div style="font-size:0.8rem;color:var(--muted);"><?php echo htmlspecialchars($j['department']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- RIGHT SIDEBAR -->
        <div>
            <!-- Registration Card -->
            <div class="card" style="position:sticky;top:90px;">
                <?php if($reg_error): ?><div class="alert alert-danger"><?php echo $reg_error; ?></div><?php endif; ?>
                <?php if($reg_success): ?><div class="alert alert-success"><?php echo $reg_success; ?></div><?php endif; ?>
                
                <h3 style="font-weight:700;margin-bottom:1.5rem;">Event Info</h3>
                <div style="display:flex;flex-direction:column;gap:1rem;">
                    <div style="display:flex;gap:12px;align-items:center;">
                        <div style="width:36px;height:36px;background:rgba(108,99,255,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-calendar" style="color:var(--primary);"></i></div>
                        <div><div style="font-size:0.75rem;color:var(--muted);">Date</div><div style="font-weight:600;font-size:0.9rem;"><?php echo formatDate($event['event_date']); ?> <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : ''; ?></div></div>
                    </div>
                    <div style="display:flex;gap:12px;align-items:center;">
                        <div style="width:36px;height:36px;background:rgba(67,217,173,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-map-marker-alt" style="color:var(--accent);"></i></div>
                        <div><div style="font-size:0.75rem;color:var(--muted);">Venue</div><div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($event['venue'] ?? 'TBA'); ?></div></div>
                    </div>
                    <div style="display:flex;gap:12px;align-items:center;">
                        <div style="width:36px;height:36px;background:rgba(255,101,132,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-users" style="color:var(--secondary);"></i></div>
                        <div><div style="font-size:0.75rem;color:var(--muted);">Registered</div><div style="font-weight:600;font-size:0.9rem;"><?php echo $reg_count; ?>/<?php echo $event['max_participants']; ?></div></div>
                    </div>
                    <?php if($event['registration_deadline']): ?>
                    <div style="display:flex;gap:12px;align-items:center;">
                        <div style="width:36px;height:36px;background:rgba(255,209,102,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-clock" style="color:var(--warning);"></i></div>
                        <div><div style="font-size:0.75rem;color:var(--muted);">Deadline</div><div style="font-weight:600;font-size:0.9rem;"><?php echo formatDate($event['registration_deadline']); ?></div></div>
                    </div>
                    <?php endif; ?>
                    <?php if($event['org_name']): ?>
                    <div style="display:flex;gap:12px;align-items:center;">
                        <div class="avatar" style="width:36px;height:36px;font-size:0.8rem;"><?php echo strtoupper(substr($event['org_name'],0,1)); ?></div>
                        <div><div style="font-size:0.75rem;color:var(--muted);">Organizer</div><div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($event['org_name']); ?></div></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Progress bar -->
                <?php $pct = $event['max_participants'] > 0 ? min(100, ($reg_count/$event['max_participants'])*100) : 0; ?>
                <div style="margin:1.5rem 0;">
                    <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:6px;"><span style="color:var(--muted);">Seats filled</span><span style="color:var(--text);"><?php echo round($pct); ?>%</span></div>
                    <div style="background:var(--dark2);border-radius:4px;height:8px;overflow:hidden;">
                        <div style="width:<?php echo $pct; ?>%;background:<?php echo $pct>80?'var(--danger)':($pct>50?'var(--warning)':'var(--success)'); ?>;height:100%;border-radius:4px;"></div>
                    </div>
                </div>
                
                <?php if($user_registered): ?>
                <div style="background:rgba(6,214,160,0.1);border:1px solid var(--success);border-radius:10px;padding:12px;text-align:center;margin-bottom:1rem;">
                    <i class="fas fa-check-circle" style="color:var(--success);"></i>
                    <span style="color:var(--success);font-weight:600;"> You are registered</span>
                    <div style="font-size:0.8rem;color:var(--muted);margin-top:4px;">Status: <?php echo ucfirst($user_registered['status']); ?></div>
                </div>
                <a href="<?php echo BASE_URL; ?>/participant/my_events.php" class="btn btn-outline" style="width:100%;justify-content:center;">View My Registration</a>
                <?php elseif(!isLoggedIn()): ?>
                <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">Login to Register</a>
                <?php elseif($_SESSION['role'] === 'participant'): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="register">
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;" <?php echo $reg_count>=$event['max_participants']?'disabled':''; ?>>
                        <?php echo $reg_count>=$event['max_participants'] ? 'Join Waitlist' : '<i class="fas fa-ticket-alt"></i> Register Now'; ?>
                    </button>
                </form>
                <?php else: ?>
                <div style="color:var(--muted);font-size:0.85rem;text-align:center;padding:12px;">Only participants can register</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
