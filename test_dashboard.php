
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHP is working!</h2>";

require_once 'config/database.php';

echo "<h2>Database file loaded!</h2>";

if (isset($conn) && $conn instanceof mysqli) {
    echo "<h2>Database connection variable found!</h2>";

    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    echo "<h2>Database connection successful!</h2>";
} else {
    echo "<h2>Database connection variable not found or not mysqli.</h2>";
}
?>
