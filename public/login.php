<?php
// =====================================================
// login.php — Simple Login Page
// =====================================================
// Authenticates users against the 'users' table.
// Redirects to dashboard on success.
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

// If already logged in, go to dashboard
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

// --- Handle Login Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Look up user in database
        $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            // Login successful — set session
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            session_regenerate_id(true);
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Aquaculture Monitoring</title>
    <!-- Tailwind CSS (compiled external) + Custom Styles -->
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gradient-to-br from-blue-600 to-cyan-500 min-h-screen flex items-center justify-center">

    <div class="w-full max-w-md px-4">
        <!-- Logo / Title -->
        <div class="text-center mb-8">
            <div class="text-6xl mb-4">🐟</div>
            <h1 class="text-3xl font-bold text-white">Aquaculture Monitoring</h1>
            <p class="text-blue-100 mt-2">Water Quality & Fish Health Dashboard</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6 text-center">Sign In</h2>

            <?php if ($error): ?>
                <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-3 rounded-r-lg text-sm">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-4">
                    <label class="block text-gray-600 text-sm font-medium mb-2" for="username">Username</label>
                    <input type="text" id="username" name="username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                        placeholder="Enter your username" required autofocus>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-600 text-sm font-medium mb-2" for="password">Password</label>
                    <input type="password" id="password" name="password"
                        class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                        placeholder="Enter your password" required>
                </div>

                <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-semibold transition shadow-sm">
                    🔐 Sign In
                </button>
            </form>

        </div>

        <p class="text-center text-blue-100 text-sm mt-6">
            Aquaculture Water Monitoring System &copy; <?php echo date('Y'); ?>
        </p>
    </div>

</body>

</html>
<?php
mysqli_close($conn);
?>