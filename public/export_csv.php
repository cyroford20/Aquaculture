<?php
// =====================================================
// export_csv.php — Export Sensor Data as CSV
// =====================================================
// Downloads all sensor_data records as a CSV file.
// Accessible from the dashboard.
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

// Require login to export data
require_login();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="aquaculture_sensor_data_' . date('Y-m-d_His') . '.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Write CSV header row
fputcsv($output, ['ID', 'Tank ID', 'Temperature (°C)', 'pH', 'TDS (ppm)', 'Date & Time']);

// Fetch all sensor data
$result = mysqli_query($conn, "SELECT id, tank_id, temperature, ph, tds, created_at FROM sensor_data ORDER BY id DESC");

while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, [
        $row['id'],
        $row['tank_id'],
        $row['temperature'],
        $row['ph'],
        $row['tds'],
        $row['created_at']
    ]);
}

fclose($output);
mysqli_close($conn);
exit;
