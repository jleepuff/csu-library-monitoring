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

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   FILTER VALUES
   ========================================================= */

$student_id = isset($_GET["student_id"])
    ? intval($_GET["student_id"])
    : 0;

$book_id = isset($_GET["book_id"])
    ? intval($_GET["book_id"])
    : 0;

$status = isset($_GET["status"])
    ? trim($_GET["status"])
    : "";

$date_from = isset($_GET["date_from"])
    ? trim($_GET["date_from"])
    : "";

$date_to = isset($_GET["date_to"])
    ? trim($_GET["date_to"])
    : "";


/* Allow only supported status values */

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


/* =========================================================
   STUDENT LIST
   ========================================================= */

$students = $conn->query("
    SELECT student_id, student_number, full_name
    FROM students
    ORDER BY full_name ASC
");


/* =========================================================
   BOOK LIST
   ========================================================= */

$books = $conn->query("
    SELECT book_id, accession_number, title
    FROM books
    ORDER BY title ASC
");


/* =========================================================
   COMBINED REPORT RECORDS
   ========================================================= */

$records = [];


/* =========================================================
   1. BOOK TRANSACTION RECORDS
   ========================================================= */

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
        die("Transaction query error: " . $conn->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $transaction_result = $stmt->get_result();

    while ($row = $transaction_result->fetch_assoc()) {

        $row["record_type"] = "TRANSACTION";
        $row["event_date"] = $row["borrow_date"];
        $row["sort_date"] = strtotime($row["borrow_date"]);

        $records[] = $row;
    }

    $stmt->close();
}


/* =========================================================
   2. LIBRARY ENTRY LOG RECORDS
   ========================================================= */

/*
   Entry logs are included when:
   - All Status is selected
   - TIME IN is selected
   - TIME OUT is selected

   Entry logs are not shown when a specific book is selected,
   because library entry logs are not connected to a book.
*/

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

        WHERE 1=1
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
    $params[] = strtoupper(trim($status));
    $types .= "s";
}

$sql .= " AND e.entry_status = 'Valid' ";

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
        die("Entry log query error: " . $conn->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $entry_result = $stmt->get_result();

    while ($row = $entry_result->fetch_assoc()) {

        $row["record_type"] = "ENTRY LOG";
        $row["event_date"] = $row["scan_time"];
        $row["status"] = $row["log_type"];
        $row["sort_date"] = strtotime($row["scan_time"]);

        $row["title"] = null;
        $row["accession_number"] = null;
        $row["return_date"] = null;

        $records[] = $row;
    }

    $stmt->close();
}


/* =========================================================
   SORT ALL RECORDS BY DATE
   ========================================================= */

usort($records, function ($a, $b) {
    return $b["sort_date"] <=> $a["sort_date"];
});

$total_records = count($records);

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Transaction and Entry Reports</h2>

            <p class="text-muted mb-0">
                View and filter library transactions and student entry logs.
            </p>

        </div>

        <div>

            <a href="index.php" class="btn btn-secondary">
                ← Back to Reports
            </a>

            <a
                href="print_report.php?<?php echo http_build_query($_GET); ?>"
                target="_blank"
                class="btn btn-success"
            >
                🖨️ Print
            </a>

        </div>

    </div>


    <!-- FILTER PANEL -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <h5 class="mb-3">
                Filter Reports
            </h5>


            <form method="GET">

                <div class="row g-3">


                    <!-- STUDENT -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Student
                        </label>

                        <select name="student_id" class="form-select">

                            <option value="">
                                All Students
                            </option>

                            <?php if ($students): ?>

                                <?php while ($student = $students->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo $student["student_id"]; ?>"
                                        <?php echo $student_id == $student["student_id"] ? "selected" : ""; ?>
                                    >

                                        <?php echo htmlspecialchars($student["student_number"]); ?>
                                        -
                                        <?php echo htmlspecialchars($student["full_name"]); ?>

                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>


                    <!-- BOOK -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Book
                        </label>

                        <select name="book_id" class="form-select">

                            <option value="">
                                All Books
                            </option>

                            <?php if ($books): ?>

                                <?php while ($book = $books->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo $book["book_id"]; ?>"
                                        <?php echo $book_id == $book["book_id"] ? "selected" : ""; ?>
                                    >

                                        <?php echo htmlspecialchars($book["accession_number"]); ?>
                                        -
                                        <?php echo htmlspecialchars($book["title"]); ?>

                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>


                    <!-- STATUS -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Status
                        </label>

                        <select name="status" class="form-select">

                            <option value="" <?php echo $status === "" ? "selected" : ""; ?>>
                                All Status
                            </option>

                            <option value="Borrowed" <?php echo $status === "Borrowed" ? "selected" : ""; ?>>
                                Borrowed
                            </option>

                            <option value="Returned" <?php echo $status === "Returned" ? "selected" : ""; ?>>
                                Returned
                            </option>

                            <option value="TIME IN" <?php echo $status === "TIME IN" ? "selected" : ""; ?>>
                                TIME IN
                            </option>

                            <option value="TIME OUT" <?php echo $status === "TIME OUT" ? "selected" : ""; ?>>
                                TIME OUT
                            </option>

                        </select>

                    </div>


                    <!-- DATE FROM -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Date From
                        </label>

                        <input
                            type="date"
                            name="date_from"
                            class="form-control"
                            value="<?php echo htmlspecialchars($date_from); ?>"
                        >

                    </div>


                    <!-- DATE TO -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Date To
                        </label>

                        <input
                            type="date"
                            name="date_to"
                            class="form-control"
                            value="<?php echo htmlspecialchars($date_to); ?>"
                        >

                    </div>


                    <!-- BUTTONS -->

                    <div class="col-md-4 d-flex align-items-end gap-2">

                        <button type="submit" class="btn btn-primary">
                            🔍 Filter
                        </button>

                        <a
                            href="transactions_report.php"
                            class="btn btn-outline-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- RESULTS -->

    <div class="card shadow-sm border-0">

        <div class="card-body">


            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="mb-0">
                    Library Records
                </h5>

                <span class="text-muted">
                    <?php echo number_format($total_records); ?> record(s)
                </span>

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>#</th>
                            <th>Student</th>
                            <th>Record Type</th>
                            <th>Book</th>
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

                                    <!-- NUMBER -->

                                    <td>
                                        <?php echo $counter++; ?>
                                    </td>


                                    <!-- STUDENT -->

                                    <td>

                                        <strong>
                                            <?php echo htmlspecialchars($row["full_name"]); ?>
                                        </strong>

                                        <br>

                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($row["student_number"]); ?>
                                        </small>

                                    </td>


                                    <!-- RECORD TYPE -->

                                    <td>

                                        <?php if ($row["record_type"] === "ENTRY LOG"): ?>

                                            <span class="badge bg-info text-dark">
                                                Entry Log
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-primary">
                                                Transaction
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- BOOK -->

                                    <td>

                                        <?php if (!empty($row["title"])): ?>

                                            <strong>
                                                <?php echo htmlspecialchars($row["title"]); ?>
                                            </strong>

                                            <br>

                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($row["accession_number"]); ?>
                                            </small>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Not applicable
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DATE / TIME -->

                                    <td>

                                        <?php

                                        echo date(
                                            "M d, Y h:i A",
                                            strtotime($row["event_date"])
                                        );

                                        ?>

                                    </td>


                                    <!-- RETURN DATE -->

                                    <td>

                                        <?php if (!empty($row["return_date"])): ?>

                                            <?php
                                            echo date(
                                                "M d, Y h:i A",
                                                strtotime($row["return_date"])
                                            );
                                            ?>

                                        <?php elseif ($row["record_type"] === "TRANSACTION"): ?>

                                            <span class="text-muted">
                                                Not returned
                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Not applicable
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <?php if ($row["status"] === "Borrowed"): ?>

                                            <span class="badge bg-warning text-dark">
                                                Borrowed
                                            </span>

                                        <?php elseif ($row["status"] === "Returned"): ?>

                                            <span class="badge bg-success">
                                                Returned
                                            </span>

                                        <?php elseif ($row["status"] === "TIME IN"): ?>

                                            <span class="badge bg-primary">
                                                TIME IN
                                            </span>

                                        <?php elseif ($row["status"] === "TIME OUT"): ?>

                                            <span class="badge bg-danger">
                                                TIME OUT
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars($row["status"]); ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="7" class="text-center py-4">

                                    <div class="text-muted">
                                        No library records found.
                                    </div>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>
