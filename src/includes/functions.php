<?php
// =====================================================
// functions.php — Core Functions
// =====================================================
// Health Score calculation, CSRF protection, authentication
// helpers, and sensor status checks.
// =====================================================

// =====================================================
// CSRF TOKEN FUNCTIONS
// =====================================================

/**
 * Generate a CSRF token and store it in the session.
 * @return string The CSRF token
 */
function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token against the session token.
 * @param string $token The token from the form submission
 * @return bool True if valid, false otherwise
 */
function validate_csrf_token($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Return a hidden CSRF input field for use in HTML forms.
 * @return string HTML hidden input element
 */
function csrf_input_field()
{
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

// =====================================================
// AUTHENTICATION FUNCTIONS
// =====================================================

/**
 * Check if the current user is logged in.
 * @return bool True if logged in
 */
function is_logged_in()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require login — redirects to login.php if not authenticated.
 */
function require_login()
{
    if (!is_logged_in()) {
        header("Location: /login.php");
        exit;
    }
}

// =====================================================
// SENSOR STATUS FUNCTIONS
// =====================================================

/**
 * Check if the sensor is online (received data within threshold).
 * @param mysqli $conn       Database connection
 * @param int    $threshold  Seconds before marking as offline
 * @return array ['online' => bool, 'last_seen' => string|null, 'seconds_ago' => int|null]
 */
function get_sensor_status($conn, $threshold = 60)
{
    $result = mysqli_query($conn, "SELECT created_at FROM sensor_data ORDER BY id DESC LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_time = strtotime($row['created_at']);
        $seconds_ago = time() - $last_time;
        return [
            'online'      => ($seconds_ago <= $threshold),
            'last_seen'   => $row['created_at'],
            'seconds_ago' => $seconds_ago
        ];
    }
    return ['online' => false, 'last_seen' => null, 'seconds_ago' => null];
}

/**
 * Format seconds ago into a human-readable string.
 * @param int|null $seconds
 * @return string
 */
function time_ago($seconds)
{
    if ($seconds === null) return 'Never';
    if ($seconds < 5) return 'Just now';
    if ($seconds < 60) return $seconds . ' seconds ago';
    if ($seconds < 3600) return floor($seconds / 60) . ' minutes ago';
    if ($seconds < 86400) return floor($seconds / 3600) . ' hours ago';
    return floor($seconds / 86400) . ' days ago';
}

// =====================================================
// HEALTH SCORE FUNCTIONS
// =====================================================

/**
 * Calculate how well a single sensor value fits within its ideal range.
 * Returns a score from 0 to 100 for that parameter.
 *
 * Logic:
 *   - Inside ideal range          → 100 (perfect)
 *   - Slightly outside (≤20% of range width) → 60–99
 *   - Moderately outside (≤50%)   → 30–59
 *   - Far outside (>50%)          → 0–29
 *
 * @param float $value   The actual sensor reading
 * @param float $min     The minimum ideal value
 * @param float $max     The maximum ideal value
 * @return float         Score between 0 and 100
 */
function calculate_parameter_score($value, $min, $max)
{
    // If value is within the ideal range, perfect score
    if ($value >= $min && $value <= $max) {
        return 100.0;
    }

    // Calculate how far the value is outside the range
    $range_width = $max - $min;
    if ($range_width <= 0) {
        $range_width = 1; // Prevent division by zero
    }

    // Distance from the nearest boundary
    if ($value < $min) {
        $distance = $min - $value;
    } else {
        $distance = $value - $max;
    }

    // Express distance as a percentage of the ideal range width
    $deviation_percent = ($distance / $range_width) * 100;

    // Map deviation to a score: the farther away, the lower the score
    if ($deviation_percent <= 20) {
        // Slightly outside → score 60–99
        $score = 100 - ($deviation_percent * 2);
    } elseif ($deviation_percent <= 50) {
        // Moderately outside → score 30–59
        $score = 60 - ($deviation_percent - 20);
    } else {
        // Far outside → score 0–29
        $score = max(0, 30 - ($deviation_percent - 50) * 0.6);
    }

    return round($score, 1);
}

/**
 * Calculate overall Health Score for a set of sensor readings
 * compared against a fish profile.
 *
 * The overall score is the average of the three parameter scores
 * (temperature, pH, TDS).
 *
 * @param float $temperature   Current temperature reading
 * @param float $ph            Current pH reading
 * @param float $tds           Current TDS reading
 * @param array $profile       Fish profile (assoc array with min/max values)
 * @return array               ['score' => 0-100, 'status' => label, 'details' => [...]]
 */
function calculate_health_score($temperature, $ph, $tds, $profile)
{
    // Calculate individual scores for each parameter
    $temp_score = calculate_parameter_score($temperature, $profile['min_temp'], $profile['max_temp']);
    $ph_score   = calculate_parameter_score($ph, $profile['min_ph'], $profile['max_ph']);
    $tds_score  = calculate_parameter_score($tds, $profile['min_tds'], $profile['max_tds']);

    // Overall score is the average of all three
    $overall_score = round(($temp_score + $ph_score + $tds_score) / 3, 1);

    // Determine status label based on overall score
    if ($overall_score >= 80) {
        $status = 'Excellent';
    } elseif ($overall_score >= 60) {
        $status = 'Good';
    } elseif ($overall_score >= 40) {
        $status = 'Warning';
    } else {
        $status = 'Critical';
    }

    return [
        'score'   => $overall_score,
        'status'  => $status,
        'details' => [
            'temperature' => $temp_score,
            'ph'          => $ph_score,
            'tds'         => $tds_score
        ]
    ];
}

/**
 * Check which parameters are outside the safe range and
 * return an array of warning messages.
 *
 * @param float $temperature
 * @param float $ph
 * @param float $tds
 * @param array $profile   Fish profile associative array
 * @return array            Array of warning message strings
 */
function get_alerts($temperature, $ph, $tds, $profile)
{
    $alerts = [];

    // Check temperature
    if ($temperature < $profile['min_temp'] || $temperature > $profile['max_temp']) {
        $alerts[] = "Warning: Water Temperature ({$temperature}°C) is outside the safe range ("
            . $profile['min_temp'] . "–" . $profile['max_temp'] . "°C) for " . $profile['fish_name'] . ".";
    }

    // Check pH
    if ($ph < $profile['min_ph'] || $ph > $profile['max_ph']) {
        $alerts[] = "Warning: Water pH ({$ph}) is outside the safe range ("
            . $profile['min_ph'] . "–" . $profile['max_ph'] . ") for " . $profile['fish_name'] . ".";
    }

    // Check TDS
    if ($tds < $profile['min_tds'] || $tds > $profile['max_tds']) {
        $alerts[] = "Warning: Water TDS ({$tds} ppm) is outside the safe range ("
            . $profile['min_tds'] . "–" . $profile['max_tds'] . " ppm) for " . $profile['fish_name'] . ".";
    }

    return $alerts;
}

// =====================================================
// SMART SUGGESTIONS FUNCTION
// =====================================================

/**
 * Generate actionable suggestions to correct out-of-range parameters.
 * Provides specific advice for temperature, pH, and TDS adjustments.
 *
 * @param float $temperature   Current temperature reading
 * @param float $ph            Current pH reading
 * @param float $tds           Current TDS reading
 * @param array $profile       Fish profile associative array
 * @return array               Array of suggestion objects with icon, title, and description
 */
function get_suggestions($temperature, $ph, $tds, $profile)
{
    $suggestions = [];

    // ===== TEMPERATURE SUGGESTIONS =====
    if ($temperature < $profile['min_temp']) {
        $deficit = $profile['min_temp'] - $temperature;
        $suggestions[] = [
            'type'        => 'temperature',
            'icon'        => '🌡️',
            'severity'    => ($deficit > 5) ? 'critical' : 'warning',
            'title'       => 'Temperature Too Low',
            'description' => "Current: {$temperature}°C | Target: {$profile['min_temp']}–{$profile['max_temp']}°C",
            'actions'     => [
                "Increase water temperature by " . round($deficit + 1, 1) . "°C",
                "Install or increase aquarium heater wattage",
                "Reduce water circulation if applicable",
                "Check heater thermostat settings"
            ]
        ];
    } elseif ($temperature > $profile['max_temp']) {
        $excess = $temperature - $profile['max_temp'];
        $suggestions[] = [
            'type'        => 'temperature',
            'icon'        => '🌡️',
            'severity'    => ($excess > 5) ? 'critical' : 'warning',
            'title'       => 'Temperature Too High',
            'description' => "Current: {$temperature}°C | Target: {$profile['min_temp']}–{$profile['max_temp']}°C",
            'actions'     => [
                "Decrease water temperature by " . round($excess + 1, 1) . "°C",
                "Increase aeration and water circulation",
                "Perform partial water change with cooler water",
                "Use water chiller or place in cooler location",
                "Reduce lighting hours if applicable"
            ]
        ];
    }

    // ===== pH SUGGESTIONS =====
    if ($ph < $profile['min_ph']) {
        $deficit = $profile['min_ph'] - $ph;
        $suggestions[] = [
            'type'        => 'ph',
            'icon'        => '🧪',
            'severity'    => ($deficit > 1) ? 'critical' : 'warning',
            'title'       => 'pH Too Acidic (Low)',
            'description' => "Current: {$ph} | Target: {$profile['min_ph']}–{$profile['max_ph']}",
            'actions'     => [
                "Add pH buffer or sodium bicarbonate gradually",
                "Perform partial water change with pH-neutral water",
                "Add limestone or crushed coral to filter",
                "Reduce feeding rate temporarily",
                "Check for decaying plant matter and remove"
            ]
        ];
    } elseif ($ph > $profile['max_ph']) {
        $excess = $ph - $profile['max_ph'];
        $suggestions[] = [
            'type'        => 'ph',
            'icon'        => '🧪',
            'severity'    => ($excess > 1) ? 'critical' : 'warning',
            'title'       => 'pH Too Alkaline (High)',
            'description' => "Current: {$ph} | Target: {$profile['min_ph']}–{$profile['max_ph']}",
            'actions'     => [
                "Add peat moss to filter or substrate",
                "Use pH lowering solution gradually",
                "Perform partial water change with softer water",
                "Increase CO2 if using plants",
                "Add driftwood or almond leaves to soften water"
            ]
        ];
    }

    // ===== TDS/EC SUGGESTIONS =====
    if ($tds < $profile['min_tds']) {
        $deficit = $profile['min_tds'] - $tds;
        $suggestions[] = [
            'type'        => 'tds',
            'icon'        => '💧',
            'severity'    => ($deficit > 100) ? 'critical' : 'warning',
            'title'       => 'TDS Too Low (Insufficient Minerals)',
            'description' => "Current: {$tds} ppm | Target: {$profile['min_tds']}–{$profile['max_tds']} ppm",
            'actions'     => [
                "Add mineral/trace element supplements",
                "Perform partial water change with harder water",
                "Add rocks or mineral stones to increase TDS",
                "Use specialized salt mix for the species",
                "Check filter for mineral absorption"
            ]
        ];
    } elseif ($tds > $profile['max_tds']) {
        $excess = $tds - $profile['max_tds'];
        $suggestions[] = [
            'type'        => 'tds',
            'icon'        => '💧',
            'severity'    => ($excess > 100) ? 'critical' : 'warning',
            'title'       => 'TDS Too High (Too Many Minerals)',
            'description' => "Current: {$tds} ppm | Target: {$profile['min_tds']}–{$profile['max_tds']} ppm",
            'actions'     => [
                "Perform large partial water change (30-50%)",
                "Use distilled or RO (reverse osmosis) water for top-ups",
                "Clean or replace filter media",
                "Reduce feeding and waste accumulation",
                "Increase water change frequency"
            ]
        ];
    }

    return $suggestions;
}
