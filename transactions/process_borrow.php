<?php

require_once "../config/database.php";

header("Content-Type: application/json");


/* =========================================================
   CHECK REQUEST
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit();
}


$action = $_POST["action"] ?? "";
$qr_code = trim($_POST["qr_code"] ?? "");


if ($qr_code === "") {

    echo json_encode([
        "success" => false,
        "message" => "QR code not detected."
    ]);

    exit();
}


/* =========================================================
   STUDENT QR
   ========================================================= */

if ($action === "student") {

    $stmt = $conn->prepare("
        SELECT
            student_id,
            student_number,
            full_name,
            course,
            year_level,
            status
        FROM students
        WHERE qr_code = ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "s",
        $qr_code
    );

    $stmt->execute();

    $result = $stmt->get_result();


    if ($result->num_rows === 0) {

        echo json_encode([
            "success" => false,
            "message" => "Student QR Code not found."
        ]);

        exit();
    }


    $student = $result->fetch_assoc();


    if ($student["status"] !== "Active") {

        echo json_encode([
            "success" => false,
            "message" => "Student account is inactive."
        ]);

        exit();
    }


    echo json_encode([

        "success" => true,

        "message" => "Student verified.",

        "student" => [

            "student_id" =>
                $student["student_id"],

            "student_number" =>
                $student["student_number"],

            "full_name" =>
                $student["full_name"],

            "course" =>
                $student["course"],

            "year_level" =>
                $student["year_level"]

        ]

    ]);

    exit();
}


/* =========================================================
   BOOK QR
   ========================================================= */

if ($action === "book") {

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


    if ($result->num_rows === 0) {

        echo json_encode([
            "success" => false,
            "message" => "Book QR Code not found."
        ]);

        exit();
    }


    $book = $result->fetch_assoc();


    if ($book["available_quantity"] <= 0) {

        echo json_encode([
            "success" => false,
            "message" => "This book is currently unavailable."
        ]);

        exit();
    }


    echo json_encode([

        "success" => true,

        "message" => "Book verified.",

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

        ]

    ]);

    exit();
}


/* =========================================================
   INVALID ACTION
   ========================================================= */

echo json_encode([

    "success" => false,

    "message" => "Invalid scan type."

]);

?>