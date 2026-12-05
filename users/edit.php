<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   CHECK CURRENT USER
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


/* =========================================================
   ADMIN ONLY
   ========================================================= */

if ($current_user["role"] !== "Admin") {
    header("Location: index.php");
    exit();
}


/* =========================================================
   GET USER ID
   ========================================================= */

$user_id = isset($_GET["id"])
    ? (int) $_GET["id"]
    : 0;


if ($user_id <= 0) {
    header("Location: index.php");
    exit();
}


/* =========================================================
   GET USER
   ========================================================= */

$get_user = $conn->prepare("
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

$get_user->bind_param("i", $user_id);
$get_user->execute();

$user_result = $get_user->get_result();


if ($user_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}


$user = $user_result->fetch_assoc();


/* =========================================================
   VARIABLES
   ========================================================= */

$full_name = $user["full_name"];
$username = $user["username"];
$role = $user["role"];
$status = $user["status"];

$error = "";


/* =========================================================
   PROCESS UPDATE
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name =
        trim($_POST["full_name"] ?? "");

    $username =
        trim($_POST["username"] ?? "");

    $password =
        $_POST["password"] ?? "";

    $confirm_password =
        $_POST["confirm_password"] ?? "";

    $role =
        $_POST["role"] ?? "Librarian";

    $status =
        $_POST["status"] ?? "Active";


    /* -----------------------------------------
       Full Name
       ----------------------------------------- */

    if ($full_name === "") {

        $error =
            "Please enter the user's full name.";

    }


    /* -----------------------------------------
       Username
       ----------------------------------------- */

    elseif ($username === "") {

        $error =
            "Please enter a username.";

    }


    elseif (strlen($username) < 4) {

        $error =
            "Username must contain at least 4 characters.";

    }


    /* -----------------------------------------
       Password
       ----------------------------------------- */

    elseif (
        $password !== "" &&
        strlen($password) < 6
    ) {

        $error =
            "New password must contain at least 6 characters.";

    }


    elseif (
        $password !== "" &&
        $password !== $confirm_password
    ) {

        $error =
            "Passwords do not match.";

    }


    /* -----------------------------------------
       Role
       ----------------------------------------- */

    elseif (
        $role !== "Admin" &&
        $role !== "Librarian"
    ) {

        $error =
            "Invalid user role.";

    }


    /* -----------------------------------------
       Status
       ----------------------------------------- */

    elseif (
        $status !== "Active" &&
        $status !== "Inactive"
    ) {

        $error =
            "Invalid user status.";

    }


    /* -----------------------------------------
       Protect current Admin
       ----------------------------------------- */

    elseif (
        $user_id == $current_user_id &&
        $role !== "Admin"
    ) {

        $error =
            "You cannot remove the Admin role from your own account.";

    }


    /* -----------------------------------------
       Check username
       ----------------------------------------- */

    else {

        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE username = ?
            AND user_id != ?
            LIMIT 1
        ");

        $check->bind_param(
            "si",
            $username,
            $user_id
        );

        $check->execute();

        $check_result =
            $check->get_result();


        if ($check_result->num_rows > 0) {

            $error =
                "Username already exists.";

        }


        $check->close();

    }


    /* =====================================================
       UPDATE USER
       ===================================================== */

    if ($error === "") {


        /* -----------------------------------------
           Update with new password
           ----------------------------------------- */

        if ($password !== "") {


            $hashed_password =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            $update = $conn->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?,
                    password = ?,
                    role = ?,
                    status = ?
                WHERE user_id = ?
            ");


            $update->bind_param(
                "sssssi",
                $full_name,
                $username,
                $hashed_password,
                $role,
                $status,
                $user_id
            );


        }


        /* -----------------------------------------
           Update without changing password
           ----------------------------------------- */

        else {


            $update = $conn->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?,
                    role = ?,
                    status = ?
                WHERE user_id = ?
            ");


            $update->bind_param(
                "ssssi",
                $full_name,
                $username,
                $role,
                $status,
                $user_id
            );

        }


        if ($update->execute()) {

            header(
                "Location: index.php?success=user_updated"
            );

            exit();

        }


        else {

            $error =
                "Failed to update user account.";

        }


        $update->close();

    }

}

?>


<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                Edit User
            </h2>

            <p class="text-muted mb-0">
                Update user account information and access.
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
         ERROR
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
         FORM
         ===================================================== -->

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card shadow-sm border-0">

                <div class="card-header">

                    <h5 class="mb-0">
                        Account Information
                    </h5>

                </div>


                <div class="card-body">

                    <form
                        method="POST"
                        autocomplete="off"
                    >


                        <!-- FULL NAME -->

                        <div class="mb-3">

                            <label class="form-label">

                                Full Name
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="full_name"
                                class="form-control"
                                maxlength="100"
                                value="<?php echo htmlspecialchars($full_name); ?>"
                                required
                            >

                        </div>



                        <!-- USERNAME -->

                        <div class="mb-3">

                            <label class="form-label">

                                Username
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                maxlength="50"
                                value="<?php echo htmlspecialchars($username); ?>"
                                required
                            >

                        </div>



                        <!-- NEW PASSWORD -->

                        <div class="mb-3">

                            <label class="form-label">

                                New Password

                            </label>

                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                minlength="6"
                                placeholder="Leave blank to keep current password"
                            >

                            <small class="text-muted">

                                Leave this field blank if you
                                do not want to change the password.

                            </small>

                        </div>



                        <!-- CONFIRM PASSWORD -->

                        <div class="mb-3">

                            <label class="form-label">

                                Confirm New Password

                            </label>

                            <input
                                type="password"
                                name="confirm_password"
                                class="form-control"
                                minlength="6"
                                placeholder="Confirm new password"
                            >

                        </div>



                        <!-- ROLE -->

                        <div class="mb-3">

                            <label class="form-label">

                                User Role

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

                        </div>



                        <!-- STATUS -->

                        <div class="mb-4">

                            <label class="form-label">

                                Account Status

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

                                ✓ Save Changes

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



            <div class="alert alert-info mt-4">

                <strong>
                    🔐 Security:
                </strong>

                If you leave the password field blank,
                the existing password will remain unchanged.

            </div>


        </div>

    </div>


</div>


<?php require_once "../includes/footer.php"; ?>