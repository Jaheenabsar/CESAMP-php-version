<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('participant');
$page_title = 'Download Certificate';
$uid = $_SESSION['user_id'];

$result_id = isset($_GET['result_id']) ? (int)$_GET['result_id'] : 0;
$res = fetchOne("SELECT res.*, e.title as event_title, e.event_date, ec.name as cat_name FROM results res JOIN events e ON res.event_id=e.id LEFT JOIN event_categories ec ON e.category_id=ec.id WHERE res.id=$result_id AND res.participant_id=$uid AND res.certificate_generated=1");

if (!$res) { redirect(BASE_URL . '/participant/certificates.php'); }

$user = fetchOne("SELECT * FROM users WHERE id=$uid");
$cert_id = 'CERT-' . strtoupper(substr(md5($result_id . $uid), 0, 8));

include '../includes/header.php';
?>
<div style="max-width:700px;margin:2rem auto;padding:0 1rem;">
  <div style="text-align:center;margin-bottom:1.5rem;">
    <a href="certificates.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm" style="margin-left:0.5rem;"><i class="fas fa-print"></i> Print / Save PDF</button>
  </div>

  <!-- CERTIFICATE -->
  <div id="certificate" style="background:white;color:#1a1a2e;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.4);">
    <!-- Top border decoration -->
    <div style="height:8px;background:linear-gradient(90deg,#6c63ff,#ff6584,#43d9ad,#ffd166);"></div>

    <div style="padding:3rem;text-align:center;position:relative;">
      <!-- Corner decorations -->
      <div style="position:absolute;top:20px;left:20px;width:50px;height:50px;border-top:3px solid #6c63ff;border-left:3px solid #6c63ff;border-radius:4px 0 0 0;"></div>
      <div style="position:absolute;top:20px;right:20px;width:50px;height:50px;border-top:3px solid #6c63ff;border-right:3px solid #6c63ff;border-radius:0 4px 0 0;"></div>
      <div style="position:absolute;bottom:20px;left:20px;width:50px;height:50px;border-bottom:3px solid #6c63ff;border-left:3px solid #6c63ff;border-radius:0 0 0 4px;"></div>
      <div style="position:absolute;bottom:20px;right:20px;width:50px;height:50px;border-bottom:3px solid #6c63ff;border-right:3px solid #6c63ff;border-radius:0 0 4px 0;"></div>

      <!-- Logo -->
      <div style="font-size:3rem;margin-bottom:0.5rem;">🎓</div>
      <div style="font-size:0.75rem;letter-spacing:4px;text-transform:uppercase;color:#6c63ff;margin-bottom:0.5rem;">Campus ESAMP</div>
      <div style="font-size:0.65rem;letter-spacing:2px;text-transform:uppercase;color:#999;margin-bottom:2rem;">Department of <?php echo htmlspecialchars($user['department']??'Academic Excellence');?></div>

      <div style="font-size:1rem;letter-spacing:2px;text-transform:uppercase;color:#333;margin-bottom:1rem;">Certificate of Achievement</div>
      <div style="font-size:0.9rem;color:#666;margin-bottom:0.75rem;">This is to certify that</div>

      <div style="font-family:'Syne',sans-serif;font-size:2.2rem;font-weight:800;color:#1a1a2e;border-bottom:2px solid #6c63ff;display:inline-block;padding-bottom:6px;margin-bottom:1rem;">
        <?php echo htmlspecialchars($user['full_name']);?>
      </div>

      <div style="font-size:0.9rem;color:#666;margin-bottom:0.5rem;">has successfully participated and</div>
      <?php if($res['rank'] && $res['rank']<=3):?>
      <div style="font-size:1rem;color:#333;font-weight:600;margin-bottom:0.5rem;">achieved <span style="color:<?php echo $res['rank']==1?'#f59e0b':($res['rank']==2?'#9ca3af':'#b45309');?>;font-size:1.2rem;font-weight:800;"><?php echo $res['rank']==1?'1st Place':($res['rank']==2?'2nd Place':'3rd Place');?></span> in</div>
      <?php else:?>
      <div style="font-size:1rem;color:#333;font-weight:600;margin-bottom:0.5rem;">successfully completed</div>
      <?php endif;?>

      <div style="font-size:1.4rem;font-weight:700;color:#6c63ff;margin-bottom:0.5rem;"><?php echo htmlspecialchars($res['event_title']);?></div>
      <?php if($res['cat_name']):?><div style="font-size:0.85rem;color:#999;margin-bottom:1.5rem;"><?php echo htmlspecialchars($res['cat_name']);?> Event</div><?php endif;?>

      <div style="display:inline-block;background:#f3f4f6;border-radius:8px;padding:6px 16px;font-size:0.85rem;color:#666;margin-bottom:2rem;">
        Held on <?php echo formatDate($res['event_date']);?>
      </div>

      <?php if($res['score']):?>
      <div style="margin-bottom:1.5rem;">
        <span style="background:#eef2ff;color:#6c63ff;padding:8px 20px;border-radius:20px;font-weight:700;">Score: <?php echo $res['score'];?></span>
      </div>
      <?php endif;?>

      <!-- Signatures -->
      <div style="display:flex;justify-content:space-around;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #e5e7eb;">
        <div style="text-align:center;">
          <div style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;color:#6c63ff;margin-bottom:4px;">Campus ESAMP</div>
          <div style="border-top:1px solid #ccc;padding-top:6px;font-size:0.75rem;color:#999;">Authorized Signatory</div>
        </div>
        <div style="text-align:center;">
          <div style="font-size:0.75rem;color:#bbb;margin-bottom:4px;"><?php echo $cert_id;?></div>
          <div style="border-top:1px solid #ccc;padding-top:6px;font-size:0.75rem;color:#999;">Certificate ID</div>
        </div>
        <div style="text-align:center;">
          <div style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;color:#6c63ff;margin-bottom:4px;"><?php echo date('d M Y');?></div>
          <div style="border-top:1px solid #ccc;padding-top:6px;font-size:0.75rem;color:#999;">Date of Issue</div>
        </div>
      </div>
    </div>

    <!-- Bottom border -->
    <div style="height:8px;background:linear-gradient(90deg,#ffd166,#43d9ad,#ff6584,#6c63ff);"></div>
  </div>
</div>
<style>
@media print {
  .navbar, .sidebar, .btn, footer, div[style*="margin-bottom:1.5rem"] { display:none !important; }
  body { background:white; }
  #certificate { box-shadow:none; border:1px solid #ddd; }
}
</style>
<?php include '../includes/footer.php';?>
