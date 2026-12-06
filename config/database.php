<?php
/**
 * Database connection configured via environment variables (Render + TiDB Cloud),
 * with local XAMPP defaults when environment variables are not set.
 */

mysqli_report(MYSQLI_REPORT_OFF);

// Set PHP timezone to Philippine Time
date_default_timezone_set("Asia/Manila");

$host = getenv("DB_HOST") ?: "localhost";
$default_port = stripos($host, "tidbcloud.com") !== false ? 4000 : 3306;
$port = (int) (getenv("DB_PORT") ?: $default_port);
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS") !== false ? getenv("DB_PASS") : "";
$dbname = getenv("DB_NAME") ?: "csu_library_monitoring";

$ssl_env = getenv("DB_SSL");
$use_ssl = ($ssl_env !== false)
    ? in_array(strtolower($ssl_env), ["1", "true", "yes", "on"], true)
    : ($port === 4000 || stripos($host, "tidbcloud.com") !== false);

$conn = mysqli_init();

if (!$conn) {
    die("Database initialization failed.");
}

if ($use_ssl) {
    $ca_cert = getenv("DB_SSL_CA") ?: "/etc/ssl/certs/ca-certificates.crt";
    mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
    mysqli_ssl_set($conn, null, null, file_exists($ca_cert) ? $ca_cert : null, null, null);
}

$flags = $use_ssl ? MYSQLI_CLIENT_SSL : 0;

if (!@$conn->real_connect($host, $user, $pass, $dbname, $port, null, $flags)) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Set database session timezone to Philippine Time (UTC+8)
$conn->query("SET time_zone = '+08:00'");
