<?php
session_start();
if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}
if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../public/dashboard.php");
    exit;
}
require_once "../config/db.php";

$success = $_SESSION["success"] ?? null;
$error = $_SESSION["error"] ?? null;
$old = $_SESSION["old"] ?? [];
$view = $_GET["view"] ?? "overview";
$show_add_course = ($_SESSION["return_view"] ?? "") === "add_course";
if ($show_add_course) {
    $view = "add_course";
}
unset($_SESSION["success"], $_SESSION["error"], $_SESSION["old"], $_SESSION["return_view"]);

$user_counts = ["students" => 0, "teachers" => 0, "admins" => 0];
$course_count = 0;

$count_stmt = mysqli_prepare(
    $conn,
    "SELECT role, COUNT(*) AS total FROM users GROUP BY role"
);
if ($count_stmt) {
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    while ($row = mysqli_fetch_assoc($count_result)) {
        if ($row["role"] === "student") {
            $user_counts["students"] = (int) $row["total"];
        } elseif ($row["role"] === "teacher") {
            $user_counts["teachers"] = (int) $row["total"];
        } elseif ($row["role"] === "admin") {
            $user_counts["admins"] = (int) $row["total"];
        }
    }
    mysqli_stmt_close($count_stmt);
}

$course_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM courses");
if ($course_stmt) {
    mysqli_stmt_execute($course_stmt);
    $course_result = mysqli_stmt_get_result($course_stmt);
    $course_row = mysqli_fetch_assoc($course_result);
    $course_count = (int) ($course_row["total"] ?? 0);
    mysqli_stmt_close($course_stmt);
}

$recent_users = [];
$user_stmt = mysqli_prepare(
    $conn,
    "SELECT name, username, role, created_at FROM users ORDER BY created_at DESC LIMIT 5"
);
if ($user_stmt) {
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    while ($row = mysqli_fetch_assoc($user_result)) {
        $recent_users[] = $row;
    }
    mysqli_stmt_close($user_stmt);
}

$recent_courses = [];
$course_list_stmt = mysqli_prepare(
    $conn,
    "SELECT c.id, c.name, c.course_code, u.name AS teacher_name
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    ORDER BY c.id DESC
    LIMIT 5"
);
if ($course_list_stmt) {
    mysqli_stmt_execute($course_list_stmt);
    $course_list_result = mysqli_stmt_get_result($course_list_stmt);
    while ($row = mysqli_fetch_assoc($course_list_result)) {
        $recent_courses[] = $row;
    }
    mysqli_stmt_close($course_list_stmt);
}

$teachers = [];
$teacher_stmt = mysqli_prepare($conn, "SELECT id, name, username FROM users WHERE role = 'teacher' ORDER BY name ASC");
if ($teacher_stmt) {
    mysqli_stmt_execute($teacher_stmt);
    $teacher_result = mysqli_stmt_get_result($teacher_stmt);
    while ($row = mysqli_fetch_assoc($teacher_result)) {
        $teachers[] = $row;
    }
    mysqli_stmt_close($teacher_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Learning Management System</title>
    <link href="assets/images/logo.png" sizes="16x16" type="image/png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</head>

<body class="bg-body-tertiary">
    <nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="../index.php">
                <span class="brand-mark">
                    <img class="brand-logo" src="../assets/images/logo.png" alt="Learnify logo">
                </span>
            </a>
            <div class="d-flex align-items-center gap-3 ms-auto">
                <span class="text-muted">Signed in as <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                <form method="POST" class="mb-0">
                    <button type="submit" name="btn_logout" class="btn btn-danger btn-sm">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container-fluid py-4">
        <div class="row g-4">
            <aside class="col-12 col-lg-3">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-1">Admin Control</h2>
                        <p class="text-muted small mb-0">Platform oversight</p>
                    </div>
                </div>
                <div class="list-group shadow-sm mb-4">
                    <a class="list-group-item list-group-item-action"
                        href="./admin_dashboard.php?view=overview">Overview</a>
                    <a class="list-group-item list-group-item-action" href="./admin_dashboard.php?view=add_course">Add
                        Course</a>
                    <a class="list-group-item list-group-item-action" href="./manage_users.php">Manage Users</a>
                    <a class="list-group-item list-group-item-action" href="./manage_courses.php">Manage Courses</a>
                </div>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Admins</p>
                        <p class="h3 mb-0"><?php echo $user_counts["admins"]; ?></p>
                    </div>
                </div>
            </aside>

            <div class="col-12 col-lg-9">
                <div class="row g-4">
                    <?php if ($view === "add_course"): ?>
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div>
                                            <h1 class="h4 mb-1">Add Course</h1>
                                            <p class="text-muted mb-0">Create a new course and assign a teacher.</p>
                                        </div>
                                        <a class="btn btn-outline-secondary" href="./admin_dashboard.php?view=overview">Back
                                            to overview</a>
                                    </div>

                                    <form action="../validations/add_course_validations.php" method="POST">
                                        <input type="hidden" name="redirect_to" value="admin_dashboard.php">

                                        <label for="course_code" class="form-label">Course Code</label>
                                        <input type="text" class="form-control" id="course_code" name="course_code"
                                            value="<?php echo htmlspecialchars($old["course_code"] ?? ""); ?>" required>

                                        <label for="teacher_id" class="form-label mt-3">Assigned Teacher</label>
                                        <select class="form-select" id="teacher_id" name="teacher_id" required>
                                            <option value="" disabled <?php echo empty($old["teacher_id"]) ? "selected" : ""; ?>>
                                                Select a teacher</option>
                                            <?php foreach ($teachers as $teacher): ?>
                                                <option value="<?php echo (int) $teacher["id"]; ?>" <?php echo ((string) ($old["teacher_id"] ?? "") === (string) $teacher["id"]) ? "selected" : ""; ?>>
                                                    <?php echo htmlspecialchars($teacher["name"] . " (@" . $teacher["username"] . ")"); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <label for="course_name" class="form-label mt-3">Course Name</label>
                                        <input type="text" class="form-control" id="course_name" name="course_name"
                                            value="<?php echo htmlspecialchars($old["course_name"] ?? ""); ?>" required>

                                        <label for="course_description" class="form-label mt-3">Course Description</label>
                                        <textarea class="form-control" id="course_description" name="course_description"
                                            rows="3"
                                            required><?php echo htmlspecialchars($old["course_description"] ?? ""); ?></textarea>

                                        <label for="course_duration" class="form-label mt-3">Course Duration (days)</label>
                                        <input type="number" class="form-control" id="course_duration"
                                            name="course_duration"
                                            value="<?php echo htmlspecialchars($old["course_duration"] ?? ""); ?>" min="1"
                                            required>

                                        <label for="course_credits" class="form-label mt-3">Course Credits</label>
                                        <input type="number" class="form-control" id="course_credits" name="course_credits"
                                            value="<?php echo htmlspecialchars($old["course_credits"] ?? ""); ?>" min="1"
                                            required>

                                        <button type="submit" name="add_course_btn" class="btn btn-primary mt-3">Add
                                            Course</button>

                                        <?php
                                        if (!empty($error)) {
                                            echo "<div class='alert alert-danger mt-3 mb-0' role='alert'>" . htmlspecialchars($error) . "</div>";
                                        } elseif (!empty($success)) {
                                            echo "<div class='alert alert-success mt-3 mb-0' role='alert'>" . htmlspecialchars($success) . "</div>";
                                        }
                                        ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="col-12" id="overview">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h1 class="h3 mb-1">Admin Dashboard</h1>
                                    <p class="text-muted mb-0">Overview of users, courses, and platform activity.</p>
                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                        <a class="btn btn-primary" href="./admin_dashboard.php?view=add_course">Add
                                            Course</a>
                                        <a class="btn btn-outline-secondary" href="./manage_courses.php">Manage Courses</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error) && $view !== "add_course"): ?>
                        <div class="col-12">
                            <div class="alert alert-danger mb-0" role="alert"><?php echo htmlspecialchars($error); ?></div>
                        </div>
                    <?php elseif (!empty($success) && $view !== "add_course"): ?>
                        <div class="col-12">
                            <div class="alert alert-success mb-0" role="alert"><?php echo htmlspecialchars($success); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($view !== "add_course"): ?>
                        <div class="col-12 col-md-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <p class="text-muted small mb-1">Students</p>
                                    <p class="h2 mb-0"><?php echo $user_counts["students"]; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <p class="text-muted small mb-1">Teachers</p>
                                    <p class="h2 mb-0"><?php echo $user_counts["teachers"]; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <p class="text-muted small mb-1">Courses</p>
                                    <p class="h2 mb-0"><?php echo $course_count; ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <h2 class="h5 mb-0">Recent Users</h2>
                                        <span class="badge text-bg-light border">Last 5</span>
                                    </div>
                                    <?php if (empty($recent_users)): ?>
                                        <p class="text-muted mb-0">No users registered yet.</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recent_users as $user): ?>
                                                <div class="list-group-item px-0">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <p class="mb-1 fw-semibold">
                                                                <?php echo htmlspecialchars($user["name"]); ?>
                                                            </p>
                                                            <p class="text-muted small mb-0">
                                                                @<?php echo htmlspecialchars($user["username"]); ?></p>
                                                        </div>
                                                        <span
                                                            class="badge text-bg-secondary text-uppercase"><?php echo htmlspecialchars($user["role"]); ?></span>
                                                    </div>
                                                    <p class="text-muted small mb-0">Joined
                                                        <?php echo htmlspecialchars($user["created_at"]); ?>
                                                    </p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <h2 class="h5 mb-0">Recent Courses</h2>
                                        <span class="badge text-bg-light border">Last 5</span>
                                    </div>
                                    <?php if (empty($recent_courses)): ?>
                                        <p class="text-muted mb-0">No courses created yet.</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recent_courses as $course): ?>
                                                <div class="list-group-item px-0">
                                                    <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($course["name"]); ?></p>
                                                    <p class="text-muted small mb-0">
                                                        <?php echo htmlspecialchars($course["course_code"]); ?>
                                                        · <?php echo htmlspecialchars($course["teacher_name"] ?? "TBD"); ?>
                                                    </p>
                                                    <a class="btn btn-link btn-sm px-0"
                                                        href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">View
                                                        details</a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h2 class="h5">Management Links</h2>
                                    <p class="text-muted">Quick links for common administrative tasks.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-outline-secondary" href="./manage_users.php">Manage Users</a>
                                        <a class="btn btn-outline-secondary" href="./manage_courses.php">Manage Courses</a>
                                        <button class="btn btn-outline-secondary" type="button" disabled>System
                                            Settings</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php
    if (isset($_POST["btn_logout"])) {
        session_destroy();
        header("Location: ../public/login.php");
        exit;
    }
    ?>
</body>

</html>