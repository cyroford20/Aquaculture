<?php
// =====================================================
// header.php — Shared HTML Header & Navigation
// =====================================================
// Include this at the top of every page after your PHP logic.
// Set $page_title and $page_subtitle before including.
// =====================================================
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Aquaculture Monitoring'); ?></title>
    <!-- Tailwind CSS (compiled external) + Custom Styles -->
    <link rel="stylesheet" href="assets/css/tailwind.css">
</head>

<body class="bg-gray-100 min-h-screen" <?php echo !empty($body_data_page) ? 'data-page="' . htmlspecialchars($body_data_page) . '"' : ''; ?>>

    <!-- ==================== HEADER ==================== -->
    <header class="bg-blue-700 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 py-5 flex flex-col sm:flex-row items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">🐟 <?php echo htmlspecialchars($page_title ?? 'Aquaculture Monitoring'); ?></h1>
                <p class="text-blue-200 text-sm mt-1"><?php echo htmlspecialchars($page_subtitle ?? ''); ?></p>
            </div>
            <nav class="mt-3 sm:mt-0 flex items-center space-x-3">
                <a href="dashboard.php" class="bg-blue-600 hover:bg-blue-500 px-4 py-2 rounded-lg text-sm font-medium transition">Dashboard</a>
                <a href="fish_profiles.php" class="bg-blue-600 hover:bg-blue-500 px-4 py-2 rounded-lg text-sm font-medium transition">Fish Profiles</a>
                <a href="about.php" class="bg-blue-600 hover:bg-blue-500 px-4 py-2 rounded-lg text-sm font-medium transition">About</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="text-blue-200 text-sm">👤 <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                    <a href="logout.php" class="bg-red-600 hover:bg-red-500 px-4 py-2 rounded-lg text-sm font-medium transition">Logout</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>