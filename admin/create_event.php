<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer']);
$page_title = 'Create Event';

$event = null;
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($edit_id) {
    $event = fetchOne("SELECT * FROM events WHERE id=$edit_id");
    $page_title = 'Edit Event';
}

$categories = fetchAll("SELECT * FROM event_categories");
$faculty_list = fetchAll("SELECT id, full_name FROM users WHERE role='faculty' AND is_approved=1");
$organizer_list = fetchAll("SELECT id, full_name FROM users WHERE role='organizer' AND is_approved=1");
$judges_list = fetchAll("SELECT id, full_name FROM users WHERE role='judge' AND is_approved=1");
$assigned_judges = $edit_id ? array_column(fetchAll("SELECT judge_id FROM event_judges WHERE event_id=$edit_id"), 'judge_id') : [];

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $event_type = sanitize($_POST['event_type']);
    $venue = sanitize($_POST['venue']);
    $event_date = sanitize($_POST['event_date']);
    $event_time = sanitize($_POST['event_time']);
    $end_date = sanitize($_POST['end_date']);
    $registration_deadline = sanitize($_POST['registration_deadline']);
    $max_participants = (int)$_POST['max_participants'];
    $fees = (float)$_POST['fees'];
    $rules = sanitize($_POST['rules']);
    $prizes = sanitize($_POST['prizes']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $team_event = isset($_POST['team_event']) ? 1 : 0;
    $faculty_id = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
    $organizer_id = $_SESSION['role'] === 'admin' ? (!empty($_POST['organizer_id']) ? (int)$_POST['organizer_id'] : null) : (int)$_SESSION['user_id'];
    $status = $_SESSION['role'] === 'admin' ? sanitize($_POST['status']) : 'pending';

    // Validate organizer
    if ($_SESSION['role'] === 'admin' && empty($organizer_id)) {
        $error = 'Please select an organizer before creating the event.';
    }
    
    // Slug
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title)) . '-' . time();
    
    // Handle poster upload
    $poster = $event ? $event['poster'] : '';
    if (!empty($_FILES['poster']['name'])) {
        $uploaded = uploadFile($_FILES['poster'], 'posters');
        if ($uploaded) $poster = $uploaded;
        else $error = 'Invalid file type for poster.';
    }
    
    if (!$error) {
        if ($edit_id) {
            query("UPDATE events SET title='$title', description='$description', category_id='$category_id', event_type='$event_type', venue='$venue', event_date='$event_date', event_time='$event_time', end_date='$end_date', registration_deadline='$registration_deadline', max_participants='$max_participants', fees='$fees', rules='$rules', prizes='$prizes', is_featured='$is_featured', team_event='$team_event', faculty_id=" . ($faculty_id ?? 'NULL') . ", organizer_id=" . ($organizer_id ?? 'NULL') . ", status='$status', poster='$poster', updated_at=NOW() WHERE id=$edit_id");
            $event_id = $edit_id;
            $success = 'Event updated successfully!';
        } else {
            query("INSERT INTO events (title, slug, description, category_id, event_type, venue, event_date, event_time, end_date, registration_deadline, max_participants, fees, rules, prizes, is_featured, team_event, faculty_id, organizer_id, status, poster) VALUES ('$title','$slug','$description','$category_id','$event_type','$venue','$event_date','$event_time','$end_date','$registration_deadline','$max_participants','$fees','$rules','$prizes','$is_featured','$team_event'," . ($faculty_id ?? 'NULL') . "," . ($organizer_id ?? 'NULL') . ",'$status','$poster')");
            $event_id = insertId();
            $success = 'Event created successfully!';
        }
        
        // Handle judges
        if (!empty($_POST['judges'])) {
            query("DELETE FROM event_judges WHERE event_id=$event_id");
            foreach($_POST['judges'] as $jid) {
                $jid = (int)$jid;
                query("INSERT INTO event_judges (event_id, judge_id) VALUES ('$event_id','$jid')");
            }
        }
        
        if ($_SESSION['role'] === 'admin') redirect(BASE_URL . '/admin/events.php?msg='.urlencode($success));
    }
}

$base_path = $_SESSION['role'] === 'admin' ? '../' : '../';
include $base_path . 'includes/header.php';

// Determine which sidebar to use
$sidebar_path = $_SESSION['role'] === 'admin' ? 'sidebar.php' : '../organizer/sidebar.php';
?>
<div class="layout">
    <div class="sidebar"><?php include $sidebar_path; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1><?php echo $edit_id ? 'Edit Event' : 'Create New Event'; ?></h1>
            <p><?php echo $edit_id ? 'Update event details below' : 'Fill in the details to create a college event'; ?></p>
        </div>
        
        <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">
                <div>
                    <!-- Basic Info -->
                    <div class="card">
                        <div class="card-title" style="margin-bottom:1.5rem;">Basic Information</div>
                        <div class="form-group">
                            <label>Event Title *</label>
                            <input type="text" name="title" required placeholder="e.g. National Hackathon 2026" value="<?php echo htmlspecialchars($event['title']??''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Description *</label>
                            <textarea name="description" rows="4" placeholder="Describe the event in detail..."><?php echo htmlspecialchars($event['description']??''); ?></textarea>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_id">
                                    <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($event['category_id']??'')==$cat['id']?'selected':''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Event Type</label>
                                <select name="event_type">
                                    <?php foreach(['technical','cultural','sports','workshop','seminar','hackathon','other'] as $t): ?>
                                    <option value="<?php echo $t; ?>" <?php echo ($event['event_type']??'')==$t?'selected':''; ?>><?php echo ucfirst($t); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Venue</label>
                            <input type="text" name="venue" placeholder="e.g. Main Auditorium, Block A" value="<?php echo htmlspecialchars($event['venue']??''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Rules & Guidelines</label>
                            <textarea name="rules" rows="3" placeholder="Event rules, eligibility criteria..."><?php echo htmlspecialchars($event['rules']??''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Prizes</label>
                            <textarea name="prizes" rows="2" placeholder="1st Prize: ₹5000, 2nd Prize: ₹3000..."><?php echo htmlspecialchars($event['prizes']??''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Schedule -->
                    <div class="card">
                        <div class="card-title" style="margin-bottom:1.5rem;">Schedule & Registration</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Event Date *</label>
                                <input type="date" name="event_date" required value="<?php echo htmlspecialchars($event['event_date']??''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Start Time</label>
                                <input type="time" name="event_time" value="<?php echo htmlspecialchars($event['event_time']??''); ?>">
                            </div>
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" value="<?php echo htmlspecialchars($event['end_date']??''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Registration Deadline</label>
                                <input type="datetime-local" name="registration_deadline" value="<?php echo htmlspecialchars(isset($event['registration_deadline'])?str_replace(' ','T',$event['registration_deadline']):''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Max Participants</label>
                                <input type="number" name="max_participants" min="1" value="<?php echo htmlspecialchars($event['max_participants']??100); ?>">
                            </div>
                            <div class="form-group">
                                <label>Entry Fee (₹)</label>
                                <input type="number" name="fees" min="0" step="0.01" value="<?php echo htmlspecialchars($event['fees']??0); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- RIGHT COLUMN -->
                <div>
                    <div class="card">
                        <div class="card-title" style="margin-bottom:1.5rem;">Event Poster</div>
                        <div class="form-group">
                            <label>Upload Poster / Banner</label>
                            <input type="file" name="poster" accept="image/*">
                            <?php if(!empty($event['poster'])): ?>
                            <div style="margin-top:8px;"><img src="<?php echo BASE_URL; ?>/uploads/posters/<?php echo $event['poster']; ?>" style="width:100%;height:120px;object-fit:cover;border-radius:8px;" alt="poster"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-title" style="margin-bottom:1.5rem;">Assignment</div>
                        <?php if($_SESSION['role']==='admin'): ?>
                        <div class="form-group">
                            <label>Organizer *</label>
                            <select name="organizer_id" required>
                                <option value="">Select Organizer</option>
                                <?php foreach($organizer_list as $o): ?>
                                <option value="<?php echo $o['id']; ?>" <?php echo ($event['organizer_id']??'')==$o['id']?'selected':''; ?>><?php echo htmlspecialchars($o['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Faculty Coordinator</label>
                            <select name="faculty_id">
                                <option value="">Select Faculty</option>
                                <?php foreach($faculty_list as $f): ?>
                                <option value="<?php echo $f['id']; ?>" <?php echo ($event['faculty_id']??'')==$f['id']?'selected':''; ?>><?php echo htmlspecialchars($f['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if(!empty($judges_list)): ?>
                        <div class="form-group">
                            <label>Assign Judges (multi-select)</label>
                            <select name="judges[]" multiple style="height:100px;">
                                <?php foreach($judges_list as $j): ?>
                                <option value="<?php echo $j['id']; ?>" <?php echo in_array($j['id'],$assigned_judges)?'selected':''; ?>><?php echo htmlspecialchars($j['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card">
                        <div class="card-title" style="margin-bottom:1.5rem;">Settings</div>
                        <?php if($_SESSION['role']==='admin'): ?>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <?php foreach(['draft','pending','approved','active','completed','cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo ($event['status']??'pending')==$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:1rem;">
                            <input type="checkbox" name="is_featured" value="1" <?php echo ($event['is_featured']??0)?'checked':''; ?>> 
                            <span style="font-size:0.9rem;">⭐ Feature this event on homepage</span>
                        </label>
                        <?php endif; ?>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:1rem;">
                            <input type="checkbox" name="team_event" value="1" <?php echo ($event['team_event']??0)?'checked':''; ?>> 
                            <span style="font-size:0.9rem;">👥 Team-based event</span>
                        </label>
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
                            <i class="fas fa-<?php echo $edit_id?'save':'plus'; ?>"></i> <?php echo $edit_id?'Update Event':'Create Event'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<?php 
$base = $_SESSION['role'] === 'admin' ? '../' : '../';
include $base . 'includes/footer.php'; 
?>