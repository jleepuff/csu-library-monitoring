<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {

    header("Location: ../login.php");

    exit();

}

?>

<?php require_once "../includes/header.php"; ?>

<?php require_once "../includes/sidebar.php"; ?>


<div class="main-content">


    <!-- =========================
         PAGE HEADER
    ========================= -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2>
                📷 Library Entry QR Scanner
            </h2>

            <p class="text-muted">
                Scan the student's QR code to record library entry.
            </p>

        </div>

    </div>


    <!-- =========================
         SCANNER
    ========================= -->

    <div class="row g-4">


        <!-- CAMERA -->

        <div class="col-md-7">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        Scan Student QR Code
                    </h5>

                    <p class="text-muted">

                        Position the student's QR code
                        inside the scanner.

                    </p>


                    <div
                        id="reader"
                        style="width: 100%;"
                    ></div>

                </div>

            </div>

        </div>


        <!-- RESULT -->

        <div class="col-md-5">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5>
                        Scan Result
                    </h5>

                    <hr>


                    <div id="result">

                        <div
                            class="text-center text-muted py-4"
                        >

                            <div
                                style="font-size: 45px;"
                            >
                                👨‍🎓
                            </div>

                            <p>
                                Waiting for QR code scan...
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


</div>


<!-- =========================
     HTML5 QR CODE LIBRARY
========================= -->

<script
    src="https://unpkg.com/html5-qrcode"
></script>


<script>

/* =========================
   SCAN CONTROL
========================= */

let isProcessing = false;


/* =========================
   QR SCAN SUCCESS
========================= */

function onScanSuccess(decodedText) {


    if (isProcessing) {

        return;

    }


    isProcessing = true;


    document.getElementById(
        "result"
    ).innerHTML = `

        <div class="alert alert-info">

            <strong>
                Processing QR Code...
            </strong>

            <br>

            Please wait.

        </div>

    `;


    /* =========================
       SEND QR TO PHP
    ========================= */

    fetch(
        "process_entry.php",
        {

            method: "POST",

            headers: {

                "Content-Type":
                "application/x-www-form-urlencoded"

            },

            body:
                "qr_code="
                +
                encodeURIComponent(decodedText)

        }

    )


    .then(response => {

        return response.json();

    })


    .then(data => {


        /* =========================
           SUCCESS
        ========================= */

        if (data.success) {


            document.getElementById(
                "result"
            ).innerHTML = `

                <div class="alert alert-success">

                    <h4>
                        ✓ Entry Recorded
                    </h4>

                    <hr>

                    <p>

                        <strong>
                            Name:
                        </strong>

                        ${escapeHtml(
                            data.student.full_name
                        )}

                    </p>


                    <p>

                        <strong>
                            Student Number:
                        </strong>

                        ${escapeHtml(
                            data.student.student_number
                        )}

                    </p>


                    <p>

                        <strong>
                            Course:
                        </strong>

                        ${escapeHtml(
                            data.student.course
                        )}

                    </p>


                    <p>

                        <strong>
                            Year Level:
                        </strong>

                        ${escapeHtml(
                            data.student.year_level
                        )}

                    </p>


                    <div class="mt-3">

                        <strong>
                            ✓ Library entry recorded successfully.
                        </strong>

                    </div>

                </div>

            `;


        }


        /* =========================
           ERROR
        ========================= */

        else {


            document.getElementById(
                "result"
            ).innerHTML = `

                <div class="alert alert-danger">

                    <h5>
                        ✗ Scan Failed
                    </h5>

                    <p class="mb-0">

                        ${escapeHtml(
                            data.message
                        )}

                    </p>

                </div>

            `;

        }


        /* =========================
           ALLOW NEXT SCAN
        ========================= */

        setTimeout(

            () => {

                isProcessing = false;

            },

            3000

        );


    })


    /* =========================
       FETCH ERROR
    ========================= */

    .catch(error => {


        console.error(error);


        document.getElementById(
            "result"
        ).innerHTML = `

            <div class="alert alert-danger">

                <h5>
                    ✗ System Error
                </h5>

                <p>
                    Unable to communicate with
                    the server.
                </p>

            </div>

        `;


        isProcessing = false;

    });

}


/* =========================
   ESCAPE HTML
========================= */

function escapeHtml(text) {


    if (
        text === null ||
        text === undefined
    ) {

        return "";

    }


    return String(text)

        .replace(
            /&/g,
            "&amp;"
        )

        .replace(
            /</g,
            "&lt;"
        )

        .replace(
            />/g,
            "&gt;"
        )

        .replace(
            /"/g,
            "&quot;"
        )

        .replace(
            /'/g,
            "&#039;"
        );

}


/* =========================
   START QR SCANNER
========================= */

const html5QrCode =
    new Html5QrcodeScanner(

        "reader",

        {

            fps: 10,

            qrbox: {

                width: 250,

                height: 250

            }

        },

        false

    );


html5QrCode.render(
    onScanSuccess
);

</script>


<?php require_once "../includes/footer.php"; ?>