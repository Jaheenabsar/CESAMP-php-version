<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'My Dashboard';

$uid = $_SESSION['user_id'];
$user = fetchOne("SELECT * FROM users WHERE id=$uid");

$my_regs = fetchAll("SELECT r.*, e.title, e.event_date, e.venue, e.event_type, ec.name as cat_name, ec.color as cat_color FROM registrations r JOIN events e ON r.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE r.participant_id=$uid ORDER BY r.registered_at DESC LIMIT 5");
$my_results = fetchAll("SELECT res.*, e.title FROM results res JOIN events e ON res.event_id=e.id WHERE res.participant_id=$uid ORDER BY res.created_at DESC LIMIT 3");

$stats = [
    'total_reg' => fetchOne("SELECT COUNT(*) as c FROM registrations WHERE participant_id=$uid AND status != 'cancelled'")['c'],
    'upcoming' => fetchOne("SELECT COUNT(*) as c FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.participant_id=$uid AND e.event_date >= CURDATE() AND r.status='approved'")['c'],
    'certificates' => fetchOne("SELECT COUNT(*) as c FROM results WHERE participant_id=$uid AND certificate_generated=1")['c'],
    'attended' => fetchOne("SELECT COUNT(*) as c FROM attendance WHERE participant_id=$uid")['c'],
];

$upcoming_events = fetchAll("SELECT e.*, ec.name as cat_name, ec.color FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE e.status='active' AND e.event_date >= CURDATE() AND e.id NOT IN (SELECT event_id FROM registrations WHERE participant_id=$uid AND status != 'cancelled') ORDER BY e.event_date ASC LIMIT 4");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar">
        <?php 
        $cur = basename($_SERVER['PHP_SELF']);
        $links = [
            'My Account'=>[
                ['dashboard.php','fa-home','Dashboard'],
                ['profile.php','fa-user','My Profile'],
            ],
            'Events'=>[
                ['../events.php','fa-search','Browse Events'],
                ['my_events.php','fa-ticket-alt','My Registrations'],
            ],
            'Records'=>[
                ['results.php','fa-trophy','My Results'],
                ['certificates.php','fa-certificate','Certificates'],
                ['attendance.php','fa-clipboard-check','Attendance'],
            ],
            'Other'=>[
                ['feedback.php','fa-star','Give Feedback'],
                ['../logout.php','fa-sign-out-alt','Logout'],
            ],
        ];
        foreach($links as $sec => $ls):?>
        <div class="sidebar-section">
            <div class="sidebar-label"><?php echo $sec; ?></div>
            <?php foreach($ls as $l): ?>
            <a href="<?php echo $l[0]; ?>" class="sidebar-link <?php echo $cur==$l[0]?'active':''; ?>">
                <i class="fas <?php echo $l[1]; ?>"></i> <?php echo $l[2]; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Welcome back, <?php echo htmlspecialchars(explode(' ',$_SESSION['full_name'])[0]); ?>! 👋</h1>
            <p>Here's your event activity overview</p>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">🎫</div>
                <div class="stat-number"><?php echo $stats['total_reg']; ?></div>
                <div class="stat-label">Registered Events</div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">📅</div>
                <div class="stat-number"><?php echo $stats['upcoming']; ?></div>
                <div class="stat-label">Upcoming Events</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">📍</div>
                <div class="stat-number"><?php echo $stats['attended']; ?></div>
                <div class="stat-label">Events Attended</div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon">🎓</div>
                <div class="stat-number"><?php echo $stats['certificates']; ?></div>
                <div class="stat-label">Certificates</div>
            </div>
        </div>
        
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;">
            <!-- My Registrations -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">My Registrations</div>
                    <a href="my_events.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                <?php if(empty($my_regs)): ?>
                <div style="text-align:center;padding:2rem;color:var(--muted);">
                    <i class="fas fa-calendar-times" style="font-size:2rem;opacity:0.3;margin-bottom:0.5rem;"></i>
                    <p>No registrations yet. <a href="../events.php" style="color:var(--primary);">Browse events</a></p>
                </div>
                <?php else: ?>
                <?php foreach($my_regs as $reg): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border);">
                    <div style="width:44px;height:44px;background:rgba(108,99,255,0.1);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">🎪</div>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($reg['title']); ?></div>
                        <div style="font-size:0.78rem;color:var(--muted);"><?php echo formatDate($reg['event_date']); ?> • <?php echo htmlspecialchars($reg['venue']??'TBA'); ?></div>
                    </div>
                    <span class="badge badge-<?php echo $reg['status']=='approved'?'success':($reg['status']=='pending'?'warning':($reg['status']=='waitlist'?'info':'danger')); ?>">
                        <?php echo ucfirst($reg['status']); ?>
                    </span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Right Column -->
            <div>
                <!-- Results -->
                <?php if(!empty($my_results)): ?>
                <div class="card" style="margin-bottom:1.5rem;">
                    <div class="card-header">
                        <div class="card-title">🏆 My Results</div>
                        <a href="results.php" class="btn btn-outline btn-sm">All</a>
                    </div>
                    <?php foreach($my_results as $res): ?>
                    <div style="padding:10px 0;border-bottom:1px solid var(--border);">
                        <div style="font-weight:600;font-size:0.88rem;"><?php echo htmlspecialchars(substr($res['title'],0,30)); ?></div>
                        <div style="display:flex;justify-content:space-between;margin-top:4px;">
                            <span style="font-size:0.8rem;color:var(--accent);">Rank: #<?php echo $res['rank']??'TBA'; ?></span>
                            <?php if($res['score']): ?><span style="font-size:0.8rem;color:var(--muted);">Score: <?php echo $res['score']; ?></span><?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Profile Card -->
                <div class="card">
                    <div style="text-align:center;padding:1rem 0;">
                        <div class="avatar" style="width:60px;height:60px;font-size:1.5rem;margin:0 auto 1rem;"><?php echo strtoupper(substr($_SESSION['full_name'],0,1)); ?></div>
                        <div style="font-weight:700;"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                        <div style="font-size:0.8rem;color:var(--muted);"><?php echo htmlspecialchars($user['email']); ?></div>
                        <div style="font-size:0.8rem;color:var(--accent);margin-top:4px;"><?php echo htmlspecialchars($user['department']??'No department set'); ?></div>
                        <a href="profile.php" class="btn btn-outline btn-sm" style="margin-top:1rem;">Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Discover Events -->
        <?php if(!empty($upcoming_events)): ?>
        <div class="card" style="margin-top:1.5rem;">
            <div class="card-header">
                <div class="card-title">🔥 Discover More Events</div>
                <a href="../events.php" class="btn btn-outline btn-sm">Browse All</a>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;">
                <?php foreach($upcoming_events as $i => $ev): ?>
                <a href="../event_detail.php?id=<?php echo $ev['id']; ?>" style="text-decoration:none;color:inherit;background:var(--dark2);border:1px solid var(--border);border-radius:12px;padding:1rem;display:block;transition:all 0.2s;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
                    <div style="font-size:0.78rem;color:<?php echo $ev['color']??'var(--accent)'; ?>;font-weight:700;text-transform:uppercase;margin-bottom:4px;"><?php echo htmlspecialchars($ev['cat_name']??''); ?></div>
                    <div style="font-weight:600;font-size:0.92rem;margin-bottom:6px;"><?php echo htmlspecialchars(substr($ev['title'],0,40)); ?></div>
                    <div style="font-size:0.78rem;color:var(--muted);"><?php echo formatDate($ev['event_date']); ?></div>
                    <div style="font-size:0.78rem;color:var(--accent);margin-top:4px;font-weight:700;"><?php echo $ev['fees']>0?'₹'.$ev['fees']:'FREE'; ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
