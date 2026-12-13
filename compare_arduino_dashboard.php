<?php
echo "🔍 Arduino vs Dashboard Data Comparison\n";
echo "======================================\n\n";

require_once 'src/includes/config.php';

// Get latest 5 readings from database
$result = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 5");
$readings = [];
while ($row = mysqli_fetch_assoc($result)) {
    $readings[] = $row;
}

echo "📊 Database Readings (What Arduino Sent):\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
foreach ($readings as $idx => $row) {
    $num = $idx + 1;
    echo "$num. ID {$row['id']} | {$row['created_at']}\n";
    echo "   🌡️  Temp:  {$row['temperature']}°C\n";
    echo "   🧪 pH:    {$row['ph']}\n";
    echo "   💧 TDS:   {$row['tds']} ppm\n\n";
}

// Get what dashboard API returns
echo "📱 Dashboard API Response (get_latest.php):\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

$json_data = json_encode([
    'temperature' => $readings[0]['temperature'],
    'ph' => $readings[0]['ph'],
    'tds' => $readings[0]['tds'],
    'created_at' => $readings[0]['created_at']
]);

echo "Expected response:\n";
echo json_encode(json_decode($json_data), JSON_PRETTY_PRINT) . "\n\n";

// Check for common issues
echo "🔎 Possible Issues:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// 1. Check decimal places
echo "1️⃣ Decimal Places Mismatch?\n";
echo "   Arduino sends: 2 decimal places (e.g., 26.50)\n";
echo "   Database stores: As-is\n";
echo "   Dashboard displays: Based on JavaScript formatting\n";
echo "   ✓ This is normal - JavaScript may round differently\n\n";

// 2. Check rounding
echo "2️⃣ Rounding Differences?\n";
echo "   Example: Arduino reads 7.123\n";
echo "   Sends as: 7.12 (2 decimals)\n";
echo "   LCD shows: 7.12\n";
echo "   Dashboard shows: 7.12 (should match)\n";
echo "   ✓ Should be identical if API works correctly\n\n";

// 3. Check timing
echo "3️⃣ Timing/Sync Issues?\n";
echo "   Arduino sends every 15 seconds\n";
echo "   Dashboard updates every 5 seconds\n";
echo "   If you check at different times, values might be different\n";
echo "   ✓ Wait 15 seconds for new reading\n\n";

// 4. Check null/zero values
echo "4️⃣ Zero or Null Values?\n";
$latest = $readings[0];
if ($latest['temperature'] == 0 || $latest['ph'] == 0 || $latest['tds'] == 0) {
    echo "   ⚠️ WARNING: One or more sensors showing zero!\n";
    echo "   Check Arduino serial monitor for sensor errors\n";
} else {
    echo "   ✓ All values are non-zero\n";
}
echo "\n";

// 5. What to check on Arduino
echo "5️⃣ To Match Exactly - What to Check:\n";
echo "   ┌─────────────────────────────────────────┐\n";
echo "   │ Arduino Serial Monitor (115200 baud)    │\n";
echo "   └─────────────────────────────────────────┘\n";
echo "   Look for: [DATA] T:XX.XX°C | pH:X.XX | TDS:XXXppm\n";
echo "   Compare with Dashboard showing same values\n";
echo "   → If different: Sensor calibration issue\n";
echo "   → If same: System working perfectly ✅\n\n";

// 6. API Key check
echo "6️⃣ API Key Validation:\n";
$key_result = mysqli_query($conn, "SELECT * FROM api_keys WHERE is_active = 1 LIMIT 1");
if ($key_result && mysqli_num_rows($key_result) > 0) {
    $key_row = mysqli_fetch_assoc($key_result);
    echo "   ✅ Active API Key: {$key_row['api_key']}\n";
    echo "   Make sure Arduino uses the API key generated for this device\n";
} else {
    echo "   ⚠️ No active API key found!\n";
}
echo "\n";

// 7. Sensor calibration
echo "7️⃣ Calibration Values (Arduino Code):\n";
echo "   const float PH_OFFSET = 0.0;        // Adjust if pH is off\n";
echo "   const float PH_SLOPE = -5.70;       // Calibration factor\n";
echo "   const float TDS_TEMP_COEFF = 0.02;  // Temperature compensation\n\n";

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📝 Action Items:\n";
echo "1. Check Arduino serial monitor for [DATA] messages\n";
echo "2. Compare LCD display with Dashboard values\n";
echo "3. Wait 15 seconds for next reading\n";
echo "4. If values differ: Check sensor calibration\n";
echo "5. If values match: System is working correctly! ✅\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

mysqli_close($conn);
