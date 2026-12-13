<?php

/**
 * Security Credential Update Script
 * Updates default admin password and API key in database
 * RUN ONCE THEN DELETE
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/includes/config.php';

// Generate new secure credentials
$newPassword = bin2hex(random_bytes(16));
$newApiKey = 'AQ-' . bin2hex(random_bytes(16));

echo "╔════════════════════════════════════════════════════════╗\n";
echo "║   AQUACULTURE SYSTEM - CREDENTIAL UPDATE SCRIPT       ║\n";
echo "╚════════════════════════════════════════════════════════╝\n\n";

// Hash password
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

echo "Updating credentials...\n\n";

try {
    // Update admin password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->bind_param("ss", $hashedPassword, $admin_user = "admin");

    if ($stmt->execute()) {
        echo "✓ Admin password updated\n";
        echo "  Username: admin\n";
        echo "  Password: {$newPassword}\n\n";
    } else {
        echo "✗ Failed to update admin password\n";
    }
    $stmt->close();

    // Create a fresh device API key
    $device = "Tank 1 Sensor";
    $stmt = $conn->prepare("INSERT INTO api_keys (api_key, device_name, is_active) VALUES (?, ?, 1)");
    $stmt->bind_param("ss", $newApiKey, $device);

    if ($stmt->execute()) {
        echo "✓ API Key updated\n";
        echo "  New API Key: {$newApiKey}\n";
        echo "  Device: {$device}\n\n";
    } else {
        echo "✗ Failed to update API key\n";
    }
    $stmt->close();

    echo "╔════════════════════════════════════════════════════════╗\n";
    echo "║ ✓ CREDENTIALS UPDATED SUCCESSFULLY                   ║\n";
    echo "╚════════════════════════════════════════════════════════╝\n";
    echo "\nNEXT STEPS:\n";
    echo "1. Update Arduino firmware with new API key\n";
    echo "2. Delete this script (update_credentials.php)\n";
    echo "3. Test login with new password\n\n";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
