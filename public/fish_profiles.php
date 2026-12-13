<?php
// =====================================================
// fish_profiles.php — Fish Species Profile Management
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

require_login();

// --- Handle Delete Action (POST only, with CSRF) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }
    $delete_id = intval($_POST['delete_id']);
    $stmt = mysqli_prepare($conn, "DELETE FROM fish_profiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: fish_profiles.php?deleted=1");
    exit;
}

// --- Fetch all fish profiles ---
$profiles_result = mysqli_query($conn, "SELECT * FROM fish_profiles ORDER BY fish_name ASC");
$profiles = [];
while ($row = mysqli_fetch_assoc($profiles_result)) {
    $profiles[] = $row;
}

// --- Set page info for the shared header ---
$page_title    = 'Fish Species Profiles';
$page_subtitle = 'Manage ideal water parameters for each fish species';

// =====================================================
// HTML TEMPLATE SECTION: Only presentation below
// =====================================================
require_once __DIR__ . '/../src/includes/header.php';
?>

<main class="max-w-7xl mx-auto px-4 py-6">

    <!-- ==================== SUCCESS MESSAGE ==================== -->
    <?php if (isset($_GET['added'])): ?>
        <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-r-lg shadow-sm">
            <p class="font-medium">✅ Fish profile added successfully!</p>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-r-lg shadow-sm">
            <p class="font-medium">✅ Fish profile deleted successfully!</p>
        </div>
    <?php endif; ?>

    <!-- ==================== ADD NEW BUTTON ==================== -->
    <div class="mb-6 flex justify-between items-center">
        <h2 class="text-xl font-bold text-gray-700">All Fish Profiles (<?php echo count($profiles); ?>)</h2>
        <a href="add_profile.php" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition shadow-sm">
            + Add New Profile
        </a>
    </div>

    <!-- ==================== PROFILES GRID ==================== -->
    <?php if (count($profiles) > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($profiles as $profile): ?>
                <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-400 profile-card hover:shadow-lg transition">
                    <!-- Fish Name -->
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-bold text-gray-800">
                            🐠 <?php echo htmlspecialchars($profile['fish_name']); ?>
                        </h3>
                        <form method="POST" action="fish_profiles.php" class="inline"
                            onsubmit="return confirmDelete('<?php echo htmlspecialchars($profile['fish_name'], ENT_QUOTES); ?>')">
                            <input type="hidden" name="delete_id" value="<?php echo $profile['id']; ?>">
                            <?php echo csrf_input_field(); ?>
                            <button type="submit" class="text-red-400 hover:text-red-600 text-sm transition">🗑️ Delete</button>
                        </form>
                    </div>

                    <!-- Parameter Table -->
                    <table class="w-full text-sm">
                        <tr class="border-b border-gray-100">
                            <td class="py-2 text-gray-500 font-medium">🌡️ Temperature</td>
                            <td class="py-2 text-right font-semibold text-gray-700">
                                <?php echo $profile['min_temp']; ?> – <?php echo $profile['max_temp']; ?> °C
                            </td>
                        </tr>
                        <tr class="border-b border-gray-100">
                            <td class="py-2 text-gray-500 font-medium">🧪 pH Level</td>
                            <td class="py-2 text-right font-semibold text-gray-700">
                                <?php echo $profile['min_ph']; ?> – <?php echo $profile['max_ph']; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 text-gray-500 font-medium">💧 TDS</td>
                            <td class="py-2 text-right font-semibold text-gray-700">
                                <?php echo $profile['min_tds']; ?> – <?php echo $profile['max_tds']; ?> ppm
                            </td>
                        </tr>
                    </table>

                    <!-- Use on Dashboard Button -->
                    <a href="dashboard.php?profile_id=<?php echo $profile['id']; ?>"
                        class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition w-full text-center">
                        Use on Dashboard →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-8 text-center">
            <p class="text-xl text-yellow-700 font-semibold">No fish profiles found.</p>
            <p class="text-gray-500 mt-2">Click "Add New Profile" to create your first fish species profile.</p>
        </div>
    <?php endif; ?>

</main>

<?php
// Include shared footer
require_once __DIR__ . '/../src/includes/footer.php';

mysqli_close($conn);
?>