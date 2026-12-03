<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireLogin();
$page_title = 'My Profile';
$uid = $_SESSION['user_id'];
$user = fetchOne("SELECT * FROM users WHERE id=$uid");

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = sanitize($_POST['full_name']);
    $phone      = sanitize($_POST['phone']);
    $department = sanitize($_POST['department']);

    if (strlen($full_name) < 3) {
        $error = 'Name must be at least 3 characters.';
    } else {
        // Password change
        if (!empty($_POST['new_password'])) {
            if (!password_verify($_POST['current_password'], $user['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($_POST['new_password']) < 6) {
                $error = 'New password must be at least 6 characters.';
            } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                $error = 'New passwords do not match.';
            } else {
                $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                query("UPDATE users SET password='$hashed' WHERE id=$uid");
                $success = 'Password updated successfully.';
            }
        }

        if (!$error) {
            query("UPDATE users SET full_name='$full_name', phone='$phone', department='$department' WHERE id=$uid");
            $_SESSION['full_name'] = $full_name;
            $user = fetchOne("SELECT * FROM users WHERE id=$uid");
            $success = $success ?: 'Profile updated successfully!';
        }
    }
}

// Redirect to correct profile based on role
$base = '../';
include $base . 'includes/header.php';

// Build sidebar based on role
$role = $_SESSION['role'];
?>
<div class="layout">
  <div class="sidebar">
    <?php if($role==='admin'): include '../admin/sidebar.php';
    elseif($role==='organizer'): include '../organizer/sidebar.php';
    elseif($role==='faculty'):?>
      <div class="sidebar-section"><div class="sidebar-label">Navigation</div>
        <a href="../faculty/dashboard.php" class="sidebar-link"><i class="fas fa-home"></i> Dashboard</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    <?php else:?>
      <?php $cur='profile.php'; $links=['My Account'=>[['dashboard.php','fa-home','Dashboard'],['profile.php','fa-user','My Profile']],'Events'=>[['../events.php','fa-search','Browse Events'],['my_events.php','fa-ticket-alt','My Registrations']],'Records'=>[['results.php','fa-trophy','My Results'],['certificates.php','fa-certificate','Certificates']],'Other'=>[['feedback.php','fa-star','Give Feedback'],['../logout.php','fa-sign-out-alt','Logout']]];
      foreach($links as $sec=>$ls):?><div class="sidebar-section"><div class="sidebar-label"><?php echo $sec;?></div><?php foreach($ls as $l):?><a href="<?php echo $l[0];?>" class="sidebar-link <?php echo $cur==$l[0]?'active':'';?>"><i class="fas <?php echo $l[1];?>"></i> <?php echo $l[2];?></a><?php endforeach;?></div><?php endforeach;?>
    <?php endif;?>
  </div>

  <div class="main-content">
    <div class="page-header"><h1>My Profile</h1><p>Manage your account information</p></div>

    <?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error;?></div><?php endif;?>
    <?php if($success):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success;?></div><?php endif;?>

    <div style="display:grid;grid-template-columns:280px 1fr;gap:1.5rem;align-items:start;">
      <!-- Profile Card -->
      <div class="card" style="text-align:center;">
        <div class="avatar" style="width:80px;height:80px;font-size:2rem;margin:0 auto 1rem;"><?php echo strtoupper(substr($user['full_name'],0,1));?></div>
        <div style="font-weight:700;font-size:1.1rem;"><?php echo htmlspecialchars($user['full_name']);?></div>
        <div style="color:var(--accent);font-size:0.85rem;text-transform:capitalize;margin:4px 0;"><?php echo $user['role'];?></div>
        <div style="color:var(--muted);font-size:0.82rem;"><?php echo htmlspecialchars($user['email']);?></div>
        <?php if($user['department']):?><span class="badge badge-primary" style="margin-top:0.75rem;"><?php echo htmlspecialchars($user['department']);?></span><?php endif;?>
        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--border);">
          <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--muted);">
            <span>Member since</span>
            <span><?php echo formatDate($user['created_at']);?></span>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--muted);margin-top:6px;">
            <span>Status</span>
            <span class="badge badge-<?php echo $user['is_approved']?'success':'warning';?>"><?php echo $user['is_approved']?'Active':'Pending';?></span>
          </div>
        </div>
      </div>

      <!-- Edit Form -->
      <div>
        <div class="card">
          <div class="card-title" style="margin-bottom:1.5rem;">Edit Profile</div>
          <form method="POST">
            <div class="form-grid">
              <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']);?>" required>
              </div>
              <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?php echo htmlspecialchars($user['email']);?>" disabled style="opacity:0.6;cursor:not-allowed;">
              </div>
              <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']??'');?>" placeholder="+91 9876543210">
              </div>
              <div class="form-group">
                <label>Department</label>
                <select name="department">
                  <option value="">Select Department</option>
                  <?php foreach(['Computer Science','Electronics','Mechanical','Civil','Electrical','Information Technology','Business Administration','Arts & Humanities','Other'] as $d):?>
                  <option value="<?php echo $d;?>" <?php echo $user['department']==$d?'selected':'';?>><?php echo $d;?></option>
                  <?php endforeach;?>
                </select>
              </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
          </form>
        </div>

        <div class="card" style="margin-top:1.5rem;">
          <div class="card-title" style="margin-bottom:1.5rem;">Change Password</div>
          <form method="POST">
            <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($user['full_name']);?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($user['phone']??'');?>">
            <input type="hidden" name="department" value="<?php echo htmlspecialchars($user['department']??'');?>">
            <div class="form-grid">
              <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" placeholder="••••••••">
              </div>
              <div></div>
              <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" placeholder="Min 6 characters">
              </div>
              <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Repeat new password">
              </div>
            </div>
            <button type="submit" class="btn btn-warning"><i class="fas fa-lock"></i> Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include $base . 'includes/footer.php';?>
