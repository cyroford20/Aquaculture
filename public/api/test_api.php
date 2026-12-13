<?php

/**
 * API Test Script - test_api.php
 * Place this in: public/api/test_api.php
 * Access via: http://localhost/Aquaculture/public/api/test_api.php
 * 
 * Simulates sensor data submission for testing
 */

header('Content-Type: application/json');

// Test Case: Simulate Arduino sensor sending data
$test_data = [
    'temperature' => 26.45,
    'ph' => 7.18,
    'tds' => 152,
    'tank_id' => 1,
    'api_key' => 'YOUR_API_KEY'
];

// Prepare the request
$options = [
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/x-www-form-urlencoded',
            'X-API-Key: YOUR_API_KEY'
        ],
        'content' => http_build_query($test_data),
        'timeout' => 10
    ]
];

$context = stream_context_create($options);
$url = 'http://localhost/Aquaculture/public/api/receive_data.php';

echo "<h2>🧪 API Test - Sensor Data Submission</h2>";
echo "<hr>";

echo "<h3>📤 Sending Test Data:</h3>";
echo "<pre>" . json_encode($test_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "</pre>";

echo "<h3>⏳ Waiting for response...</h3>";

$result = @file_get_contents($url, false, $context);

if ($result === false) {
    echo "<div style='color: red; padding: 10px; background: #fee;'>";
    echo "<strong>❌ Connection Failed</strong><br>";
    echo "Could not reach: " . $url . "<br>";
    echo "Make sure WAMP (Apache + MySQL) is running.";
    echo "</div>";
} else {
    $response = json_decode($result, true);
    $http_code = isset($http_response_header) ?
        (int)substr($http_response_header[0], 9, 3) : 0;

    echo "<h3>📥 Response:</h3>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    echo "</pre>";

    if (isset($response['status']) && $response['status'] === 'success') {
        echo "<div style='color: green; padding: 10px; background: #efe; border-radius: 5px;'>";
        echo "<strong>✅ Success!</strong> Data ID: " . $response['id'];
        echo "</div>";
    } else {
        echo "<div style='color: red; padding: 10px; background: #fee; border-radius: 5px;'>";
        echo "<strong>❌ Error:</strong> " . ($response['message'] ?? 'Unknown error');
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>💡 Next Steps:</h3>";
echo "<ol>";
echo "<li>Upload Arduino code to your WeMos D1 Mini</li>";
echo "<li>Watch the Serial Monitor to see live readings</li>";
echo "<li>Verify data appears in the database</li>";
echo "<li>Access dashboard to view graphs</li>";
echo "</ol>";
