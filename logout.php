<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/dbconnect.php';
session_unset();
session_destroy();
session_write_close();
setcookie(session_name(), '', time()-3600, '/');
header('Location: ' . BASE_URL . '/login.php?msg=Logged+out+successfully');
exit();
