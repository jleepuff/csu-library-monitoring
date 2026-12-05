<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET["id"])) {
    header("Location: index.php");
    exit();
}

$student_id = intval($_GET["id"]);

$stmt = $conn->prepare(
    "SELECT * FROM students WHERE student_id = ?"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Student not found.");
}

$student = $result->fetch_assoc();

require_once "../phpqrcode/qrlib.php";

$qr_folder = "../qrcodes/";

if (!is_dir($qr_folder)) {
    mkdir($qr_folder, 0777, true);
}

// Create the QR code filename
$filename = $qr_folder . "student_" . $student["student_id"] . ".png";

// Generate the QR code if it does not exist
if (!file_exists($filename)) {

    QRcode::png(
        $student["qr_code"],
        $filename,
        QR_ECLEVEL_L,
        8
    );
}
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Student QR Code</h2>
            <p class="text-muted">
                Scan this QR code for library entry monitoring.
            </p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            ← Back to Students
        </a>

    </div>

    <div class="card shadow-sm">

        <div class="card-body text-center">

            <h3>
                <?php echo htmlspecialchars($student["full_name"]); ?>
            </h3>

            <p>
                Student Number:
                <strong>
                    <?php echo htmlspecialchars($student["student_number"]); ?>
                </strong>
            </p>

            <p>
                Course:
                <?php echo htmlspecialchars($student["course"]); ?>
            </p>

            <hr>

            <img
                src="../qrcodes/student_<?php echo $student["student_id"]; ?>.png"
                alt="Student QR Code"
                class="img-fluid"
                style="max-width: 300px;"
            >

            <br><br>

            <button
                onclick="window.print()"
                class="btn btn-primary"
            >
                🖨 Print QR Code
            </button>

        </div>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>