<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Payments';

// Mark as paid
if (isset($_GET['mark_paid']) && is_numeric($_GET['mark_paid'])) {
    $reg_id = (int)$_GET['mark_paid'];
    $reg = fetchOne("SELECT * FROM registrations WHERE id=$reg_id");
    if ($reg) {
        query("UPDATE registrations SET payment_status='paid' WHERE id=$reg_id");
        $txn = 'TXN-' . strtoupper(uniqid());
        query("INSERT INTO payments (registration_id, participant_id, event_id, amount, payment_method, transaction_id, status, paid_at) VALUES ($reg_id,{$reg['participant_id']},{$reg['event_id']},{$reg['payment_amount']},'cash','$txn','completed',NOW())");
        addNotification($reg['participant_id'], 'Payment Confirmed', 'Your payment has been confirmed. You are all set!', 'success');
        redirect(BASE_URL . '/admin/payments.php?msg=Payment+marked+as+paid');
    }
}

$payments = fetchAll("SELECT r.id as reg_id, r.reg_number, r.payment_status, r.payment_amount, r.registered_at, e.title as event_title, u.full_name as p_name, u.email as p_email, p.transaction_id, p.payment_method, p.paid_at FROM registrations r JOIN events e ON r.event_id=e.id JOIN users u ON r.participant_id=u.id LEFT JOIN payments p ON p.registration_id=r.id WHERE r.payment_amount > 0 ORDER BY r.registered_at DESC");

$total_revenue = fetchOne("SELECT COALESCE(SUM(payment_amount),0) as s FROM registrations WHERE payment_status='paid'")['s'];
$pending_amount = fetchOne("SELECT COALESCE(SUM(payment_amount),0) as s FROM registrations WHERE payment_status='pending' AND payment_amount>0")['s'];
$total_paid_count = fetchOne("SELECT COUNT(*) as c FROM registrations WHERE payment_status='paid'")['c'];

include '../includes/header.php';
?>
<div class="layout">
  <div class="sidebar"><?php include 'sidebar.php';?></div>
  <div class="main-content">
    <div class="page-header"><h1>💳 Payments</h1><p>Track and manage event payments</p></div>

    <?php if(isset($_GET['msg'])):?><div class="alert alert-success"><?php echo sanitize($_GET['msg']);?></div><?php endif;?>

    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
      <div class="stat-card green"><div class="stat-icon">💰</div><div class="stat-number">₹<?php echo number_format($total_revenue);?></div><div class="stat-label">Total Revenue</div></div>
      <div class="stat-card pink"><div class="stat-icon">⏳</div><div class="stat-number">₹<?php echo number_format($pending_amount);?></div><div class="stat-label">Pending Payments</div></div>
      <div class="stat-card blue"><div class="stat-icon">✅</div><div class="stat-number"><?php echo $total_paid_count;?></div><div class="stat-label">Confirmed Payments</div></div>
    </div>

    <div class="card">
      <div class="table-container">
        <table>
          <thead><tr><th>Participant</th><th>Event</th><th>Amount</th><th>Status</th><th>Method</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach($payments as $p):?>
          <tr>
            <td>
              <div style="font-weight:600;"><?php echo htmlspecialchars($p['p_name']);?></div>
              <div style="font-size:0.75rem;color:var(--muted);"><?php echo htmlspecialchars($p['reg_number']);?></div>
            </td>
            <td style="font-size:0.85rem;"><?php echo htmlspecialchars(substr($p['event_title'],0,35));?></td>
            <td><span style="font-weight:700;color:var(--accent);">₹<?php echo number_format($p['payment_amount'],2);?></span></td>
            <td>
              <span class="badge badge-<?php echo $p['payment_status']=='paid'?'success':($p['payment_status']=='pending'?'warning':'danger');?>">
                <?php echo ucfirst($p['payment_status']);?>
              </span>
            </td>
            <td style="color:var(--muted);font-size:0.85rem;"><?php echo $p['payment_method'] ? ucfirst($p['payment_method']) : '-';?></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?php echo $p['paid_at'] ? formatDate($p['paid_at']) : timeAgo($p['registered_at']);?></td>
            <td>
              <?php if($p['payment_status']==='pending'):?>
              <a href="payments.php?mark_paid=<?php echo $p['reg_id'];?>" class="btn btn-success btn-sm" onclick="return confirm('Mark this payment as paid?')">Mark Paid</a>
              <?php else:?>
              <span style="color:var(--muted);font-size:0.8rem;">✓ Done</span>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach;?>
          <?php if(empty($payments)):?><tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--muted);">No paid events found</td></tr><?php endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php';?>
