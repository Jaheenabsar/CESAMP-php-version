<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'Entry Pass';
$uid = $_SESSION['user_id'];

$reg_id = isset($_GET['reg_id']) ? (int)$_GET['reg_id'] : 0;
$reg = fetchOne("SELECT r.*, e.title, e.event_date, e.event_time, e.venue, e.event_type, ec.name as cat_name, ec.color as cat_color, u2.full_name as org_name FROM registrations r JOIN events e ON r.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id LEFT JOIN users u2 ON e.organizer_id=u2.id WHERE r.id=$reg_id AND r.participant_id=$uid");

if (!$reg) { redirect(BASE_URL . '/participant/my_events.php'); }

$user = fetchOne("SELECT * FROM users WHERE id=$uid");

// Mark entry pass as generated
query("UPDATE registrations SET entry_pass_generated=1 WHERE id=$reg_id");

include '../includes/header.php';
?>
<div style="max-width:500px;margin:2rem auto;padding:0 1rem;">
  <div style="text-align:center;margin-bottom:1.5rem;">
    <a href="my_events.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to My Events</a>
  </div>

  <!-- Entry Pass Card -->
  <div style="background:linear-gradient(145deg,#1a1a3e,#0d0d1a);border:1px solid rgba(108,99,255,0.4);border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(108,99,255,0.2);">
    <!-- Header -->
    <div style="background:linear-gradient(135deg,var(--primary),var(--secondary));padding:1.5rem;text-align:center;position:relative;">
      <div style="font-family:'Syne',sans-serif;font-size:0.7rem;letter-spacing:4px;text-transform:uppercase;margin-bottom:0.5rem;opacity:0.85;">Entry Pass</div>
      <div style="font-family:'Syne',sans-serif;font-size:1.4rem;font-weight:800;"><?php echo htmlspecialchars($reg['title']);?></div>
      <div style="font-size:0.85rem;margin-top:6px;opacity:0.85;"><?php echo htmlspecialchars($reg['cat_name']??$reg['event_type']);?></div>
    </div>

    <!-- Dashed divider -->
    <div style="display:flex;align-items:center;padding:0 1.5rem;">
      <div style="width:20px;height:20px;background:var(--dark);border-radius:50%;margin-left:-2.5rem;flex-shrink:0;"></div>
      <div style="flex:1;border-top:2px dashed rgba(255,255,255,0.1);margin:0 0.5rem;"></div>
      <div style="width:20px;height:20px;background:var(--dark);border-radius:50%;margin-right:-2.5rem;flex-shrink:0;"></div>
    </div>

    <!-- Body -->
    <div style="padding:1.5rem;">
      <!-- Participant Info -->
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:1.5rem;">
        <div class="avatar" style="width:52px;height:52px;font-size:1.3rem;flex-shrink:0;"><?php echo strtoupper(substr($user['full_name'],0,1));?></div>
        <div>
          <div style="font-weight:700;font-size:1rem;"><?php echo htmlspecialchars($user['full_name']);?></div>
          <div style="font-size:0.8rem;color:var(--muted);"><?php echo htmlspecialchars($user['department']??'');?></div>
          <div style="font-size:0.78rem;color:var(--accent);"><?php echo htmlspecialchars($user['email']);?></div>
        </div>
      </div>

      <!-- Event Details Grid -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
        <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;">
          <div style="font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;">Date</div>
          <div style="font-weight:700;font-size:0.9rem;margin-top:2px;"><?php echo formatDate($reg['event_date']);?></div>
        </div>
        <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;">
          <div style="font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;">Time</div>
          <div style="font-weight:700;font-size:0.9rem;margin-top:2px;"><?php echo $reg['event_time'] ? date('h:i A', strtotime($reg['event_time'])) : 'TBA';?></div>
        </div>
        <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;grid-column:1/-1;">
          <div style="font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.5px;">Venue</div>
          <div style="font-weight:700;font-size:0.9rem;margin-top:2px;"><?php echo htmlspecialchars($reg['venue']??'TBA');?></div>
        </div>
      </div>

      <!-- QR Code (SVG-based placeholder) -->
      <div style="text-align:center;background:white;border-radius:12px;padding:1.2rem;margin-bottom:1.2rem;">
        <svg width="140" height="140" viewBox="0 0 140 140" xmlns="http://www.w3.org/2000/svg">
          <!-- Simplified QR-like pattern -->
          <rect width="140" height="140" fill="white"/>
          <!-- Top-left finder -->
          <rect x="10" y="10" width="40" height="40" rx="4" fill="#1a1a2e"/>
          <rect x="16" y="16" width="28" height="28" rx="2" fill="white"/>
          <rect x="20" y="20" width="20" height="20" rx="1" fill="#1a1a2e"/>
          <!-- Top-right finder -->
          <rect x="90" y="10" width="40" height="40" rx="4" fill="#1a1a2e"/>
          <rect x="96" y="16" width="28" height="28" rx="2" fill="white"/>
          <rect x="100" y="20" width="20" height="20" rx="1" fill="#1a1a2e"/>
          <!-- Bottom-left finder -->
          <rect x="10" y="90" width="40" height="40" rx="4" fill="#1a1a2e"/>
          <rect x="16" y="96" width="28" height="28" rx="2" fill="white"/>
          <rect x="20" y="100" width="20" height="20" rx="1" fill="#1a1a2e"/>
          <!-- Data modules -->
          <?php
          $modules = [[60,10],[65,10],[70,10],[60,15],[70,15],[65,20],[60,25],[68,25],[60,30],[65,35],[72,10],[78,10],[75,15],[80,20],[72,25],[78,30],[75,35],[10,60],[15,60],[20,65],[10,70],[18,70],[12,75],[20,75],[10,80],[16,80],[22,82],[12,85],[19,85],[60,60],[65,60],[70,55],[75,60],[68,65],[60,70],[65,70],[72,70],[60,75],[70,75],[78,70],[65,80],[72,80],[60,85],[68,85],[75,85],[80,60],[85,55],[82,65],[88,65],[80,70],[85,75],[80,80],[86,80],[82,85],[88,85]];
          foreach($modules as $m): echo "<rect x='{$m[0]}' y='{$m[1]}' width='4' height='4' fill='#1a1a2e'/>";
          endforeach;
          ?>
        </svg>
        <div style="font-family:monospace;font-size:0.7rem;color:#666;margin-top:6px;"><?php echo htmlspecialchars($reg['reg_number']);?></div>
      </div>

      <!-- Status -->
      <div style="text-align:center;margin-bottom:1rem;">
        <span class="badge badge-success" style="padding:8px 20px;font-size:0.85rem;"><i class="fas fa-check-circle"></i> REGISTERED &amp; APPROVED</span>
      </div>

      <!-- Reg number -->
      <div style="background:rgba(108,99,255,0.1);border:1px solid rgba(108,99,255,0.3);border-radius:10px;padding:12px;text-align:center;">
        <div style="font-size:0.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;">Registration Number</div>
        <div style="font-family:monospace;font-weight:700;font-size:1rem;color:var(--primary);margin-top:4px;"><?php echo htmlspecialchars($reg['reg_number']);?></div>
      </div>
    </div>

    <!-- Footer -->
    <div style="background:rgba(0,0,0,0.3);padding:1rem 1.5rem;display:flex;justify-content:space-between;align-items:center;">
      <div style="font-size:0.75rem;color:var(--muted);">Show this pass at the event entrance</div>
      <button onclick="window.print()" class="btn btn-outline btn-sm"><i class="fas fa-print"></i> Print</button>
    </div>
  </div>
</div>
<style>
@media print {
  .navbar, .sidebar, .btn, footer { display:none !important; }
  .layout { display:block; }
  .main-content { padding:0; }
  body { background:white; }
}
</style>
<?php include '../includes/footer.php';?>
