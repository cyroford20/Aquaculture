<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/src/includes/config.php';

$username = 'admin';
$password = bin2hex(random_bytes(16));
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "ss", $username, $hashed_password);

if (!mysqli_stmt_execute($stmt)) {
    throw new RuntimeException('Could not create the administrator account: ' . mysqli_stmt_error($stmt));
}

echo "Administrator account created.\n";
echo "Username: {$username}\n";
echo "Temporary password (save it now): {$password}\n";
mysqli_stmt_close($stmt);
