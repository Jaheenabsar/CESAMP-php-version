<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer','faculty']);
$page_title = 'Results';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action']==='add_result') {
    $event_id = (int)$_POST['event_id'];
    $participant_id = (int)$_POST['participant_id'];
    $rank = (int)$_POST['rank'];
    $score = (float)$_POST['score'];
    $remarks = sanitize($_POST['remarks']);
    $added_by = (int)$_SESSION['user_id'];
    
    // Upsert
    $exists = fetchOne("SELECT id FROM results WHERE event_id=$event_id AND participant_id=$participant_id");
    if ($exists) {
        query("UPDATE results SET `rank`=$rank, score=$score, remarks='$remarks' WHERE event_id=$event_id AND participant_id=$participant_id");
    } else {
        query("INSERT INTO results (event_id, participant_id, `rank`, score, remarks, added_by) VALUES ($event_id,$participant_id,$rank,$score,'$remarks',$added_by)");
    }
    addNotification($participant_id, 'Results Announced!', 'Results for your event have been posted. Rank: #' . $rank, 'success', BASE_URL.'/participant/results.php');
    redirect(BASE_URL . '/admin/results.php?event_id='.$event_id.'&msg=Result+saved');
}

$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$events_list = fetchAll("SELECT id, title FROM events WHERE status IN ('active','completed') ORDER BY event_date DESC");
$results = $event_id ? fetchAll("SELECT r.*, u.full_name, u.department FROM results r JOIN users u ON r.participant_id=u.id WHERE r.event_id=$event_id ORDER BY r.`rank` ASC, r.score DESC") : [];
$registered_participants = $event_id ? fetchAll("SELECT reg.participant_id, u.full_name FROM registrations reg JOIN users u ON reg.participant_id=u.id WHERE reg.event_id=$event_id AND reg.status='approved'") : [];
$selected_event = $event_id ? fetchOne("SELECT * FROM events WHERE id=$event_id") : null;

include '../includes/header.php';
$sidebar = $_SESSION['role']==='admin' ? 'sidebar.php' : ($_SESSION['role']==='organizer' ? '../organizer/sidebar.php' : '../faculty/sidebar.php');
?>
<div class="layout">
    <div class="sidebar"><?php include $sidebar; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-trophy" style="color:var(--warning);"></i> Results Management</h1>
            <p>Upload and manage event results</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <!-- Event Selection -->
        <div class="card" style="margin-bottom:1.5rem;">
            <div class="card-title" style="margin-bottom:1rem;">Select Event</div>
            <select onchange="location='results.php?event_id='+this.value" style="max-width:400px;">
                <option value="">Choose an event...</option>
                <?php foreach($events_list as $ev): ?>
                <option value="<?php echo $ev['id']; ?>" <?php echo $event_id==$ev['id']?'selected':''; ?>><?php echo htmlspecialchars($ev['title']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if($event_id && $selected_event): ?>
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;align-items:start;">
            <!-- Add Result Form -->
            <div class="card" style="position:sticky;top:90px;">
                <div class="card-title" style="margin-bottom:1.5rem;">Add / Update Result</div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_result">
                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                    <div class="form-group">
                        <label>Participant</label>
                        <select name="participant_id" required>
                            <option value="">Select participant...</option>
                            <?php foreach($registered_participants as $rp): ?>
                            <option value="<?php echo $rp['participant_id']; ?>"><?php echo htmlspecialchars($rp['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Rank</label>
                            <input type="number" name="rank" min="1" placeholder="1">
                        </div>
                        <div class="form-group">
                            <label>Score</label>
                            <input type="number" name="score" step="0.01" placeholder="85.5">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Remarks</label>
                        <textarea name="remarks" rows="2" placeholder="Excellent performance..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Save Result</button>
                </form>
            </div>
            
            <!-- Results Table -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Results: <?php echo htmlspecialchars($selected_event['title']); ?></div>
                </div>
                <div class="table-container">
                    <table>
                        <thead><tr><th>Rank</th><th>Participant</th><th>Department</th><th>Score</th><th>Remarks</th><th>Certificate</th></tr></thead>
                        <tbody>
                        <?php foreach($results as $res): ?>
                        <tr>
                            <td>
                                <div style="font-size:1.5rem;">
                                    <?php echo $res['rank']==1?'🥇':($res['rank']==2?'🥈':($res['rank']==3?'🥉':'#'.$res['rank'])); ?>
                                </div>
                            </td>
                            <td style="font-weight:600;"><?php echo htmlspecialchars($res['full_name']); ?></td>
                            <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($res['department']??''); ?></td>
                            <td>
                                <?php if($res['score']): ?>
                                <span style="font-family:monospace;font-weight:700;color:var(--accent);"><?php echo $res['score']; ?></span>
                                <?php else: ?><span style="color:var(--muted);">N/A</span><?php endif; ?>
                            </td>
                            <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($res['remarks']??''); ?></td>
                            <td>
                                <?php if($res['certificate_generated']): ?>
                                <span class="badge badge-success">Issued</span>
                                <?php else: ?>
                                <a href="generate_cert.php?result_id=<?php echo $res['id']; ?>" class="btn btn-outline btn-sm">Generate</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($results)): ?><tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--muted);">No results posted yet</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>