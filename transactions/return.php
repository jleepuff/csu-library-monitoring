<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";
$returned_transaction = null;


/* =========================
   PROCESS RETURN
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $transaction_id = intval($_POST["transaction_id"] ?? 0);

    if ($transaction_id <= 0) {

        $error = "Invalid transaction.";

    } else {

        $conn->begin_transaction();

        try {

            /* Find active borrowed transaction */

            $stmt = $conn->prepare("
                SELECT
                    transactions.transaction_id,
                    transactions.student_id,
                    transactions.book_id,
                    transactions.status,
                    transactions.borrow_date,

                    students.full_name,
                    students.student_number,
                    students.course,
                    students.year_level,

                    books.title,
                    books.author,
                    books.accession_number,
                    books.available_quantity

                FROM transactions

                INNER JOIN students
                    ON transactions.student_id = students.student_id

                INNER JOIN books
                    ON transactions.book_id = books.book_id

                WHERE transactions.transaction_id = ?
                AND transactions.status = 'Borrowed'

                LIMIT 1

                FOR UPDATE
            ");

            $stmt->bind_param(
                "i",
                $transaction_id
            );

            $stmt->execute();

            $result = $stmt->get_result();


            /* Transaction not found */

            if ($result->num_rows === 0) {

                throw new Exception(
                    "This transaction is no longer active or has already been returned."
                );

            }


            $transaction = $result->fetch_assoc();


            /* =========================
               UPDATE TRANSACTION
            ========================= */

            $update_transaction = $conn->prepare("
                UPDATE transactions

                SET
                    return_date = NOW(),
                    status = 'Returned'

                WHERE transaction_id = ?
                AND status = 'Borrowed'
            ");

            $update_transaction->bind_param(
                "i",
                $transaction_id
            );

            if (!$update_transaction->execute()) {

                throw new Exception(
                    "Failed to update transaction."
                );

            }


            /* =========================
               INCREASE BOOK QUANTITY
            ========================= */

            $update_book = $conn->prepare("
                UPDATE books

                SET
                    available_quantity =
                    available_quantity + 1

                WHERE book_id = ?
            ");

            $update_book->bind_param(
                "i",
                $transaction["book_id"]
            );

            if (!$update_book->execute()) {

                throw new Exception(
                    "Failed to update book quantity."
                );

            }


            /* =========================
               UPDATE BOOK STATUS
            ========================= */

            $update_status = $conn->prepare("
                UPDATE books

                SET status =
                    CASE

                        WHEN available_quantity > 0
                        THEN 'Available'

                        ELSE 'Unavailable'

                    END

                WHERE book_id = ?
            ");

            $update_status->bind_param(
                "i",
                $transaction["book_id"]
            );

            if (!$update_status->execute()) {

                throw new Exception(
                    "Failed to update book status."
                );

            }


            /* =========================
               COMMIT
            ========================= */

            $conn->commit();


            $success =
                "Book successfully returned by "
                . $transaction["full_name"]
                . ".";


            $returned_transaction = $transaction;


        } catch (Exception $e) {

            $conn->rollback();

            $error = $e->getMessage();

        }

    }

}


/* =========================
   GET CURRENT BORROWED BOOKS
========================= */

$borrowed_books = $conn->query("
    SELECT

        transactions.transaction_id,
        transactions.borrow_date,

        students.student_number,
        students.full_name,

        books.title,
        books.accession_number

    FROM transactions

    INNER JOIN students
        ON transactions.student_id = students.student_id

    INNER JOIN books
        ON transactions.book_id = books.book_id

    WHERE transactions.status = 'Borrowed'

    ORDER BY transactions.borrow_date ASC
");

?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">

    <!-- =========================
         PAGE HEADER
    ========================= -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Return Book</h2>

            <p class="text-muted">
                Scan the book QR code to process a returned book.
            </p>

        </div>

        <a
            href="index.php"
            class="btn btn-secondary"
        >
            ← Transactions
        </a>

    </div>


    <!-- =========================
         ALERTS
    ========================= -->

    <?php if ($error): ?>

        <div class="alert alert-danger">

            <strong>✗ Return Failed</strong>

            <br>

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="alert alert-success">

            <strong>✓ Return Successful</strong>

            <br>

            <?php echo htmlspecialchars($success); ?>

        </div>

    <?php endif; ?>


    <!-- =========================
         QR SCANNER
    ========================= -->

    <div class="row g-4">

        <!-- SCANNER -->

        <div class="col-md-7">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        📷 Scan Book QR Code
                    </h5>

                    <p class="text-muted">
                        Scan the QR code attached to the borrowed book.
                    </p>

                    <div id="reader"></div>

                </div>

            </div>

        </div>


        <!-- RESULT -->

        <div class="col-md-5">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5>
                        Return Information
                    </h5>

                    <hr>


                    <div id="scan-result">

                        <div class="text-center text-muted py-4">

                            <div style="font-size: 40px;">
                                📚
                            </div>

                            <p class="mb-0">
                                Waiting for book QR scan...
                            </p>

                        </div>

                    </div>


                    <!-- RETURN FORM -->

                    <form
                        method="POST"
                        id="returnForm"
                        style="display:none;"
                        onsubmit="return confirmReturn();"
                    >

                        <input
                            type="hidden"
                            name="transaction_id"
                            id="transaction_id"
                        >


                        <button
                            type="submit"
                            class="btn btn-success w-100 mt-3"
                            id="returnButton"
                        >

                            ↩ Return Book

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <!-- =========================
         CURRENTLY BORROWED BOOKS
    ========================= -->

    <div class="card shadow-sm mt-4">

        <div class="card-body">

            <h5 class="mb-3">
                Currently Borrowed Books
            </h5>


            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>
                                Transaction ID
                            </th>

                            <th>
                                Student
                            </th>

                            <th>
                                Book
                            </th>

                            <th>
                                Borrow Date
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (
                            $borrowed_books &&
                            $borrowed_books->num_rows > 0
                        ): ?>

                            <?php while (
                                $row =
                                $borrowed_books->fetch_assoc()
                            ): ?>

                                <tr>

                                    <td>

                                        <strong>
                                            #<?php
                                            echo $row["transaction_id"];
                                            ?>
                                        </strong>

                                    </td>


                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $row["full_name"]
                                            );
                                            ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?php
                                            echo htmlspecialchars(
                                                $row["student_number"]
                                            );
                                            ?>

                                        </small>

                                    </td>


                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $row["title"]
                                            );
                                            ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?php
                                            echo htmlspecialchars(
                                                $row["accession_number"]
                                            );
                                            ?>

                                        </small>

                                    </td>


                                    <td>

                                        <?php
                                        echo date(
                                            "M d, Y h:i A",
                                            strtotime(
                                                $row["borrow_date"]
                                            )
                                        );
                                        ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-muted py-4"
                                >

                                    No currently borrowed books.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- =========================
     HTML5 QR CODE
========================= -->

<script src="https://unpkg.com/html5-qrcode"></script>


<script>

let isProcessing = false;


/* =========================
   QR SCAN SUCCESS
========================= */

function onScanSuccess(decodedText) {

    if (isProcessing) {
        return;
    }

    isProcessing = true;


    document.getElementById("scan-result").innerHTML = `
        <div class="alert alert-info">
            <strong>Processing...</strong>
            <br>
            Checking book QR code.
        </div>
    `;


    document.getElementById("returnForm").style.display = "none";


    fetch("process_return.php", {

        method: "POST",

        headers: {
            "Content-Type":
            "application/x-www-form-urlencoded"
        },

        body:
            "action=scan&qr_code="
            + encodeURIComponent(decodedText)

    })

    .then(response => response.json())

    .then(data => {

        if (data.success) {

            document.getElementById("scan-result").innerHTML = `

                <div class="alert alert-success">

                    <h5>
                        ✓ Book Found
                    </h5>

                    <hr>

                    <p>
                        <strong>Book:</strong>
                        ${escapeHtml(data.book.title)}
                    </p>

                    <p>
                        <strong>Author:</strong>
                        ${escapeHtml(data.book.author)}
                    </p>

                    <p>
                        <strong>Accession No.:</strong>
                        ${escapeHtml(data.book.accession_number)}
                    </p>

                    <hr>

                    <h6>
                        Borrower
                    </h6>

                    <p>
                        <strong>Name:</strong>
                        ${escapeHtml(data.student.full_name)}
                    </p>

                    <p>
                        <strong>Student No.:</strong>
                        ${escapeHtml(data.student.student_number)}
                    </p>

                    <p>
                        <strong>Course:</strong>
                        ${escapeHtml(data.student.course)}
                    </p>

                    <p>
                        <strong>Year Level:</strong>
                        ${escapeHtml(data.student.year_level)}
                    </p>

                    <p>
                        <strong>Borrow Date:</strong>
                        ${escapeHtml(data.transaction.borrow_date)}
                    </p>

                </div>

            `;


            document.getElementById(
                "transaction_id"
            ).value =
                data.transaction.transaction_id;


            document.getElementById(
                "returnForm"
            ).style.display = "block";


        } else {

            document.getElementById("scan-result").innerHTML = `

                <div class="alert alert-danger">

                    <h5>
                        ✗ Return Failed
                    </h5>

                    <p class="mb-0">
                        ${escapeHtml(data.message)}
                    </p>

                </div>

            `;

        }


        setTimeout(() => {

            isProcessing = false;

        }, 3000);

    })

    .catch(error => {

        console.error(error);

        document.getElementById("scan-result").innerHTML = `

            <div class="alert alert-danger">

                <h5>
                    ✗ System Error
                </h5>

                <p>
                    Unable to process QR code.
                </p>

            </div>

        `;

        isProcessing = false;

    });

}


/* =========================
   CONFIRM RETURN
========================= */

function confirmReturn() {

    return confirm(
        "Confirm that this book has been returned?"
    );

}


/* =========================
   HTML ESCAPE
========================= */

function escapeHtml(text) {

    if (text === null || text === undefined) {
        return "";
    }

    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


/* =========================
   START SCANNER
========================= */

const html5QrCode = new Html5QrcodeScanner(

    "reader",

    {
        fps: 10,

        qrbox: {
            width: 250,
            height: 250
        }
    },

    false

);


html5QrCode.render(onScanSuccess);

</script>


<?php require_once "../includes/footer.php"; ?>