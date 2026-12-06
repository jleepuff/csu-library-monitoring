<?php

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
require_once "../config/database.php";

// Philippine timezone
date_default_timezone_set("Asia/Manila");

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Get filters
$student_id = isset($_GET["student_id"]) ? (int)$_GET["student_id"] : 0;
$book_id = isset($_GET["book_id"]) ? (int)$_GET["book_id"] : 0;
$status = isset($_GET["status"]) ? trim($_GET["status"]) : "";
$date_from = isset($_GET["date_from"]) ? trim($_GET["date_from"]) : "";
$date_to = isset($_GET["date_to"]) ? trim($_GET["date_to"]) : "";

// Allowed statuses
$allowed_statuses = [
    "",
    "Borrowed",
    "Returned",
    "TIME IN",
    "TIME OUT"
];

if (!in_array($status, $allowed_statuses, true)) {
    $status = "";
}

// Store combined records
$records = [];

/* ==========================================
   1. BOOK TRANSACTIONS
   ========================================== */

if ($status === "" || $status === "Borrowed" || $status === "Returned") {

    $sql = "
        SELECT
            t.transaction_id,
            t.borrow_date,
            t.return_date,
            t.status,
            s.student_number,
            s.full_name,
            b.accession_number,
            b.title
        FROM transactions t
        INNER JOIN students s
            ON t.student_id = s.student_id
        INNER JOIN books b
            ON t.book_id = b.book_id
        WHERE 1=1
    ";

    $params = [];
    $types = "";

    if ($student_id > 0) {
        $sql .= " AND t.student_id = ? ";
        $params[] = $student_id;
        $types .= "i";
    }

    if ($book_id > 0) {
        $sql .= " AND t.book_id = ? ";
        $params[] = $book_id;
        $types .= "i";
    }

    if ($status !== "") {
        $sql .= " AND t.status = ? ";
        $params[] = $status;
        $types .= "s";
    }

    if ($date_from !== "") {
        $sql .= " AND DATE(t.borrow_date) >= ? ";
        $params[] = $date_from;
        $types .= "s";
    }

    if ($date_to !== "") {
        $sql .= " AND DATE(t.borrow_date) <= ? ";
        $params[] = $date_to;
        $types .= "s";
    }

    $sql .= " ORDER BY t.borrow_date DESC ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Transaction query error: " . htmlspecialchars($conn->error));
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $row["record_type"] = "TRANSACTION";
        $row["event_date"] = $row["borrow_date"];
        $row["sort_date"] = strtotime($row["borrow_date"]);

        $records[] = $row;
    }

    $stmt->close();
}

/* ==========================================
   2. STUDENT ENTRY LOGS
   ========================================== */

if (
    ($status === "" || $status === "TIME IN" || $status === "TIME OUT")
    && $book_id === 0
) {

    $sql = "
        SELECT
            e.log_id,
            e.scan_time,
            e.log_type,
            s.student_number,
            s.full_name
        FROM entry_logs e
        INNER JOIN students s
            ON e.student_id = s.student_id
        WHERE e.entry_status = 'Valid'
    ";

    $params = [];
    $types = "";

    if ($student_id > 0) {
        $sql .= " AND e.student_id = ? ";
        $params[] = $student_id;
        $types .= "i";
    }

    if ($status !== "") {
        $sql .= " AND UPPER(TRIM(e.log_type)) = ? ";
        $params[] = strtoupper($status);
        $types .= "s";
    }

    if ($date_from !== "") {
        $sql .= " AND DATE(e.scan_time) >= ? ";
        $params[] = $date_from;
        $types .= "s";
    }

    if ($date_to !== "") {
        $sql .= " AND DATE(e.scan_time) <= ? ";
        $params[] = $date_to;
        $types .= "s";
    }

    $sql .= " ORDER BY e.scan_time DESC ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Entry log query error: " . htmlspecialchars($conn->error));
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $row["record_type"] = "ENTRY LOG";
        $row["event_date"] = $row["scan_time"];
        $row["status"] = strtoupper(trim($row["log_type"]));
        $row["sort_date"] = strtotime($row["scan_time"]);

        $row["title"] = null;
        $row["accession_number"] = null;
        $row["return_date"] = null;

        $records[] = $row;
    }

    $stmt->close();
}

// Sort records newest first
usort($records, function ($a, $b) {
    return $b["sort_date"] <=> $a["sort_date"];
});

$total_records = count($records);
$report_date = date("F d, Y");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CSU Library Transaction and Entry Report</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f5f5f5;
    margin: 0;
    padding: 30px;
    color: #222;
}

.report-container {
    max-width: 1200px;
    margin: auto;
    background: white;
    padding: 40px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.header {
    text-align: center;
    border-bottom: 2px solid #222;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.header h1 {
    margin: 0;
    font-size: 25px;
}

.header h2 {
    margin: 6px 0;
    font-size: 20px;
}

.header p {
    margin: 4px 0;
    color: #555;
}

.report-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    font-size: 14px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    border: 1px solid #ccc;
    padding: 9px;
    font-size: 12px;
}

th {
    background: #222;
    color: white;
    text-align: left;
}

tr:nth-child(even) {
    background: #f7f7f7;
}

.status {
    font-weight: bold;
}

.borrowed {
    color: #b26a00;
}

.returned {
    color: #198754;
}

.time-in {
    color: #0d6efd;
}

.time-out {
    color: #dc3545;
}

.no-records {
    text-align: center;
    padding: 30px;
    color: #777;
}

.footer {
    margin-top: 35px;
    display: flex;
    justify-content: space-between;
    font-size: 13px;
}

.print-button {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #198754;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
}

.back-button {
    position: fixed;
    top: 20px;
    left: 20px;
    background: #555;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 5px;
    font-size: 14px;
}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .report-container {
        box-shadow: none;
        max-width: none;
        padding: 15px;
    }

    .print-button,
    .back-button {
        display: none;
    }

    @page {
        size: A4 landscape;
        margin: 10mm;
    }
}

</style>

</head>

<body>

<a href="transactions_report.php" class="back-button">
    ← Back
</a>

<button onclick="window.print()" class="print-button">
    🖨️ Print Report
</button>

<div class="report-container">

    <div class="header">

        <h1>COTABATO STATE UNIVERSITY</h1>

        <h2>UNIVERSITY LIBRARY</h2>

        <p>Library Entry and Book Usage Monitoring System</p>

        <p>Transaction and Entry Report</p>

    </div>

    <div class="report-info">

        <div>
            <strong>Report Date:</strong>
            <?php echo htmlspecialchars($report_date); ?>
        </div>

        <div>
            <strong>Total Records:</strong>
            <?php echo number_format($total_records); ?>
        </div>

    </div>

    <table>

        <thead>

            <tr>
                <th>#</th>
                <th>Student Number</th>
                <th>Student Name</th>
                <th>Record Type</th>
                <th>Accession Number</th>
                <th>Book Title</th>
                <th>Date / Time</th>
                <th>Return Date</th>
                <th>Status</th>
            </tr>

        </thead>

        <tbody>

        <?php if ($total_records > 0): ?>

            <?php $counter = 1; ?>

            <?php foreach ($records as $row): ?>

                <tr>

                    <td>
                        <?php echo $counter++; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row["student_number"] ?? ""); ?>
                    </td>

                    <td>
                        <strong>
                            <?php echo htmlspecialchars($row["full_name"] ?? ""); ?>
                        </strong>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row["record_type"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row["accession_number"] ?? "Not applicable"); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row["title"] ?? "Not applicable"); ?>
                    </td>

                    <td>
                        <?php
                        echo !empty($row["event_date"])
                            ? date("M d, Y h:i A", strtotime($row["event_date"]))
                            : "—";
                        ?>
                    </td>

                    <td>
                        <?php
                        echo !empty($row["return_date"])
                            ? date("M d, Y h:i A", strtotime($row["return_date"]))
                            : ($row["record_type"] === "TRANSACTION" ? "Not returned" : "Not applicable");
                        ?>
                    </td>

                    <td>

                        <?php if ($row["status"] === "Borrowed"): ?>

                            <span class="status borrowed">Borrowed</span>

                        <?php elseif ($row["status"] === "Returned"): ?>

                            <span class="status returned">Returned</span>

                        <?php elseif ($row["status"] === "TIME IN"): ?>

                            <span class="status time-in">TIME IN</span>

                        <?php elseif ($row["status"] === "TIME OUT"): ?>

                            <span class="status time-out">TIME OUT</span>

                        <?php else: ?>

                            <?php echo htmlspecialchars($row["status"] ?? ""); ?>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="9" class="no-records">
                    No library records found.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    <div class="footer">

        <div>
            Prepared by: __________________________
        </div>

        <div>
            Librarian: __________________________
        </div>

    </div>

</div>

</body>
</html>
