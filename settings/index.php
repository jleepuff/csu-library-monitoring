<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   SYSTEM STATISTICS
   ========================================================= */

$total_students = 0;
$total_books = 0;
$total_transactions = 0;
$total_users = 0;


/* Students */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM students
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_students = $row["total"];
}


/* Books */

$result = $conn->query("
    SELECT COALESCE(SUM(quantity), 0) AS total
    FROM books
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_books = $row["total"];
}


/* Transactions */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM transactions
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_transactions = $row["total"];
}


/* Users */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
");

if ($result) {
    $row = $result->fetch_assoc();
    $total_users = $row["total"];
}


/* =========================================================
   DATABASE STATUS
   ========================================================= */

$database_status = "Connected";
$database_name = "csu_library_monitoring";

if (!$conn || $conn->connect_error) {
    $database_status = "Disconnected";
} else {
    $db_res = $conn->query("SELECT DATABASE() AS db_name");
    if ($db_res && ($db_row = $db_res->fetch_assoc()) && !empty($db_row["db_name"])) {
        $database_name = $db_row["db_name"];
    }
}

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                System Settings
            </h2>

            <p class="text-muted mb-0">
                Manage system information and database utilities.
            </p>

        </div>

    </div>


    <!-- =====================================================
         SYSTEM INFORMATION
         ===================================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <h5 class="mb-3">
                System Information
            </h5>


            <div class="row g-4">


                <div class="col-md-6">

                    <label class="text-muted">
                        System Name
                    </label>

                    <h5>
                        CSU Library Monitoring System
                    </h5>

                </div>


                <div class="col-md-6">

                    <label class="text-muted">
                        Institution
                    </label>

                    <h5>
                        Cotabato State University
                    </h5>

                </div>


                <div class="col-md-6">

                    <label class="text-muted">
                        Database
                    </label>

                    <h5>
                        <?php echo htmlspecialchars($database_name); ?>
                    </h5>

                </div>


                <div class="col-md-6">

                    <label class="text-muted">
                        Database Status
                    </label>

                    <h5>

                        <?php if (
                            $database_status === "Connected"
                        ): ?>

                            <span class="badge bg-success">
                                ● Connected
                            </span>

                        <?php else: ?>

                            <span class="badge bg-danger">
                                ● Disconnected
                            </span>

                        <?php endif; ?>

                    </h5>

                </div>


            </div>

        </div>

    </div>



    <!-- =====================================================
         DATABASE SUMMARY
         ===================================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <h5 class="mb-3">
                Database Summary
            </h5>


            <div class="row g-4">


                <!-- Students -->

                <div class="col-md-3">

                    <div class="border rounded p-3">

                        <small class="text-muted">
                            Students
                        </small>

                        <h3 class="fw-bold mb-0">

                            <?php
                            echo number_format(
                                $total_students
                            );
                            ?>

                        </h3>

                    </div>

                </div>


                <!-- Books -->

                <div class="col-md-3">

                    <div class="border rounded p-3">

                        <small class="text-muted">
                            Book Copies
                        </small>

                        <h3 class="fw-bold mb-0">

                            <?php
                            echo number_format(
                                $total_books
                            );
                            ?>

                        </h3>

                    </div>

                </div>


                <!-- Transactions -->

                <div class="col-md-3">

                    <div class="border rounded p-3">

                        <small class="text-muted">
                            Transactions
                        </small>

                        <h3 class="fw-bold mb-0">

                            <?php
                            echo number_format(
                                $total_transactions
                            );
                            ?>

                        </h3>

                    </div>

                </div>


                <!-- Users -->

                <div class="col-md-3">

                    <div class="border rounded p-3">

                        <small class="text-muted">
                            System Users
                        </small>

                        <h3 class="fw-bold mb-0">

                            <?php
                            echo number_format(
                                $total_users
                            );
                            ?>

                        </h3>

                    </div>

                </div>


            </div>

        </div>

    </div>



    <!-- =====================================================
         BACKUP
         ===================================================== -->

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <h5>
                Database Backup
            </h5>

            <p class="text-muted">

                Create a backup of the library monitoring
                database for data protection and recovery.

            </p>


            <div class="alert alert-info">

                <strong>
                    Important:
                </strong>

                Regular database backups help protect
                student, book, and transaction records.

            </div>


            <a
                href="backup.php"
                class="btn btn-primary"
            >

                💾 Create Database Backup

            </a>

        </div>

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>