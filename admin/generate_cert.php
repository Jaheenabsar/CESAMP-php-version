<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','organizer','faculty']);

$result_id = isset($_GET['result_id']) ? (int)$_GET['result_id'] : 0;
if (!$result_id) redirect(BASE_URL . '/admin/results.php');

$res = fetchOne("SELECT res.*, e.title, e.event_date, u.full_name, u.department FROM results res JOIN events e ON res.event_id=e.id JOIN users u ON res.participant_id=u.id WHERE res.id=$result_id");
if (!$res) redirect(BASE_URL . '/admin/results.php');

// Mark as generated
$cert_filename = 'cert_' . $result_id . '_' . time() . '.html';
query("UPDATE results SET certificate_generated=1, certificate_path='$cert_filename' WHERE id=$result_id");
addNotification($res['participant_id'], '🎓 Certificate Ready!', 'Your certificate for "' . $res['title'] . '" is now available.', 'success', BASE_URL.'/participant/certificates.php');

redirect(BASE_URL . '/admin/results.php?msg=Certificate+generated+successfully');
