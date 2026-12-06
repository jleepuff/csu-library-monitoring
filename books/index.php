<?php
// Start session before loading database or other files
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection
require_once "../config/database.php";

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

// Get all books and their categories
$books = $conn->query("
    SELECT books.*, categories.category_name
    FROM books
    LEFT JOIN categories
        ON books.category_id = categories.category_id
    ORDER BY books.book_id DESC
");
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Book Management</h2>
            <p class="text-muted">
                Manage library books and their availability.
            </p>
        </div>

        <div>
            <a href="categories.php" class="btn btn-secondary">
                Manage Categories
            </a>

            <a href="add.php" class="btn btn-primary">
                + Add Book
            </a>
        </div>

    </div>

    <?php if (isset($_GET["success"])): ?>
        <div class="alert alert-success">
            Book added successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["copies_added"])): ?>
        <div class="alert alert-success">
            Additional book copies added successfully!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["copies_deducted"])): ?>
        <div class="alert alert-success">
            Book copies deducted successfully!
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Accession No.</th>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Available</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($books && $books->num_rows > 0): ?>

                            <?php while ($book = $books->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo (int)$book["book_id"]; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($book["accession_number"]); ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($book["title"]); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($book["author"] ?? ""); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($book["category_name"] ?? "Uncategorized"); ?>
                                    </td>

                                    <td>
                                        <?php echo (int)$book["quantity"]; ?>
                                    </td>

                                    <td>
                                        <?php echo (int)$book["available_quantity"]; ?>
                                    </td>

                                    <td>

                                        <?php if ($book["status"] === "Available"): ?>

                                            <span class="badge bg-success">
                                                Available
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Unavailable
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <a
                                            href="add_copies.php?id=<?php echo (int)$book["book_id"]; ?>"
                                            class="btn btn-sm btn-primary mb-1"
                                        >
                                            + Add Copies
                                        </a>

                                        <a
                                            href="deduct_copies.php?id=<?php echo (int)$book["book_id"]; ?>"
                                            class="btn btn-sm btn-warning mb-1"
                                        >
                                            − Deduct Copies
                                        </a>

                                        <a
                                            href="qr.php?id=<?php echo (int)$book["book_id"]; ?>"
                                            class="btn btn-sm btn-success mb-1"
                                        >
                                            QR Code
                                        </a>

                                        <a
                                            href="delete.php?id=<?php echo (int)$book["book_id"]; ?>"
                                            class="btn btn-sm btn-danger mb-1"
                                            onclick="return confirm('Are you sure you want to delete this book?')"
                                        >
                                            Delete
                                        </a>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    No books found.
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
