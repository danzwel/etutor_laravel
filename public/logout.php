<?php
session_start();
require_once 'config/database.php';

// Destroy session
$_SESSION = array();

// Delete cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy remember me cookie
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time()-3600, '/');
}

session_destroy();

header("Location: " . SITE_URL . "/login.php");
exit();
?>
