<?php
// =====================================================
// receive_data.php — API Endpoint for WeMos D1 Mini
// =====================================================
// This file receives sensor data via HTTP POST from the
// ESP8266 microcontroller and inserts it into the database.
//
// Expected POST parameters:
//   - temperature (float)
//   - ph          (float)
//   - tds         (float)
//
// Returns JSON response with success/error status.
// =====================================================

// Set response type to JSON
header('Content-Type: application/json');

// Include database connection and functions
require_once __DIR__ . '/../../src/includes/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed']);
    exit;
}

// --- Validate API Key ---
// Check both header and POST/JSON body for API key
$api_key = $_SERVER['HTTP_X_API_KEY'] ?? ($_POST['api_key'] ?? '');
if (empty($api_key)) {
    // Try to get from JSON if available
    $json = json_decode(file_get_contents('php://input'), true);
    $api_key = $json['api_key'] ?? $api_key;
}

if (empty($api_key)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'API key is required']);
    exit;
}

// Check against api_keys table
$key_stmt = mysqli_prepare($conn, "SELECT id FROM api_keys WHERE api_key = ? AND is_active = 1");
mysqli_stmt_bind_param($key_stmt, "s", $api_key);
mysqli_stmt_execute($key_stmt);
$key_result = mysqli_stmt_get_result($key_stmt);
if (mysqli_num_rows($key_result) === 0) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key']);
    mysqli_stmt_close($key_stmt);
    exit;
}
mysqli_stmt_close($key_stmt);

// Read the POST data
// Support both form-encoded and JSON body
$data = [];

if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    // Parse JSON body
    $json = json_decode(file_get_contents('php://input'), true);
    $data = $json ?? [];
} else {
    // Parse form data
    $data = $_POST;
}

$temperature = isset($data['temperature']) ? floatval($data['temperature']) : null;
$ph          = isset($data['ph'])          ? floatval($data['ph'])          : null;
$tds         = isset($data['tds'])         ? floatval($data['tds'])         : null;

// Validate: all three values must be present
if ($temperature === null || $ph === null || $tds === null) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Missing required fields: temperature, ph, tds'
    ]);
    exit;
}

// Validate: values should be within reasonable sensor ranges
if ($temperature < -10 || $temperature > 60) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Temperature out of valid range (-10 to 60)']);
    exit;
}
if ($ph < 0 || $ph > 14) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'pH out of valid range (0 to 14)']);
    exit;
}
if ($tds < 0 || $tds > 5000) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'TDS out of valid range (0 to 5000)']);
    exit;
}

// Read optional tank_id
$tank_id = isset($data['tank_id']) ? intval($data['tank_id']) : 1;

// Insert data into the sensor_data table using prepared statement
$stmt = mysqli_prepare($conn, "INSERT INTO sensor_data (tank_id, temperature, ph, tds) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iddd", $tank_id, $temperature, $ph, $tds);

if (mysqli_stmt_execute($stmt)) {
    // Success — return the inserted record ID with 200 OK
    http_response_code(200);
    $insert_id = mysqli_insert_id($conn);
    echo json_encode([
        'status'  => 'success',
        'message' => 'Data recorded successfully',
        'id'      => $insert_id
    ]);
} else {
    // Database error
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Failed to insert data into database'
    ]);
}

// Clean up
mysqli_stmt_close($stmt);
mysqli_close($conn);
