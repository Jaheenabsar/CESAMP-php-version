<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
$page_title = 'Browse Events';

$cat_filter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$type_filter = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';

$where = "WHERE e.status='active'";
if ($cat_filter) $where .= " AND e.category_id=$cat_filter";
if ($type_filter) $where .= " AND e.event_type='$type_filter'";
if ($search) $where .= " AND (e.title LIKE '%$search%' OR e.description LIKE '%$search%' OR e.venue LIKE '%$search%')";

$events = fetchAll("SELECT e.*, ec.name as cat_name, ec.color as cat_color, u.full_name as org_name,
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status != 'cancelled') as reg_count
    FROM events e LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u ON e.organizer_id=u.id
    $where ORDER BY e.is_featured DESC, e.event_date ASC");

$categories = fetchAll("SELECT * FROM event_categories");

$event_imgs = ['techfest1.jpg','cultural1.jpg','sports1.jpg','seminar1.jpg','workshop1.jpg','conference1.jpg','event1.jpg','event2.jpg','event3.jpg','stage1.jpg'];

include 'includes/header.php';
?>
<div style="background:var(--dark2);border-bottom:1px solid var(--border);padding:1.5rem 2rem;">
    <div style="max-width:1200px;margin:0 auto;">
        <h1 style="font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;margin-bottom:1rem;">Browse Events</h1>
        <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;">
            <input type="text" name="q" placeholder="🔍 Search events..." value="<?php echo htmlspecialchars($search); ?>" style="flex:1;min-width:200px;">
            <select name="cat" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $cat_filter==$cat['id']?'selected':''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="type" onchange="this.form.submit()">
                <option value="">All Types</option>
                <?php foreach(['technical','cultural','sports','workshop','seminar','hackathon'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $type_filter==$t?'selected':''; ?>><?php echo ucfirst($t); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if($search||$cat_filter||$type_filter): ?>
            <a href="<?php echo BASE_URL; ?>/events.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div style="max-width:1200px;margin:0 auto;padding:2rem;">
    <div style="color:var(--muted);margin-bottom:1.5rem;font-size:0.9rem;"><?php echo count($events); ?> event(s) found</div>
    
    <div class="events-grid">
        <?php foreach($events as $i => $event): 
            $img = $event_imgs[$i % count($event_imgs)];
            $spots_left = $event['max_participants'] - $event['reg_count'];
        ?>
        <div class="event-card">
            <div style="position:relative;">
                <img src="<?php echo BASE_URL; ?>/images/<?php echo $img; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-img">
                <?php if($event['is_featured']): ?>
                <span style="position:absolute;top:10px;left:10px;background:var(--warning);color:#000;padding:4px 10px;border-radius:20px;font-size:0.72rem;font-weight:700;">⭐ FEATURED</span>
                <?php endif; ?>
                <?php if($event['fees'] == 0): ?>
                <span style="position:absolute;top:10px;right:10px;background:var(--success);color:#000;padding:4px 10px;border-radius:20px;font-size:0.72rem;font-weight:700;">FREE</span>
                <?php endif; ?>
            </div>
            <div class="event-body">
                <div style="display:flex;justify-content:space-between;align-items:start;">
                    <div class="event-category" style="color:<?php echo $event['cat_color'] ?? 'var(--accent)'; ?>"><?php echo htmlspecialchars($event['cat_name'] ?? 'General'); ?></div>
                    <?php if($spots_left <= 10 && $spots_left > 0): ?>
                    <span style="font-size:0.72rem;color:var(--danger);font-weight:600;">Only <?php echo $spots_left; ?> left!</span>
                    <?php elseif($spots_left <= 0): ?>
                    <span style="font-size:0.72rem;color:var(--muted);font-weight:600;">Full</span>
                    <?php endif; ?>
                </div>
                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                <p style="color:var(--muted);font-size:0.82rem;margin:6px 0;"><?php echo substr(htmlspecialchars($event['description']),0,90); ?>...</p>
                <div class="event-meta">
                    <span><i class="fas fa-calendar"></i> <?php echo formatDate($event['event_date']); ?></span>
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(substr($event['venue']??'TBA',0,20)); ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;">
                    <div>
                        <div style="color:var(--accent);font-weight:700;"><?php echo $event['fees']>0 ? '₹'.$event['fees'] : 'FREE'; ?></div>
                        <div style="color:var(--muted);font-size:0.75rem;"><?php echo $event['reg_count']; ?>/<?php echo $event['max_participants']; ?> registered</div>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/event_detail.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">Details <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if(empty($events)): ?>
        <div style="grid-column:1/-1;text-align:center;padding:4rem;color:var(--muted);">
            <i class="fas fa-search" style="font-size:3rem;opacity:0.3;margin-bottom:1rem;"></i>
            <h3>No events found</h3>
            <p>Try adjusting your filters or <a href="events.php" style="color:var(--primary);">view all events</a></p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
