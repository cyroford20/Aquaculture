<?php

/**
 * API Key Manager - api_key_manager.php
 * Place this in: public/api/api_key_manager.php
 * Access via: http://localhost/Aquaculture/public/api/api_key_manager.php
 * 
 * Helps generate and manage API keys for Arduino devices
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/../../src/includes/config.php';

$message = '';
$action = $_GET['action'] ?? '';

// Generate a new API key
if ($action === 'generate') {
    $device_name = $_POST['device_name'] ?? 'Tank Sensor';

    // Generate format: AQUA-TANK-X-YYYY-XXXXXXXXXX
    $timestamp = date('Y');
    $random = strtoupper(bin2hex(random_bytes(5)));
    $tank_number = $_POST['tank_number'] ?? 1;
    $api_key = "AQUA-TANK-{$tank_number}-{$timestamp}-{$random}";

    // Insert into database
    $stmt = mysqli_prepare($conn, "INSERT INTO api_keys (api_key, device_name, is_active) VALUES (?, ?, 1)");
    mysqli_stmt_bind_param($stmt, "ss", $api_key, $device_name);

    if (mysqli_stmt_execute($stmt)) {
        $message = "✅ <strong>API Key Created Successfully!</strong><br>";
        $message .= "Key: <code style='background: #f0f0f0; padding: 5px; border-radius: 3px;'>{$api_key}</code><br>";
        $message .= "Device: {$device_name}<br>";
        $message .= "<strong>👉 Copy this key to your Arduino code!</strong>";
    } else {
        $message = "❌ Error: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// List all API keys
$keys_result = mysqli_query($conn, "SELECT id, api_key, device_name, is_active, created_at FROM api_keys ORDER BY created_at DESC");
$keys = mysqli_fetch_all($keys_result, MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html>

<head>
    <title>API Key Manager</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 20px auto;
            background: #f5f5f5;
        }

        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
        }

        .form-section {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #4CAF50;
        }

        input,
        button {
            padding: 8px 12px;
            margin: 5px 0;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
        }

        button {
            background: #4CAF50;
            color: white;
            cursor: pointer;
            border: none;
        }

        button:hover {
            background: #45a049;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
            background: #e8f5e9;
            border-left: 4px solid #4CAF50;
        }

        .message code {
            background: #f5f5f5;
            padding: 4px 8px;
            border-radius: 3px;
            font-family: monospace;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #4CAF50;
            color: white;
        }

        .status-active {
            color: green;
            font-weight: bold;
        }

        .status-inactive {
            color: red;
        }

        .key-code {
            font-family: monospace;
            background: #f0f0f0;
            padding: 5px;
            border-radius: 3px;
            word-break: break-all;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>🔑 API Key Manager</h1>
        <p>Create and manage API keys for your Arduino sensor devices.</p>

        <?php if ($message): ?>
            <div class="message">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <h2>➕ Create New API Key</h2>
            <form method="POST" action="?action=generate">
                <label>Tank Number:
                    <input type="number" name="tank_number" min="1" value="1" required>
                </label><br>

                <label>Device Name:
                    <input type="text" name="device_name" placeholder="e.g., Main Tank Sensor" value="Tank Sensor" required>
                </label><br>

                <button type="submit">Generate API Key</button>
            </form>
        </div>

        <h2>📋 Existing API Keys</h2>
        <?php if (count($keys) > 0): ?>
            <table>
                <tr>
                    <th>API Key</th>
                    <th>Device Name</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
                <?php foreach ($keys as $key): ?>
                    <tr>
                        <td><span class="key-code"><?php echo htmlspecialchars($key['api_key']); ?></span></td>
                        <td><?php echo htmlspecialchars($key['device_name']); ?></td>
                        <td><?php echo $key['is_active'] ? '<span class="status-active">✓ Active</span>' : '<span class="status-inactive">✗ Inactive</span>'; ?></td>
                        <td><?php echo date('M d, Y', strtotime($key['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>No API keys found.</p>
        <?php endif; ?>

        <hr>
        <h3>💡 How to Use:</h3>
        <ol>
            <li>Fill out the form above and click "Generate API Key"</li>
            <li>Copy the generated key</li>
            <li>Paste it in your Arduino code: <code>const char *apiKey = "YOUR-KEY-HERE";</code></li>
            <li>Make sure tank number matches Arduino <code>tankId</code></li>
            <li>Upload and test!</li>
        </ol>
    </div>
</body>

</html>