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

$book_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($book_id <= 0) {
    header("Location: index.php");
    exit();
}

// GET BOOK INFORMATION
$stmt = $conn->prepare("
    SELECT book_id, title, accession_number, quantity, available_quantity
    FROM books
    WHERE book_id = ?
");

if (!$stmt) {
    die("Database error: " . htmlspecialchars($conn->error));
}

$stmt->bind_param("i", $book_id);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();
$stmt->close();

if (!$book) {
    header("Location: index.php");
    exit();
}

$error = "";

// PROCESS ADDITIONAL COPIES
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $additional_copies = isset($_POST["additional_copies"])
        ? filter_var($_POST["additional_copies"], FILTER_VALIDATE_INT)
        : false;

    if ($additional_copies === false || $additional_copies <= 0) {

        $error = "Please enter a valid quantity greater than zero.";

    } else {

        // Increase total and available quantities.
        // Existing borrowed copies remain unchanged.
        $update = $conn->prepare("
            UPDATE books
            SET
                quantity = quantity + ?,
                available_quantity = available_quantity + ?,
                status = 'Available'
            WHERE book_id = ?
        ");

        if (!$update) {

            $error = "Database error: " . $conn->error;

        } else {

            $update->bind_param(
                "iii",
                $additional_copies,
                $additional_copies,
                $book_id
            );

            if ($update->execute()) {

                $update->close();

                header("Location: index.php?copies_added=1");
                exit();

            } else {

                $error = "Unable to add book copies. Please try again.";
                $update->close();
            }
        }
    }
}

?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="mb-4">

        <a href="index.php" class="btn btn-secondary mb-3">
            ← Back to Books
        </a>

        <h2>Add Book Copies</h2>

        <p class="text-muted">
            Add additional copies to an existing library book.
        </p>

    </div>

    <div class="row">

        <div class="col-md-7">

            <div class="card shadow-sm">

                <div class="card-body">

                    <?php if ($error !== ""): ?>

                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($error); ?>
                        </div>

                    <?php endif; ?>

                    <h5 class="mb-3">Book Information</h5>

                    <div class="mb-3">

                        <label class="form-label">
                            Book Title
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?php echo htmlspecialchars($book["title"]); ?>"
                            readonly
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Accession Number
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?php echo htmlspecialchars($book["accession_number"]); ?>"
                            readonly
                        >

                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Current Total Quantity
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo (int)$book["quantity"]; ?>"
                                readonly
                            >

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Currently Available
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo (int)$book["available_quantity"]; ?>"
                                readonly
                            >

                        </div>

                    </div>

                    <hr>

                    <form method="POST">

                        <div class="mb-3">

                            <label class="form-label">
                                Number of Additional Copies
                            </label>

                            <input
                                type="number"
                                name="additional_copies"
                                class="form-control"
                                min="1"
                                step="1"
                                placeholder="Enter number of copies"
                                required
                            >

                            <small class="text-muted">
                                Enter how many new copies you want to add.
                            </small>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            + Add Copies
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Cancel
                        </a>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
