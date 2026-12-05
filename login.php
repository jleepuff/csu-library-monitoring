<?php

session_start();

require_once "config/database.php";

$error = "";


/* =========================================================
   LOGIN PROCESS
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    $username = trim($_POST["username"] ?? "");

    $password = $_POST["password"] ?? "";


    /* -----------------------------------------------------
       Validate input
       ----------------------------------------------------- */

    if ($username === "" || $password === "") {

        $error = "Please enter your username and password.";

    }


    else {


        /* -------------------------------------------------
           Find user by username
           ------------------------------------------------- */

        $stmt = $conn->prepare("
            SELECT
                user_id,
                full_name,
                username,
                password,
                role,
                status
            FROM users
            WHERE username = ?
            LIMIT 1
        ");


        if (!$stmt) {

            $error = "System error. Please try again.";

        }


        else {


            $stmt->bind_param(
                "s",
                $username
            );


            $stmt->execute();


            $result = $stmt->get_result();


            /* ---------------------------------------------
               User not found
               --------------------------------------------- */

            if ($result->num_rows !== 1) {

                $error = "Invalid username or password.";

            }


            else {


                $user = $result->fetch_assoc();


                /* -----------------------------------------
                   Check account status
                   ----------------------------------------- */

                if ($user["status"] !== "Active") {

                    $error =
                        "This account is inactive. Please contact the administrator.";

                }


                /* -----------------------------------------
                   Verify password
                   ----------------------------------------- */

                elseif (
                    !password_verify(
                        $password,
                        $user["password"]
                    )
                ) {

                    $error =
                        "Invalid username or password.";

                }


                /* -----------------------------------------
                   Successful Login
                   ----------------------------------------- */

                else {


                    /*
                    ------------------------------------------------
                    Prevent session fixation
                    ------------------------------------------------
                    */

                    session_regenerate_id(true);


                    /*
                    ------------------------------------------------
                    Store user information
                    ------------------------------------------------
                    */

                    $_SESSION["user_id"] =
                        $user["user_id"];

                    $_SESSION["full_name"] =
                        $user["full_name"];

                    $_SESSION["username"] =
                        $user["username"];

                    $_SESSION["role"] =
                        $user["role"];


                    /*
                    ------------------------------------------------
                    Redirect to dashboard
                    ------------------------------------------------
                    */

                    header(
                        "Location: dashboard.php"
                    );

                    exit();

                }

            }


            $stmt->close();

        }

    }

}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Login - CSU Library Monitoring System
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f4f6f9;

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

        }


        .login-container {

            width: 100%;

            max-width: 420px;

            padding: 20px;

        }


        .login-card {

            background: #ffffff;

            border-radius: 12px;

            padding: 35px;

            box-shadow:
                0 5px 25px
                rgba(0, 0, 0, 0.10);

        }


        .system-title {

            text-align: center;

            margin-bottom: 5px;

            color: #212529;

        }


        .system-subtitle {

            text-align: center;

            color: #6c757d;

            margin-bottom: 30px;

        }


        .form-group {

            margin-bottom: 20px;

        }


        label {

            display: block;

            margin-bottom: 7px;

            font-weight: 600;

        }


        input {

            width: 100%;

            padding: 12px;

            border: 1px solid #ced4da;

            border-radius: 6px;

            font-size: 15px;

        }


        input:focus {

            outline: none;

            border-color: #0d6efd;

            box-shadow:
                0 0 0 3px
                rgba(13, 110, 253, 0.10);

        }


        button {

            width: 100%;

            padding: 12px;

            border: none;

            border-radius: 6px;

            background: #0d6efd;

            color: white;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

        }


        button:hover {

            opacity: 0.9;

        }


        .error {

            background: #f8d7da;

            color: #842029;

            border: 1px solid #f5c2c7;

            padding: 12px;

            border-radius: 6px;

            margin-bottom: 20px;

        }


        .footer-text {

            text-align: center;

            margin-top: 20px;

            color: #6c757d;

            font-size: 13px;

        }

    </style>

</head>


<body>


<div class="login-container">


    <div class="login-card">


        <h2 class="system-title">

            CSU Library Monitoring System

        </h2>


        <p class="system-subtitle">

            User Login

        </p>


        <?php if ($error !== ""): ?>

            <div class="error">

                <?php
                echo htmlspecialchars($error);
                ?>

            </div>

        <?php endif; ?>


        <form method="POST">


            <div class="form-group">

                <label for="username">

                    Username

                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter username"
                    autocomplete="username"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">

                    Password

                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button type="submit">

                Login

            </button>


        </form>


        <div class="footer-text">

            Cotabato State University

        </div>


    </div>


</div>


</body>

</html>