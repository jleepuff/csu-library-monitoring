<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   CHECK CURRENT USER
   ========================================================= */

$current_user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $current_user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../logout.php");
    exit();
}

$current_user = $result->fetch_assoc();


/* =========================================================
   ADMIN ONLY
   ========================================================= */

if ($current_user["role"] !== "Admin") {
    header("Location: index.php");
    exit();
}


/* =========================================================
   GET USER ID
   ========================================================= */

$user_id = isset($_GET["id"])
    ? (int) $_GET["id"]
    : 0;


if ($user_id <= 0) {
    header("Location: index.php");
    exit();
}


/* =========================================================
   PREVENT SELF-DISABLE
   ========================================================= */

if ($user_id === (int) $current_user_id) {

    header(
        "Location: index.php?error=self_disable"
    );

    exit();
}


/* =========================================================
   GET USER STATUS
   ========================================================= */

$get_user = $conn->prepare("
    SELECT
        user_id,
        full_name,
        status
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$get_user->bind_param(
    "i",
    $user_id
);

$get_user->execute();

$user_result = $get_user->get_result();


if ($user_result->num_rows === 0) {

    header(
        "Location: index.php?error=user_not_found"
    );

    exit();

}


$user = $user_result->fetch_assoc();


/* =========================================================
   TOGGLE STATUS
   ========================================================= */

if ($user["status"] === "Active") {

    $new_status = "Inactive";

} else {

    $new_status = "Active";

}


/* =========================================================
   UPDATE STATUS
   ========================================================= */

$update = $conn->prepare("
    UPDATE users
    SET status = ?
    WHERE user_id = ?
");

$update->bind_param(
    "si",
    $new_status,
    $user_id
);


if ($update->execute()) {

    header(
        "Location: index.php?success=status_updated"
    );

    exit();

}


header(
    "Location: index.php?error=status_failed"
);

exit();

?>