<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['organizer','faculty','judge']);
// Reuse participant profile
include '../participant/profile.php';
