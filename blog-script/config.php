<?php
/**
 * Database configuration.
 *
 * Credentials come from environment variables when present, so they do not
 * have to live in the repository. The fallbacks are the old placeholders.
 */
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'database_username');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: 'database_password');
define('DB_NAME', getenv('DB_NAME') ?: 'database_name');

// Never let mysqli throw exceptions with raw SQL/driver details to the page.
mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed.');
}

$conn->set_charset('utf8mb4');

// Legacy alias: many old pages use $connection with the procedural API.
$connection = $conn;
