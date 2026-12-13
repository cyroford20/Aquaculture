<?php
// =====================================================
// add_profile.php — Add New Fish Species Profile
// =====================================================
// PHP LOGIC SECTION: Handle form submission and validation.
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

require_login();

$errors = [];
$success = false;

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }

    // Collect and sanitize form inputs
    $fish_name = trim($_POST['fish_name'] ?? '');
    $min_temp  = floatval($_POST['min_temp'] ?? 0);
    $max_temp  = floatval($_POST['max_temp'] ?? 0);
    $min_ph    = floatval($_POST['min_ph'] ?? 0);
    $max_ph    = floatval($_POST['max_ph'] ?? 0);
    $min_tds   = floatval($_POST['min_tds'] ?? 0);
    $max_tds   = floatval($_POST['max_tds'] ?? 0);

    // --- Validation ---
    if (empty($fish_name)) {
        $errors[] = "Fish name is required.";
    }
    if ($min_temp >= $max_temp) {
        $errors[] = "Min temperature must be less than max temperature.";
    }
    if ($min_ph >= $max_ph) {
        $errors[] = "Min pH must be less than max pH.";
    }
    if ($min_tds >= $max_tds) {
        $errors[] = "Min TDS must be less than max TDS.";
    }
    if ($min_ph < 0 || $max_ph > 14) {
        $errors[] = "pH values must be between 0 and 14.";
    }
    if ($min_tds < 0) {
        $errors[] = "TDS values cannot be negative.";
    }

    // --- Insert into database if no errors ---
    if (count($errors) === 0) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO fish_profiles (fish_name, min_temp, max_temp, min_ph, max_ph, min_tds, max_tds) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sdddddd", $fish_name, $min_temp, $max_temp, $min_ph, $max_ph, $min_tds, $max_tds);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            // Redirect to fish profiles page with success flag
            header("Location: fish_profiles.php?added=1");
            exit;
        } else {
            $errors[] = "Failed to save profile. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Set page info for the shared header ---
$page_title    = 'Add Fish Profile';
$page_subtitle = 'Define ideal water parameters for a new fish species';

// =====================================================
// HTML TEMPLATE SECTION: Only presentation below
// =====================================================
require_once __DIR__ . '/../src/includes/header.php';
?>

<main class="max-w-3xl mx-auto px-4 py-6">

    <!-- ==================== ERROR MESSAGES ==================== -->
    <?php if (count($errors) > 0): ?>
        <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg shadow-sm">
            <p class="font-bold mb-2">⚠️ Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- ==================== ADD PROFILE FORM ==================== -->
    <div class="bg-white rounded-xl shadow-md p-8">
        <form method="POST" action="add_profile.php">
            <?php echo csrf_input_field(); ?>

            <!-- Fish Name -->
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2" for="fish_name">
                    🐠 Fish Species Name
                </label>
                <input type="text" id="fish_name" name="fish_name"
                    value="<?php echo htmlspecialchars($_POST['fish_name'] ?? ''); ?>"
                    placeholder="e.g., Tilapia, Catfish, Salmon"
                    class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                    required>
            </div>

            <!-- Temperature Range -->
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2">🌡️ Temperature Range (°C)</label>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Minimum</label>
                        <input type="number" step="0.1" name="min_temp"
                            value="<?php echo htmlspecialchars($_POST['min_temp'] ?? ''); ?>"
                            placeholder="e.g., 25"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Maximum</label>
                        <input type="number" step="0.1" name="max_temp"
                            value="<?php echo htmlspecialchars($_POST['max_temp'] ?? ''); ?>"
                            placeholder="e.g., 30"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                </div>
            </div>

            <!-- pH Range -->
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2">🧪 pH Range</label>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Minimum</label>
                        <input type="number" step="0.1" name="min_ph" min="0" max="14"
                            value="<?php echo htmlspecialchars($_POST['min_ph'] ?? ''); ?>"
                            placeholder="e.g., 6.5"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Maximum</label>
                        <input type="number" step="0.1" name="max_ph" min="0" max="14"
                            value="<?php echo htmlspecialchars($_POST['max_ph'] ?? ''); ?>"
                            placeholder="e.g., 8.5"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                </div>
            </div>

            <!-- TDS Range -->
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2">💧 TDS Range (ppm)</label>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Minimum</label>
                        <input type="number" step="1" name="min_tds" min="0"
                            value="<?php echo htmlspecialchars($_POST['min_tds'] ?? ''); ?>"
                            placeholder="e.g., 100"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">Maximum</label>
                        <input type="number" step="1" name="max_tds" min="0"
                            value="<?php echo htmlspecialchars($_POST['max_tds'] ?? ''); ?>"
                            placeholder="e.g., 300"
                            class="form-input w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                            required>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-between">
                <a href="fish_profiles.php" class="text-gray-500 hover:text-gray-700 transition">← Back to Profiles</a>
                <button type="submit"
                    class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-lg font-semibold transition shadow-sm">
                    💾 Save Fish Profile
                </button>
            </div>

        </form>
    </div>

    <!-- ==================== EXAMPLE PROFILES REFERENCE ==================== -->
    <div class="bg-white rounded-xl shadow-md p-6 mt-6">
        <h3 class="font-bold text-gray-700 mb-3">📖 Example Fish Profiles for Reference</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Fish Species</th>
                        <th class="px-4 py-3">Temperature (°C)</th>
                        <th class="px-4 py-3">pH Range</th>
                        <th class="px-4 py-3">TDS (ppm)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="px-4 py-2 font-medium">🐠 Tilapia</td>
                        <td class="px-4 py-2">25.0 - 30.0</td>
                        <td class="px-4 py-2">6.5 - 8.5</td>
                        <td class="px-4 py-2">100 - 300</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">🐱 Catfish</td>
                        <td class="px-4 py-2">26.0 - 32.0</td>
                        <td class="px-4 py-2">6.0 - 8.0</td>
                        <td class="px-4 py-2">100 - 400</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">🐟 Salmon</td>
                        <td class="px-4 py-2">10.0 - 15.0</td>
                        <td class="px-4 py-2">6.8 - 7.8</td>
                        <td class="px-4 py-2">150 - 300</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">🐠 Carp</td>
                        <td class="px-4 py-2">15.0 - 28.0</td>
                        <td class="px-4 py-2">6.5 - 8.5</td>
                        <td class="px-4 py-2">80 - 350</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">🐠 Barramundi</td>
                        <td class="px-4 py-2">26.0 - 32.0</td>
                        <td class="px-4 py-2">7.0 - 8.5</td>
                        <td class="px-4 py-2">150 - 500</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
mysqli_close($conn);
?>