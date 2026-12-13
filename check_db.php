<?php
require_once 'src/includes/config.php';

$result = mysqli_query($conn, 'SELECT * FROM sensor_data ORDER BY id DESC LIMIT 5');
echo "Last 5 database readings:\n";
while ($row = mysqli_fetch_assoc($result)) {
    echo "ID {$row['id']}: Temp={$row['temperature']}°C, pH={$row['ph']}, TDS={$row['tds']}ppm at {$row['created_at']}\n";
}

mysqli_close($conn);
