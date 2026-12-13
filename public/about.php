<?php
// =====================================================
// about.php — System Architecture & Information
// =====================================================

require_once __DIR__ . '/../src/includes/config.php';
require_once __DIR__ . '/../src/includes/functions.php';

require_login();

$page_title    = 'About This System';
$page_subtitle = 'System Architecture & Technical Details';

require_once __DIR__ . '/../src/includes/header.php';
?>

<main class="max-w-5xl mx-auto px-4 py-6">

    <!-- System Overview -->
    <div class="bg-white rounded-xl shadow-md p-8 mb-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">🐟 Aquaculture Water Monitoring System</h2>
        <p class="text-gray-600 leading-relaxed mb-4">
            This IoT-based water quality monitoring system is designed for aquaculture farms to continuously track
            water parameters — <strong>Temperature</strong>, <strong>pH</strong>, and <strong>TDS (Total Dissolved Solids)</strong> —
            and compare them against fish-specific ideal ranges. A <strong>Health Score</strong> algorithm evaluates water quality
            in real-time and triggers alerts when parameters drift outside safe thresholds.
        </p>
    </div>

    <!-- System Architecture Diagram -->
    <div class="bg-white rounded-xl shadow-md p-8 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">🏗️ System Architecture</h2>
        <div class="bg-gray-50 rounded-lg p-6 text-center">
            <div class="flex flex-col lg:flex-row items-center justify-center gap-4 text-sm">

                <!-- Sensors -->
                <div class="bg-orange-100 border-2 border-orange-300 rounded-xl p-4 w-48 text-center">
                    <p class="text-2xl mb-1">🌡️🧪💧</p>
                    <p class="font-bold text-orange-700">Sensors</p>
                    <p class="text-xs text-gray-500 mt-1">DS18B20, pH Probe, TDS Meter</p>
                </div>

                <div class="text-2xl text-gray-400 rotate-90 lg:rotate-0">→</div>

                <!-- WeMos -->
                <div class="bg-blue-100 border-2 border-blue-300 rounded-xl p-4 w-48 text-center">
                    <p class="text-2xl mb-1">📡</p>
                    <p class="font-bold text-blue-700">WeMos D1 Mini</p>
                    <p class="text-xs text-gray-500 mt-1">ESP8266 Wi-Fi MCU</p>
                </div>

                <div class="text-2xl text-gray-400 rotate-90 lg:rotate-0">→</div>

                <!-- HTTP POST -->
                <div class="bg-purple-100 border-2 border-purple-300 rounded-xl p-4 w-48 text-center">
                    <p class="text-2xl mb-1">🌐</p>
                    <p class="font-bold text-purple-700">HTTP POST</p>
                    <p class="text-xs text-gray-500 mt-1">Wi-Fi → API Endpoint</p>
                </div>

                <div class="text-2xl text-gray-400 rotate-90 lg:rotate-0">→</div>

                <!-- PHP + MySQL -->
                <div class="bg-green-100 border-2 border-green-300 rounded-xl p-4 w-48 text-center">
                    <p class="text-2xl mb-1">🖥️</p>
                    <p class="font-bold text-green-700">PHP + MySQL</p>
                    <p class="text-xs text-gray-500 mt-1">WAMP Server / Backend</p>
                </div>

                <div class="text-2xl text-gray-400 rotate-90 lg:rotate-0">→</div>

                <!-- Dashboard -->
                <div class="bg-cyan-100 border-2 border-cyan-300 rounded-xl p-4 w-48 text-center">
                    <p class="text-2xl mb-1">📊</p>
                    <p class="font-bold text-cyan-700">Web Dashboard</p>
                    <p class="text-xs text-gray-500 mt-1">Tailwind CSS + Chart.js</p>
                </div>

            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="bg-white rounded-xl shadow-md p-8 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">✨ Key Features</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">📈</span>
                <div>
                    <p class="font-semibold text-gray-700">Live Chart.js Graphs</p>
                    <p class="text-sm text-gray-500">Real-time line charts for temperature, pH, and TDS with dual Y-axis.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">🔄</span>
                <div>
                    <p class="font-semibold text-gray-700">AJAX Auto-Refresh</p>
                    <p class="text-sm text-gray-500">Dashboard updates every 5 seconds without page reload via fetch API.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">🐠</span>
                <div>
                    <p class="font-semibold text-gray-700">Fish-Specific Profiles</p>
                    <p class="text-sm text-gray-500">Define ideal water ranges for each fish species and monitor compliance.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">❤️</span>
                <div>
                    <p class="font-semibold text-gray-700">Health Score Algorithm</p>
                    <p class="text-sm text-gray-500">Weighted scoring (Temp 40%, pH 35%, TDS 25%) with status: Excellent, Good, Warning, Critical.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">🔊</span>
                <div>
                    <p class="font-semibold text-gray-700">Sound Alerts</p>
                    <p class="text-sm text-gray-500">Audible beep via Web Audio API when health score drops to Critical.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">📡</span>
                <div>
                    <p class="font-semibold text-gray-700">Sensor Heartbeat</p>
                    <p class="text-sm text-gray-500">Online/Offline status with "last seen" timestamp and configurable timeout.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">🔐</span>
                <div>
                    <p class="font-semibold text-gray-700">Security</p>
                    <p class="text-sm text-gray-500">Login system with bcrypt, CSRF tokens on forms, API key authentication.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                <span class="text-xl">📥</span>
                <div>
                    <p class="font-semibold text-gray-700">CSV Export</p>
                    <p class="text-sm text-gray-500">Download all historical sensor data as CSV for academic analysis.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tech Stack -->
    <div class="bg-white rounded-xl shadow-md p-8 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">🛠️ Technology Stack</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Layer</th>
                        <th class="px-4 py-3">Technology</th>
                        <th class="px-4 py-3">Purpose</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="px-4 py-2 font-medium">Hardware</td>
                        <td class="px-4 py-2">WeMos D1 Mini (ESP8266)</td>
                        <td class="px-4 py-2">Microcontroller with Wi-Fi</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Sensors</td>
                        <td class="px-4 py-2">DS18B20, pH Sensor, TDS Meter</td>
                        <td class="px-4 py-2">Water quality measurement</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Backend</td>
                        <td class="px-4 py-2">PHP 8.x</td>
                        <td class="px-4 py-2">Server-side logic, API endpoints</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Database</td>
                        <td class="px-4 py-2">MySQL / MariaDB</td>
                        <td class="px-4 py-2">Sensor data, profiles, users storage</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Frontend</td>
                        <td class="px-4 py-2">HTML + Tailwind CSS</td>
                        <td class="px-4 py-2">Responsive UI design</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Charts</td>
                        <td class="px-4 py-2">Chart.js</td>
                        <td class="px-4 py-2">Real-time data visualization</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">JavaScript</td>
                        <td class="px-4 py-2">Vanilla JS (Fetch API)</td>
                        <td class="px-4 py-2">AJAX updates, alerts, interactivity</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium">Server</td>
                        <td class="px-4 py-2">WAMP (Windows)</td>
                        <td class="px-4 py-2">Local development environment</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- API Reference -->
    <div class="bg-white rounded-xl shadow-md p-8 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">🔗 API Reference</h2>

        <div class="mb-4 p-4 bg-gray-50 rounded-lg">
            <p class="font-mono text-sm font-bold text-gray-800">POST /api/receive_data.php</p>
            <p class="text-sm text-gray-500 mt-1 mb-2">Submit sensor reading from WeMos device.</p>
            <p class="text-xs font-semibold text-gray-600 mb-1">Parameters (form-data):</p>
            <ul class="text-xs text-gray-500 list-disc list-inside space-y-1">
                <li><code class="bg-gray-200 px-1 rounded">api_key</code> — (required) Your generated device API key</li>
                <li><code class="bg-gray-200 px-1 rounded">temperature</code> — (required) float, -10 to 60</li>
                <li><code class="bg-gray-200 px-1 rounded">ph</code> — (required) float, 0 to 14</li>
                <li><code class="bg-gray-200 px-1 rounded">tds</code> — (required) float, 0 to 5000</li>
                <li><code class="bg-gray-200 px-1 rounded">tank_id</code> — (optional) int, default 1</li>
            </ul>
        </div>

        <div class="p-4 bg-gray-50 rounded-lg">
            <p class="font-mono text-sm font-bold text-gray-800">GET /api/get_latest.php</p>
            <p class="text-sm text-gray-500 mt-1 mb-2">Get latest reading, health score, alerts, and chart data (used by AJAX).</p>
            <p class="text-xs font-semibold text-gray-600 mb-1">Parameters (query string):</p>
            <ul class="text-xs text-gray-500 list-disc list-inside">
                <li><code class="bg-gray-200 px-1 rounded">profile_id</code> — (optional) Fish profile ID</li>
            </ul>
        </div>
    </div>

</main>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
mysqli_close($conn);
?>