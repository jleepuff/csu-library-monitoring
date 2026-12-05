<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$error = "";


/* Get Categories */

$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);


/* Add Book */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accession_number = trim($_POST["accession_number"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $isbn = trim($_POST["isbn"] ?? "");

    $category_id = !empty($_POST["category_id"])
        ? intval($_POST["category_id"])
        : null;

    $quantity = intval($_POST["quantity"] ?? 0);


    if (
        empty($accession_number) ||
        empty($title) ||
        $quantity < 1
    ) {

        $error = "Please fill in all required fields correctly.";

    } else {

        /* Check accession number */

        $check = $conn->prepare(
            "SELECT book_id FROM books
             WHERE accession_number = ?"
        );

        $check->bind_param(
            "s",
            $accession_number
        );

        $check->execute();

        $result = $check->get_result();


        if ($result->num_rows > 0) {

            $error = "Accession number already exists.";

        } else {

            /* Generate QR Code Value */

            $qr_code = "CSU-BOOK-" . uniqid();

            $available_quantity = $quantity;


            $stmt = $conn->prepare(
                "INSERT INTO books
                (
                    accession_number,
                    title,
                    author,
                    isbn,
                    category_id,
                    quantity,
                    available_quantity,
                    qr_code,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Available')"
            );


            $stmt->bind_param(
                "ssssiiis",
                $accession_number,
                $title,
                $author,
                $isbn,
                $category_id,
                $quantity,
                $available_quantity,
                $qr_code
            );


            if ($stmt->execute()) {

                header("Location: index.php?success=1");
                exit();

            } else {

                $error = "Failed to add book: " . $conn->error;

            }

        }

    }

?>

<?php } ?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Add Book</h2>

            <p class="text-muted">
                Register a new book in the library.
            </p>

        </div>


        <a href="index.php" class="btn btn-secondary">
            ← Back to Books
        </a>

    </div>


    <div class="card shadow-sm">

        <div class="card-body">


            <?php if ($error): ?>

                <div class="alert alert-danger">

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>


            <form method="POST">

                <div class="row">


                    <div class="col-md-6 mb-3">

                        <label class="form-label">

                            Accession Number *

                        </label>

                        <input
                            type="text"
                            name="accession_number"
                            class="form-control"
                            placeholder="Example: CSU-001"
                            required
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">

                            ISBN

                        </label>

                        <input
                            type="text"
                            name="isbn"
                            class="form-control"
                            placeholder="Optional"
                        >

                    </div>


                    <div class="col-md-12 mb-3">

                        <label class="form-label">

                            Book Title *

                        </label>

                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            required
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">

                            Author

                        </label>

                        <input
                            type="text"
                            name="author"
                            class="form-control"
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">

                            Category

                        </label>

                        <select
                            name="category_id"
                            class="form-select"
                        >

                            <option value="">
                                Select Category
                            </option>


                            <?php while ($category = $categories->fetch_assoc()): ?>

                                <option
                                    value="<?php echo $category["category_id"]; ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $category["category_name"]
                                    );
                                    ?>

                                </option>

                            <?php endwhile; ?>


                        </select>

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">

                            Quantity *

                        </label>

                        <input
                            type="number"
                            name="quantity"
                            class="form-control"
                            min="1"
                            value="1"
                            required
                        >

                    </div>


                </div>


                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    Save Book

                </button>


                <a
                    href="index.php"
                    class="btn btn-secondary"
                >

                    Cancel

                </a>


            </form>

        </div>

    </div>

</div>


<?php require_once "../includes/footer.php"; ?>