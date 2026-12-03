<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'Give Feedback';
$uid = $_SESSION['user_id'];

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = (int)$_POST['event_id'];
    $rating   = (int)$_POST['rating'];
    $comments = sanitize($_POST['comments']);

    if ($rating < 1 || $rating > 5) { $error = 'Please select a valid rating.'; }
    elseif (fetchOne("SELECT id FROM feedback WHERE event_id=$event_id AND participant_id=$uid")) {
        $error = 'You have already submitted feedback for this event.';
    } else {
        query("INSERT INTO feedback (event_id, participant_id, rating, comments) VALUES ($event_id,$uid,$rating,'$comments')");
        $success = 'Thank you! Your feedback has been submitted.';
    }
}

// Events the participant attended
$attended_events = fetchAll("SELECT DISTINCT e.id, e.title, e.event_date FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.participant_id=$uid AND r.status='approved' AND e.event_date <= CURDATE() ORDER BY e.event_date DESC");
$already_gave = array_column(fetchAll("SELECT event_id FROM feedback WHERE participant_id=$uid"), 'event_id');
$my_feedback = fetchAll("SELECT f.*, e.title FROM feedback f JOIN events e ON f.event_id=e.id WHERE f.participant_id=$uid ORDER BY f.created_at DESC");

include '../includes/header.php';
?>
<div class="layout">
  <div class="sidebar">
    <?php
    $cur = basename($_SERVER['PHP_SELF']);
    $links = [
      'My Account'=>[['dashboard.php','fa-home','Dashboard'],['profile.php','fa-user','My Profile']],
      'Events'=>[['../events.php','fa-search','Browse Events'],['my_events.php','fa-ticket-alt','My Registrations']],
      'Records'=>[['results.php','fa-trophy','My Results'],['certificates.php','fa-certificate','Certificates'],['attendance.php','fa-clipboard-check','Attendance']],
      'Other'=>[['feedback.php','fa-star','Give Feedback'],['../logout.php','fa-sign-out-alt','Logout']],
    ];
    foreach($links as $sec=>$ls):?>
    <div class="sidebar-section">
      <div class="sidebar-label"><?php echo $sec;?></div>
      <?php foreach($ls as $l):?>
      <a href="<?php echo $l[0];?>" class="sidebar-link <?php echo $cur==$l[0]?'active':'';?>"><i class="fas <?php echo $l[1];?>"></i> <?php echo $l[2];?></a>
      <?php endforeach;?>
    </div>
    <?php endforeach;?>
  </div>

  <div class="main-content">
    <div class="page-header">
      <h1>⭐ Give Feedback</h1>
      <p>Rate and review events you have attended</p>
    </div>

    <?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error;?></div><?php endif;?>
    <?php if($success):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success;?></div><?php endif;?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">
      <!-- Form -->
      <div class="card">
        <div class="card-title" style="margin-bottom:1.5rem;">Submit Feedback</div>
        <?php if(empty($attended_events)):?>
        <p style="color:var(--muted);">You haven't attended any events yet.</p>
        <?php else:?>
        <form method="POST">
          <div class="form-group">
            <label>Select Event</label>
            <select name="event_id" required>
              <option value="">Choose an event...</option>
              <?php foreach($attended_events as $ev):
                $already = in_array($ev['id'], $already_gave);
              ?>
              <option value="<?php echo $ev['id'];?>" <?php echo $already?'disabled':'';?>>
                <?php echo htmlspecialchars($ev['title']);?> (<?php echo formatDate($ev['event_date']);?>)<?php echo $already?' - Already rated':'';?>
              </option>
              <?php endforeach;?>
            </select>
          </div>
          <div class="form-group">
            <label>Your Rating</label>
            <div style="display:flex;gap:0.5rem;margin-top:0.5rem;" id="starContainer">
              <?php for($i=1;$i<=5;$i++):?>
              <label style="cursor:pointer;font-size:2rem;color:var(--border);transition:color 0.2s;" id="star<?php echo $i;?>" onmouseover="hoverStar(<?php echo $i;?>)" onmouseout="resetStars()" onclick="selectStar(<?php echo $i;?>)">★</label>
              <?php endfor;?>
            </div>
            <input type="hidden" name="rating" id="ratingInput" required>
          </div>
          <div class="form-group">
            <label>Comments</label>
            <textarea name="comments" rows="4" placeholder="Share your experience about this event..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
        </form>
        <?php endif;?>
      </div>

      <!-- My Previous Feedback -->
      <div>
        <div class="card">
          <div class="card-title" style="margin-bottom:1.5rem;">My Previous Feedback</div>
          <?php if(empty($my_feedback)):?>
          <p style="color:var(--muted);font-size:0.9rem;">No feedback submitted yet.</p>
          <?php else:?>
          <?php foreach($my_feedback as $fb):?>
          <div style="padding:12px 0;border-bottom:1px solid var(--border);">
            <div style="font-weight:600;font-size:0.9rem;"><?php echo htmlspecialchars($fb['title']);?></div>
            <div style="color:var(--warning);font-size:1.1rem;margin:4px 0;"><?php echo str_repeat('★',$fb['rating']) . str_repeat('☆',5-$fb['rating']);?></div>
            <?php if($fb['comments']):?><p style="font-size:0.82rem;color:var(--muted);"><?php echo htmlspecialchars($fb['comments']);?></p><?php endif;?>
            <div style="font-size:0.75rem;color:var(--muted);margin-top:4px;"><?php echo timeAgo($fb['created_at']);?></div>
          </div>
          <?php endforeach;?>
          <?php endif;?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
let selected = 0;
function hoverStar(n){ for(let i=1;i<=5;i++) document.getElementById('star'+i).style.color=i<=n?'var(--warning)':'var(--border)'; }
function resetStars(){ for(let i=1;i<=5;i++) document.getElementById('star'+i).style.color=i<=selected?'var(--warning)':'var(--border)'; }
function selectStar(n){ selected=n; document.getElementById('ratingInput').value=n; resetStars(); }
</script>
<?php include '../includes/footer.php';?>
