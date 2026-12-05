<?php
/**
 * Copy this file to config/database.php on your server (or locally for XAMPP)
 * and fill in your MySQL credentials.
 *
 * config/database.php is in .gitignore so live credentials are never committed.
 */

$host = "localhost";               // InfinityFree: e.g. sqlXXX.infinityfree.com
$user = "root";                    // InfinityFree: e.g. if0_XXXXXXXX
$pass = "";                        // InfinityFree: your vPanel / MySQL password
$dbname = "csu_library_monitoring"; // InfinityFree: e.g. if0_XXXXXXXX_csu_library

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
