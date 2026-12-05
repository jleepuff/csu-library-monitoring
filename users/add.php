<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   CHECK ADMIN ACCESS
   ========================================================= */

$current_user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT role
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $current_user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../logout.php");
    exit();
}

$current_user = $result->fetch_assoc();


if ($current_user["role"] !== "Admin") {

    header("Location: index.php");
    exit();

}


/* =========================================================
   VARIABLES
   ========================================================= */

$full_name = "";
$username = "";
$role = "Librarian";
$status = "Active";

$error = "";


/* =========================================================
   PROCESS FORM
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $role = $_POST["role"] ?? "Librarian";
    $status = $_POST["status"] ?? "Active";


    /* -----------------------------------------
       Validate Full Name
       ----------------------------------------- */

    if ($full_name === "") {

        $error = "Please enter the user's full name.";

    }


    /* -----------------------------------------
       Validate Username
       ----------------------------------------- */

    elseif ($username === "") {

        $error = "Please enter a username.";

    }


    /* -----------------------------------------
       Validate Username Length
       ----------------------------------------- */

    elseif (strlen($username) < 4) {

        $error = "Username must contain at least 4 characters.";

    }


    /* -----------------------------------------
       Validate Password
       ----------------------------------------- */

    elseif ($password === "") {

        $error = "Please enter a password.";

    }


    elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    }


    /* -----------------------------------------
       Confirm Password
       ----------------------------------------- */

    elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    }


    /* -----------------------------------------
       Validate Role
       ----------------------------------------- */

    elseif (
        $role !== "Admin" &&
        $role !== "Librarian"
    ) {

        $error = "Invalid user role.";

    }


    /* -----------------------------------------
       Validate Status
       ----------------------------------------- */

    elseif (
        $status !== "Active" &&
        $status !== "Inactive"
    ) {

        $error = "Invalid user status.";

    }


    /* -----------------------------------------
       Check Username
       ----------------------------------------- */

    else {

        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $check->bind_param(
            "s",
            $username
        );

        $check->execute();

        $check_result = $check->get_result();


        if ($check_result->num_rows > 0) {

            $error = "Username already exists.";

        }


        $check->close();

    }


    /* =====================================================
       INSERT USER
       ===================================================== */

    if ($error === "") {


        /*
        -----------------------------------------------------
        Hash password securely
        -----------------------------------------------------
        */

        $hashed_password =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );


        $insert = $conn->prepare("
            INSERT INTO users
            (
                full_name,
                username,
                password,
                role,
                status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?
            )
        ");


        $insert->bind_param(
            "sssss",
            $full_name,
            $username,
            $hashed_password,
            $role,
            $status
        );


        if ($insert->execute()) {

            header(
                "Location: index.php?success=user_added"
            );

            exit();

        }


        else {

            $error =
                "Failed to create user account.";

        }


        $insert->close();

    }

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
                Add User
            </h2>

            <p class="text-muted mb-0">
                Create a new administrator or librarian account.
            </p>

        </div>


        <a
            href="index.php"
            class="btn btn-secondary"
        >

            ← Back to Users

        </a>

    </div>



    <!-- =====================================================
         ERROR MESSAGE
         ===================================================== -->

    <?php if ($error !== ""): ?>

        <div class="alert alert-danger">

            <strong>
                Error:
            </strong>

            <?php
            echo htmlspecialchars($error);
            ?>

        </div>

    <?php endif; ?>



    <!-- =====================================================
         ADD USER FORM
         ===================================================== -->

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card shadow-sm border-0">

                <div class="card-header">

                    <h5 class="mb-0">
                        User Account Information
                    </h5>

                </div>


                <div class="card-body">

                    <form
                        method="POST"
                        autocomplete="off"
                    >


                        <!-- FULL NAME -->

                        <div class="mb-3">

                            <label
                                class="form-label"
                            >

                                Full Name
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="full_name"
                                class="form-control"
                                maxlength="100"
                                value="<?php echo htmlspecialchars($full_name); ?>"
                                placeholder="Enter full name"
                                required
                            >

                        </div>



                        <!-- USERNAME -->

                        <div class="mb-3">

                            <label
                                class="form-label"
                            >

                                Username
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                maxlength="50"
                                value="<?php echo htmlspecialchars($username); ?>"
                                placeholder="Enter username"
                                required
                            >

                            <small class="text-muted">

                                Username must contain at least
                                4 characters.

                            </small>

                        </div>



                        <!-- PASSWORD -->

                        <div class="mb-3">

                            <label
                                class="form-label"
                            >

                                Password
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                minlength="6"
                                placeholder="Enter password"
                                required
                            >

                            <small class="text-muted">

                                Password must contain at least
                                6 characters.

                            </small>

                        </div>



                        <!-- CONFIRM PASSWORD -->

                        <div class="mb-3">

                            <label
                                class="form-label"
                            >

                                Confirm Password
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="password"
                                name="confirm_password"
                                class="form-control"
                                minlength="6"
                                placeholder="Re-enter password"
                                required
                            >

                        </div>



                        <!-- ROLE -->

                        <div class="mb-3">

                            <label
                                class="form-label"
                            >

                                User Role
                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="role"
                                class="form-select"
                                required
                            >

                                <option
                                    value="Librarian"
                                    <?php
                                    echo (
                                        $role === "Librarian"
                                        ? "selected"
                                        : ""
                                    );
                                    ?>
                                >
                                    Librarian
                                </option>

                                <option
                                    value="Admin"
                                    <?php
                                    echo (
                                        $role === "Admin"
                                        ? "selected"
                                        : ""
                                    );
                                    ?>
                                >
                                    Administrator
                                </option>

                            </select>

                            <small class="text-muted">

                                Administrators have access to
                                user management and system backup.

                            </small>

                        </div>



                        <!-- STATUS -->

                        <div class="mb-4">

                            <label
                                class="form-label"
                            >

                                Account Status
                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="status"
                                class="form-select"
                                required
                            >

                                <option
                                    value="Active"
                                    <?php
                                    echo (
                                        $status === "Active"
                                        ? "selected"
                                        : ""
                                    );
                                    ?>
                                >
                                    Active
                                </option>

                                <option
                                    value="Inactive"
                                    <?php
                                    echo (
                                        $status === "Inactive"
                                        ? "selected"
                                        : ""
                                    );
                                    ?>
                                >
                                    Inactive
                                </option>

                            </select>

                        </div>



                        <!-- BUTTONS -->

                        <div class="d-flex gap-2">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                ✓ Create User

                            </button>


                            <a
                                href="index.php"
                                class="btn btn-light"
                            >

                                Cancel

                            </a>

                        </div>


                    </form>

                </div>

            </div>



            <!-- =================================================
                 SECURITY NOTICE
                 ================================================= -->

            <div class="alert alert-info mt-4">

                <strong>
                    🔐 Security:
                </strong>

                User passwords are stored using secure
                password hashing rather than plain text.

            </div>


        </div>

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>