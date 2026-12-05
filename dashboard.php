<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function getTotal($conn, $sql) {
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)($row['total'] ?? 0);
    }

    error_log("Dashboard SQL error: " . $conn->error);
    return 0;
}

// DASHBOARD STATISTICS
$total_students = getTotal($conn, "
    SELECT COUNT(*) AS total FROM students
");

$registered_users = getTotal($conn, "
    SELECT COUNT(*) AS total FROM users
");

$total_books = getTotal($conn, "
    SELECT COALESCE(SUM(quantity),0) AS total FROM books
");

$available_books = getTotal($conn, "
    SELECT COALESCE(SUM(available_quantity),0) AS total FROM books
");

$borrowed_books = getTotal($conn, "
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE status = 'Borrowed'
");

$returned_transactions = getTotal($conn, "
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE status = 'Returned'
");
// LIBRARY ATTENDANCE SUMMARY

$today_visitors = getTotal($conn, "
    SELECT COUNT(DISTINCT student_id) AS total
    FROM entry_logs
    WHERE DATE(scan_time) = CURDATE()
    AND entry_status = 'Valid'
    AND UPPER(TRIM(log_type)) = 'TIME IN'
");

$current_inside = getTotal($conn, "
    SELECT COUNT(*) AS total
    FROM entry_logs el
    INNER JOIN (
        SELECT student_id, MAX(log_id) AS latest_log_id
        FROM entry_logs
        WHERE DATE(scan_time) = CURDATE()
        AND entry_status = 'Valid'
        GROUP BY student_id
    ) latest ON el.log_id = latest.latest_log_id
    WHERE UPPER(TRIM(el.log_type)) = 'TIME IN'
    AND el.entry_status = 'Valid'
");

$already_checked_out = max(0, $today_visitors - $current_inside);

// RECENT TRANSACTIONS
$recent_transactions = [];

$sql = "
SELECT
    t.transaction_id,
    t.borrow_date,
    t.return_date,
    t.status,
    s.student_number,
    s.full_name,
    b.title,
    b.accession_number
FROM transactions t
LEFT JOIN students s ON t.student_id = s.student_id
LEFT JOIN books b ON t.book_id = b.book_id
ORDER BY t.transaction_id DESC
LIMIT 8
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
}

// BOOKS BY CATEGORY
$category_data = [];

$sql = "
SELECT
    c.category_name,
    COUNT(b.book_id) AS total
FROM categories c
LEFT JOIN books b ON c.category_id = b.category_id
GROUP BY c.category_id, c.category_name
ORDER BY total DESC
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $category_data[] = $row;
    }
}

// SEVEN-DAY BORROWING ACTIVITY
$trend_data = [];

$sql = "
SELECT
    DATE(borrow_date) AS borrow_day,
    COUNT(*) AS total
FROM transactions
WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
GROUP BY DATE(borrow_date)
ORDER BY borrow_day ASC
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $trend_data[$row['borrow_day']] = (int)$row['total'];
    }
}

// PREVENT EMPTY ARRAY ERROR
$max_trend = !empty($trend_data)
    ? max(array_merge([1], array_values($trend_data)))
    : 1;

// RECENT LIBRARY ENTRIES
$recent_entries = [];

$sql = "
SELECT
    el.log_id,
    el.scan_time,
    el.entry_status,
    el.log_type,
    s.student_number,
    s.full_name,
    s.course
FROM entry_logs el
LEFT JOIN students s ON el.student_id = s.student_id
ORDER BY el.scan_time DESC
LIMIT 10
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_entries[] = $row;
    }
}

$display_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard - CSU Library Monitoring System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

/* MAIN LAYOUT */

.app-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    min-width: 250px;
    min-height: 100vh;
    background: #173b2b;
    color: white;
    padding: 20px 15px;
    display: flex;
    flex-direction: column;
}

.sidebar-brand {
    text-align: center;
    padding: 12px 5px 18px;
}

.sidebar-brand h4 {
    color: white;
    font-weight: bold;
    margin-bottom: 5px;
}

.sidebar-brand small {
    color: #c9d9cf;
}

.sidebar hr {
    border-color: rgba(255,255,255,.3);
}

.sidebar a {
    display: block;
    padding: 13px 15px;
    margin: 3px 0;
    color: #e5eee8;
    text-decoration: none;
    border-radius: 7px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a[href$="/dashboard.php"] {
    background: #26734d;
    color: white;
}

.sidebar .logout-link {
    color: #ffd6d6;
    margin-top: 5px;
}

.sidebar .logout-link:hover {
    background: #a83232;
    color: white;
}

/* MAIN CONTENT */

.main-area {
    flex: 1;
    min-width: 0;
}

.topbar {
    background: white;
    padding: 17px 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h5 {
    color: #173b2b;
    font-weight: bold;
    margin: 0;
}

.page-wrap {
    padding: 25px;
    max-width: 1600px;
    margin: auto;
}

/* STATISTICS */

.stat-card,
.panel {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,.06);
}

.stat-card {
    border-left: 5px solid #26734d;
    height: 100%;
}

.stat-label {
    color: #777;
    font-size: 14px;
}

.stat-number {
    font-size: 30px;
    font-weight: bold;
    color: #173b2b;
}

.panel {
    margin-bottom: 22px;
}

.panel h5 {
    font-weight: bold;
    margin-bottom: 18px;
}

/* TABLES */

.table thead th {
    background: #173b2b;
    color: white;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.muted {
    color: #777;
}

/* TIME IN / TIME OUT */

.time-in {
    background: #d1e7dd;
    color: #0f5132;
}

.time-out {
    background: #f8d7da;
    color: #842029;
}

/* MOBILE RESPONSIVENESS */

@media (max-width: 768px) {

    .app-layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-width: 100%;
        min-height: auto;
    }

    .sidebar a {
        padding: 10px;
    }

    .page-wrap {
        padding: 12px;
    }

    .topbar {
        padding: 15px;
    }

}

</style>

</head>

<body>

<div class="app-layout">

    <!-- SIDEBAR -->

    <?php require_once "includes/sidebar.php"; ?>

    <!-- MAIN CONTENT -->

    <div class="main-area">

        <!-- TOP BAR -->

        <header class="topbar">

            <div>
                <h5>CSU Library Monitoring System</h5>
                <small class="text-muted">Library Management Dashboard</small>
            </div>

            <div class="text-end">
                <strong><?= h($display_name) ?></strong>
                <small class="d-block text-muted">
                    <?= h($user_role) ?>
                </small>
            </div>

        </header>

        <main class="page-wrap">

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

                <div>
                    <h2 class="fw-bold">Dashboard</h2>
                    <div class="muted">
                        Overview of library records and activities
                    </div>
                </div>

                <div class="muted">
                    <?= date('F d, Y') ?>
                </div>

            </div>

            <!-- DASHBOARD STATISTICS -->

            <div class="row g-3 mb-4">

                <?php
                $stats = [
                    ['Total Students', $total_students],
                    ['Registered Users', $registered_users],
                    ['Total Book Copies', $total_books],
                    ['Available Book Copies', $available_books],
                    ['Currently Borrowed', $borrowed_books],
                    ['Returned Transactions', $returned_transactions]
                ];

                foreach ($stats as $stat):
                ?>

                <div class="col-12 col-sm-6 col-xl-4">

                    <div class="stat-card">

                        <div class="stat-label">
                            <?= h($stat[0]) ?>
                        </div>

                        <div class="stat-number">
                            <?= number_format($stat[1]) ?>
                        </div>

                    </div>

                </div>

                <?php endforeach; ?>

            </div>

<!-- LIBRARY ATTENDANCE SUMMARY -->

<section class="mb-4">

    <div class="mb-3">
        <h4 class="fw-bold">📍 Library Attendance Summary</h4>
        <div class="muted">
            Overview of students visiting the library today
        </div>
    </div>

    <div class="row g-3">

        <div class="col-12 col-md-4">
            <div class="attendance-card inside">
                <div class="attendance-icon">🟢</div>
                <div class="stat-label">Currently Inside</div>
                <div class="attendance-number">
                    <?= number_format($current_inside) ?>
                </div>
                <div class="attendance-description">
                    Students currently inside the library
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="attendance-card visitors">
                <div class="attendance-icon">👥</div>
                <div class="stat-label">Today's Visitors</div>
                <div class="attendance-number">
                    <?= number_format($today_visitors) ?>
                </div>
                <div class="attendance-description">
                    Unique students who entered today
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="attendance-card checkout">
                <div class="attendance-icon">🚪</div>
                <div class="stat-label">Already Checked Out</div>
                <div class="attendance-number">
                    <?= number_format($already_checked_out) ?>
                </div>
                <div class="attendance-description">
                    Students who have left today
                </div>
            </div>
        </div>

    </div>

</section>

            <div class="row g-3">

                <!-- RECENT TRANSACTIONS -->

                <div class="col-12 col-xl-7">

                    <section class="panel">

                        <h5>Recent Transactions</h5>

                        <div class="table-responsive">

                            <table class="table table-hover table-sm">

                                <thead>
                                    <tr>
                                        <th>Transaction</th>
                                        <th>Student</th>
                                        <th>Book</th>
                                        <th>Borrow Date</th>
                                        <th>Return Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>

                                <?php if (!empty($recent_transactions)): ?>

                                    <?php foreach ($recent_transactions as $t): ?>

                                    <tr>

                                        <td>#<?= h($t['transaction_id']) ?></td>

                                        <td>
                                            <?= h($t['full_name']) ?><br>
                                            <small class="muted">
                                                <?= h($t['student_number']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= h($t['title']) ?><br>
                                            <small class="muted">
                                                <?= h($t['accession_number']) ?>
                                            </small>
                                        </td>

                                        <td><?= h($t['borrow_date']) ?></td>

                                        <td><?= h($t['return_date'] ?: '—') ?></td>

                                        <td>
                                            <span class="badge text-bg-<?= $t['status'] === 'Borrowed' ? 'warning' : 'success' ?>">
                                                <?= h($t['status']) ?>
                                            </span>
                                        </td>

                                    </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="text-center">
                                            No transaction records found.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                    </section>

                </div>

                <!-- BOOKS BY CATEGORY -->

                <div class="col-12 col-xl-5">

                    <section class="panel">

                        <h5>Books by Category</h5>

                        <?php
                        $category_total = array_sum(
                            array_map(
                                fn($item) => (int)$item['total'],
                                $category_data
                            )
                        );
                        ?>

                        <?php if (!empty($category_data)): ?>

                            <?php foreach ($category_data as $category): ?>

                                <?php
                                $percent = $category_total > 0
                                    ? ($category['total'] / $category_total) * 100
                                    : 0;
                                ?>

                                <div class="mb-3">

                                    <div class="d-flex justify-content-between mb-1">

                                        <span>
                                            <?= h($category['category_name']) ?>
                                        </span>

                                        <strong>
                                            <?= (int)$category['total'] ?>
                                        </strong>

                                    </div>

                                    <div class="progress">

                                        <div
                                            class="progress-bar bg-success"
                                            style="width: <?= $percent ?>%">
                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="muted">
                                No category records found.
                            </p>

                        <?php endif; ?>

                    </section>

                </div>

            </div>

            <!-- BORROWING ACTIVITY -->

            <section class="panel">

                <h5>Borrowing Activity - Last 7 Days</h5>

                <div class="row text-center">

                    <?php for ($i = 6; $i >= 0; $i--): ?>

                        <?php
                        $date = date('Y-m-d', strtotime("-$i days"));
                        $count = $trend_data[$date] ?? 0;

                        $height = ($count / $max_trend) * 100;
                        ?>

                        <div class="col">

                            <strong><?= $count ?></strong>

                            <div
                                class="d-flex align-items-end justify-content-center"
                                style="height:120px;">

                                <div
                                    class="bg-success rounded-top"
                                    style="width:25px; height:<?= max(3, $height) ?>%;">
                                </div>

                            </div>

                            <small>
                                <?= date('D', strtotime($date)) ?>
                            </small>

                        </div>

                    <?php endfor; ?>

                </div>

            </section>

            <!-- RECENT LIBRARY ENTRIES -->

            <section class="panel">

                <h5>Recent Library Entries</h5>

                <div class="table-responsive">

                    <table class="table table-hover table-sm">

                        <thead>
                            <tr>
                                <th>Log ID</th>
                                <th>Student Number</th>
                                <th>Full Name</th>
                                <th>Course</th>
                                <th>Scan Time</th>
                                <th>Entry Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($recent_entries)): ?>

                            <?php foreach ($recent_entries as $entry): ?>

                                <?php
                                $type = strtoupper(trim($entry['log_type'] ?? ''));

                                $badge = $type === 'TIME IN'
                                    ? 'time-in'
                                    : ($type === 'TIME OUT'
                                        ? 'time-out'
                                        : 'bg-secondary');
                                ?>

                                <tr>

                                    <td><?= h($entry['log_id']) ?></td>

                                    <td><?= h($entry['student_number']) ?></td>

                                    <td><?= h($entry['full_name']) ?></td>

                                    <td><?= h($entry['course']) ?></td>

                                    <td><?= h($entry['scan_time']) ?></td>

                                    <td>
                                        <span class="badge <?= h($badge) ?>">
                                            <?= h($type ?: 'NOT SET') ?>
                                        </span>
                                    </td>

                                    <td><?= h($entry['entry_status']) ?></td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center">
                                    No library entry records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <div class="text-center muted small pb-3">
                CSU Library Monitoring System &copy; <?= date('Y') ?>
            </div>

        </main>

    </div>

</div>

</body>
</html>