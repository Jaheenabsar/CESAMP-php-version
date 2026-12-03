<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('faculty');
// Redirect to dashboard which shows assigned events
redirect(BASE_URL . '/faculty/dashboard.php');
