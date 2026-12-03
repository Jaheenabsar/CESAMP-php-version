<?php
// ============================================================
// DATABASE CONNECTION - Campus ESAMP
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'campus_db');
define('BASE_URL', 'http://localhost/campus');
define('SITE_NAME', 'Campus ESAMP');
define('SITE_SHORT', 'Campus ESAMP');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die("<div style='font-family:sans-serif;padding:40px;text-align:center;background:#1a1a2e;color:#e94560;min-height:100vh;'>
        <h2>⚠️ Database Connection Failed</h2>
        <p>Error: " . mysqli_connect_error() . "</p>
        <p style='color:#aaa'>Please import <strong>database.sql</strong> and check your DB credentials in <strong>includes/dbconnect.php</strong></p>
    </div>");
}
mysqli_set_charset($conn, 'utf8mb4');

// Helper functions
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

function query($sql) {
    global $conn;
    return mysqli_query($conn,$sql);
}

function fetchAll($sql) {
    $result = query($sql);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
    return $rows;
}

function fetchOne($sql) {
    $result = query($sql);
    return mysqli_fetch_assoc($result);
}

function insertId() {
    global $conn;
    return mysqli_insert_id($conn);
}

function numRows($sql) {
    $result = query($sql);
    return mysqli_num_rows($result);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function generateRegNumber($event_id, $user_id) {
    return 'EMS-' . strtoupper(date('Y')) . '-E' . $event_id . '-P' . $user_id . '-' . rand(1000,9999);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hrs ago';
    return floor($time/86400) . ' days ago';
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function getUnreadNotifications($user_id) {
    return fetchAll("SELECT * FROM notifications WHERE user_id='$user_id' AND is_read=0 ORDER BY created_at DESC LIMIT 10");
}

function countUnread($user_id) {
    return numRows("SELECT id FROM notifications WHERE user_id='$user_id' AND is_read=0");
}

function addNotification($user_id, $title, $message, $type='info', $link='') {
    global $conn;
    $user_id = (int)$user_id;
    $title = sanitize($title);
    $message = sanitize($message);
    $type = sanitize($type);
    $link = sanitize($link);
    query("INSERT INTO notifications (user_id, title, message, type, link) VALUES ('$user_id','$title','$message','$type','$link')");
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/index.php?msg=Please+login+first');
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles)) {
        redirect(BASE_URL . '/index.php?error=Access+denied');
    }
}

function uploadFile($file, $folder = 'posters') {
    $allowed = ['jpg','jpeg','png','gif','pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $dest = UPLOAD_PATH . $folder . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return false;
}
?>
