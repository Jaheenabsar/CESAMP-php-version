<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer']);
$page_title = 'Attendance';
$uid = $_SESSION['user_id'];

// Mark attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $event_id = (int)$_POST['event_id'];
    $participant_id = (int)$_POST['participant_id'];
    $method = sanitize($_POST['method']);
    
    // Check not already marked
    $exists = fetchOne("SELECT id FROM attendance WHERE event_id=$event_id AND participant_id=$participant_id");
    if (!$exists) {
        query("INSERT INTO attendance (event_id, participant_id, marked_by, method) VALUES ($event_id, $participant_id, $uid, '$method')");
        addNotification($participant_id, 'Attendance Marked', 'Your attendance has been recorded for the event.', 'success');
        redirect(BASE_URL . '/organizer/attendance.php?event_id='.$event_id.'&msg=Attendance+marked');
    }
}

$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

$where_events = $_SESSION['role']==='admin' ? "WHERE status IN ('active','completed')" : "WHERE organizer_id=$uid AND status IN ('active','completed')";
$events_list = fetchAll("SELECT id, title, event_date FROM events $where_events ORDER BY event_date DESC");

$registrations = [];
$attendance_map = [];
if ($event_id) {
    $registrations = fetchAll("SELECT r.id, r.participant_id, u.full_name, u.department, r.reg_number, r.status FROM registrations r JOIN users u ON r.participant_id=u.id WHERE r.event_id=$event_id AND r.status='approved'");
    $att_rows = fetchAll("SELECT participant_id, check_in_time, method FROM attendance WHERE event_id=$event_id");
    foreach($att_rows as $a) $attendance_map[$a['participant_id']] = $a;
}

$attended_count = count($attendance_map);
$total_reg = count($registrations);

$base = $_SESSION['role']==='admin' ? '../admin/' : './';
include '../includes/header.php';
$sidebar = $_SESSION['role']==='admin' ? '../admin/sidebar.php' : 'sidebar.php';
?>
<div class="layout">
    <div class="sidebar"><?php include $sidebar; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-clipboard-check" style="color:var(--accent);"></i> Attendance Management</h1>
            <p>Mark and track attendance for events</p>
        </div>
        
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><?php echo sanitize($_GET['msg']); ?></div><?php endif; ?>
        
        <!-- Event Select -->
        <div class="card" style="margin-bottom:1.5rem;">
            <div class="card-title" style="margin-bottom:1rem;">Select Event</div>
            <select onchange="location='attendance.php?event_id='+this.value" style="max-width:400px;">
                <option value="">Choose event...</option>
                <?php foreach($events_list as $ev): ?>
                <option value="<?php echo $ev['id']; ?>" <?php echo $event_id==$ev['id']?'selected':''; ?>><?php echo htmlspecialchars($ev['title']); ?> (<?php echo formatDate($ev['event_date']); ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if($event_id && !empty($registrations)): ?>
        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem;">
            <div class="stat-card blue"><div class="stat-icon">👥</div><div class="stat-number"><?php echo $total_reg; ?></div><div class="stat-label">Registered</div></div>
            <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-number"><?php echo $attended_count; ?></div><div class="stat-label">Attended</div></div>
            <div class="stat-card pink">
                <div class="stat-icon">📊</div>
                <div class="stat-number"><?php echo $total_reg>0?round(($attended_count/$total_reg)*100):0; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <div class="card-title">Participant List</div>
                <!-- Bulk mark all -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="mark_attendance" value="1">
                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                    <input type="hidden" name="method" value="manual">
                </form>
            </div>
            <div class="table-container">
                <table>
                    <thead><tr><th>Participant</th><th>Department</th><th>Reg No.</th><th>Attendance</th><th>Time</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach($registrations as $reg): 
                        $attended = isset($attendance_map[$reg['participant_id']]);
                    ?>
                    <tr style="<?php echo $attended?'background:rgba(6,214,160,0.04);':''; ?>">
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="avatar"><?php echo strtoupper(substr($reg['full_name'],0,1)); ?></div>
                                <div style="font-weight:600;font-size:0.88rem;"><?php echo htmlspecialchars($reg['full_name']); ?></div>
                            </div>
                        </td>
                        <td style="color:var(--muted);font-size:0.85rem;"><?php echo htmlspecialchars($reg['department']??''); ?></td>
                        <td style="font-family:monospace;font-size:0.75rem;color:var(--accent);"><?php echo htmlspecialchars($reg['reg_number']); ?></td>
                        <td>
                            <?php if($attended): ?>
                            <span class="badge badge-success"><i class="fas fa-check"></i> Present</span>
                            <?php else: ?>
                            <span class="badge badge-danger">Absent</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.8rem;color:var(--muted);">
                            <?php echo $attended ? date('h:i A', strtotime($attendance_map[$reg['participant_id']]['check_in_time'])) : '-'; ?>
                        </td>
                        <td>
                            <?php if(!$attended): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="mark_attendance" value="1">
                                <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                                <input type="hidden" name="participant_id" value="<?php echo $reg['participant_id']; ?>">
                                <input type="hidden" name="method" value="manual">
                                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Mark Present</button>
                            </form>
                            <?php else: ?>
                            <span style="color:var(--muted);font-size:0.8rem;"><?php echo ucfirst($attendance_map[$reg['participant_id']]['method']); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif($event_id): ?>
        <div class="card" style="text-align:center;padding:3rem;color:var(--muted);">
            <i class="fas fa-users" style="font-size:2rem;opacity:0.3;margin-bottom:1rem;"></i>
            <p>No approved registrations found for this event.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
