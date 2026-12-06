<?php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database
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

$error = "";
$book = null;

// Get book information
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

// Process deduction
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $deduct_quantity = isset($_POST["deduct_quantity"])
        ? filter_var($_POST["deduct_quantity"], FILTER_VALIDATE_INT)
        : false;

    if ($deduct_quantity === false || $deduct_quantity <= 0) {

        $error = "Please enter a valid quantity greater than zero.";

    } else {

        // Start transaction to protect quantities
        $conn->begin_transaction();

        try {

            // Lock book record while processing deduction
            $check = $conn->prepare("
                SELECT quantity, available_quantity
                FROM books
                WHERE book_id = ?
                FOR UPDATE
            ");

            if (!$check) {
                throw new Exception($conn->error);
            }

            $check->bind_param("i", $book_id);
            $check->execute();

            $current = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$current) {

                throw new Exception("Book not found.");

            }

            $available = (int)$current["available_quantity"];
            $total = (int)$current["quantity"];

            // Prevent deduction of borrowed or unavailable copies
            if ($deduct_quantity > $available) {

                throw new Exception(
                    "You cannot deduct more than the currently available copies (" . $available . "). Borrowed copies cannot be deducted."
                );

            }

            if ($deduct_quantity > $total) {

                throw new Exception("The deduction exceeds the total book quantity.");

            }

            // Calculate new quantities
            $new_quantity = $total - $deduct_quantity;
            $new_available = $available - $deduct_quantity;

            $new_status = ($new_available > 0)
                ? "Available"
                : "Unavailable";

            // Update book quantities
            $update = $conn->prepare("
                UPDATE books
                SET quantity = ?,
                    available_quantity = ?,
                    status = ?
                WHERE book_id = ?
            ");

            if (!$update) {
                throw new Exception($conn->error);
            }

            $update->bind_param(
                "iisi",
                $new_quantity,
                $new_available,
                $new_status,
                $book_id
            );

            if (!$update->execute()) {
                throw new Exception($update->error);
            }

            $update->close();

            // Commit changes
            $conn->commit();

            header("Location: index.php?copies_deducted=1");
            exit();

        } catch (Exception $e) {

            $conn->rollback();
            $error = $e->getMessage();

        }
    }

    // Refresh displayed book information
    $stmt = $conn->prepare("
        SELECT book_id, title, accession_number, quantity, available_quantity
        FROM books
        WHERE book_id = ?
    ");

    $stmt->bind_param("i", $book_id);
    $stmt->execute();

    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$borrowed = (int)$book["quantity"] - (int)$book["available_quantity"];

?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="mb-4">

        <a href="index.php" class="btn btn-secondary mb-3">
            ← Back to Books
        </a>

        <h2>Deduct Book Copies</h2>

        <p class="text-muted">
            Remove available copies from the library inventory.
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

                        <label class="form-label">Book Title</label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?php echo htmlspecialchars($book["title"]); ?>"
                            readonly
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Accession Number</label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?php echo htmlspecialchars($book["accession_number"]); ?>"
                            readonly
                        >

                    </div>

                    <div class="row">

                        <div class="col-md-4 mb-3">

                            <label class="form-label">Total Copies</label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo (int)$book["quantity"]; ?>"
                                readonly
                            >

                        </div>

                        <div class="col-md-4 mb-3">

                            <label class="form-label">Available</label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo (int)$book["available_quantity"]; ?>"
                                readonly
                            >

                        </div>

                        <div class="col-md-4 mb-3">

                            <label class="form-label">Borrowed</label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo $borrowed; ?>"
                                readonly
                            >

                        </div>

                    </div>

                    <hr>

                    <form method="POST">

                        <div class="mb-3">

                            <label class="form-label">
                                Number of Copies to Deduct
                            </label>

                            <input
                                type="number"
                                name="deduct_quantity"
                                class="form-control"
                                min="1"
                                max="<?php echo (int)$book["available_quantity"]; ?>"
                                step="1"
                                placeholder="Enter quantity to deduct"
                                required
                            >

                            <small class="text-muted">
                                Maximum deductible copies:
                                <?php echo (int)$book["available_quantity"]; ?>
                            </small>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-warning"
                            onclick="return confirm('Are you sure you want to deduct these book copies?')"
                        >
                            − Deduct Copies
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
