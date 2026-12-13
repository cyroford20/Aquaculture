# Water Level & pH Monitoring System - Setup Guide

## Overview

This is a production-ready automated water monitoring system that:
- Receives water level and pH data from IoT devices
- Automatically controls a pump based on water level thresholds
- Sends alerts when pH is unsafe
- Provides real-time monitoring dashboard
- Allows manual override in MANUAL mode

## Architecture

```
IoT Device (ESP8266)
    ↓ (POST sensor data every 60 seconds)
    ↓
/api/sensor-data.php
    ↓ (Validates & processes)
    ↓
automation.php (WaterMonitoringAutomation class)
    ├─ Applies automation logic
    ├─ Updates pump status
    ├─ Logs readings to DB
    └─ Creates alerts if needed
    ↓
Database (sensor_logs, system_settings, alerts)
    ↓
/api/latest-status.php (GET status)
/api/pump-control.php (Manual control)
    ↓
water-monitor.php (Admin Dashboard)
```

## Database Setup

### 1. Run Migration Script

Execute the SQL migration to create required tables:

```sql
-- Import: database/water_monitoring_migration.sql
```

**Tables created:**
- `sensor_logs` - All sensor readings with pump/system status
- `system_settings` - Automation mode, pump control, thresholds
- `alerts` - pH and water level alerts

### 2. Default Settings

After migration, the system initializes with:
- **Mode**: AUTO (automatic pump control)
- **Pump Status**: OFF
- **Water Level Thresholds**:
  - HIGH: 35 cm (turn pump ON to drain)
  - NORMAL: ≤34 cm (turn pump OFF)
  - LOW: ≤19 cm (critical alert)
- **pH Safe Range**: 6.5 - 8.5

## API Endpoints

### 1. POST /api/sensor-data

**Purpose**: Receive sensor readings and trigger automation

**Request:**
```json
{
  "ph_level": 7.2,
  "water_level": 32.5
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Sensor data recorded",
  "data": {
    "ph_level": 7.2,
    "water_level": 32.5,
    "pump_status": "OFF",
    "system_status": "NORMAL",
    "timestamp": "2024-01-15 14:30:45"
  },
  "alerts": []
}
```

**Automation Logic:**
- If `water_level >= 35` cm → Pump ON (draining)
- If `water_level <= 34` cm → Pump OFF (normal)
- If `water_level <= 19` cm → Alert + Pump OFF
- If pH < 6.5 or > 8.5 → Alert

### 2. GET /api/latest-status.php

**Purpose**: Get current system status and latest readings

**Response:**
```json
{
  "status": "success",
  "data": {
    "ph_level": 7.2,
    "water_level": 32.5,
    "pump_status": "OFF",
    "system_status": "NORMAL",
    "mode": "AUTO",
    "timestamp": "2024-01-15 14:30:45",
    "thresholds": {
      "high_level": 35.0,
      "normal_level": 34.0,
      "low_level": 19.0,
      "ph_min_safe": 6.5,
      "ph_max_safe": 8.5
    }
  }
}
```

### 3. POST /api/pump-control.php

**Purpose**: Manual control of pump and automation mode (Admin only)

**Request:**
```json
{
  "mode": "MANUAL",
  "pump": "ON"
}
```

**Rules:**
- Can only set pump status when `mode = "MANUAL"`
- When `mode = "AUTO"`, pump is controlled automatically
- Valid modes: `"AUTO"` or `"MANUAL"`
- Valid pump values: `"ON"` or `"OFF"`

**Response:**
```json
{
  "status": "success",
  "message": "System updated",
  "data": {
    "mode": "MANUAL",
    "pump_status": "ON",
    "timestamp": "2024-01-15 14:31:00"
  }
}
```

## Arduino/ESP8266 Setup

### Hardware Requirements

1. **Board**: Wemos D1 Mini (ESP8266)
2. **Water Level Sensor**: Analog sensor (0-3.3V output)
3. **pH Sensor**: Analog sensor (0-3.3V output)
4. **USB Cable**: For programming

### Wiring

```
Water Level Sensor → A0 (Analog pin)
pH Sensor → D4 (GPIO2)
GND → GND
5V/3.3V → VCC
```

### Setup Steps

1. **Install Arduino IDE**
   - Download from https://www.arduino.cc/en/software
   - Add ESP8266 board: Tools → Board Manager → search "esp8266" → Install

2. **Install Libraries**
   - Sketch → Include Library → Manage Libraries
   - Search and install: `ESP8266WiFi` (built-in)

3. **Configure Sketch**
   - Edit `WATER_LEVEL_PH_MONITOR.ino`
   - Update WiFi credentials:
     ```cpp
     const char *ssid = "YOUR_WIFI_SSID";
     const char *password = "YOUR_WIFI_PASSWORD";
     ```
   - Update server URL (your PC's IP):
     ```cpp
     const char *serverURL = "http://192.168.X.X/Aquaculture/public/api/sensor-data.php";
     ```

4. **Calibrate Sensors**
   - Water Level: Adjust `WATER_LEVEL_MIN_VOLTAGE` and `WATER_LEVEL_MAX_VOLTAGE`
   - pH: Adjust `PH_SLOPE` and `PH_OFFSET` based on calibration solutions

5. **Upload Sketch**
   - Select Board: Tools → Board → ESP8266 Boards → WeMos D1 Mini
   - Select Port: Tools → Port → COM port
   - Click Upload
   - Open Serial Monitor (9600 baud) to verify

### Serial Output Example

```
====================================
Water Level & pH Monitoring System
====================================
Connecting to WiFi...
.......
[WiFi] Connected! IP: 192.168.1.100
System ready - will send data every 60 seconds
====================================

[Sensors] Water Level: 32.50 cm | pH: 7.20
[Send] Payload: {"water_level":32.50,"ph_level":7.20}
[Send] Success! Response: {"status":"success",...}
```

## Admin Dashboard

### Access

```
http://localhost/Aquaculture/public/water-monitor.php
```

### Features

**Real-Time Cards:**
- Water Level (with thresholds)
- pH Level (with safe range indicator)
- Pump Status (ON/OFF badge)
- System Status (NORMAL/DRAINING/WARNING)
- Control Mode (AUTO/MANUAL)
- Manual Control (ON/OFF buttons)

**Auto-Refresh:** Every 5 seconds via fetch()

**Mode Switching:**
- Click AUTO button → Enable automation
- Click MANUAL button → Disable automation, enable manual control

**Pump Control** (MANUAL mode only):
- Click ON → Turn pump on
- Click OFF → Turn pump off

## Production Checklist

- [ ] Database migration executed (`water_monitoring_migration.sql`)
- [ ] API endpoints tested with sample data
- [ ] Arduino sketch configured with WiFi credentials
- [ ] Arduino sketch calibrated for your specific sensors
- [ ] Sensor readings verified on dashboard
- [ ] Automation logic tested (water level changes, pump toggles)
- [ ] pH alerts tested (change pH to unsafe range)
- [ ] Manual mode tested (switch mode, control pump)
- [ ] Dashboard loads without errors
- [ ] Real-time updates working (5-second refresh)

## Troubleshooting

### Arduino Not Connecting to WiFi
- Verify WiFi SSID and password
- Check if ESP8266 is in range
- View Serial Monitor output for error codes

### Sensor Data Not Reaching Server
- Verify server URL is correct (use your PC's IP)
- Check firewall allows inbound on port 80
- Verify Apache is running

### Dashboard Not Updating
- Check browser console for JavaScript errors
- Verify `/api/latest-status.php` returns JSON
- Check network tab for failed requests

### Automation Not Working
- Verify `system_settings.mode` is 'AUTO' in database
- Check `sensor_logs` table has recent entries
- Monitor console output for automation logic

## Security Notes

- Add authentication to API endpoints in production
- Validate all sensor inputs (ranges, data types)
- Use HTTPS in production
- Implement rate limiting on sensor endpoint
- Add CSRF tokens to dashboard forms
- Use strong passwords for admin access

## Future Enhancements

- Multiple tank support
- Email/SMS alerts
- Historical data charting
- Pump runtime analytics
- pH adjustment automation
- Mobile app notifications
- Cloud backup of logs
- Advanced filtering/reporting
