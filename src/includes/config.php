<?php
// =====================================================
// config.php — Database Connection & Session Configuration
// =====================================================
// This file connects to the MySQL database using mysqli
// and starts the PHP session for login & CSRF protection.
// Include this file in every PHP page that needs DB access.
// =====================================================

// Start session (needed for login & CSRF tokens)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = 'localhost';       // Database host (WAMP default)
$db_user = 'root';            // Default WAMP username
$db_pass = '';                 // Default WAMP password (empty)
$db_name = 'aquaculture_db';  // Our database name

// Sensor offline threshold in seconds (if no data for this long, show offline)
$sensor_offline_threshold = 60;

// Create connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check if connection was successful
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set character set to UTF-8 for proper encoding
mysqli_set_charset($conn, "utf8");
