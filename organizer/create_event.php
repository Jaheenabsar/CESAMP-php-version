<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('organizer');
// Delegate to admin create_event (which already handles organizer role)
include '../admin/create_event.php';
