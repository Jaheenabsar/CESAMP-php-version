<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id) {
    $ev = fetchOne("SELECT status FROM events WHERE id=$id");
    if ($ev) {
        $new = $ev['status'] === 'active' ? 'draft' : 'active';
        query("UPDATE events SET status='$new' WHERE id=$id");
    }
}
redirect(BASE_URL . '/admin/events.php?msg=Event+status+updated');
