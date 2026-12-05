<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   FILTER VALUES
   ========================================================= */

$student_id = isset($_GET["student_id"])
    ? intval($_GET["student_id"])
    : 0;

$book_id = isset($_GET["book_id"])
    ? intval($_GET["book_id"])
    : 0;

$status = isset($_GET["status"])
    ? trim($_GET["status"])
    : "";

$date_from = isset($_GET["date_from"])
    ? trim($_GET["date_from"])
    : "";

$date_to = isset($_GET["date_to"])
    ? trim($_GET["date_to"])
    : "";


/* =========================================================
   BUILD QUERY
   ========================================================= */

$sql = "
    SELECT
        t.transaction_id,
        t.borrow_date,
        t.return_date,
        t.status,

        s.student_number,
        s.full_name,

        b.accession_number,
        b.title

    FROM transactions t

    INNER JOIN students s
        ON t.student_id = s.student_id

    INNER JOIN books b
        ON t.book_id = b.book_id

    WHERE 1=1
";


$params = [];
$types = "";


/* Student */

if ($student_id > 0) {

    $sql .= " AND t.student_id = ? ";

    $params[] = $student_id;
    $types .= "i";
}


/* Book */

if ($book_id > 0) {

    $sql .= " AND t.book_id = ? ";

    $params[] = $book_id;
    $types .= "i";
}


/* Status */

if ($status !== "") {

    $sql .= " AND t.status = ? ";

    $params[] = $status;
    $types .= "s";
}


/* Date From */

if ($date_from !== "") {

    $sql .= " AND DATE(t.borrow_date) >= ? ";

    $params[] = $date_from;
    $types .= "s";
}


/* Date To */

if ($date_to !== "") {

    $sql .= " AND DATE(t.borrow_date) <= ? ";

    $params[] = $date_to;
    $types .= "s";
}


$sql .= "
    ORDER BY t.borrow_date DESC
";


/* =========================================================
   EXECUTE
   ========================================================= */

$stmt = $conn->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$result = $stmt->get_result();


/* =========================================================
   REPORT INFORMATION
   ========================================================= */

$total_records = $result->num_rows;

$report_date = date("F d, Y");

?>


<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
CSU Library Transaction Report
</title>


<style>

* {
    box-sizing: border-box;
}


body {

    font-family: Arial, Helvetica, sans-serif;

    background: #f5f5f5;

    margin: 0;

    padding: 30px;

    color: #222;

}


.report-container {

    max-width: 1100px;

    margin: auto;

    background: white;

    padding: 40px;

    box-shadow: 0 2px 10px rgba(0,0,0,0.08);

}


.header {

    text-align: center;

    border-bottom: 2px solid #222;

    padding-bottom: 20px;

    margin-bottom: 25px;

}


.header h1 {

    margin: 0;

    font-size: 25px;

}


.header h2 {

    margin: 6px 0;

    font-size: 20px;

}


.header p {

    margin: 4px 0;

    color: #555;

}


.report-info {

    display: flex;

    justify-content: space-between;

    margin-bottom: 20px;

    font-size: 14px;

}


table {

    width: 100%;

    border-collapse: collapse;

}


th,
td {

    border: 1px solid #ccc;

    padding: 10px;

    font-size: 13px;

}


th {

    background: #222;

    color: white;

    text-align: left;

}


tr:nth-child(even) {

    background: #f7f7f7;

}


.status {

    font-weight: bold;

}


.borrowed {

    color: #b26a00;

}


.returned {

    color: #198754;

}


.no-records {

    text-align: center;

    padding: 30px;

    color: #777;

}


.footer {

    margin-top: 35px;

    display: flex;

    justify-content: space-between;

    font-size: 13px;

}


.print-button {

    position: fixed;

    top: 20px;

    right: 20px;

    background: #198754;

    color: white;

    border: none;

    padding: 10px 18px;

    border-radius: 5px;

    cursor: pointer;

    font-size: 14px;

}


.back-button {

    position: fixed;

    top: 20px;

    left: 20px;

    background: #555;

    color: white;

    text-decoration: none;

    padding: 10px 18px;

    border-radius: 5px;

    font-size: 14px;

}


@media print {

    body {

        background: white;

        padding: 0;

    }


    .report-container {

        box-shadow: none;

        max-width: none;

        padding: 20px;

    }


    .print-button,
    .back-button {

        display: none;

    }


    @page {

        size: A4 landscape;

        margin: 15mm;

    }

}

</style>

</head>


<body>


<a
    href="transactions_report.php"
    class="back-button"
>
    ← Back
</a>


<button
    onclick="window.print()"
    class="print-button"
>
    🖨️ Print Report
</button>


<div class="report-container">


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="header">

        <h1>
            COTABATO STATE UNIVERSITY
        </h1>

        <h2>
            UNIVERSITY LIBRARY
        </h2>

        <p>
            Library Entry and Book Usage Monitoring System
        </p>

        <p>
            Transaction Report
        </p>

    </div>


    <!-- =====================================================
         REPORT INFORMATION
         ===================================================== -->

    <div class="report-info">

        <div>

            <strong>
                Report Date:
            </strong>

            <?php echo $report_date; ?>

        </div>


        <div>

            <strong>
                Total Records:
            </strong>

            <?php echo $total_records; ?>

        </div>

    </div>


    <!-- =====================================================
         TRANSACTION TABLE
         ===================================================== -->

    <table>

        <thead>

            <tr>

                <th>
                    #
                </th>

                <th>
                    Student Number
                </th>

                <th>
                    Student Name
                </th>

                <th>
                    Accession Number
                </th>

                <th>
                    Book Title
                </th>

                <th>
                    Borrow Date
                </th>

                <th>
                    Return Date
                </th>

                <th>
                    Status
                </th>

            </tr>

        </thead>


        <tbody>


        <?php if ($result->num_rows > 0): ?>


            <?php $counter = 1; ?>


            <?php while ($row = $result->fetch_assoc()): ?>


                <tr>

                    <td>

                        <?php
                        echo $counter++;
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row["student_number"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row["full_name"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row["accession_number"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row["title"]
                        );
                        ?>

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


                    <td>

                        <?php

                        if (
                            !empty(
                                $row["return_date"]
                            )
                        ) {

                            echo date(
                                "M d, Y h:i A",
                                strtotime(
                                    $row["return_date"]
                                )
                            );

                        } else {

                            echo "Not returned";

                        }

                        ?>

                    </td>


                    <td>

                        <?php

                        if (
                            $row["status"] ===
                            "Borrowed"
                        ) {

                            echo '<span class="status borrowed">
                                    Borrowed
                                  </span>';

                        } else {

                            echo '<span class="status returned">
                                    Returned
                                  </span>';

                        }

                        ?>

                    </td>

                </tr>


            <?php endwhile; ?>


        <?php else: ?>


            <tr>

                <td
                    colspan="8"
                    class="no-records"
                >

                    No transaction records found.

                </td>

            </tr>


        <?php endif; ?>


        </tbody>

    </table>


    <!-- =====================================================
         FOOTER
         ===================================================== -->

    <div class="footer">

        <div>

            Prepared by:
            __________________________

        </div>


        <div>

            Librarian:
            __________________________

        </div>

    </div>


</div>


</body>

</html>