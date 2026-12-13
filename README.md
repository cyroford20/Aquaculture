# Aquaculture Water Monitoring System

A PHP/MySQL dashboard for monitoring aquaculture water quality with an ESP8266 (WeMos D1 Mini) sensor device.

## Features

- Records temperature, pH, and TDS readings from sensor devices.
- Displays recent and historical readings in a live dashboard.
- Compares readings with fish-species profiles and shows health indicators and alerts.
- Tracks sensor connectivity and supports CSV export.
- Provides an API-key-authenticated endpoint for sensor data.
- Includes Arduino firmware in `hardware/ARDUINO_SENSOR_SHIELD_V5.ino`.

## Requirements

- Apache with PHP and the `mysqli` extension.
- MySQL or MariaDB.
- Apache `mod_rewrite` enabled for the included URL rewriting.
- Arduino IDE and ESP8266 board support to build the sensor firmware.

## Local setup (WAMP)

1. Place this project in the WAMP web root, for example `C:\wamp64\www\Aquaculture`.
2. Import [`database/database.sql`](database/database.sql) into MySQL using phpMyAdmin or the MySQL command line. This creates the `aquaculture_db` database and its tables.
3. Configure the database connection in [`src/includes/config.php`](src/includes/config.php) for your local MySQL host, username, password, and database.
4. Create an administrator from the project directory using the CLI-only setup script:

   ```sh
   php setup.php
   ```

   The script generates a random temporary password and prints it once. Save it securely.

5. Start Apache and MySQL, then open <http://localhost/Aquaculture/>.

The PHP application is served from `public/`; the root `.htaccess` forwards application requests there.

## Connect a sensor

1. Open `public/api/api_key_manager.php` in the local app and generate an API key for the device.
2. In `hardware/ARDUINO_SENSOR_SHIELD_V5.ino`, configure your Wi-Fi SSID/password, the server's LAN URL, and the generated API key. Do not commit real credentials.
3. Install the Arduino libraries used by the sketch: OneWire, DallasTemperature, and LiquidCrystal_I2C. ESP8266 Wi-Fi and HTTP libraries are provided by the ESP8266 Arduino core.
4. Build and upload the sketch to the WeMos D1 Mini.

The sensor data endpoint is:

```text
POST /Aquaculture/public/api/receive_data.php
```

It accepts `temperature`, `ph`, and `tds` values and an API key (the firmware sends it in the `X-API-Key` header). The dashboard's live-data endpoint is `public/api/get_latest.php`.

## Security

- The firmware uses placeholders for local Wi-Fi and API settings. Configure them locally and keep real credentials out of version control.
- No administrator account or device API key is seeded by the SQL scripts. Generate unique credentials for each installation.
- Use HTTPS, strong database credentials, and restrict access to administrative and API-management pages before deployment.
- Do not expose a development WAMP server directly to the internet.

## Project layout

```text
database/   Database schema and water-monitoring migration
docs/       Additional setup documentation
hardware/   ESP8266 sensor firmware
public/     Web pages, assets, and HTTP API endpoints
src/        Shared PHP configuration and functions
```
