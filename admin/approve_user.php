<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
// Redirect to users with approve action
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
redirect(BASE_URL . "/admin/users.php?action=$action&id=$id");
