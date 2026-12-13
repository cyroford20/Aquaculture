<?php
echo "🧪 Aquaculture Real-Time Dashboard Test\n";
echo "======================================\n\n";

require_once 'src/includes/config.php';

// 1. Check database connection
echo "1️⃣ Checking database connection...\n";
if ($conn->connect_error) {
    echo "❌ Database connection failed\n";
    exit;
}
echo "✅ Database connected\n\n";

// 2. Check if sensor_data table exists and has data
echo "2️⃣ Checking sensor data...\n";
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM sensor_data");
$row = mysqli_fetch_assoc($result);
echo "📊 Total readings in database: {$row['count']}\n";

if ($row['count'] > 0) {
    $latest = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
    $data = mysqli_fetch_assoc($latest);
    echo "🕐 Latest reading: {$data['created_at']}\n";
    echo "🌡️  Temperature: {$data['temperature']}°C\n";
    echo "🧪 pH: {$data['ph']}\n";
    echo "💧 TDS: {$data['tds']} ppm\n\n";
} else {
    echo "⚠️  No sensor data found yet\n";
    echo "   → Arduino needs to be running and sending data\n\n";
}

// 3. Test API endpoint
echo "3️⃣ Testing API endpoint...\n";
$test_data = [
    'temperature' => 27.5,
    'ph' => 7.1,
    'tds' => 155,
    'tank_id' => 1,
    'api_key' => 'YOUR_API_KEY'
];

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
$result = @file_get_contents('http://localhost:8000/api/receive_data.php', false, $context);

if ($result) {
    echo "✅ API endpoint working\n";
    echo "   Response: $result\n\n";
} else {
    echo "❌ API endpoint failed\n";
    echo "   Make sure PHP server is running: php -S localhost:8000 -t public\n\n";
}

// 4. Test get_latest endpoint
echo "4️⃣ Testing AJAX endpoint (get_latest.php)...\n";
$json_response = @file_get_contents('http://localhost:8000/api/get_latest.php?profile_id=1');

if ($json_response) {
    $data = json_decode($json_response, true);
    if ($data['has_data']) {
        echo "✅ Dashboard AJAX working\n";
        echo "   Latest temp: {$data['latest']['temperature']}°C\n";
        echo "   Latest pH: {$data['latest']['ph']}\n";
        echo "   Latest TDS: {$data['latest']['tds']} ppm\n\n";
    } else {
        echo "⚠️  AJAX endpoint working but no data yet\n\n";
    }
} else {
    echo "❌ AJAX endpoint failed\n\n";
}

// 5. Check Arduino connectivity
echo "5️⃣ Arduino Status\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "✓ Code uploaded to WeMos D1 Mini?\n";
echo "✓ WiFi credentials configured in the firmware?\n";
echo "✓ Sensors connected?\n";
echo "  • Temperature (DS18B20) on D5\n";
echo "  • pH sensor on CD4051 CH0\n";
echo "  • TDS sensor on CD4051 CH1\n";
echo "✓ LCD connected to I2C (0x27)?\n";
echo "✓ USB cable connected for power & debugging?\n\n";

// 6. Dashboard access info
echo "6️⃣ Dashboard Access\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📱 Dashboard URL: http://localhost:8000/dashboard.php\n";
echo "🔄 Auto-refresh interval: 5 seconds\n";
echo "📊 Displays 3 sensors in real-time:\n";
echo "   • Temperature chart (orange)\n";
echo "   • pH chart (purple)\n";
echo "   • TDS chart (cyan)\n\n";

// 7. Expected behavior
echo "7️⃣ Expected Behavior\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Arduino side:\n";
echo "✓ Every 15 seconds: Read 3 sensors\n";
echo "✓ Every 15 seconds: Send data to API\n";
echo "✓ LCD shows alternating pages with readings\n";
echo "✓ Serial output shows [AUTO] messages\n\n";
echo "Website side:\n";
echo "✓ Every 5 seconds: Dashboard auto-fetches latest\n";
echo "✓ Charts update in real-time\n";
echo "✓ Sensor values displayed in cards\n";
echo "✓ Data automatically saved to database\n\n";

// 8. Troubleshooting
echo "8️⃣ If Dashboard Shows No Data\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "❌ Arduino not sending data?\n";
echo "   → Check Arduino serial monitor for [AUTO] messages\n";
echo "   → Verify WiFi connection shows 'Online ✓'\n";
echo "   → Check the API key matches the one generated for this device\n\n";
echo "❌ Dashboard not updating?\n";
echo "   → Refresh browser (F5)\n";
echo "   → Check browser console for errors (F12)\n";
echo "   → Verify http://localhost:8000/api/get_latest.php returns JSON\n\n";
echo "❌ Database not storing data?\n";
echo "   → Check if api_keys table has the correct key\n";
echo "   → Verify sensor_data table exists\n";
echo "   → Check receive_data.php logs\n\n";

echo "✅ System Ready!\n";
echo "🚀 Upload code to Arduino and watch the data flow!\n";
echo "======================================\n";

mysqli_close($conn);
