<?php
// =====================================================
// logout.php — Destroys session and redirects to login
// =====================================================

session_start();
$_SESSION = [];
session_destroy();
header("Location: login.php");
exit;
