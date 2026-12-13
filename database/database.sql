-- =====================================================
-- Aquaculture Water Monitoring System
-- Database Setup Script (v2 — with all improvements)
-- Run this in phpMyAdmin to create the database & tables
-- =====================================================

-- Create the database
CREATE DATABASE IF NOT EXISTS aquaculture_db;
USE aquaculture_db;

-- =====================================================
-- Table: users
-- Simple login system for dashboard access
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Table: sensor_data
-- Stores readings from the WeMos D1 Mini sensors
-- Now includes tank_id for multi-tank support
-- =====================================================
CREATE TABLE IF NOT EXISTS sensor_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tank_id INT NOT NULL DEFAULT 1,
    temperature FLOAT NOT NULL,
    ph FLOAT NOT NULL,
    tds FLOAT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tank_created (tank_id, created_at)
) ENGINE=InnoDB;

-- =====================================================
-- Table: fish_profiles
-- Stores ideal water parameters for each fish species
-- =====================================================
CREATE TABLE IF NOT EXISTS fish_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fish_name VARCHAR(100) NOT NULL,
    min_temp FLOAT NOT NULL,
    max_temp FLOAT NOT NULL,
    min_ph FLOAT NOT NULL,
    max_ph FLOAT NOT NULL,
    min_tds FLOAT NOT NULL,
    max_tds FLOAT NOT NULL
) ENGINE=InnoDB;

-- =====================================================
-- Table: api_keys
-- API key authentication for WeMos devices
-- =====================================================
CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    device_name VARCHAR(100) NOT NULL DEFAULT 'WeMos Device',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- Insert default fish profiles as examples
-- =====================================================
INSERT INTO fish_profiles (fish_name, min_temp, max_temp, min_ph, max_ph, min_tds, max_tds)
VALUES ('Tilapia', 25.0, 30.0, 6.5, 8.5, 100.0, 300.0);

INSERT INTO fish_profiles (fish_name, min_temp, max_temp, min_ph, max_ph, min_tds, max_tds)
VALUES ('Catfish', 26.0, 32.0, 6.0, 8.0, 100.0, 400.0);
