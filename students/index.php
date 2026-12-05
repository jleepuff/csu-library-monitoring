<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$students = $conn->query("
    SELECT * FROM students
    ORDER BY student_id DESC
");
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Student Management</h2>

            <p class="text-muted">
                Manage registered library users.
            </p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add Student
        </a>

    </div>

    <!-- Success Message -->
    <?php if (isset($_GET["success"])): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            Student added successfully!

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>


    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>ID</th>
                            <th>Student Number</th>
                            <th>Full Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($students && $students->num_rows > 0): ?>

                            <?php while ($student = $students->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo $student["student_id"]; ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $student["student_number"]
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $student["full_name"]
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $student["course"]
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $student["year_level"]
                                        );
                                        ?>
                                    </td>

                                    <td>

                                        <?php if ($student["status"] === "Active"): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <!-- QR Code Button -->
                                        <a
                                            href="qr.php?id=<?php echo $student["student_id"]; ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            QR Code
                                        </a>

                                        <!-- Delete Button -->
                                        <a
                                            href="delete.php?id=<?php echo $student["student_id"]; ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Are you sure you want to delete this student?')"
                                        >
                                            Delete
                                        </a>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center text-muted py-4"
                                >
                                    No students found.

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