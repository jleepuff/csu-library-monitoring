<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* Get Book ID */

$book_id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

if ($book_id <= 0) {
    die("Invalid book ID.");
}


/* Get Book Information */

$stmt = $conn->prepare("
    SELECT 
        books.*,
        categories.category_name
    FROM books
    LEFT JOIN categories
        ON books.category_id = categories.category_id
    WHERE books.book_id = ?
");

$stmt->bind_param("i", $book_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Book not found.");
}

$book = $result->fetch_assoc();


/*
 * QR VALUE
 *
 * This is the information stored inside
 * the QR code.
 */

$qr_value = $book["qr_code"];


/*
 * QR LIBRARY
 *
 * Use the same phpqrcode library that
 * we already used for student QR codes.
 */

require_once "../phpqrcode/qrlib.php";


/* QR folder */

$qr_folder = "../qrcodes/books/";

if (!is_dir($qr_folder)) {
    mkdir($qr_folder, 0777, true);
}


/* QR filename */

$qr_filename =
    "book_" .
    $book["book_id"] .
    ".png";

$qr_file =
    $qr_folder .
    $qr_filename;


/*
 * Generate QR if it doesn't already exist
 */

if (!file_exists($qr_file)) {

    QRcode::png(
        $qr_value,
        $qr_file,
        QR_ECLEVEL_H,
        8,
        2
    );
}

?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Book QR Code</h2>

            <p class="text-muted">
                QR code assigned to this book.
            </p>

        </div>

        <div>

            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Books
            </a>

            <button
                onclick="window.print()"
                class="btn btn-primary"
            >
                🖨 Print QR
            </button>

        </div>

    </div>


    <div class="card shadow-sm">

        <div class="card-body text-center">

            <h3>
                <?php
                echo htmlspecialchars($book["title"]);
                ?>
            </h3>


            <p class="text-muted">

                <?php
                echo htmlspecialchars(
                    $book["author"] ?? "Unknown Author"
                );
                ?>

            </p>


            <div class="my-4">

                <img
                    src="<?php echo htmlspecialchars($qr_file); ?>"
                    alt="Book QR Code"
                    style="width: 300px; height: 300px;"
                >

            </div>


            <div class="row justify-content-center">

                <div class="col-md-6">

                    <table class="table table-bordered">

                        <tr>

                            <th>
                                Accession Number
                            </th>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $book["accession_number"]
                                );
                                ?>
                            </td>

                        </tr>


                        <tr>

                            <th>
                                Category
                            </th>

                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $book["category_name"]
                                    ?? "Uncategorized"
                                );
                                ?>

                            </td>

                        </tr>


                        <tr>

                            <th>
                                QR Value
                            </th>

                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $book["qr_code"]
                                );
                                ?>

                            </td>

                        </tr>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>


<style>

@media print {

    body * {
        visibility: hidden;
    }

    .main-content,
    .main-content * {
        visibility: visible;
    }

    .main-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    .btn,
    nav,
    aside {
        display: none !important;
    }

}

</style>


<?php require_once "../includes/footer.php"; ?>