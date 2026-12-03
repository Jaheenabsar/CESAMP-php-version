<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
requireLogin();
$page_title = 'Notifications';
$uid = $_SESSION['user_id'];

// Mark all read
if (isset($_GET['mark_all'])) {
    query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
    redirect(BASE_URL . '/notifications.php');
}

// Mark single read
if (isset($_GET['mark'])) {
    $nid = (int)$_GET['mark'];
    query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$uid");
}

$notifications = fetchAll("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 50");
// Mark all as read when page opened
query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");

include 'includes/header.php';
?>
<div style="max-width:700px;margin:0 auto;padding:2rem;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
    <h1 style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;"><i class="fas fa-bell" style="color:var(--primary);"></i> Notifications</h1>
    <a href="notifications.php?mark_all=1" class="btn btn-outline btn-sm">Mark All Read</a>
  </div>

  <?php if(empty($notifications)):?>
  <div class="card" style="text-align:center;padding:3rem;">
    <div style="font-size:3rem;margin-bottom:1rem;">🔔</div>
    <h3>No notifications yet</h3>
    <p style="color:var(--muted);">You're all caught up!</p>
  </div>
  <?php else:?>
  <div style="display:flex;flex-direction:column;gap:0.75rem;">
    <?php foreach($notifications as $n):
      $icons = ['success'=>'fa-check-circle','info'=>'fa-info-circle','warning'=>'fa-exclamation-triangle','error'=>'fa-times-circle'];
      $colors = ['success'=>'var(--success)','info'=>'var(--info)','warning'=>'var(--warning)','error'=>'var(--danger)'];
      $ic = $icons[$n['type']] ?? 'fa-info-circle';
      $cl = $colors[$n['type']] ?? 'var(--info)';
    ?>
    <div style="background:var(--card);border:1px solid <?php echo $n['is_read']?'var(--border)':'rgba(108,99,255,0.4)';?>;border-radius:12px;padding:1rem;display:flex;gap:12px;align-items:flex-start;">
      <div style="width:36px;height:36px;background:<?php echo $cl;?>22;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <i class="fas <?php echo $ic;?>" style="color:<?php echo $cl;?>;"></i>
      </div>
      <div style="flex:1;">
        <div style="font-weight:<?php echo $n['is_read']?'500':'700';?>;"><?php echo htmlspecialchars($n['title']??'Notification');?></div>
        <div style="font-size:0.88rem;color:var(--muted);margin-top:2px;"><?php echo htmlspecialchars($n['message']);?></div>
        <div style="font-size:0.75rem;color:var(--muted);margin-top:6px;"><?php echo timeAgo($n['created_at']);?></div>
      </div>
      <?php if(!$n['is_read']):?><div style="width:8px;height:8px;background:var(--primary);border-radius:50%;margin-top:4px;flex-shrink:0;"></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</div>
<?php include 'includes/footer.php';?>
