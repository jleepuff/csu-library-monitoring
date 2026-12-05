<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET["id"])) {

    $student_id = intval($_GET["id"]);

    $stmt = $conn->prepare(
        "DELETE FROM students WHERE student_id = ?"
    );

    $stmt->bind_param("i", $student_id);

    $stmt->execute();
}

header("Location: index.php");
exit();
?>