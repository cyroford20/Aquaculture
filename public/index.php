<?php
// =====================================================
// index.php — Entry Point
// =====================================================
// Redirects to login page or dashboard if already logged in
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

// Otherwise, redirect to login page
header("Location: login.php");
exit;
