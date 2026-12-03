<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Attendance';
// Reuse organizer attendance with admin sidebar
$_SESSION['role_override'] = 'admin';
include '../organizer/attendance.php';
