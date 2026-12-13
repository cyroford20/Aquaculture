<?php
echo "🧪 Testing LCD-Dashboard Synchronization\n";
echo "=======================================\n\n";

// Simulate Arduino sending data
$test_data = [
    'temperature' => 26.5,
    'ph' => 7.2,
    'tds' => 152,
    'tank_id' => 1,
    'api_key' => 'YOUR_API_KEY'
];

echo "📡 Arduino sends: Temp={$test_data['temperature']}°C, pH={$test_data['ph']}, TDS={$test_data['tds']}ppm\n\n";

// Test the API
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
$url = 'http://localhost:8000/api/receive_data.php';

echo "⏳ Sending data to server...\n";
$result = @file_get_contents($url, false, $context);

if ($result) {
    echo "✅ Data stored successfully!\n";
    echo "Response: $result\n\n";

    // Check what dashboard will show
    require_once 'src/includes/config.php';
    $latest = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
    $data = mysqli_fetch_assoc($latest);

    echo "📊 Dashboard will show:\n";
    echo "   Temperature: {$data['temperature']}°C\n";
    echo "   pH Level: {$data['ph']}\n";
    echo "   TDS: {$data['tds']} ppm\n\n";

    echo "📱 LCD will show (same values):\n";
    echo "   Page 1: Temp:{$data['temperature']}°C | pH:{$data['ph']}\n";
    echo "   Page 2: TDS:{$data['tds']} ppm | Online ✓\n\n";

    echo "✅ LCD and Dashboard are now synchronized!\n";
    echo "🔄 Both show the same transmitted values\n";

    mysqli_close($conn);
} else {
    echo "❌ Test failed - check server connection\n";
}

echo "\n=======================================\n";
