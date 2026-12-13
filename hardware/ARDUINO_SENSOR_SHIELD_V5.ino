/*
 * Aquaculture — CLEAN VERSION
 * Sensors: Temperature, pH, TDS
 * Board: ESP8266 (Wemos D1 Mini)
 * LCD: 16x2 I2C
 * MUX: CD4051BE
 */

#include <OneWire.h>
#include <DallasTemperature.h>
#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <WiFiClient.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>

// ================= WIFI =================
const char *ssid = "YOUR_WIFI_SSID";
const char *password = "YOUR_WIFI_PASSWORD";
// IMPORTANT:
// - Do NOT use "localhost" here (that would mean the ESP8266 itself).
// - Use your PC's LAN IP and the correct port.
// This project is served by Apache on port 80, so omit ":8000" unless you're running a separate dev server.
const char *serverURL = "http://YOUR_SERVER_IP/Aquaculture/public/api/receive_data.php";  // POST endpoint (data ingest)
const char *healthURL = "http://YOUR_SERVER_IP/Aquaculture/public/api/get_latest.php";    // GET endpoint (connectivity check)
const char *apiKey = "YOUR_API_KEY";                                                     // Tank 1 Sensor API Key
const int tankId = 1;                                                      // Change this if you have multiple tanks

// ================= CONNECTION MANAGEMENT =================
bool wifiConnected = false;
int wifiReconnectAttempts = 0;
const int MAX_WIFI_RECONNECT_ATTEMPTS = 5;
unsigned long lastWiFiCheck = 0;
const unsigned long WIFI_CHECK_INTERVAL = 30000; // Check WiFi every 30 seconds

// ================= DATA TRANSMISSION =================
int sendAttempts = 0;
int consecutiveFailures = 0;
const int MAX_SEND_ATTEMPTS = 3;
unsigned long lastSuccessfulSend = 0;
bool systemOnline = false;

// ================= DS18B20 =================
#define ONE_WIRE_BUS D5
OneWire oneWire(ONE_WIRE_BUS);
DallasTemperature ds18b20(&oneWire);

// ================= CD4051 =================
#define MUX_S0 D6
#define MUX_S1 D7
#define MUX_S2 D8
#define ANALOG_PIN A0

#define CH_PH 0
#define CH_TDS 1

// ================= LCD 16x2 =================
LiquidCrystal_I2C lcd(0x27, 16, 2);

// ================= DATA STORAGE =================
float lastSentTemp = 0.0;
float lastSentPh = 0.0;
float lastSentTds = 0.0;
unsigned long lastDataUpdate = 0;

// ================= TIMING =================
unsigned long lastSendTime = 0;
unsigned long lastLCDUpdate = 0;
unsigned long lastPageSwitch = 0;
bool lcdPage = false;

// ================= CALIBRATION =================
const float PH_OFFSET = 0.0;
const float PH_SLOPE = -5.70;
const float PH_REF_V = 2.50;
const float TDS_TEMP_COEFF = 0.02;

// ================= FUNCTIONS =================
void selectChannel(int ch)
{
    digitalWrite(MUX_S0, bitRead(ch, 0));
    digitalWrite(MUX_S1, bitRead(ch, 1));
    digitalWrite(MUX_S2, bitRead(ch, 2));
    delay(5);
}

float readAnalogAvg()
{
    long sum = 0;
    for (int i = 0; i < 20; i++)
    {
        sum += analogRead(ANALOG_PIN);
        delay(5);
    }
    return (sum / 20.0 / 1024.0) * 3.3;
}

// ================= SENSOR READ =================

float readPH()
{
    selectChannel(CH_PH);
    float voltage = readAnalogAvg() + PH_OFFSET;
    float ph = 7.0 + (PH_REF_V - voltage) * PH_SLOPE;
    return constrain(ph, 0.0, 14.0);
}

float readTDS(float tempC)
{
    selectChannel(CH_TDS);
    float voltage = readAnalogAvg();

    float comp = voltage / (1.0 + TDS_TEMP_COEFF * (tempC - 25.0));

    float tds = (133.42 * pow(comp, 3) - 255.86 * pow(comp, 2) + 857.39 * comp) * 0.5;

    return max(0.0f, tds);
}

// ================= LCD DISPLAY =================
void updateLCD(float temp, float ph, float tds)
{
    // Don't update LCD if we don't have valid stored data yet
    if (temp == 0.0 && ph == 0.0 && tds == 0.0)
    {
        updateLCDStatus("Waiting for", "First Reading...");
        return;
    }

    // switch page every 3 seconds
    if (millis() - lastPageSwitch > 3000)
    {
        lcdPage = !lcdPage;
        lastPageSwitch = millis();
        lcd.clear();
    }

    if (millis() - lastLCDUpdate < 500)
        return;
    lastLCDUpdate = millis();

    if (lcdPage)
    {
        // PAGE 1: Temp + pH
        lcd.setCursor(0, 0);
        lcd.print("Temp:");
        lcd.print(temp, 1);
        lcd.print((char)223);
        lcd.print("C ");

        lcd.setCursor(0, 1);
        lcd.print("pH:");
        lcd.print(ph, 2);
        lcd.print("     ");
    }
    else
    {
        // PAGE 2: TDS + Status
        lcd.setCursor(0, 0);
        lcd.print("TDS:");
        lcd.print((int)tds);
        lcd.print(" ppm   ");

        lcd.setCursor(0, 1);
        // Show connection status
        if (systemOnline && wifiConnected)
        {
            lcd.print("Online ✓       ");
        }
        else if (wifiConnected)
        {
            lcd.print("WiFi OK        ");
        }
        else
        {
            lcd.print("Offline ✗       ");
        }
    }
}

void updateLCDStatus(String line1, String line2)
{
    lcd.clear();
    lcd.setCursor(0, 0);
    lcd.print(line1);
    lcd.setCursor(0, 1);
    lcd.print(line2);
}

// ================= WIFI =================
void connectWiFi()
{
    if (WiFi.status() == WL_CONNECTED)
    {
        wifiConnected = true;
        return;
    }

    wifiConnected = false;
    wifiReconnectAttempts++;

    Serial.println("[WIFI] Attempting to connect... (Attempt " + String(wifiReconnectAttempts) + ")");

    // Show connection attempt on LCD
    updateLCDStatus("WiFi Connecting", String(wifiReconnectAttempts) + "/" + String(MAX_WIFI_RECONNECT_ATTEMPTS));

    WiFi.begin(ssid, password);

    int attempts = 0;
    while (WiFi.status() != WL_CONNECTED && attempts < 20)
    {
        delay(500);
        attempts++;
        Serial.print(".");
    }

    if (WiFi.status() == WL_CONNECTED)
    {
        wifiConnected = true;
        wifiReconnectAttempts = 0;
        Serial.println("\n[WIFI] ✓ Connected! IP: " + WiFi.localIP().toString());

        updateLCDStatus("WiFi Connected", WiFi.localIP().toString().substring(0, 15));
        delay(2000);

        // Test initial connection to server
        testServerConnection();
    }
    else
    {
        wifiConnected = false;
        Serial.println("\n[WIFI] ✗ Connection failed");

        updateLCDStatus("WiFi Failed", "Retrying...");
        delay(2000);

        if (wifiReconnectAttempts >= MAX_WIFI_RECONNECT_ATTEMPTS)
        {
            Serial.println("[WIFI] Max reconnection attempts reached. Restarting...");
            ESP.restart();
        }
    }
}

void checkWiFiConnection()
{
    if (millis() - lastWiFiCheck < WIFI_CHECK_INTERVAL)
        return;
    lastWiFiCheck = millis();

    if (WiFi.status() != WL_CONNECTED)
    {
        Serial.println("[WIFI] Connection lost! Attempting reconnection...");
        wifiConnected = false;
        connectWiFi();
    }
    else if (!wifiConnected)
    {
        wifiConnected = true;
        Serial.println("[WIFI] Connection restored");
    }
}

void testServerConnection()
{
    WiFiClient client;
    HTTPClient http;

    Serial.println("[SERVER] Testing connection to server...");

    // Use a GET-friendly endpoint for health checks.
    // `receive_data.php` is POST-only and will return 405 even when the server is healthy.
    if (http.begin(client, healthURL))
    {
        http.setTimeout(5000); // 5 second timeout

        int httpCode = http.GET();

        if (httpCode == 200)
        {
            Serial.println("[SERVER] ✓ Server connection successful");
            systemOnline = true;
        }
        else
        {
            Serial.println("[SERVER] ✗ Server connection failed (HTTP " + String(httpCode) + ")");
            systemOnline = false;
        }

        http.end();
    }
    else
    {
        Serial.println("[SERVER] ✗ Failed to connect to server");
        systemOnline = false;
    }
}

// ================= SEND =================
bool sendToBackend(float temp, float ph, float tds)
{
    if (!wifiConnected)
    {
        Serial.println("[SEND] ✗ Cannot send - WiFi not connected");
        return false;
    }

    sendAttempts = 0;
    bool success = false;

    while (sendAttempts < MAX_SEND_ATTEMPTS && !success)
    {
        sendAttempts++;
        Serial.println("[SEND] Attempt " + String(sendAttempts) + "/" + String(MAX_SEND_ATTEMPTS));

        WiFiClient client;
        HTTPClient http;

        if (!http.begin(client, serverURL))
        {
            Serial.println("[SEND] ✗ Failed to initialize HTTP client");
            delay(1000 * sendAttempts); // Exponential backoff
            continue;
        }

        // Set timeout
        http.setTimeout(10000); // 10 second timeout

        // Add headers
        http.addHeader("X-API-Key", apiKey);
        http.addHeader("Content-Type", "application/x-www-form-urlencoded");

        // Build form data
        String postData = "temperature=" + String(temp, 2);
        postData += "&ph=" + String(ph, 2);
        postData += "&tds=" + String((int)tds);
        postData += "&tank_id=" + String(tankId);
        postData += "&api_key=" + String(apiKey);

        Serial.println("[SEND] Sending data...");
        int httpCode = http.POST(postData);

        if (httpCode == 200)
        {
            String response = http.getString();
            Serial.println("[SEND] ✓ Success! Response: " + response);

            // Parse JSON response to verify
            if (response.indexOf("\"status\":\"success\"") > 0)
            {
                success = true;
                consecutiveFailures = 0;
                lastSuccessfulSend = millis();
                systemOnline = true;
                Serial.println("[SEND] ✓ Data recorded successfully");
            }
            else
            {
                Serial.println("[SEND] ✗ Server rejected data");
            }
        }
        else
        {
            Serial.println("[SEND] ✗ HTTP Error: " + String(httpCode));

            if (httpCode == -1)
            {
                Serial.println("[SEND] ✗ Connection timeout");
                systemOnline = false;
            }
            else if (httpCode == 401 || httpCode == 403)
            {
                Serial.println("[SEND] ✗ Authentication failed - check API key");
                systemOnline = false;
            }
            else if (httpCode == 500)
            {
                Serial.println("[SEND] ✗ Server error");
                systemOnline = false;
            }

            consecutiveFailures++;
        }

        http.end();

        // If not successful and not the last attempt, wait before retry
        if (!success && sendAttempts < MAX_SEND_ATTEMPTS)
        {
            int delayTime = 2000 * sendAttempts; // Exponential backoff: 2s, 4s, 6s
            Serial.println("[SEND] Retrying in " + String(delayTime) + "ms...");
            delay(delayTime);
        }
    }

    if (success)
    {
        Serial.println("[SEND] ✓ Transmission completed successfully");
        return true;
    }
    else
    {
        Serial.println("[SEND] ✗ All transmission attempts failed");
        return false;
    }
}

// ================= SETUP =================
void setup()
{
    // Initialize serial communication
    Serial.begin(115200);
    delay(1000);

    Serial.println("\n=====================================");
    Serial.println("🌊 Aquaculture Sensor System v2.0");
    Serial.println("=====================================");
    Serial.println("Automatic connection to website enabled");
    Serial.println("=====================================\n");

    // Initialize pins
    pinMode(MUX_S0, OUTPUT);
    pinMode(MUX_S1, OUTPUT);
    pinMode(MUX_S2, OUTPUT);

    // Initialize I2C for LCD
    Wire.begin(D14, D15);
    Wire.setClock(100000);

    // Initialize LCD
    lcd.init();
    lcd.backlight();
    delay(500);

    // Show startup message
    updateLCDStatus("Aquaculture", "System v2.0");
    delay(2000);

    updateLCDStatus("Initializing", "Sensors...");
    Serial.println("[INIT] Initializing sensors...");

    // Initialize temperature sensor
    ds18b20.begin();

    // Test sensors and initialize stored values
    updateLCDStatus("Testing", "Sensors...");
    ds18b20.requestTemperatures();
    float testTemp = ds18b20.getTempCByIndex(0);

    if (testTemp != -127.0)
    {
        Serial.println("[INIT] ✓ Temperature sensor OK");
        // Initialize stored values with first reading
        lastSentTemp = testTemp;
        lastSentPh = readPH();
        lastSentTds = readTDS(testTemp);
        Serial.printf("[INIT] Initial values - T:%.2f°C | pH:%.2f | TDS:%.0fppm\n", lastSentTemp, lastSentPh, lastSentTds);
    }
    else
    {
        Serial.println("[INIT] ✗ Temperature sensor failed");
        updateLCDStatus("Sensor Error", "Check DS18B20");
        delay(3000);
    }

    // Connect to WiFi
    updateLCDStatus("Connecting", "to WiFi...");
    Serial.println("[INIT] Connecting to WiFi...");
    connectWiFi();

    // Show system ready
    if (wifiConnected && systemOnline)
    {
        updateLCDStatus("System Ready", "Auto-connected ✓");
        Serial.println("[INIT] ✓ System ready - automatic operation enabled");
        Serial.println("[AUTO] Will send data every 15 seconds");
        Serial.println("[AUTO] Dashboard updates every 5 seconds");
    }
    else
    {
        updateLCDStatus("System Ready", "Manual mode");
        Serial.println("[INIT] System ready but connection issues detected");
    }

    delay(3000);
    Serial.println("=====================================\n");
}

// ================= LOOP =================
void loop()
{
    // Check WiFi connection periodically
    checkWiFiConnection();

    // Read sensors and update stored values every 15 seconds (when we send data)
    if (millis() - lastDataUpdate > 15000)
    {
        lastDataUpdate = millis();

        // Read sensors
        ds18b20.requestTemperatures();
        float temp = ds18b20.getTempCByIndex(0);

        // Skip if temperature reading failed
        if (temp == -127.0)
        {
            Serial.println("[SENSOR] Temperature sensor error, skipping cycle");
            updateLCDStatus("Sensor Error", "Check DS18B20");
            delay(5000);
            return;
        }

        // Read other sensors
        float ph = readPH();
        float tds = readTDS(temp);

        // Store the values that will be sent to server
        lastSentTemp = temp;
        lastSentPh = ph;
        lastSentTds = tds;

        // Log readings
        Serial.printf("[DATA] T:%.2f°C | pH:%.2f | TDS:%.0fppm\n", temp, ph, tds);
    }

    // Update LCD display with stored values (same data shown on dashboard)
    updateLCD(lastSentTemp, lastSentPh, lastSentTds);

    // Send data to server (every 15 seconds)
    if (millis() - lastSendTime > 15000)
    {
        lastSendTime = millis();

        if (wifiConnected)
        {
            Serial.println("[AUTO] Initiating automatic data transmission...");

            if (sendToBackend(lastSentTemp, lastSentPh, lastSentTds))
            {
                Serial.println("[AUTO] ✓ Data sent successfully to website");
            }
            else
            {
                Serial.println("[AUTO] ✗ Failed to send data - will retry automatically");
            }
        }
        else
        {
            Serial.println("[AUTO] Skipping send - WiFi not connected");
        }
    }

    // Periodic system health check
    if (millis() - lastSuccessfulSend > 300000)
    { // 5 minutes
        Serial.println("[HEALTH] System offline for 5+ minutes, testing connection...");
        testServerConnection();
    }

    delay(1000);
}
