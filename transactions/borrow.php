<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";

$student = null;
$book = null;


/* =========================================================
   PROCESS BORROWING
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id = intval($_POST["student_id"] ?? 0);
    $book_id = intval($_POST["book_id"] ?? 0);

    if ($student_id <= 0 || $book_id <= 0) {

        $error = "Please scan both the Student QR Code and Book QR Code.";

    } else {

        $conn->begin_transaction();

        try {

            /* =====================================================
               CHECK STUDENT
               ===================================================== */

            $student_stmt = $conn->prepare("
                SELECT
                    student_id,
                    student_number,
                    full_name,
                    course,
                    year_level,
                    status
                FROM students
                WHERE student_id = ?
                LIMIT 1
            ");

            $student_stmt->bind_param("i", $student_id);

            $student_stmt->execute();

            $student_result = $student_stmt->get_result();

            if ($student_result->num_rows === 0) {
                throw new Exception("Student not found.");
            }

            $student = $student_result->fetch_assoc();


            if ($student["status"] !== "Active") {
                throw new Exception("Student account is inactive.");
            }


            /* =====================================================
               CHECK BOOK
               ===================================================== */

            $book_stmt = $conn->prepare("
                SELECT
                    book_id,
                    accession_number,
                    title,
                    author,
                    available_quantity,
                    status
                FROM books
                WHERE book_id = ?
                LIMIT 1
                FOR UPDATE
            ");

            $book_stmt->bind_param("i", $book_id);

            $book_stmt->execute();

            $book_result = $book_stmt->get_result();

            if ($book_result->num_rows === 0) {
                throw new Exception("Book not found.");
            }

            $book = $book_result->fetch_assoc();


            if ($book["available_quantity"] <= 0) {
                throw new Exception(
                    "This book is currently unavailable."
                );
            }


            /* =====================================================
               CHECK EXISTING BORROW
               ===================================================== */

            $existing_stmt = $conn->prepare("
                SELECT transaction_id
                FROM transactions
                WHERE student_id = ?
                AND book_id = ?
                AND status = 'Borrowed'
                LIMIT 1
            ");

            $existing_stmt->bind_param(
                "ii",
                $student_id,
                $book_id
            );

            $existing_stmt->execute();

            $existing_result = $existing_stmt->get_result();

            if ($existing_result->num_rows > 0) {

                throw new Exception(
                    "This student already has this book borrowed."
                );

            }


            /* =====================================================
               CREATE TRANSACTION
               ===================================================== */

            $insert_stmt = $conn->prepare("
                INSERT INTO transactions
                (
                    student_id,
                    book_id,
                    borrow_date,
                    status
                )
                VALUES
                (?, ?, NOW(), 'Borrowed')
            ");

            $insert_stmt->bind_param(
                "ii",
                $student_id,
                $book_id
            );

            if (!$insert_stmt->execute()) {
                throw new Exception(
                    "Failed to create borrowing transaction."
                );
            }


            /* =====================================================
               DECREASE BOOK QUANTITY
               ===================================================== */

            $update_stmt = $conn->prepare("
                UPDATE books
                SET available_quantity =
                    available_quantity - 1
                WHERE book_id = ?
                AND available_quantity > 0
            ");

            $update_stmt->bind_param(
                "i",
                $book_id
            );

            if (!$update_stmt->execute()) {
                throw new Exception(
                    "Failed to update book quantity."
                );
            }


            /* =====================================================
               UPDATE BOOK STATUS
               ===================================================== */

            $status_stmt = $conn->prepare("
                UPDATE books
                SET status =
                    CASE
                        WHEN available_quantity > 0
                        THEN 'Available'
                        ELSE 'Unavailable'
                    END
                WHERE book_id = ?
            ");

            $status_stmt->bind_param(
                "i",
                $book_id
            );

            $status_stmt->execute();


            /* =====================================================
               COMMIT
               ===================================================== */

            $conn->commit();


            $success =
                "Book successfully borrowed by "
                . $student["full_name"]
                . ".";


            /*
             * Keep the scanned information on screen
             */

        } catch (Exception $e) {

            $conn->rollback();

            $error = $e->getMessage();
        }
    }
}

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Borrow Book</h2>

            <p class="text-muted">
                Scan the student QR code and book QR code
                to record a borrowing transaction.
            </p>

        </div>

        <a
            href="index.php"
            class="btn btn-secondary"
        >
            ← Transactions
        </a>

    </div>


    <?php if ($error): ?>

        <div class="alert alert-danger">

            <strong>✗ Borrowing Failed</strong>

            <hr>

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="alert alert-success">

            <h5>✓ Borrowing Successful</h5>

            <hr>

            <p class="mb-1">
                <strong>Student:</strong>
                <?php echo htmlspecialchars($student["full_name"]); ?>
            </p>

            <p class="mb-1">
                <strong>Student Number:</strong>
                <?php echo htmlspecialchars($student["student_number"]); ?>
            </p>

            <p class="mb-1">
                <strong>Book:</strong>
                <?php echo htmlspecialchars($book["title"]); ?>
            </p>

            <p class="mb-0">
                <strong>Accession Number:</strong>
                <?php echo htmlspecialchars($book["accession_number"]); ?>
            </p>

        </div>

    <?php endif; ?>


    <div class="row g-4">


        <!-- =====================================================
             STUDENT QR SCANNER
             ===================================================== -->

        <div class="col-md-6">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        👨‍🎓 Scan Student QR
                    </h5>

                    <div
                        id="student-reader"
                        style="width:100%;"
                    ></div>


                    <div
                        id="student-result"
                        class="mt-3"
                    >

                        <div class="alert alert-secondary">

                            Waiting for student QR scan...

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =====================================================
             BOOK QR SCANNER
             ===================================================== -->

        <div class="col-md-6">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        📚 Scan Book QR
                    </h5>

                    <div
                        id="book-reader"
                        style="width:100%;"
                    ></div>


                    <div
                        id="book-result"
                        class="mt-3"
                    >

                        <div class="alert alert-secondary">

                            Waiting for book QR scan...

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- =========================================================
         BORROW FORM
         ========================================================= -->

    <div class="card shadow-sm mt-4">

        <div class="card-body">

            <h5>
                Borrowing Information
            </h5>

            <hr>


            <form method="POST" id="borrowForm">

                <!-- Hidden Student ID -->

                <input
                    type="hidden"
                    name="student_id"
                    id="student_id"
                    value="<?php echo $student["student_id"] ?? ""; ?>"
                >


                <!-- Hidden Book ID -->

                <input
                    type="hidden"
                    name="book_id"
                    id="book_id"
                    value="<?php echo $book["book_id"] ?? ""; ?>"
                >


                <div class="row">


                    <!-- Student Information -->

                    <div class="col-md-6">

                        <div
                            id="student-info"
                            class="border rounded p-3"
                        >

                            <h6>
                                Student
                            </h6>

                            <?php if ($student): ?>

                                <p class="mb-1">
                                    <strong>Name:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $student["full_name"]
                                    );
                                    ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Student No:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $student["student_number"]
                                    );
                                    ?>
                                </p>

                                <p class="mb-0">
                                    <strong>Course:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $student["course"]
                                    );
                                    ?>
                                </p>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    No student scanned.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>


                    <!-- Book Information -->

                    <div class="col-md-6">

                        <div
                            id="book-info"
                            class="border rounded p-3"
                        >

                            <h6>
                                Book
                            </h6>

                            <?php if ($book): ?>

                                <p class="mb-1">
                                    <strong>Title:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $book["title"]
                                    );
                                    ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Accession:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $book["accession_number"]
                                    );
                                    ?>
                                </p>

                                <p class="mb-0">
                                    <strong>Available:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $book["available_quantity"]
                                    );
                                    ?>
                                </p>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    No book scanned.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <div class="mt-4">

                    <button
                        type="submit"
                        id="borrowButton"
                        class="btn btn-primary"
                        disabled
                    >
                        📚 Borrow Book
                    </button>

                    <a
                        href="index.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- =========================================================
     QR SCANNER LIBRARY
     ========================================================= -->

<script src="https://unpkg.com/html5-qrcode"></script>


<script>

let scannedStudent = false;
let scannedBook = false;

let studentScanner;
let bookScanner;


/* =========================================================
   CHECK IF BORROW BUTTON CAN BE ENABLED
   ========================================================= */

function checkBorrowButton() {

    const studentId =
        document.getElementById("student_id").value;

    const bookId =
        document.getElementById("book_id").value;

    const button =
        document.getElementById("borrowButton");

    if (
        studentId !== "" &&
        bookId !== ""
    ) {

        button.disabled = false;

    } else {

        button.disabled = true;

    }
}


/* =========================================================
   STUDENT QR SCAN
   ========================================================= */

function onStudentScan(decodedText) {

    if (scannedStudent) {
        return;
    }

    scannedStudent = true;


    document.getElementById(
        "student-result"
    ).innerHTML = `
        <div class="alert alert-info">
            Processing student QR code...
        </div>
    `;


    fetch("process_borrow.php", {

        method: "POST",

        headers: {
            "Content-Type":
                "application/x-www-form-urlencoded"
        },

        body:
            "action=student&qr_code="
            + encodeURIComponent(decodedText)

    })

    .then(response => response.json())

    .then(data => {

        if (data.success) {

            document.getElementById(
                "student_id"
            ).value = data.student.student_id;


            document.getElementById(
                "student-result"
            ).innerHTML = `

                <div class="alert alert-success">

                    <strong>✓ Student Verified</strong>

                    <hr>

                    <p class="mb-1">
                        <strong>Name:</strong>
                        ${data.student.full_name}
                    </p>

                    <p class="mb-1">
                        <strong>Student Number:</strong>
                        ${data.student.student_number}
                    </p>

                    <p class="mb-0">
                        <strong>Course:</strong>
                        ${data.student.course}
                    </p>

                </div>

            `;


            document.getElementById(
                "student-info"
            ).innerHTML = `

                <h6>👨‍🎓 Student</h6>

                <p class="mb-1">
                    <strong>Name:</strong>
                    ${data.student.full_name}
                </p>

                <p class="mb-1">
                    <strong>Student No:</strong>
                    ${data.student.student_number}
                </p>

                <p class="mb-0">
                    <strong>Course:</strong>
                    ${data.student.course}
                </p>

            `;


            checkBorrowButton();

        } else {

            document.getElementById(
                "student-result"
            ).innerHTML = `

                <div class="alert alert-danger">

                    <strong>✗ Invalid Student QR</strong>

                    <hr>

                    ${data.message}

                </div>

            `;

            scannedStudent = false;
        }

    })

    .catch(error => {

        console.error(error);

        document.getElementById(
            "student-result"
        ).innerHTML = `

            <div class="alert alert-danger">

                System error while reading student QR.

            </div>

        `;

        scannedStudent = false;

    });

}


/* =========================================================
   BOOK QR SCAN
   ========================================================= */

function onBookScan(decodedText) {

    if (scannedBook) {
        return;
    }

    scannedBook = true;


    document.getElementById(
        "book-result"
    ).innerHTML = `

        <div class="alert alert-info">

            Processing book QR code...

        </div>

    `;


    fetch("process_borrow.php", {

        method: "POST",

        headers: {
            "Content-Type":
                "application/x-www-form-urlencoded"
        },

        body:
            "action=book&qr_code="
            + encodeURIComponent(decodedText)

    })

    .then(response => response.json())

    .then(data => {

        if (data.success) {

            document.getElementById(
                "book_id"
            ).value = data.book.book_id;


            document.getElementById(
                "book-result"
            ).innerHTML = `

                <div class="alert alert-success">

                    <strong>✓ Book Verified</strong>

                    <hr>

                    <p class="mb-1">
                        <strong>Title:</strong>
                        ${data.book.title}
                    </p>

                    <p class="mb-1">
                        <strong>Accession:</strong>
                        ${data.book.accession_number}
                    </p>

                    <p class="mb-0">
                        <strong>Available:</strong>
                        ${data.book.available_quantity}
                    </p>

                </div>

            `;


            document.getElementById(
                "book-info"
            ).innerHTML = `

                <h6>📚 Book</h6>

                <p class="mb-1">
                    <strong>Title:</strong>
                    ${data.book.title}
                </p>

                <p class="mb-1">
                    <strong>Accession:</strong>
                    ${data.book.accession_number}
                </p>

                <p class="mb-0">
                    <strong>Available:</strong>
                    ${data.book.available_quantity}
                </p>

            `;


            checkBorrowButton();

        } else {

            document.getElementById(
                "book-result"
            ).innerHTML = `

                <div class="alert alert-danger">

                    <strong>✗ Invalid Book QR</strong>

                    <hr>

                    ${data.message}

                </div>

            `;

            scannedBook = false;
        }

    })

    .catch(error => {

        console.error(error);

        document.getElementById(
            "book-result"
        ).innerHTML = `

            <div class="alert alert-danger">

                System error while reading book QR.

            </div>

        `;

        scannedBook = false;

    });

}


/* =========================================================
   CREATE STUDENT SCANNER
   ========================================================= */

studentScanner =
    new Html5QrcodeScanner(

        "student-reader",

        {
            fps: 10,

            qrbox: {
                width: 250,
                height: 250
            }
        },

        false
    );


studentScanner.render(
    onStudentScan
);


/* =========================================================
   CREATE BOOK SCANNER
   ========================================================= */

bookScanner =
    new Html5QrcodeScanner(

        "book-reader",

        {
            fps: 10,

            qrbox: {
                width: 250,
                height: 250
            }
        },

        false
    );


bookScanner.render(
    onBookScan
);

</script>


<?php require_once "../includes/footer.php"; ?>