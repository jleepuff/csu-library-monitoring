<?php
require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";

/* Add Category */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST["category_name"]);
    $description = trim($_POST["description"]);

    if (empty($category_name)) {

        $error = "Category name is required.";

    } else {

        /* Check if category already exists */
        $check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_name = ?"
        );

        $check->bind_param("s", $category_name);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "This category already exists.";

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO categories (category_name, description)
                 VALUES (?, ?)"
            );

            $stmt->bind_param(
                "ss",
                $category_name,
                $description
            );

            if ($stmt->execute()) {

                $success = "Category added successfully.";

            } else {

                $error = "Failed to add category.";
            }
        }
    }
}


/* Delete Category */
if (isset($_GET["delete"])) {

    $category_id = intval($_GET["delete"]);

    $stmt = $conn->prepare(
        "DELETE FROM categories WHERE category_id = ?"
    );

    $stmt->bind_param("i", $category_id);
    $stmt->execute();

    header("Location: categories.php?deleted=1");
    exit();
}


/* Get All Categories */
$categories = $conn->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Book Categories</h2>

            <p class="text-muted">
                Manage book categories for the library.
            </p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            ← Back to Books
        </a>

    </div>


    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>

    <?php endif; ?>


    <?php if (isset($_GET["deleted"])): ?>

        <div class="alert alert-success">
            Category deleted successfully.
        </div>

    <?php endif; ?>


    <div class="row">

        <!-- Add Category Form -->
        <div class="col-md-5">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        Add New Category
                    </h5>

                    <form method="POST">

                        <div class="mb-3">

                            <label class="form-label">
                                Category Name
                            </label>

                            <input
                                type="text"
                                name="category_name"
                                class="form-control"
                                placeholder="Example: Computer Science"
                                required
                            >

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Description
                            </label>

                            <textarea
                                name="description"
                                class="form-control"
                                rows="4"
                                placeholder="Optional description"
                            ></textarea>

                        </div>


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            + Add Category
                        </button>

                    </form>

                </div>

            </div>

        </div>


        <!-- Category List -->
        <div class="col-md-7">

            <div class="card shadow-sm">

                <div class="card-body">

                    <h5 class="mb-3">
                        Category List
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">

                                <tr>
                                    <th>ID</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Action</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if ($categories->num_rows > 0): ?>

                                    <?php while ($category = $categories->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?php
                                                echo $category["category_id"];
                                                ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $category["category_name"]
                                                    );
                                                    ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?php
                                                echo htmlspecialchars(
                                                    $category["description"] ?? ""
                                                );
                                                ?>
                                            </td>

                                            <td>

                                                <a
                                                    href="categories.php?delete=<?php echo $category["category_id"]; ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this category?')"
                                                >
                                                    Delete
                                                </a>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="4"
                                            class="text-center text-muted py-4"
                                        >
                                            No categories found.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>