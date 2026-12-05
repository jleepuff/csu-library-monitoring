
<?php

session_start();

require_once "../config/database.php";


/* =====================================================
   CHECK LOGIN
   ===================================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =====================================================
   CHECK BOOK ID
   ===================================================== */

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    $_SESSION["delete_message"] = "Invalid book ID.";
    $_SESSION["delete_type"] = "danger";

    header("Location: index.php");
    exit();
}

$book_id = intval($_GET["id"]);


/* =====================================================
   CHECK IF BOOK EXISTS
   ===================================================== */

$stmt = $conn->prepare("
    SELECT book_id, title
    FROM books
    WHERE book_id = ?
");

if (!$stmt) {
    $_SESSION["delete_message"] = "Database error while checking the book.";
    $_SESSION["delete_type"] = "danger";

    header("Location: index.php");
    exit();
}

$stmt->bind_param("i", $book_id);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();

$stmt->close();


if (!$book) {
    $_SESSION["delete_message"] = "Book not found.";
    $_SESSION["delete_type"] = "danger";

    header("Location: index.php");
    exit();
}


/* =====================================================
   CHECK EXISTING TRANSACTIONS
   ===================================================== */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM transactions
    WHERE book_id = ?
");

if (!$stmt) {
    $_SESSION["delete_message"] = "Database error while checking book transactions.";
    $_SESSION["delete_type"] = "danger";

    header("Location: index.php");
    exit();
}

$stmt->bind_param("i", $book_id);
$stmt->execute();

$transaction_result = $stmt->get_result();
$transaction_data = $transaction_result->fetch_assoc();

$stmt->close();


/* =====================================================
   PREVENT DELETING BOOKS WITH TRANSACTION HISTORY
   ===================================================== */

if ($transaction_data["total"] > 0) {

    $_SESSION["delete_message"] =
        "Cannot delete this book because it has existing borrowing or return records.";

    $_SESSION["delete_type"] = "warning";

    header("Location: index.php");
    exit();
}


/* =====================================================
   DELETE BOOK
   ===================================================== */

$stmt = $conn->prepare("
    DELETE FROM books
    WHERE book_id = ?
");

if (!$stmt) {
    $_SESSION["delete_message"] = "Database error while deleting the book.";
    $_SESSION["delete_type"] = "danger";

    header("Location: index.php");
    exit();
}

$stmt->bind_param("i", $book_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {

        $_SESSION["delete_message"] =
            "Book \"" . $book["title"] . "\" was successfully deleted.";

        $_SESSION["delete_type"] = "success";

    } else {

        $_SESSION["delete_message"] = "No book was deleted.";

        $_SESSION["delete_type"] = "warning";
    }

} else {

    $_SESSION["delete_message"] =
        "Unable to delete the book. It may be connected to another database record.";

    $_SESSION["delete_type"] = "danger";
}

$stmt->close();


/* =====================================================
   REDIRECT BACK TO BOOKS
   ===================================================== */

header("Location: index.php");
exit();

?>
