<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   REPORT STATISTICS
   ========================================================= */


/* Total Transactions */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM transactions
");

$total_transactions = 0;

if ($result) {
    $row = $result->fetch_assoc();
    $total_transactions = $row["total"];
}


/* Currently Borrowed */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE status = 'Borrowed'
");

$current_borrowed = 0;

if ($result) {
    $row = $result->fetch_assoc();
    $current_borrowed = $row["total"];
}


/* Returned */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE status = 'Returned'
");

$total_returned = 0;

if ($result) {
    $row = $result->fetch_assoc();
    $total_returned = $row["total"];
}


/* Total Books */

$result = $conn->query("
    SELECT COALESCE(SUM(quantity), 0) AS total
    FROM books
");

$total_books = 0;

if ($result) {
    $row = $result->fetch_assoc();
    $total_books = $row["total"];
}

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- =====================================================
         PAGE HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                Reports
            </h2>

            <p class="text-muted mb-0">
                Generate and view library monitoring reports.
            </p>

        </div>

    </div>


    <!-- =====================================================
         SUMMARY CARDS
         ===================================================== -->

    <div class="row g-4 mb-4">


        <!-- Total Transactions -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Total Transactions
                    </small>

                    <h2 class="fw-bold mt-2">

                        <?php
                        echo number_format(
                            $total_transactions
                        );
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- Borrowed -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Currently Borrowed
                    </small>

                    <h2 class="fw-bold mt-2">

                        <?php
                        echo number_format(
                            $current_borrowed
                        );
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- Returned -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Returned
                    </small>

                    <h2 class="fw-bold mt-2">

                        <?php
                        echo number_format(
                            $total_returned
                        );
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- Books -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Total Book Copies
                    </small>

                    <h2 class="fw-bold mt-2">

                        <?php
                        echo number_format(
                            $total_books
                        );
                        ?>

                    </h2>

                </div>

            </div>

        </div>

    </div>



    <!-- =====================================================
         REPORT OPTIONS
         ===================================================== -->

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <h5 class="mb-1">
                Available Reports
            </h5>

            <p class="text-muted mb-4">
                Select a report to view detailed library records.
            </p>


            <div class="row g-4">


                <!-- Transaction Report -->

                <div class="col-md-6">

                    <div class="card border h-100">

                        <div class="card-body">

                            <h5>
                                📋 Transaction Report
                            </h5>

                            <p class="text-muted">

                                View all book borrowing and
                                return transactions.

                            </p>

                            <a
                                href="transactions_report.php"
                                class="btn btn-primary"
                            >

                                View Report

                            </a>

                        </div>

                    </div>

                </div>


                <!-- Print Report -->

                <div class="col-md-6">

                    <div class="card border h-100">

                        <div class="card-body">

                            <h5>
                                🖨️ Printable Report
                            </h5>

                            <p class="text-muted">

                                Generate a printer-friendly
                                transaction report.

                            </p>

                            <a
                                href="print_report.php"
                                class="btn btn-success"
                            >

                                Print Report

                            </a>

                        </div>

                    </div>

                </div>


            </div>

        </div>

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>