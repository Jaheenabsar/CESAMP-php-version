<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
$page_title = 'Login';

if (isLoggedIn()) redirect(BASE_URL . '/index.php');

$error = '';
$success = '';

if (isset($_GET['msg'])) $success = sanitize($_GET['msg']);
if (isset($_GET['error'])) $error = sanitize($_GET['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $user = fetchOne("SELECT * FROM users WHERE email='$email' AND is_active=1");
    
    if (!$user) {
        $error = 'No account found with this email.';
    } elseif (!$user['is_approved'] && $user['role'] !== 'admin') {
        $error = 'Your account is pending admin approval. Please wait for admin to approve your account.';
    } elseif (!password_verify($password, $user['password'])) {
        $error = 'Invalid password. Please try again.';
    } else {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['profile_pic'] = $user['profile_pic'];
        
        addNotification($user['id'], 'Login Successful', 'Welcome back, ' . $user['full_name'] . '!', 'success');
        
        switch($user['role']) {
            case 'admin': redirect(BASE_URL . '/admin/dashboard.php'); break;
            case 'organizer': redirect(BASE_URL . '/organizer/dashboard.php'); break;
            case 'faculty': redirect(BASE_URL . '/faculty/dashboard.php'); break;
            default: redirect(BASE_URL . '/participant/dashboard.php'); break;
        }
    }
}

include 'includes/header.php';
?>
<div style="min-height:calc(100vh - 70px);display:flex;align-items:center;justify-content:center;padding:2rem;background:radial-gradient(ellipse at center, rgba(108,99,255,0.08) 0%, transparent 70%);">
    <div style="width:100%;max-width:420px;">
        <div style="text-align:center;margin-bottom:2rem;">
            <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--primary),var(--secondary));border-radius:20px;display:inline-flex;align-items:center;justify-content:center;font-size:1.8rem;margin-bottom:1rem;">🎓</div>
            <h1 style="font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;">Welcome Back</h1>
            <p style="color:var(--muted);margin-top:6px;">Sign in to your EMS account</p>
        </div>
        
        <div class="card" style="padding:2rem;">
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
            <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="your@email.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;justify-content:center;font-size:1rem;margin-top:0.5rem;">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <p style="text-align:center;margin-top:1.5rem;color:var(--muted);font-size:0.9rem;">
                Don't have an account? <a href="<?php echo BASE_URL; ?>/register.php" style="color:var(--primary);font-weight:600;">Sign Up</a>
            </p>
        </div>
        
        <!-- Demo Credentials -->
        <div class="card" style="margin-top:1rem;">
            <div style="font-size:0.8rem;color:var(--muted);margin-bottom:0.75rem;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">Demo Accounts (password: password)</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                <?php 
                $demos = [
                    ['admin@college.edu','Admin','blue'],
                    ['faculty@college.edu','Faculty','purple'],
                    ['organizer@college.edu','Organizer','green'],
                    ['participant@college.edu','Participant','pink'],
                ];
                foreach($demos as $d): ?>
                <button onclick="fillDemo('<?php echo $d[0]; ?>')" style="background:var(--dark2);border:1px solid var(--border);border-radius:8px;padding:8px;cursor:pointer;color:var(--text);font-size:0.8rem;text-align:left;">
                    <div style="font-weight:600;"><?php echo $d[1]; ?></div>
                    <div style="color:var(--muted);font-size:0.72rem;"><?php echo $d[0]; ?></div>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<script>
function fillDemo(email) {
    document.querySelector('input[name="email"]').value = email;
    document.querySelector('input[name="password"]').value = 'password';
}
</script>
<?php include 'includes/footer.php'; ?>
