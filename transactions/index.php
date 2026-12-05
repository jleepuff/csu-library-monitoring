<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* Get all transactions */

$transactions = $conn->query("
    SELECT
        transactions.transaction_id,
        transactions.borrow_date,
        transactions.return_date,
        transactions.status,

        students.student_number,
        students.full_name,

        books.accession_number,
        books.title

    FROM transactions

    INNER JOIN students
        ON transactions.student_id = students.student_id

    INNER JOIN books
        ON transactions.book_id = books.book_id

    ORDER BY transactions.transaction_id DESC
");

?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>Transaction History</h2>

            <p class="text-muted">
                View all book borrowing and return transactions.
            </p>

        </div>

        <div>

            <a
                href="borrow.php"
                class="btn btn-primary"
            >
                📚 Borrow Book
            </a>

            <a
                href="return.php"
                class="btn btn-success"
            >
                ↩ Return Book
            </a>

        </div>

    </div>


    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>
                                ID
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

                            <th>
                                Return Date
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (
                            $transactions &&
                            $transactions->num_rows > 0
                        ): ?>


                            <?php while (
                                $transaction =
                                $transactions->fetch_assoc()
                            ): ?>

                                <tr>

                                    <td>

                                        #<?php
                                        echo $transaction[
                                            "transaction_id"
                                        ];
                                        ?>

                                    </td>


                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $transaction[
                                                    "full_name"
                                                ]
                                            );
                                            ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?php
                                            echo htmlspecialchars(
                                                $transaction[
                                                    "student_number"
                                                ]
                                            );
                                            ?>

                                        </small>

                                    </td>


                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $transaction[
                                                    "title"
                                                ]
                                            );
                                            ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?php
                                            echo htmlspecialchars(
                                                $transaction[
                                                    "accession_number"
                                                ]
                                            );
                                            ?>

                                        </small>

                                    </td>


                                    <td>

                                        <?php
                                        echo date(
                                            "M d, Y h:i A",
                                            strtotime(
                                                $transaction[
                                                    "borrow_date"
                                                ]
                                            )
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        <?php if (
                                            $transaction[
                                                "return_date"
                                            ]
                                        ): ?>

                                            <?php
                                            echo date(
                                                "M d, Y h:i A",
                                                strtotime(
                                                    $transaction[
                                                        "return_date"
                                                    ]
                                                )
                                            );
                                            ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Not returned
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?php

                                        $status =
                                            $transaction["status"];

                                        if ($status === "Borrowed"):

                                        ?>

                                            <span
                                                class="badge bg-warning text-dark"
                                            >
                                                Borrowed
                                            </span>


                                        <?php elseif (
                                            $status === "Returned"
                                        ): ?>

                                            <span
                                                class="badge bg-success"
                                            >
                                                Returned
                                            </span>


                                        <?php else: ?>

                                            <span
                                                class="badge bg-danger"
                                            >
                                                <?php
                                                echo htmlspecialchars(
                                                    $status
                                                );
                                                ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center text-muted py-4"
                                >

                                    No transactions found.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<?php require_once "../includes/footer.php"; ?>