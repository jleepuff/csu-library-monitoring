<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   GET CURRENT USER
   ========================================================= */

$current_user_id = $_SESSION["user_id"];

$current_user = null;

$stmt = $conn->prepare("
    SELECT
        user_id,
        full_name,
        username,
        role,
        status
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $current_user_id);
$stmt->execute();

$current_result = $stmt->get_result();

if ($current_result->num_rows > 0) {
    $current_user = $current_result->fetch_assoc();
}


/* =========================================================
   SUCCESS / ERROR MESSAGES
   ========================================================= */

$success_message = "";
$error_message = "";


if (isset($_GET["success"])) {

    if ($_GET["success"] === "user_added") {

        $success_message = "User account created successfully.";

    }

    elseif ($_GET["success"] === "user_updated") {

        $success_message = "User account updated successfully.";

    }

    elseif ($_GET["success"] === "status_updated") {

        $success_message = "User account status updated successfully.";

    }

}


if (isset($_GET["error"])) {

    if ($_GET["error"] === "self_disable") {

        $error_message =
            "You cannot disable your own account.";

    }

    elseif ($_GET["error"] === "user_not_found") {

        $error_message =
            "User account not found.";

    }

    elseif ($_GET["error"] === "status_failed") {

        $error_message =
            "Failed to update user status.";

    }

}


/* =========================================================
   USER LIST
   ========================================================= */

$users = $conn->query("
    SELECT
        user_id,
        full_name,
        username,
        role,
        status,
        created_at
    FROM users
    ORDER BY created_at DESC
");


/* =========================================================
   USER COUNTS
   ========================================================= */

$total_users = 0;
$active_users = 0;
$inactive_users = 0;
$admin_users = 0;
$librarian_users = 0;


$count_result = $conn->query("
    SELECT
        COUNT(*) AS total_users,
        SUM(status = 'Active') AS active_users,
        SUM(status = 'Inactive') AS inactive_users,
        SUM(role = 'Admin') AS admin_users,
        SUM(role = 'Librarian') AS librarian_users
    FROM users
");


if ($count_result) {

    $counts = $count_result->fetch_assoc();

    $total_users =
        (int) $counts["total_users"];

    $active_users =
        (int) $counts["active_users"];

    $inactive_users =
        (int) $counts["inactive_users"];

    $admin_users =
        (int) $counts["admin_users"];

    $librarian_users =
        (int) $counts["librarian_users"];
}

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- =====================================================
         PAGE HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                User Management
            </h2>

            <p class="text-muted mb-0">
                Manage administrator and librarian accounts.
            </p>

        </div>


        <?php if (
            $current_user &&
            $current_user["role"] === "Admin"
        ): ?>

            <a
                href="add.php"
                class="btn btn-primary"
            >

                + Add User

            </a>

        <?php endif; ?>

    </div>



    <!-- =====================================================
         SUCCESS MESSAGE
         ===================================================== -->

    <?php if ($success_message !== ""): ?>

        <div
            class="alert alert-success alert-dismissible fade show"
            role="alert"
        >

            <strong>✓ Success:</strong>

            <?php
            echo htmlspecialchars($success_message);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>



    <!-- =====================================================
         ERROR MESSAGE
         ===================================================== -->

    <?php if ($error_message !== ""): ?>

        <div
            class="alert alert-danger alert-dismissible fade show"
            role="alert"
        >

            <strong>✗ Error:</strong>

            <?php
            echo htmlspecialchars($error_message);
            ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>



    <!-- =====================================================
         SUMMARY CARDS
         ===================================================== -->

    <div class="row g-4 mb-4">


        <!-- TOTAL USERS -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Total Users
                    </small>

                    <h2 class="fw-bold mt-2 mb-0">

                        <?php
                        echo number_format($total_users);
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- ACTIVE USERS -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Active Users
                    </small>

                    <h2 class="fw-bold mt-2 mb-0">

                        <?php
                        echo number_format($active_users);
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- ADMIN -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Administrators
                    </small>

                    <h2 class="fw-bold mt-2 mb-0">

                        <?php
                        echo number_format($admin_users);
                        ?>

                    </h2>

                </div>

            </div>

        </div>


        <!-- LIBRARIANS -->

        <div class="col-md-6 col-xl-3">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Librarians
                    </small>

                    <h2 class="fw-bold mt-2 mb-0">

                        <?php
                        echo number_format($librarian_users);
                        ?>

                    </h2>

                </div>

            </div>

        </div>


    </div>



    <!-- =====================================================
         USER TABLE
         ===================================================== -->

    <div class="card shadow-sm border-0">

        <div class="card-body">


            <div class="d-flex justify-content-between align-items-center mb-3">

                <div>

                    <h5 class="mb-1">
                        System Users
                    </h5>

                    <small class="text-muted">
                        Authorized accounts with access to the system.
                    </small>

                </div>


                <span class="badge bg-secondary">

                    <?php
                    echo number_format($total_users);
                    ?>

                    user(s)

                </span>

            </div>



            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                Full Name
                            </th>

                            <th>
                                Username
                            </th>

                            <th>
                                Role
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Created
                            </th>

                            <?php if (
                                $current_user &&
                                $current_user["role"] === "Admin"
                            ): ?>

                                <th>
                                    Action
                                </th>

                            <?php endif; ?>

                        </tr>

                    </thead>



                    <tbody>


                        <?php if (
                            $users &&
                            $users->num_rows > 0
                        ): ?>


                            <?php $counter = 1; ?>


                            <?php while (
                                $user = $users->fetch_assoc()
                            ): ?>


                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?php
                                        echo $counter++;
                                        ?>

                                    </td>



                                    <!-- FULL NAME -->

                                    <td>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $user["full_name"]
                                            );
                                            ?>

                                        </strong>


                                        <?php if (
                                            $user["user_id"] ==
                                            $current_user_id
                                        ): ?>

                                            <span
                                                class="badge bg-info text-dark ms-1"
                                            >

                                                You

                                            </span>

                                        <?php endif; ?>

                                    </td>



                                    <!-- USERNAME -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $user["username"]
                                        );
                                        ?>

                                    </td>



                                    <!-- ROLE -->

                                    <td>

                                        <?php

                                        if (
                                            $user["role"] === "Admin"
                                        ):

                                        ?>

                                            <span
                                                class="badge bg-primary"
                                            >

                                                Admin

                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="badge bg-secondary"
                                            >

                                                Librarian

                                            </span>

                                        <?php endif; ?>

                                    </td>



                                    <!-- STATUS -->

                                    <td>

                                        <?php

                                        if (
                                            $user["status"] === "Active"
                                        ):

                                        ?>

                                            <span
                                                class="badge bg-success"
                                            >

                                                Active

                                            </span>

                                        <?php else: ?>

                                            <span
                                                class="badge bg-danger"
                                            >

                                                Inactive

                                            </span>

                                        <?php endif; ?>

                                    </td>



                                    <!-- CREATED -->

                                    <td>

                                        <small>

                                            <?php
                                            echo date(
                                                "M d, Y",
                                                strtotime(
                                                    $user["created_at"]
                                                )
                                            );
                                            ?>

                                        </small>

                                    </td>



                                    <!-- ACTIONS -->

                                    <?php if (
                                        $current_user &&
                                        $current_user["role"] === "Admin"
                                    ): ?>

                                        <td>


                                            <!-- EDIT -->

                                            <a
                                                href="edit.php?id=<?php echo $user["user_id"]; ?>"
                                                class="btn btn-sm btn-outline-primary"
                                            >

                                                Edit

                                            </a>



                                            <?php

                                            /*
                                            -------------------------------------------------
                                            Do not show status button for current user
                                            -------------------------------------------------
                                            */

                                            if (
                                                $user["user_id"] !=
                                                $current_user_id
                                            ):

                                            ?>


                                                <?php

                                                if (
                                                    $user["status"] === "Active"
                                                ):

                                                ?>

                                                    <!-- DISABLE -->

                                                    <a
                                                        href="delete.php?id=<?php echo $user["user_id"]; ?>"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Are you sure you want to disable this user account?');"
                                                    >

                                                        Disable

                                                    </a>


                                                <?php else: ?>


                                                    <!-- ACTIVATE -->

                                                    <a
                                                        href="delete.php?id=<?php echo $user["user_id"]; ?>"
                                                        class="btn btn-sm btn-outline-success"
                                                        onclick="return confirm('Are you sure you want to activate this user account?');"
                                                    >

                                                        Activate

                                                    </a>


                                                <?php endif; ?>


                                            <?php endif; ?>


                                        </td>

                                    <?php endif; ?>


                                </tr>


                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center py-5"
                                >

                                    <div
                                        style="font-size:45px;"
                                    >

                                        👤

                                    </div>


                                    <h5 class="mt-3">

                                        No users found

                                    </h5>


                                    <p class="text-muted mb-0">

                                        There are currently no
                                        system users.

                                    </p>

                                </td>

                            </tr>


                        <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>



    <!-- =====================================================
         ACCESS CONTROL NOTICE
         ===================================================== -->

    <div class="alert alert-info mt-4">

        <strong>
            🔐 Access Control:
        </strong>

        Only administrators can add, edit, disable,
        or activate user accounts. User accounts are
        not permanently deleted so that account records
        can be preserved.

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>