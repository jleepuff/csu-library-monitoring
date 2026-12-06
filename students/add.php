<?php

// Start session before loading other files or producing output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$error = "";

// CSU undergraduate programs and majors
$courses = [

    "College of Engineering, Technology and Computing" => [
        "Bachelor of Science in Civil Engineering",
        "Bachelor of Science in Computer Science",
        "Bachelor of Science in Information Technology",
        "Bachelor of Science in Information Systems",
        "Bachelor of Science in Industrial Technology - Civil Technology",
        "Bachelor of Science in Industrial Technology - Electrical Technology"
    ],

    "College of Business and Public Administration" => [
        "Bachelor of Science in Business Administration - Marketing Management",
        "Bachelor of Science in Business Administration - Human Resource Management",
        "Bachelor of Science in Public Administration - Organizational Management"
    ],

    "College of Arts and Sciences" => [
        "Bachelor of Arts in Peace and Development",
        "Bachelor of Science in Social Work",
        "Bachelor of Science in Psychology",
        "Bachelor of Science in Community Development",
        "Bachelor of Science in Biology - Ecology",
        "Bachelor of Science in Biology - Microbiology"
    ],

    "College of Agriculture and Fisheries" => [
        "Bachelor of Science in Agriculture - Crop Science",
        "Bachelor of Science in Agriculture - Animal Science",
        "Bachelor of Science in Agriculture - Agricultural Extension and Communication",
        "Bachelor of Science in Agribusiness",
        "Bachelor of Science in Fisheries"
    ],

    "College of Forestry" => [
        "Bachelor of Science in Forestry"
    ],

    "College of Teacher Education" => [
        "Bachelor of Elementary Education",
        "Bachelor of Physical Education",
        "Bachelor of Secondary Education - English",
        "Bachelor of Secondary Education - Filipino",
        "Bachelor of Secondary Education - Mathematics",
        "Bachelor of Secondary Education - Science",
        "Bachelor of Technology and Livelihood Education - Home Economics",
        "Bachelor of Technology and Livelihood Education - Industrial Arts",
        "Bachelor of Technical-Vocational Teacher Education"
    ],

    "College of Islamic Studies" => [
        "Bachelor of Arts in Islamic Studies"
    ]
];

// Get all course names for validation
$all_courses = [];

foreach ($courses as $college => $program_list) {
    foreach ($program_list as $program) {
        $all_courses[] = $program;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_number = trim($_POST["student_number"] ?? "");
    $full_name = trim($_POST["full_name"] ?? "");
    $course = trim($_POST["course"] ?? "");
    $year_level = trim($_POST["year_level"] ?? "");
    $email = trim($_POST["email"] ?? "");

    // Validate selected course
    if ($course !== "" && !in_array($course, $all_courses, true)) {

        $error = "Please select a valid CSU course.";

    } else {

        // Generate unique QR value
        $qr_code = "CSU-STUDENT-" . uniqid();

        $check = $conn->prepare(
            "SELECT student_id FROM students WHERE student_number = ?"
        );

        $check->bind_param("s", $student_number);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Student number already exists.";

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO students
                (student_number, full_name, course, year_level, email, qr_code)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $student_number,
                $full_name,
                $course,
                $year_level,
                $email,
                $qr_code
            );

            if ($stmt->execute()) {

                header("Location: index.php?success=1");
                exit();

            } else {

                $error = "Failed to add student.";
            }
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="mb-4">

        <h2>Add Student</h2>

        <p class="text-muted">
            Register a new library user.
        </p>

    </div>

    <div class="card shadow-sm">

        <div class="card-body">

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Student Number
                        </label>

                        <input
                            type="text"
                            name="student_number"
                            class="form-control"
                            value="<?php echo htmlspecialchars($_POST['student_number'] ?? ''); ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            type="text"
                            name="full_name"
                            class="form-control"
                            value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                            required
                        >

                    </div>

                    <!-- COURSE DROPDOWN -->

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Course / Program
                        </label>

                        <select
                            name="course"
                            class="form-select"
                        >

                            <option value="">
                                Select Course / Program
                            </option>

                            <?php foreach ($courses as $college => $program_list): ?>

                                <optgroup label="<?php echo htmlspecialchars($college); ?>">

                                    <?php foreach ($program_list as $program): ?>

                                        <option
                                            value="<?php echo htmlspecialchars($program); ?>"
                                            <?php
                                            echo (
                                                ($_POST['course'] ?? '') === $program
                                            ) ? 'selected' : '';
                                            ?>
                                        >
                                            <?php echo htmlspecialchars($program); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </optgroup>

                            <?php endforeach; ?>

                        </select>

                        <small class="text-muted">
                            Select the student's enrolled program.
                        </small>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Year Level
                        </label>

                        <select
                            name="year_level"
                            class="form-select"
                        >

                            <option value="">
                                Select Year Level
                            </option>

                            <option value="1st Year"
                                <?php echo (($_POST['year_level'] ?? '') === '1st Year') ? 'selected' : ''; ?>>
                                1st Year
                            </option>

                            <option value="2nd Year"
                                <?php echo (($_POST['year_level'] ?? '') === '2nd Year') ? 'selected' : ''; ?>>
                                2nd Year
                            </option>

                            <option value="3rd Year"
                                <?php echo (($_POST['year_level'] ?? '') === '3rd Year') ? 'selected' : ''; ?>>
                                3rd Year
                            </option>

                            <option value="4th Year"
                                <?php echo (($_POST['year_level'] ?? '') === '4th Year') ? 'selected' : ''; ?>>
                                4th Year
                            </option>

                        </select>

                    </div>

                    <div class="col-md-12 mb-3">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        >

                    </div>

                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Save Student
                </button>

                <a
                    href="index.php"
                    class="btn btn-secondary"
                >
                    Cancel
                </a>

            </form>

        </div>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
