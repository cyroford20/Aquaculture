<?php

/**
 * Setup Helper - Add new API key to database
 * Place this in: public/api/setup_api_key.php
 * Visit: http://localhost/Aquaculture/public/api/setup_api_key.php
 * 
 * This script will add the Tank 1 API key to your database
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/../../src/includes/config.php';

$device_name = "Tank 1 Sensor";
$tank_id = 1;
if (empty($_SESSION['setup_api_key'])) {
    $_SESSION['setup_api_key'] = "AQUA-TANK-{$tank_id}-" . strtoupper(bin2hex(random_bytes(16)));
}
$api_key = $_SESSION['setup_api_key'];

// Check if key already exists
$check_stmt = mysqli_prepare($conn, "SELECT id FROM api_keys WHERE api_key = ?");
mysqli_stmt_bind_param($check_stmt, "s", $api_key);
mysqli_stmt_execute($check_stmt);
$result = mysqli_stmt_get_result($check_stmt);
$exists = mysqli_num_rows($result) > 0;
mysqli_stmt_close($check_stmt);

?>
<!DOCTYPE html>
<html>

<head>
    <title>Setup API Key</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        h1 {
            color: #333;
            text-align: center;
        }

        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
        }

        .success-box {
            background: #e8f5e9;
            border-left: 4px solid #4CAF50;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            color: #2e7d32;
        }

        .warning-box {
            background: #fff3e0;
            border-left: 4px solid #FF9800;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            color: #e65100;
        }

        code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            font-size: 14px;
        }

        .code-block {
            background: #f5f5f5;
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #666;
            overflow-x: auto;
            font-family: monospace;
            font-size: 13px;
        }

        button {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }

        button:hover {
            background: #45a049;
        }

        .details {
            background: #fafafa;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }

        td:first-child {
            font-weight: bold;
            width: 150px;
            background: #f5f5f5;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>🔑 API Key Setup</h1>

        <div class="info-box">
            <strong>ℹ️ Information:</strong><br>
            This page will setup your Tank 1 sensor API key in the database.
        </div>

        <div class="details">
            <table>
                <tr>
                    <td>API Key:</td>
                    <td><code><?php echo $api_key; ?></code></td>
                </tr>
                <tr>
                    <td>Device Name:</td>
                    <td><?php echo $device_name; ?></td>
                </tr>
                <tr>
                    <td>Tank ID:</td>
                    <td><?php echo $tank_id; ?></td>
                </tr>
                <tr>
                    <td>Status:</td>
                    <td><?php echo $exists ? '✓ Already exists' : '⚠️ Will be added'; ?></td>
                </tr>
            </table>
        </div>

        <?php if ($exists): ?>
            <div class="success-box">
                <strong>✅ API Key Already Exists!</strong><br>
                The API key <code><?php echo $api_key; ?></code> is already in your database.
                You can proceed to uploading your Arduino code.
            </div>
        <?php else: ?>
            <div class="warning-box">
                <strong>⚡ New API Key</strong><br>
                Click the button below to add this key to your database.
            </div>

            <form method="POST">
                <button type="submit">✓ Add API Key to Database</button>
            </form>

            <?php
            // Process form submission
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $stmt = mysqli_prepare($conn, "INSERT INTO api_keys (api_key, device_name, is_active) VALUES (?, ?, 1)");
                mysqli_stmt_bind_param($stmt, "ss", $api_key, $device_name);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
            ?>
                    <div class="success-box">
                        <strong>✅ Success!</strong><br>
                        API Key has been added to your database!<br><br>
                        <code><?php echo $api_key; ?></code><br><br>
                        Your Arduino code already has this key. You're ready to upload! 🚀
                    </div>
                <?php
                    // Refresh to show success
                    echo '<meta http-equiv="refresh" content="3">';
                } else {
                ?>
                    <div style="background: #ffebee; border-left: 4px solid #f44336; padding: 15px; border-radius: 4px; color: #c62828;">
                        <strong>❌ Error:</strong><br>
                        <?php echo htmlspecialchars(mysqli_error($conn)); ?>
                    </div>
            <?php
                }
            }
            ?>
        <?php endif; ?>

        <hr style="margin: 25px 0; border: none; border-top: 2px solid #eee;">

        <h3>📝 Next Steps:</h3>
        <ol>
            <li><strong>Verify API Key:</strong> Go to <?php echo $exists ? '<span style="color: green;">✓</span>' : ''; ?> <a href="api_key_manager.php" style="color: #2196F3;">API Key Manager</a> to see all keys</li>
            <li><strong>Check Arduino Code:</strong> Make sure this key is in your code:
                <div class="code-block">const char *apiKey = "<?php echo $api_key; ?>";</div>
            </li>
            <li><strong>Upload to Arduino:</strong> Connect your WeMos D1 Mini and upload the code</li>
            <li><strong>Test:</strong> Visit <a href="test_api.php" style="color: #2196F3;">API Test</a> to verify it works</li>
        </ol>

        <hr style="margin: 25px 0; border: none; border-top: 2px solid #eee;">

        <div class="info-box">
            <strong>💡 Tips:</strong>
            <ul>
                <li>API Key: <code><?php echo $api_key; ?></code></li>
                <li>Arduino Code: Line 21 (apiKey variable)</li>
                <li>Database Table: <code>api_keys</code></li>
                <li>Remember: Keep your API key secret!</li>
            </ul>
        </div>
    </div>
</body>

</html>