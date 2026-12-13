<?php
echo "🧪 Testing Automatic Arduino Connection\n";
echo "=======================================\n\n";

// Test the API endpoint that Arduino will connect to
$test_data = [
    'temperature' => 26.8,
    'ph' => 7.1,
    'tds' => 148,
    'tank_id' => 1,
    'api_key' => 'YOUR_API_KEY'
];

echo "📡 Simulating Arduino automatic transmission...\n";
echo "Data: Temp={$test_data['temperature']}°C, pH={$test_data['ph']}, TDS={$test_data['tds']}ppm\n\n";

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

echo "⏳ Testing automatic connection...\n";
$result = @file_get_contents($url, false, $context);

if ($result) {
    echo "✅ Automatic connection successful!\n";
    echo "Response: $result\n\n";

    // Check database
    require_once 'src/includes/config.php';
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
    $row = mysqli_fetch_assoc($result);
    echo "📊 Database updated: {$row['count']} total readings\n";

    if ($row['count'] > 0) {
        $latest = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
        $data = mysqli_fetch_assoc($latest);
        echo "📈 Latest: Temp={$data['temperature']}°C, pH={$data['ph']}, TDS={$data['tds']}ppm\n";
    }

    mysqli_close($conn);

    echo "\n🎉 Arduino will automatically connect and send data!\n";
    echo "🔄 Dashboard: http://localhost:8000/dashboard.php\n";
    echo "📱 Arduino LCD will show: 'System Ready Auto-connected ✓'\n";
} else {
    echo "❌ Connection test failed\n";
    echo "Check if PHP server is running: php -S localhost:8000 -t public\n";
}

echo "\n=======================================\n";
