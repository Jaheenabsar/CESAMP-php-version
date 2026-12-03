<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
$page_title = 'Register';

if (isLoggedIn()) redirect(BASE_URL . '/index.php');

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = sanitize($_POST['full_name']);
    $email      = sanitize($_POST['email']);
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm_password'];
    $role       = sanitize($_POST['role']);
    $department = sanitize($_POST['department']);
    $phone      = sanitize($_POST['phone']);

    $allowed_roles = ['participant','organizer','faculty','judge'];

    if (strlen($full_name) < 3) {
        $error = 'Full name must be at least 3 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, $allowed_roles)) {
        $error = 'Invalid role selected.';
    } elseif (fetchOne("SELECT id FROM users WHERE email='$email'")) {
        $error = 'An account with this email already exists.';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        // Participants auto-approved, others need admin approval
        $is_approved = ($role === 'participant') ? 1 : 0;
        $email_verified = 1;

        query("INSERT INTO users (full_name, email, password, role, department, phone, is_approved, email_verified) VALUES ('$full_name','$email','$hashed','$role','$department','$phone',$is_approved,$email_verified)");
        $new_id = insertId();

        if ($is_approved) {
            $success = 'Account created! You can now login.';
        } else {
            $success = 'Account created! Please wait for admin approval before logging in.';
            // Notify admin
            $admin = fetchOne("SELECT id FROM users WHERE role='admin' LIMIT 1");
            if ($admin) addNotification($admin['id'], 'New User Registration', $full_name . ' registered as ' . $role . ' and needs approval.', 'info', BASE_URL.'/admin/users.php?filter=pending');
        }
    }
}

include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 70px);display:flex;align-items:center;justify-content:center;padding:2rem;">
  <div style="width:100%;max-width:520px;">
    <div style="text-align:center;margin-bottom:2rem;">
      <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--primary),var(--secondary));border-radius:20px;display:inline-flex;align-items:center;justify-content:center;font-size:1.8rem;margin-bottom:1rem;">🎓</div>
      <h1 style="font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;">Create Account</h1>
      <p style="color:var(--muted);">Join the Campus ESAMP platform</p>
    </div>

    <div class="card" style="padding:2rem;">
      <?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error;?></div><?php endif;?>
      <?php if($success):?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success;?></div>
        <div style="text-align:center;margin-top:1rem;"><a href="login.php" class="btn btn-primary">Go to Login</a></div>
      <?php else:?>
      <form method="POST">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Full Name *</label>
            <input type="text" name="full_name" placeholder="Your full name" required value="<?php echo htmlspecialchars($_POST['full_name']??'');?>">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label>Email Address *</label>
            <input type="email" name="email" placeholder="your@email.com" required value="<?php echo htmlspecialchars($_POST['email']??'');?>">
          </div>
          <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" placeholder="Min 6 characters" required>
          </div>
          <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" placeholder="Repeat password" required>
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="tel" name="phone" placeholder="+91 9876543210" value="<?php echo htmlspecialchars($_POST['phone']??'');?>">
          </div>
          <div class="form-group">
            <label>Department</label>
            <select name="department">
              <option value="">Select Department</option>
              <?php foreach(['Computer Science','Electronics','Mechanical','Civil','Electrical','Information Technology','Business Administration','Arts & Humanities','Other'] as $d):?>
              <option value="<?php echo $d;?>" <?php echo (($_POST['department']??'')===$d)?'selected':'';?>><?php echo $d;?></option>
              <?php endforeach;?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label>Register As *</label>
          <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem;margin-top:0.5rem;">
            <?php
            $roles = [
              'participant' => ['🎓','Participant','Browse & register for events'],
              'organizer'   => ['📋','Organizer','Create & manage events'],
              'faculty'     => ['👨‍🏫','Faculty','Coordinate & approve events'],
              'judge'       => ['⚖️','Judge','Evaluate competitions'],
            ];
            $sel_role = $_POST['role'] ?? 'participant';
            foreach($roles as $rv => [$icon,$label,$desc]):?>
            <label style="cursor:pointer;">
              <input type="radio" name="role" value="<?php echo $rv;?>" <?php echo $sel_role===$rv?'checked':'';?> style="display:none;" class="role-radio">
              <div class="role-card <?php echo $sel_role===$rv?'selected':'';?>" style="border:2px solid <?php echo $sel_role===$rv?'var(--primary)':'var(--border)';?>;border-radius:10px;padding:12px;text-align:center;transition:all 0.2s;">
                <div style="font-size:1.5rem;"><?php echo $icon;?></div>
                <div style="font-weight:700;font-size:0.88rem;margin-top:4px;"><?php echo $label;?></div>
                <div style="font-size:0.72rem;color:var(--muted);"><?php echo $desc;?></div>
              </div>
            </label>
            <?php endforeach;?>
          </div>
          <div style="margin-top:8px;font-size:0.78rem;color:var(--muted);"><i class="fas fa-info-circle"></i> Organizer & Faculty accounts require admin approval before login.</div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:0.5rem;"><i class="fas fa-user-plus"></i> Create Account</button>
      </form>
      <?php endif;?>
      <p style="text-align:center;margin-top:1.5rem;font-size:0.88rem;color:var(--muted);">Already have an account? <a href="login.php" style="color:var(--primary);">Login here</a></p>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('.role-radio').forEach(r => {
  r.addEventListener('change', function(){
    document.querySelectorAll('.role-card').forEach(c => {
      c.style.borderColor='var(--border)';
    });
    this.nextElementSibling.style.borderColor='var(--primary)';
  });
});
</script>
<?php include 'includes/footer.php';?>
