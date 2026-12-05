<?php

require_once "../config/database.php";

session_start();

header("Content-Type: application/json");


/* =========================
   CHECK LOGIN
========================= */

if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit();

}


/* =========================
   CHECK REQUEST
========================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit();

}


$action = $_POST["action"] ?? "";
$qr_code = trim($_POST["qr_code"] ?? "");


/* =========================
   VALIDATE QR
========================= */

if ($action !== "scan") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid scan action."
    ]);

    exit();

}


if ($qr_code === "") {

    echo json_encode([
        "success" => false,
        "message" => "Book QR Code not detected."
    ]);

    exit();

}


/* =========================
   FIND BOOK
========================= */

$stmt = $conn->prepare("

    SELECT

        book_id,
        accession_number,
        title,
        author,
        available_quantity,
        status

    FROM books

    WHERE qr_code = ?

    LIMIT 1

");

$stmt->bind_param(
    "s",
    $qr_code
);

$stmt->execute();

$result = $stmt->get_result();


/* =========================
   BOOK NOT FOUND
========================= */

if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Book QR Code not found."
    ]);

    exit();

}


$book = $result->fetch_assoc();


/* =========================
   FIND ACTIVE BORROW
========================= */

$stmt = $conn->prepare("

    SELECT

        transactions.transaction_id,
        transactions.student_id,
        transactions.book_id,
        transactions.borrow_date,

        students.student_number,
        students.full_name,
        students.course,
        students.year_level

    FROM transactions

    INNER JOIN students
        ON transactions.student_id =
           students.student_id

    WHERE transactions.book_id = ?

    AND transactions.status = 'Borrowed'

    ORDER BY transactions.borrow_date DESC

    LIMIT 1

");

$stmt->bind_param(
    "i",
    $book["book_id"]
);

$stmt->execute();

$result = $stmt->get_result();


/* =========================
   NO ACTIVE BORROW
========================= */

if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "This book has no active borrowing transaction."
    ]);

    exit();

}


$transaction = $result->fetch_assoc();


/* =========================
   FORMAT BORROW DATE
========================= */

$borrow_date = date(
    "M d, Y h:i A",
    strtotime($transaction["borrow_date"])
);


/* =========================
   SUCCESS RESPONSE
========================= */

echo json_encode([

    "success" => true,

    "message" =>
        "Active borrowing transaction found.",

    "book" => [

        "book_id" =>
            $book["book_id"],

        "accession_number" =>
            $book["accession_number"],

        "title" =>
            $book["title"],

        "author" =>
            $book["author"],

        "available_quantity" =>
            $book["available_quantity"],

        "status" =>
            $book["status"]

    ],

    "student" => [

        "student_id" =>
            $transaction["student_id"],

        "student_number" =>
            $transaction["student_number"],

        "full_name" =>
            $transaction["full_name"],

        "course" =>
            $transaction["course"],

        "year_level" =>
            $transaction["year_level"]

    ],

    "transaction" => [

        "transaction_id" =>
            $transaction["transaction_id"],

        "borrow_date" =>
            $borrow_date

    ]

]);

?>