<?php
// Sports Rental System Configuration
define('SITE_NAME', 'SportRent');
define('SITE_URL', 'http://localhost/sports-rental-system');
define('DB_HOST', 'localhost');
define('DB_NAME', 'sports_rental_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Email configuration
define('ADMIN_EMAIL', 'admin@sportrent.com');

// File upload paths
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

// Helper function to get base URL for static assets and links
// Use absolute URL based on SITE_URL to avoid broken paths in nested directories
function getBaseUrl() {
    return rtrim(SITE_URL, '/') . '/';
}
?>