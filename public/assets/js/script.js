// =====================================================
// script.js — JavaScript for Aquaculture Dashboard v2
// =====================================================
// AJAX live updates, Chart.js, sound alerts, time-ago
// =====================================================

var sensorChart = null;
var tempChart = null;
var phChart = null;
var tdsChart = null;
var refreshInterval = null;
var lastAlertStatus = '';

// ---- Sound alert (short beep via Web Audio API) ----
function playAlertBeep() {
    try {
        var ctx = new (window.AudioContext || window.webkitAudioContext)();
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.value = 880;
        osc.type = 'square';
        gain.gain.value = 0.3;
        osc.start();
        osc.stop(ctx.currentTime + 0.2);
    } catch (e) {
        // Audio not supported or blocked
    }
}

// ---- Initialize Chart.js ----
function initChart(initialData) {
    var ctx = document.getElementById('sensorChart');
    if (!ctx) return;

    var labels = [];
    var tempData = [];
    var phData = [];
    var tdsData = [];

    if (initialData && initialData.length > 0) {
        for (var i = 0; i < initialData.length; i++) {
            var d = initialData[i];
            labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
            tempData.push(parseFloat(d.temperature));
            phData.push(parseFloat(d.ph));
            tdsData.push(parseFloat(d.tds));
        }
    }

    sensorChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Temperature (°C)',
                    data: tempData,
                    borderColor: '#f97316',
                    backgroundColor: 'rgba(249, 115, 22, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#f97316',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#f97316',
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 3
                },
                {
                    label: 'pH Level',
                    data: phData,
                    borderColor: '#a855f7',
                    backgroundColor: 'rgba(168, 85, 247, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#a855f7',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#a855f7',
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 3
                },
                {
                    label: 'TDS (ppm)',
                    data: tdsData,
                    borderColor: '#06b6d4',
                    backgroundColor: 'rgba(6, 182, 212, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1',
                    pointBackgroundColor: '#06b6d4',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#06b6d4',
                    pointHoverBorderColor: '#fff',
                    pointHoverBorderWidth: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 12,
                            weight: 'bold'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 255, 255, 0.2)',
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: true,
                    callbacks: {
                        title: function (context) {
                            return 'Time: ' + context[0].label;
                        },
                        label: function (context) {
                            var label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            label += context.parsed.y;
                            if (context.datasetIndex === 0) label += ' °C';
                            else if (context.datasetIndex === 1) label += '';
                            else if (context.datasetIndex === 2) label += ' ppm';
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Time',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        display: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Temperature (°C) / pH',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        display: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        callback: function (value) {
                            return value;
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'TDS (ppm)',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        drawOnChartArea: false,
                        display: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        callback: function (value) {
                            return value + ' ppm';
                        }
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            },
            elements: {
                point: {
                    hoverRadius: 8
                }
            }
        }
    });
}

// ---- Initialize Individual Charts ----
function initIndividualCharts(initialData) {
    if (initialData && initialData.length > 0) {
        initTempChart(initialData);
        initPhChart(initialData);
        initTdsChart(initialData);
    }
}

function initTempChart(data) {
    var ctx = document.getElementById('tempChart');
    if (!ctx) return;

    var labels = [];
    var tempData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        tempData.push(parseFloat(d.temperature));
    }

    tempChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Temperature (°C)',
                data: tempData,
                borderColor: '#f97316',
                backgroundColor: 'rgba(249, 115, 22, 0.2)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#f97316',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(249, 115, 22, 0.9)',
                    callbacks: {
                        label: function (context) {
                            return context.parsed.y + ' °C';
                        }
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    title: { display: true, text: '°C' },
                    grid: { color: 'rgba(0, 0, 0, 0.1)' }
                }
            },
            animation: { duration: 800 }
        }
    });
}

function initPhChart(data) {
    var ctx = document.getElementById('phChart');
    if (!ctx) return;

    var labels = [];
    var phData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        phData.push(parseFloat(d.ph));
    }

    phChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'pH Level',
                data: phData,
                borderColor: '#a855f7',
                backgroundColor: 'rgba(168, 85, 247, 0.2)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#a855f7',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(168, 85, 247, 0.9)',
                    callbacks: {
                        label: function (context) {
                            return 'pH ' + context.parsed.y;
                        }
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    title: { display: true, text: 'pH' },
                    grid: { color: 'rgba(0, 0, 0, 0.1)' },
                    min: 0,
                    max: 14
                }
            },
            animation: { duration: 800 }
        }
    });
}

function initTdsChart(data) {
    var ctx = document.getElementById('tdsChart');
    if (!ctx) return;

    var labels = [];
    var tdsData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        tdsData.push(parseFloat(d.tds));
    }

    tdsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'TDS (ppm)',
                data: tdsData,
                borderColor: '#06b6d4',
                backgroundColor: 'rgba(6, 182, 212, 0.2)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#06b6d4',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(6, 182, 212, 0.9)',
                    callbacks: {
                        label: function (context) {
                            return context.parsed.y + ' ppm';
                        }
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    title: { display: true, text: 'ppm' },
                    grid: { color: 'rgba(0, 0, 0, 0.1)' }
                }
            },
            animation: { duration: 800 }
        }
    });
}

// ---- Update individual charts ----
function updateIndividualCharts(chartData) {
    if (!chartData) return;

    updateTempChart(chartData);
    updatePhChart(chartData);
    updateTdsChart(chartData);
}

function updateTempChart(data) {
    if (!tempChart || !data) return;

    var labels = [];
    var tempData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        tempData.push(parseFloat(d.temperature));
    }

    tempChart.data.labels = labels;
    tempChart.data.datasets[0].data = tempData;
    tempChart.update('none');
}

function updatePhChart(data) {
    if (!phChart || !data) return;

    var labels = [];
    var phData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        phData.push(parseFloat(d.ph));
    }

    phChart.data.labels = labels;
    phChart.data.datasets[0].data = phData;
    phChart.update('none');
}

function updateTdsChart(data) {
    if (!tdsChart || !data) return;

    var labels = [];
    var tdsData = [];

    for (var i = 0; i < data.length; i++) {
        var d = data[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        tdsData.push(parseFloat(d.tds));
    }

    tdsChart.data.labels = labels;
    tdsChart.data.datasets[0].data = tdsData;
    tdsChart.update('none');
}

// ---- Update chart with new data ----
function updateChart(chartData) {
    if (!sensorChart || !chartData) return;

    var labels = [];
    var tempData = [];
    var phData = [];
    var tdsData = [];

    for (var i = 0; i < chartData.length; i++) {
        var d = chartData[i];
        labels.push(d.created_at ? d.created_at.substring(11, 19) : '');
        tempData.push(parseFloat(d.temperature));
        phData.push(parseFloat(d.ph));
        tdsData.push(parseFloat(d.tds));
    }

    sensorChart.data.labels = labels;
    sensorChart.data.datasets[0].data = tempData;
    sensorChart.data.datasets[1].data = phData;
    sensorChart.data.datasets[2].data = tdsData;
    sensorChart.update('none');
}

// ---- Update sensor status badge ----
function updateSensorStatus(sensor) {
    var badge = document.getElementById('sensorStatus');
    var text = document.getElementById('sensorStatusText');
    var lastSeen = document.getElementById('lastSeenText');
    if (!badge || !sensor) return;

    if (sensor.online) {
        badge.className = 'flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium bg-green-100 text-green-700';
        text.textContent = 'Sensor Online';
        badge.querySelector('span').className = 'inline-block w-3 h-3 rounded-full bg-green-500 status-dot-online';
    } else {
        badge.className = 'flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium bg-red-100 text-red-700';
        text.textContent = 'Sensor Offline';
        badge.querySelector('span').className = 'inline-block w-3 h-3 rounded-full bg-red-500';
    }
    if (lastSeen) {
        lastSeen.textContent = '· ' + sensor.time_ago;
    }
}

// ---- Update alerts section ----
function updateAlerts(alerts, healthStatus) {
    var container = document.getElementById('alertsContainer');
    if (!container) return;

    container.innerHTML = '';
    if (alerts && alerts.length > 0) {
        for (var i = 0; i < alerts.length; i++) {
            var div = document.createElement('div');
            div.className = 'alert-pulse bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg shadow-sm';
            div.innerHTML = '<div class="flex items-center"><span class="text-xl mr-3">⚠️</span><p class="font-medium">' + escapeHtml(alerts[i]) + '</p></div>';
            container.appendChild(div);
        }
    }

    // Sound alert on Critical
    if (healthStatus === 'Critical' && lastAlertStatus !== 'Critical') {
        playAlertBeep();
    }
    lastAlertStatus = healthStatus || '';
}

// ---- Update Smart Suggestions ----
function updateSuggestions(suggestions) {
    var container = document.getElementById('suggestionsContainer');
    if (!container) return;

    container.innerHTML = '';
    if (!suggestions || suggestions.length === 0) return;

    var wrapper = document.createElement('div');
    wrapper.className = 'space-y-3';

    for (var i = 0; i < suggestions.length; i++) {
        var s = suggestions[i];
        var severityClass = s.severity === 'critical'
            ? 'border-red-500 bg-red-50'
            : 'border-yellow-500 bg-yellow-50';
        var severityTextClass = s.severity === 'critical'
            ? 'text-red-700'
            : 'text-yellow-700';
        var severityBgClass = s.severity === 'critical'
            ? 'bg-red-200 text-red-800'
            : 'bg-yellow-200 text-yellow-800';

        var div = document.createElement('div');
        div.className = 'bg-white border-l-4 ' + severityClass + ' rounded-lg p-5 shadow-md hover:shadow-lg transition';

        var actionsHtml = '<ul class="list-disc list-inside space-y-1 ml-2">';
        if (s.actions && s.actions.length > 0) {
            for (var j = 0; j < s.actions.length; j++) {
                actionsHtml += '<li>' + escapeHtml(s.actions[j]) + '</li>';
            }
        }
        actionsHtml += '</ul>';

        div.innerHTML =
            '<div class="flex items-start justify-between">' +
            '  <div class="flex-1">' +
            '    <div class="flex items-center gap-3 mb-2">' +
            '      <span class="text-2xl">' + s.icon + '</span>' +
            '      <h3 class="font-bold text-lg ' + severityTextClass + '">' + escapeHtml(s.title) + '</h3>' +
            '      <span class="ml-auto inline-block px-3 py-1 rounded-full text-xs font-semibold ' + severityBgClass + '">' + s.severity.charAt(0).toUpperCase() + s.severity.slice(1) + '</span>' +
            '    </div>' +
            '    <p class="text-sm ' + (s.severity === 'critical' ? 'text-red-600' : 'text-yellow-600') + ' mb-3">' + escapeHtml(s.description) + '</p>' +
            '    <div class="text-sm ' + (s.severity === 'critical' ? 'text-red-700' : 'text-yellow-700') + '">' +
            '      <p class="font-semibold mb-2">💡 Recommended Actions:</p>' +
            actionsHtml +
            '    </div>' +
            '  </div>' +
            '</div>';

        wrapper.appendChild(div);
    }

    container.appendChild(wrapper);
}

// ---- Update sensor value cards ----
function updateCards(data) {
    if (!data || !data.latest) return;
    var latest = data.latest;

    // Update values
    var valTemp = document.getElementById('valTemp');
    var valPh = document.getElementById('valPh');
    var valTds = document.getElementById('valTds');
    var valScore = document.getElementById('valScore');

    if (valTemp) { valTemp.innerHTML = parseFloat(latest.temperature).toFixed(1) + '<span class="text-lg text-gray-500">°C</span>'; }
    if (valPh) { valPh.textContent = parseFloat(latest.ph).toFixed(2); }
    if (valTds) { valTds.innerHTML = parseInt(latest.tds) + '<span class="text-lg text-gray-500"> ppm</span>'; }

    // Update health score
    if (data.health) {
        if (valScore) { valScore.textContent = data.health.score; }

        // Update score badge
        var badgeScore = document.getElementById('badgeScore');
        if (badgeScore) {
            var statusColors = {
                'Excellent': 'bg-green-500',
                'Good': 'bg-blue-500',
                'Warning': 'bg-yellow-500',
                'Critical': 'bg-red-500'
            };
            badgeScore.className = 'inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold text-white ' + (statusColors[data.health.status] || 'bg-gray-500');
            badgeScore.textContent = data.health.status;
        }

        // Update health card border
        var healthCard = document.getElementById('healthCard');
        if (healthCard) {
            var borderColors = {
                'Excellent': 'border-green-500',
                'Good': 'border-blue-500',
                'Warning': 'border-yellow-500',
                'Critical': 'border-red-500'
            };
            healthCard.className = healthCard.className.replace(/border-(green|blue|yellow|red)-500/g, '');
            healthCard.classList.add(borderColors[data.health.status] || 'border-gray-500');
        }

        // Update score bars
        if (data.health.details) {
            updateScoreBar('barTemp', data.health.details.temperature);
            updateScoreBar('barPh', data.health.details.ph);
            updateScoreBar('barTds', data.health.details.tds);
        }
    }

    // Update range badges
    if (data.profile) {
        updateRangeBadge('badgeTemp', latest.temperature, data.profile.min_temp, data.profile.max_temp);
        updateRangeBadge('badgePh', latest.ph, data.profile.min_ph, data.profile.max_ph);
        updateRangeBadge('badgeTds', latest.tds, data.profile.min_tds, data.profile.max_tds);
    }
}

function updateScoreBar(barId, score) {
    var bar = document.getElementById(barId);
    var pct = document.getElementById(barId + 'Pct');
    if (!bar) return;

    bar.style.width = score + '%';
    bar.className = bar.className.replace(/bg-(green|blue|yellow|red)-500/g, '');
    var color = score >= 80 ? 'bg-green-500' : score >= 60 ? 'bg-blue-500' : score >= 40 ? 'bg-yellow-500' : 'bg-red-500';
    bar.classList.add(color);
    if (pct) pct.textContent = score + '%';
}

function updateRangeBadge(badgeId, value, min, max) {
    var badge = document.getElementById(badgeId);
    if (!badge) return;
    var inRange = parseFloat(value) >= parseFloat(min) && parseFloat(value) <= parseFloat(max);
    badge.className = 'inline-block mt-3 px-3 py-1 rounded-full text-xs font-semibold ' + (inRange ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700');
    badge.textContent = inRange ? '✓ In Range' : '✗ Out of Range';
}

function escapeHtml(text) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
}

// ---- AJAX fetch latest data ----
function fetchLatestData() {
    var profileId = (typeof PROFILE_ID !== 'undefined') ? PROFILE_ID : 0;
    fetch('api/get_latest.php?profile_id=' + profileId)
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.status === 'success') {
                updateCards(data);
                updateChart(data.chart_data);
                updateIndividualCharts(data.chart_data);
                updateSensorStatus(data.sensor);
                updateAlerts(data.alerts, data.health ? data.health.status : '');
                updateSuggestions(data.suggestions);
            }
        })
        .catch(function (err) {
            // Silently handle fetch errors (network down, etc.)
        });
}

// ---- Confirm delete (fish profiles page) ----
function confirmDelete(fishName) {
    return confirm('Are you sure you want to delete the profile for "' + fishName + '"?');
}

// ---- Toggle chart view ----
function toggleChartView(view) {
    var combinedContainer = document.getElementById('combinedChartContainer');
    var individualContainer = document.getElementById('individualChartsContainer');
    var btnCombined = document.getElementById('btnCombined');
    var btnIndividual = document.getElementById('btnIndividual');

    if (view === 'combined') {
        combinedContainer.style.display = 'block';
        individualContainer.style.display = 'none';
        btnCombined.className = 'px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition duration-200';
        btnIndividual.className = 'px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200';
    } else if (view === 'individual') {
        combinedContainer.style.display = 'none';
        individualContainer.style.display = 'grid';
        btnCombined.className = 'px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200';
        btnIndividual.className = 'px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition duration-200';
    }
}

// ---- Initialize on page load ----
document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;

    if (body.getAttribute('data-page') === 'dashboard') {
        // Initialize Chart.js with server-rendered data
        var initial = (typeof INITIAL_CHART_DATA !== 'undefined') ? INITIAL_CHART_DATA : [];
        initChart(initial);
        initIndividualCharts(initial);

        // Start AJAX auto-refresh every 5 seconds
        refreshInterval = setInterval(fetchLatestData, 5000);
    }
});