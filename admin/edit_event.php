<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer']);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
redirect(BASE_URL . '/admin/create_event.php?id=' . $id);
