<?php

require_once "../config/database.php";

session_start();

header("Content-Type: application/json");

/* Check login */
if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);
    exit();
}

/* Only POST requests */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);
    exit();
}

/* Get QR Code */
$qr_code = trim($_POST["qr_code"] ?? "");

if ($qr_code === "") {
    echo json_encode([
        "success" => false,
        "message" => "QR code not detected."
    ]);
    exit();
}


/* =========================================================
   FIND STUDENT
   ========================================================= */

$stmt = $conn->prepare("
    SELECT
        student_id,
        student_number,
        full_name,
        course,
        year_level,
        status
    FROM students
    WHERE qr_code = ?
    LIMIT 1
");

$stmt->bind_param("s", $qr_code);
$stmt->execute();

$result = $stmt->get_result();


/* Student not found */
if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid QR Code. Student not found."
    ]);

    exit();
}

$student = $result->fetch_assoc();


/* =========================================================
   CHECK STUDENT STATUS
   ========================================================= */

if ($student["status"] !== "Active") {

    echo json_encode([
        "success" => false,
        "message" => "Student account is inactive."
    ]);

    exit();
}


/* =========================================================
   PREVENT DUPLICATE SCAN
   ========================================================= */

$duplicate_check = $conn->prepare("
    SELECT log_id
    FROM entry_logs
    WHERE student_id = ?
    AND scan_time >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
    LIMIT 1
");

$duplicate_check->bind_param(
    "i",
    $student["student_id"]
);

$duplicate_check->execute();

$duplicate_result = $duplicate_check->get_result();


if ($duplicate_result->num_rows > 0) {

    echo json_encode([
        "success" => false,
        "message" => "Duplicate scan detected. Please wait before scanning again."
    ]);

    exit();
}


/* =========================================================
   DETERMINE TIME IN / TIME OUT
   ========================================================= */

/*
   Get the latest scan of this student for TODAY.
*/

$last_scan = $conn->prepare("
    SELECT log_type, scan_time
    FROM entry_logs
    WHERE student_id = ?
    AND DATE(scan_time) = CURDATE()
    AND log_type IS NOT NULL
    ORDER BY scan_time DESC
    LIMIT 1
");

$last_scan->bind_param(
    "i",
    $student["student_id"]
);

$last_scan->execute();

$last_result = $last_scan->get_result();


/* Default = TIME IN */
$log_type = "TIME IN";


if ($last_result->num_rows > 0) {

    $last = $last_result->fetch_assoc();

    /*
       If the previous scan was TIME IN,
       this scan becomes TIME OUT.

       If the previous scan was TIME OUT,
       this scan becomes TIME IN.
    */

    if ($last["log_type"] === "TIME IN") {
        $log_type = "TIME OUT";
    } else {
        $log_type = "TIME IN";
    }
}


/* =========================================================
   INSERT ENTRY LOG
   ========================================================= */

$insert = $conn->prepare("
    INSERT INTO entry_logs
    (
        student_id,
        entry_status,
        log_type
    )
    VALUES
    (
        ?,
        'Valid',
        ?
    )
");

$insert->bind_param(
    "is",
    $student["student_id"],
    $log_type
);


if (!$insert->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to record entry."
    ]);

    exit();
}


/* =========================================================
   SUCCESS RESPONSE
   ========================================================= */

echo json_encode([
    "success" => true,
    "message" => $log_type . " recorded successfully.",
    "entry_type" => $log_type,
    "scan_time" => date("M d, Y h:i A"),

    "student" => [
        "full_name" => $student["full_name"],
        "student_number" => $student["student_number"],
        "course" => $student["course"],
        "year_level" => $student["year_level"]
    ]
]);

?>