<?php
// =====================================================
// dashboard.php — Main IoT Monitoring Dashboard (v2)
// =====================================================
// Features: Chart.js graphs, AJAX live updates, sensor
// online/offline status, sound alerts, CSV export.
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

// Require login
require_login();

// --- Get the selected fish profile (default: first one) ---
$selected_profile_id = isset($_GET['profile_id']) ? intval($_GET['profile_id']) : 0;

// Fetch all fish profiles for the dropdown
$profiles_result = mysqli_query($conn, "SELECT * FROM fish_profiles ORDER BY fish_name ASC");
$profiles = [];
while ($row = mysqli_fetch_assoc($profiles_result)) {
    $profiles[] = $row;
}

// If no profile is selected, use the first one
$active_profile = null;
if ($selected_profile_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM fish_profiles WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $selected_profile_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $active_profile = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
if (!$active_profile && count($profiles) > 0) {
    $active_profile = $profiles[0];
    $selected_profile_id = $active_profile['id'];
}

// --- Get the latest sensor reading ---
$latest = null;
$latest_result = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
if ($latest_result && mysqli_num_rows($latest_result) > 0) {
    $latest = mysqli_fetch_assoc($latest_result);
}

// --- Calculate health score and alerts ---
$health = null;
$alerts = [];
if ($latest && $active_profile) {
    $health = calculate_health_score(
        $latest['temperature'],
        $latest['ph'],
        $latest['tds'],
        $active_profile
    );
    $alerts = get_alerts(
        $latest['temperature'],
        $latest['ph'],
        $latest['tds'],
        $active_profile
    );
    $suggestions = get_suggestions(
        $latest['temperature'],
        $latest['ph'],
        $latest['tds'],
        $active_profile
    );
} else {
    $suggestions = [];
}

// --- Get sensor online status ---
$sensor_status = get_sensor_status($conn, $sensor_offline_threshold);

// --- Pagination for Recent Sensor Data ---
$records_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get total count of records
$count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM sensor_data");
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total'];
$total_pages = ceil($total_records / $records_per_page);

// Ensure current page doesn't exceed total pages
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
    $offset = ($current_page - 1) * $records_per_page;
}

// --- Get recent sensor data with pagination ---
$recent_result = mysqli_query($conn, "SELECT * FROM sensor_data ORDER BY id DESC LIMIT {$records_per_page} OFFSET {$offset}");
$recent_data = [];
while ($row = mysqli_fetch_assoc($recent_result)) {
    $recent_data[] = $row;
}

// --- Chart data (last 20 readings, chronological) ---
$chart_data = array_reverse($recent_data);

// --- Prepare color mapping for health score badge ---
$score_colors = [
    'Excellent' => ['border' => 'border-green-500',  'badge' => 'bg-green-500'],
    'Good'      => ['border' => 'border-blue-500',   'badge' => 'bg-blue-500'],
    'Warning'   => ['border' => 'border-yellow-500', 'badge' => 'bg-yellow-500'],
    'Critical'  => ['border' => 'border-red-500',    'badge' => 'bg-red-500'],
];
$colors = ($health) ? $score_colors[$health['status']] : null;

// --- Check which sensor values are in range ---
$temp_in_range = false;
$ph_in_range   = false;
$tds_in_range  = false;
if ($latest && $active_profile) {
    $temp_in_range = ($latest['temperature'] >= $active_profile['min_temp'] && $latest['temperature'] <= $active_profile['max_temp']);
    $ph_in_range   = ($latest['ph'] >= $active_profile['min_ph'] && $latest['ph'] <= $active_profile['max_ph']);
    $tds_in_range  = ($latest['tds'] >= $active_profile['min_tds'] && $latest['tds'] <= $active_profile['max_tds']);
}

// --- Set page info for the shared header ---
$page_title    = 'Aquaculture Water Monitoring System';
$page_subtitle = 'Fish-Specific Profiles & Health Score Alerts';
$body_data_page = 'dashboard';

// =====================================================
// HTML TEMPLATE SECTION
// =====================================================
require_once __DIR__ . '/../src/includes/header.php';
?>

<main class="max-w-7xl mx-auto px-4 py-6">

    <!-- ============ TOP BAR: Profile Selector + Status + Export ============ -->
    <div class="mb-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

        <!-- Fish Profile Selector -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <label class="font-semibold text-gray-700 text-lg">Active Fish Profile:</label>
            <form method="GET" action="dashboard.php" class="flex items-center gap-2">
                <select name="profile_id" id="profileSelect" class="border border-gray-300 rounded-lg px-4 py-2 bg-white focus:ring-2 focus:ring-blue-400 focus:outline-none">
                    <?php if (count($profiles) === 0): ?>
                        <option value="0">-- No profiles yet --</option>
                    <?php else: ?>
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo ($p['id'] == $selected_profile_id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['fish_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">Apply</button>
            </form>
            
            <!-- Pump Control Buttons (Compact) -->
            <div style="display: flex; gap: 8px; margin-left: 16px; border-left: 2px solid #ccc; padding-left: 16px;">
                <button id="pumpOnBtn" style="background-color: #22c55e; color: white; font-weight: bold; padding: 8px 12px; border-radius: 6px; border: none; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 4px;" onclick="sendPumpCommand('on')" onmouseover="this.style.backgroundColor='#16a34a'" onmouseout="this.style.backgroundColor='#22c55e'">
                    <span>▶️</span> ON
                </button>
                <button id="pumpOffBtn" style="background-color: #ef4444; color: white; font-weight: bold; padding: 8px 12px; border-radius: 6px; border: none; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 4px;" onclick="sendPumpCommand('off')" onmouseover="this.style.backgroundColor='#dc2626'" onmouseout="this.style.backgroundColor='#ef4444'">
                    <span>⏹️</span> OFF
                </button>
            </div>
        </div>

        <!-- Sensor Status + Export -->
        <div class="flex items-center gap-4">
            <!-- Sensor Online/Offline Badge -->
            <div id="sensorStatus" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium
                <?php echo $sensor_status['online'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <span class="inline-block w-3 h-3 rounded-full <?php echo $sensor_status['online'] ? 'bg-green-500 status-dot-online' : 'bg-red-500'; ?>"></span>
                <span id="sensorStatusText">
                    <?php echo $sensor_status['online'] ? 'Sensor Online' : 'Sensor Offline'; ?>
                </span>
                <span id="lastSeenText" class="text-xs opacity-70">
                    · <?php echo time_ago($sensor_status['seconds_ago']); ?>
                </span>
            </div>

            <!-- CSV Export Button -->
            <a href="export_csv.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-1">
                📥 Export CSV
            </a>
        </div>
    </div>

    <!-- ============ SENSOR CARDS ============ -->
    <?php if ($latest): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

            <!-- Temperature Card -->
            <div class="bg-white rounded-xl shadow-md p-6 border-t-4 border-orange-400 sensor-card">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wide">Temperature</h3>
                    <span class="text-3xl">🌡️</span>
                </div>
                <p class="text-4xl font-bold text-gray-800" id="valTemp"><?php echo number_format($latest['temperature'], 1); ?><span class="text-lg text-gray-500">°C</span></p>
                <?php if ($active_profile): ?>
                    <span id="badgeTemp" class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold <?php echo $temp_in_range ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                        <?php echo $temp_in_range ? '✓ In Range' : '✗ Out of Range'; ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- pH Card -->
            <div class="bg-white rounded-xl shadow-md p-6 border-t-4 border-purple-400 sensor-card">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wide">pH Level</h3>
                    <span class="text-3xl">🧪</span>
                </div>
                <p class="text-4xl font-bold text-gray-800" id="valPh"><?php echo number_format($latest['ph'], 2); ?></p>
                <?php if ($active_profile): ?>
                    <span id="badgePh" class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold <?php echo $ph_in_range ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                        <?php echo $ph_in_range ? '✓ In Range' : '✗ Out of Range'; ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- TDS Card -->
            <div class="bg-white rounded-xl shadow-md p-6 border-t-4 border-cyan-400 sensor-card">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wide">TDS / EC</h3>
                    <span class="text-3xl">💧</span>
                </div>
                <p class="text-4xl font-bold text-gray-800" id="valTds"><?php echo number_format($latest['tds'], 0); ?><span class="text-lg text-gray-500"> ppm</span></p>
                <?php if ($active_profile): ?>
                    <span id="badgeTds" class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold <?php echo $tds_in_range ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                        <?php echo $tds_in_range ? '✓ In Range' : '✗ Out of Range'; ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Health Score Card -->
            <?php if ($health): ?>
                <div id="healthCard" class="bg-white rounded-xl shadow-md p-6 border-t-4 <?php echo $colors['border']; ?>">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wide">Health Score</h3>
                        <span class="text-3xl">❤️</span>
                    </div>
                    <p class="text-4xl font-bold text-gray-800"><span id="valScore"><?php echo $health['score']; ?></span><span class="text-lg text-gray-500">/100</span></p>
                    <span id="badgeScore" class="inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold text-white <?php echo $colors['badge']; ?>">
                        <?php echo $health['status']; ?>
                    </span>
                </div>
            <?php endif; ?>

        </div>
    <?php else: ?>
        <div id="noDataMessage" class="bg-yellow-50 border border-yellow-200 rounded-xl p-8 text-center mb-8">
            <p class="text-xl text-yellow-700 font-semibold">📡 No sensor data received yet.</p>
            <p class="text-gray-500 mt-2">Connect your WeMos D1 Mini and start sending data to the API endpoint.</p>
        </div>
    <?php endif; ?>

    <!-- ============ RECOMMENDATIONS (COLLAPSIBLE) ============ -->
    <div class="bg-white rounded-xl shadow-md mb-6 overflow-hidden">
        <button type="button" class="accordion-btn w-full px-6 py-4 flex justify-between items-center hover:bg-gray-50 transition" onclick="toggleAccordion(this)">
            <h2 class="text-lg font-bold text-gray-700">💡 Recommendations</h2>
            <span class="text-2xl accordion-icon">▼</span>
        </button>
        <div class="accordion-content">
            <?php if (count($suggestions) > 0): ?>
                <div id="suggestionsContainer" class="px-6 py-4 space-y-3 border-t border-gray-200 max-h-96 overflow-y-auto">
                    <?php foreach ($suggestions as $suggestion): ?>
                        <div class="border-l-4 <?php
                                                echo ($suggestion['severity'] === 'critical')
                                                    ? 'border-red-500 bg-red-50'
                                                    : 'border-yellow-500 bg-yellow-50';
                                                ?> rounded-lg p-4">
                            <div class="flex items-start gap-3 mb-2">
                                <span class="text-xl"><?php echo $suggestion['icon']; ?></span>
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-bold <?php
                                                                echo ($suggestion['severity'] === 'critical')
                                                                    ? 'text-red-700'
                                                                    : 'text-yellow-700';
                                                                ?>">
                                            <?php echo htmlspecialchars($suggestion['title']); ?>
                                        </h3>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?php
                                                                                                    echo ($suggestion['severity'] === 'critical')
                                                                                                        ? 'bg-red-200 text-red-800'
                                                                                                        : 'bg-yellow-200 text-yellow-800';
                                                                                                    ?>">
                                            <?php echo ucfirst($suggestion['severity']); ?>
                                        </span>
                                    </div>
                                    <p class="text-xs <?php
                                                        echo ($suggestion['severity'] === 'critical')
                                                            ? 'text-red-600'
                                                            : 'text-yellow-600';
                                                        ?> mt-1">
                                        <?php echo htmlspecialchars($suggestion['description']); ?>
                                    </p>
                                    <ul class="text-xs list-disc list-inside mt-2 ml-2 <?php
                                                                                        echo ($suggestion['severity'] === 'critical')
                                                                                            ? 'text-red-700'
                                                                                            : 'text-yellow-700';
                                                                                        ?>">
                                        <?php foreach ($suggestion['actions'] as $action): ?>
                                            <li><?php echo htmlspecialchars($action); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="px-6 py-4 border-t border-gray-200 text-gray-500 text-sm">✓ All parameters are in range. No recommendations needed.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============ WARNINGS/ALERTS (COLLAPSIBLE) ============ -->
    <div class="bg-white rounded-xl shadow-md mb-6 overflow-hidden">
        <button type="button" class="accordion-btn w-full px-6 py-4 flex justify-between items-center hover:bg-gray-50 transition" onclick="toggleAccordion(this)">
            <h2 class="text-lg font-bold text-gray-700">⚠️ Warnings</h2>
            <span class="text-2xl accordion-icon">▼</span>
        </button>
        <div class="accordion-content">
            <?php if (count($alerts) > 0): ?>
                <div id="alertsContainer" class="px-6 py-4 space-y-2 border-t border-gray-200 max-h-64 overflow-y-auto">
                    <?php foreach ($alerts as $alert): ?>
                        <div class="alert-pulse bg-red-100 border-l-4 border-red-500 text-red-700 p-3 rounded-r-lg shadow-sm">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">⚠️</span>
                                <p class="text-sm font-medium"><?php echo htmlspecialchars($alert); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="px-6 py-4 border-t border-gray-200 text-gray-500 text-sm">✓ No warnings. All parameters are within safe range.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ============ CHART.JS GRAPH ============ -->
    <div id="combinedChartContainer" class="bg-white rounded-xl shadow-md p-6 mb-8">
        <h2 class="text-lg font-bold text-gray-700 mb-4">📈 Sensor Data Over Time</h2>
        <div class="relative" style="height: 320px;">
            <canvas id="sensorChart"></canvas>
        </div>
    </div>

    <!-- ============ INDIVIDUAL SENSOR CHARTS ============ -->
    <div id="individualChartsContainer" class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8" style="display: none;">
        <!-- Temperature Chart -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-md font-bold text-gray-700 mb-3 flex items-center">
                <span class="text-orange-500 mr-2">🌡️</span> Temperature Trend
            </h3>
            <div class="relative" style="height: 200px;">
                <canvas id="tempChart"></canvas>
            </div>
        </div>

        <!-- pH Chart -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-md font-bold text-gray-700 mb-3 flex items-center">
                <span class="text-purple-500 mr-2">🧪</span> pH Level Trend
            </h3>
            <div class="relative" style="height: 200px;">
                <canvas id="phChart"></canvas>
            </div>
        </div>

        <!-- TDS Chart -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-md font-bold text-gray-700 mb-3 flex items-center">
                <span class="text-cyan-500 mr-2">💧</span> TDS/EC Trend
            </h3>
            <div class="relative" style="height: 200px;">
                <canvas id="tdsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ============ RECENT DATA TABLE ============ -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-700">📋 Recent Sensor Readings</h2>
            <span class="text-xs text-gray-500">Total: <?php echo $total_records; ?> records</span>
        </div>

        <?php if (count($recent_data) > 0): ?>
            <div class="overflow-x-auto">
                <table class="data-table w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                        <tr>
                            <th class="px-6 py-3">#</th>
                            <th class="px-6 py-3">Temperature (°C)</th>
                            <th class="px-6 py-3">pH</th>
                            <th class="px-6 py-3">TDS (ppm)</th>
                            <th class="px-6 py-3">Date &amp; Time</th>
                        </tr>
                    </thead>
                    <tbody id="dataTableBody" class="divide-y divide-gray-100">
                        <?php foreach ($recent_data as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-3 text-gray-500"><?php echo $row['id']; ?></td>
                                <td class="px-6 py-3 font-medium"><?php echo number_format($row['temperature'], 1); ?></td>
                                <td class="px-6 py-3 font-medium"><?php echo number_format($row['ph'], 2); ?></td>
                                <td class="px-6 py-3 font-medium"><?php echo number_format($row['tds'], 0); ?></td>
                                <td class="px-6 py-3 text-gray-500"><?php echo $row['created_at']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-between items-center">
                <div class="text-sm text-gray-600">
                    Page <span class="font-semibold"><?php echo $current_page; ?></span> of <span class="font-semibold"><?php echo $total_pages; ?></span>
                    (Showing <?php echo count($recent_data); ?> of <?php echo $total_records; ?> records)
                </div>
                <div class="flex gap-2">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=1<?php echo isset($_GET['profile_id']) ? '&profile_id=' . htmlspecialchars($_GET['profile_id']) : ''; ?>" class="px-3 py-1 rounded-lg border border-gray-300 text-sm hover:bg-gray-100 transition">⏮ First</a>
                        <a href="?page=<?php echo $current_page - 1; ?><?php echo isset($_GET['profile_id']) ? '&profile_id=' . htmlspecialchars($_GET['profile_id']) : ''; ?>" class="px-3 py-1 rounded-lg border border-gray-300 text-sm hover:bg-gray-100 transition">◀ Previous</a>
                    <?php else: ?>
                        <span class="px-3 py-1 rounded-lg border border-gray-200 text-sm text-gray-300">⏮ First</span>
                        <span class="px-3 py-1 rounded-lg border border-gray-200 text-sm text-gray-300">◀ Previous</span>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <?php
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);

                    if ($start_page > 1): ?>
                        <span class="px-2 py-1 text-gray-500">...</span>
                    <?php endif; ?>

                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <?php if ($i === $current_page): ?>
                            <span class="px-3 py-1 rounded-lg bg-blue-500 text-white text-sm font-semibold"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?><?php echo isset($_GET['profile_id']) ? '&profile_id=' . htmlspecialchars($_GET['profile_id']) : ''; ?>" class="px-3 py-1 rounded-lg border border-gray-300 text-sm hover:bg-gray-100 transition"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($end_page < $total_pages): ?>
                        <span class="px-2 py-1 text-gray-500">...</span>
                    <?php endif; ?>

                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?><?php echo isset($_GET['profile_id']) ? '&profile_id=' . htmlspecialchars($_GET['profile_id']) : ''; ?>" class="px-3 py-1 rounded-lg border border-gray-300 text-sm hover:bg-gray-100 transition">Next ▶</a>
                        <a href="?page=<?php echo $total_pages; ?><?php echo isset($_GET['profile_id']) ? '&profile_id=' . htmlspecialchars($_GET['profile_id']) : ''; ?>" class="px-3 py-1 rounded-lg border border-gray-300 text-sm hover:bg-gray-100 transition">Last ⏭</a>
                    <?php else: ?>
                        <span class="px-3 py-1 rounded-lg border border-gray-200 text-sm text-gray-300">Next ▶</span>
                        <span class="px-3 py-1 rounded-lg border border-gray-200 text-sm text-gray-300">Last ⏭</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="px-6 py-6 text-center text-gray-400">
                <p>No sensor data yet.</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- Accordion Styles -->
<style>
    .accordion-btn {
        cursor: pointer;
        user-select: none;
    }

    .accordion-btn:hover {
        background-color: rgba(0, 0, 0, 0.02);
    }

    .accordion-content {
        max-height: 1000px;
        overflow: hidden;
        transition: max-height 0.3s ease-out;
    }

    .accordion-content.collapsed {
        max-height: 0;
        transition: max-height 0.3s ease-in;
    }

    .accordion-icon {
        transition: transform 0.3s ease;
        display: inline-block;
    }

    .accordion-icon.rotated {
        transform: rotate(180deg);
    }
</style>

<!-- Accordion Toggle Script -->
<script>
    function toggleAccordion(button) {
        const content = button.nextElementSibling;
        const icon = button.querySelector('.accordion-icon');

        content.classList.toggle('collapsed');
        icon.classList.toggle('rotated');
    }

    // Initialize: Keep recommendations and warnings collapsed by default
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll('.accordion-btn');
        buttons.forEach(btn => {
            const content = btn.nextElementSibling;
            // Start collapsed (but first one expanded)
            if (btn !== buttons[0]) {
                content.classList.add('collapsed');
            }
        });
    });
</script>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php
// Pass chart data as JavaScript
$temperatures = implode(',', array_column($chart_data, 'temperature'));
$phs = implode(',', array_column($chart_data, 'ph'));
$tdss = implode(',', array_column($chart_data, 'tds'));
$labels = implode(',', array_map(function ($d) {
    return '"' . substr($d['created_at'], 5, 11) . '"';
}, $chart_data));

$extra_js = <<<JS
<script>
    const chartData = {
        temperatures: [$temperatures],
        phs: [$phs],
        tdss: [$tdss],
        labels: [$labels]
    };
</script>
JS;
?>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
mysqli_close($conn);
?>