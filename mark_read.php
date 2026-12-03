<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
requireLogin();
query("UPDATE notifications SET is_read=1 WHERE user_id=" . (int)$_SESSION['user_id']);
redirect(BASE_URL . '/notifications.php');
