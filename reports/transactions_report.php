<?php

// Start session before loading other files
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection
require_once "../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   FILTER VALUES
   ========================================================= */
