<?php
// =====================================================
// pump_control.php — API for Manual Pump Control
// =====================================================
// Handles manual pump ON/OFF commands sent via web
// This stores commands in database that the Arduino checks
// 
// POST Parameters:
//   - action: 'on', 'off', or 'auto'
//   - api_key: API key for authentication
// =====================================================

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/includes/config.php';
require_once __DIR__ . '/../../src/includes/functions.php';

// Get the request method
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    $action = isset($input['action']) ? strtolower(trim($input['action'])) : '';
    $api_key = isset($input['api_key']) ? trim($input['api_key']) : '';
    
    // Validate API key
    if (empty($api_key)) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'API key required'
        ]);
        exit;
    }

    // Check if API key exists and is valid
    $stmt = mysqli_prepare($conn, "SELECT * FROM api_keys WHERE api_key = ?");
    mysqli_stmt_bind_param($stmt, "s", $api_key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid API key'
        ]);
        mysqli_stmt_close($stmt);
        exit;
    }
    
    mysqli_stmt_close($stmt);

    // Validate action
    if (!in_array($action, ['on', 'off', 'auto'])) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid action. Use: on, off, or auto'
        ]);
        exit;
    }

    // Check if pump_control table exists, if not create it
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'pump_control'");
    if (mysqli_num_rows($check_table) === 0) {
        $create_table = "CREATE TABLE pump_control (
            id INT AUTO_INCREMENT PRIMARY KEY,
            action VARCHAR(10) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            processed INT DEFAULT 0
        )";
        if (!mysqli_query($conn, $create_table)) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Database error: ' . mysqli_error($conn)
            ]);
            exit;
        }
    }

    // Insert pump control command into database
    $insert_stmt = mysqli_prepare($conn, "INSERT INTO pump_control (action, processed) VALUES (?, 0)");
    mysqli_stmt_bind_param($insert_stmt, "s", $action);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        $command_id = mysqli_insert_id($conn);
        
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'Pump command sent: ' . strtoupper($action),
            'action' => $action,
            'command_id' => $command_id,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to send pump command: ' . mysqli_error($conn)
        ]);
    }
    
    mysqli_stmt_close($insert_stmt);

} else if ($method === 'GET') {
    // GET request to check current pump status
    $api_key = isset($_GET['api_key']) ? trim($_GET['api_key']) : '';
    
    if (empty($api_key)) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'API key required'
        ]);
        exit;
    }

    // Validate API key
    $stmt = mysqli_prepare($conn, "SELECT * FROM api_keys WHERE api_key = ?");
    mysqli_stmt_bind_param($stmt, "s", $api_key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid API key'
        ]);
        mysqli_stmt_close($stmt);
        exit;
    }
    
    mysqli_stmt_close($stmt);

    // Get latest unprocessed command
    $cmd_result = mysqli_query($conn, "SELECT * FROM pump_control WHERE processed = 0 ORDER BY id DESC LIMIT 1");
    
    if ($cmd_result && mysqli_num_rows($cmd_result) > 0) {
        $command = mysqli_fetch_assoc($cmd_result);
        echo json_encode([
            'status' => 'success',
            'has_command' => true,
            'action' => $command['action'],
            'command_id' => $command['id'],
            'created_at' => $command['created_at']
        ]);
    } else {
        echo json_encode([
            'status' => 'success',
            'has_command' => false,
            'message' => 'No pending commands'
        ]);
    }

} else {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed'
    ]);
}
?>
