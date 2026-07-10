<?php
// FoodHub Configuration File

// Database settings
define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "foodhub");

// Site settings
define("SITE_NAME", "FoodHub Nepal");
define("SITE_EMAIL", "support@foodhub.com");

// Base URL (change if needed)
define("BASE_URL", "http://localhost/CollegeProject/FoodHubNepal/");
define("API_BASE_URL", "http://localhost/CollegeProject/FoodHubNepal/api/");

// Security
define("JWT_SECRET", "your-secret-key-change-this");
define("SESSION_TIMEOUT", 3600); // 1 hour

// Payment
define("KHALTI_PUBLIC_KEY", "your_khalti_public_key");
define("KHALTI_SECRET_KEY", "your_khalti_secret_key");

// Email settings
define("MAIL_FROM", "noreply@foodhub.com");
define("MAIL_FROM_NAME", "FoodHub Nepal");

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Timezone
date_default_timezone_set('Asia/Kathmandu');
?>