<?php
// =====================================================
// get_latest.php — AJAX Endpoint for Live Dashboard
// =====================================================
// Returns the latest sensor data + health score as JSON.
// Called by JavaScript every 5 seconds (no page reload).
//
// GET Parameters:
//   - profile_id (int) — The active fish profile ID
// =====================================================

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/includes/config.php';
require_once __DIR__ . '/../../src/includes/functions.php';

// Get profile_id from query string
$profile_id = isset($_GET['profile_id']) ? intval($_GET['profile_id']) : 0;

// --- Fetch the active fish profile ---
$active_profile = null;
if ($profile_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM fish_profiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $profile_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $active_profile = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
// Fallback to first profile
if (!$active_profile) {
    $result = mysqli_query($conn, "SELECT * FROM fish_profiles ORDER BY fish_name ASC LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $active_profile = mysqli_fetch_assoc($result);
    }
}

// --- Get the latest sensor reading ---
$latest = null;
$latest_result = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
if ($latest_result && mysqli_num_rows($latest_result) > 0) {
    $latest = mysqli_fetch_assoc($latest_result);
}

// --- Get sensor online status ---
$sensor_status = get_sensor_status($conn, $sensor_offline_threshold);

// --- Build response ---
$response = [
    'status'     => 'success',
    'has_data'   => ($latest !== null),
    'sensor'     => [
        'online'   => $sensor_status['online'],
        'time_ago' => time_ago($sensor_status['seconds_ago'])
    ],
    'latest'     => null,
    'health'     => null,
    'alerts'     => [],
    'suggestions' => [],
    'profile'    => $active_profile,
    'chart_data' => []
];

if ($latest) {
    $response['latest'] = [
        'id'          => $latest['id'],
        'temperature' => floatval($latest['temperature']),
        'ph'          => floatval($latest['ph']),
        'tds'         => floatval($latest['tds']),
        'created_at'  => $latest['created_at']
    ];

    // Calculate health score
    if ($active_profile) {
        $response['health'] = calculate_health_score(
            $latest['temperature'],
            $latest['ph'],
            $latest['tds'],
            $active_profile
        );
        $response['alerts'] = get_alerts(
            $latest['temperature'],
            $latest['ph'],
            $latest['tds'],
            $active_profile
        );
        $response['suggestions'] = get_suggestions(
            $latest['temperature'],
            $latest['ph'],
            $latest['tds'],
            $active_profile
        );
    }
}

// --- Get chart data (last 20 readings in chronological order) ---
$chart_result = mysqli_query($conn, "SELECT temperature, ph, tds, created_at FROM sensor_data ORDER BY id DESC LIMIT 20");
$chart_rows = [];
while ($row = mysqli_fetch_assoc($chart_result)) {
    $chart_rows[] = $row;
}
// Reverse to chronological order (oldest first)
$response['chart_data'] = array_reverse($chart_rows);

echo json_encode($response);

mysqli_close($conn);
