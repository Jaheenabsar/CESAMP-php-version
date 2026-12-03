<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
$page_title = 'Home';

if (isLoggedIn()) {
    switch($_SESSION['role']) {
        case 'admin': redirect(BASE_URL . '/admin/dashboard.php'); break;
        case 'organizer': redirect(BASE_URL . '/organizer/dashboard.php'); break;
        case 'faculty': redirect(BASE_URL . '/faculty/dashboard.php'); break;
        default: redirect(BASE_URL . '/participant/dashboard.php'); break;
    }
}

$featured_events = fetchAll("SELECT e.*, ec.name as cat_name, ec.color as cat_color, u.full_name as org_name FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id WHERE e.status='active' AND e.is_featured=1 LIMIT 6");
$total_events = fetchOne("SELECT COUNT(*) as cnt FROM events WHERE status='active'")['cnt'];
$total_participants = fetchOne("SELECT COUNT(*) as cnt FROM users WHERE role='participant' AND is_approved=1")['cnt'];
$categories = fetchAll("SELECT * FROM event_categories");

$images = ['event1.jpg','event2.jpg','event3.jpg','college1.jpg','college2.jpg','students1.jpg','students2.jpg','conference1.jpg','stage1.jpg','techfest1.jpg'];
$event_imgs = ['techfest1.jpg','cultural1.jpg','sports1.jpg','seminar1.jpg','workshop1.jpg','conference1.jpg'];

include 'includes/header.php';
?>

<!-- HERO SECTION -->
<section style="min-height:90vh;display:flex;align-items:center;justify-content:center;padding:4rem 2rem;position:relative;overflow:hidden;background:radial-gradient(ellipse at 20% 50%, rgba(108,99,255,0.15) 0%, transparent 60%), radial-gradient(ellipse at 80% 20%, rgba(255,101,132,0.1) 0%, transparent 60%), var(--dark);">
    <div style="position:absolute;inset:0;background-image:url('<?php echo BASE_URL; ?>/images/event1.jpg');background-size:cover;background-position:center;opacity:0.07;"></div>
    <div style="text-align:center;max-width:800px;position:relative;z-index:1;">
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(108,99,255,0.1);border:1px solid rgba(108,99,255,0.3);border-radius:30px;padding:6px 18px;margin-bottom:2rem;">
            <span style="width:8px;height:8px;background:var(--accent);border-radius:50%;animation:pulse 2s infinite;"></span>
            <span style="font-size:0.85rem;color:var(--accent);font-weight:600;">🎓 <?php echo $total_events; ?> Active Events This Semester</span>
        </div>
        <h1 style="font-family:'Syne',sans-serif;font-size:clamp(2.5rem,6vw,4.5rem);font-weight:800;line-height:1.1;margin-bottom:1.5rem;">
            Your Campus.<br>
            <span style="background:linear-gradient(135deg,var(--primary),var(--secondary));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Your Events.</span><br>
            Your Story.
        </h1>
        <p style="color:var(--muted);font-size:1.1rem;max-width:550px;margin:0 auto 2.5rem;">Discover, register, and participate in college events. From hackathons to cultural fests — everything in one platform.</p>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
            <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary" style="padding:14px 32px;font-size:1rem;">
                <i class="fas fa-rocket"></i> Get Started
            </a>
            <a href="<?php echo BASE_URL; ?>/events.php" class="btn btn-outline" style="padding:14px 32px;font-size:1rem;">
                <i class="fas fa-calendar"></i> Browse Events
            </a>
        </div>
        <div style="display:flex;justify-content:center;gap:3rem;margin-top:3rem;flex-wrap:wrap;">
            <div><div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--primary);"><?php echo $total_events; ?>+</div><div style="color:var(--muted);font-size:0.85rem;">Active Events</div></div>
            <div><div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--secondary);"><?php echo $total_participants; ?>+</div><div style="color:var(--muted);font-size:0.85rem;">Participants</div></div>
            <div><div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--accent);"><?php echo count($categories); ?>+</div><div style="color:var(--muted);font-size:0.85rem;">Categories</div></div>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section style="padding:4rem 2rem;max-width:1200px;margin:0 auto;">
    <h2 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;text-align:center;margin-bottom:0.5rem;">Browse by Category</h2>
    <p style="color:var(--muted);text-align:center;margin-bottom:2.5rem;">Find events that match your passion</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;">
        <?php foreach($categories as $cat): ?>
        <a href="<?php echo BASE_URL; ?>/events.php?cat=<?php echo $cat['id']; ?>" style="text-decoration:none;background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1.5rem 1rem;text-align:center;transition:all 0.2s;" onmouseover="this.style.borderColor='<?php echo $cat['color']; ?>'" onmouseout="this.style.borderColor='var(--border)'">
            <i class="fas <?php echo $cat['icon']; ?>" style="font-size:1.8rem;color:<?php echo $cat['color']; ?>;margin-bottom:0.75rem;"></i>
            <div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($cat['name']); ?></div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- FEATURED EVENTS -->
<section style="padding:2rem 2rem 4rem;max-width:1200px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
        <div>
            <h2 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;">Featured Events</h2>
            <p style="color:var(--muted);">Don't miss these upcoming highlights</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/events.php" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="events-grid">
        <?php 
        $img_list = $event_imgs;
        $img_idx = 0;
        foreach($featured_events as $event): 
            $img = $img_list[$img_idx % count($img_list)];
            $img_idx++;
        ?>
        <a href="<?php echo BASE_URL; ?>/event_detail.php?id=<?php echo $event['id']; ?>" style="text-decoration:none;color:inherit;" class="event-card">
            <img src="<?php echo BASE_URL; ?>/images/<?php echo $img; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-img">
            <div class="event-body">
                <div class="event-category"><?php echo htmlspecialchars($event['cat_name'] ?? 'General'); ?></div>
                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                <p style="color:var(--muted);font-size:0.85rem;margin:6px 0;"><?php echo substr(htmlspecialchars($event['description']),0,80); ?>...</p>
                <div class="event-meta">
                    <span><i class="fas fa-calendar"></i> <?php echo formatDate($event['event_date']); ?></span>
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue'] ?? 'TBA'); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;">
                    <span style="color:var(--accent);font-weight:700;font-size:0.9rem;"><?php echo $event['fees']>0 ? '₹'.$event['fees'] : 'FREE'; ?></span>
                    <span class="btn btn-primary btn-sm">Register <i class="fas fa-arrow-right"></i></span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
        <?php if(empty($featured_events)): ?>
        <div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--muted);">
            <i class="fas fa-calendar-times" style="font-size:3rem;margin-bottom:1rem;opacity:0.3;"></i>
            <p>No featured events yet. <a href="<?php echo BASE_URL; ?>/events.php" style="color:var(--primary);">Browse all events</a></p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- GALLERY STRIP -->
<section style="padding:2rem 0;overflow:hidden;border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
    <div style="display:flex;gap:1rem;animation:scroll 20s linear infinite;width:max-content;">
        <?php foreach(array_merge($images,$images) as $img): ?>
        <img src="<?php echo BASE_URL; ?>/images/<?php echo $img; ?>" style="height:120px;width:200px;object-fit:cover;border-radius:10px;flex-shrink:0;" alt="event">
        <?php endforeach; ?>
    </div>
</section>

<!-- CTA -->
<section style="padding:5rem 2rem;text-align:center;">
    <div style="max-width:600px;margin:0 auto;background:linear-gradient(135deg,rgba(108,99,255,0.1),rgba(255,101,132,0.1));border:1px solid var(--border);border-radius:24px;padding:3rem;">
        <div style="font-size:3rem;margin-bottom:1rem;">🎓</div>
        <h2 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:1rem;">Ready to Join?</h2>
        <p style="color:var(--muted);margin-bottom:2rem;">Create your account and start exploring events happening in your college.</p>
        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
            <a href="<?php echo BASE_URL; ?>/register.php?role=participant" class="btn btn-primary">Join as Participant</a>
            <a href="<?php echo BASE_URL; ?>/register.php?role=organizer" class="btn btn-outline">Become an Organizer</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<style>
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.5} }
@keyframes scroll { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }
</style>