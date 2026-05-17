<?php
session_start();
if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}
require_once "../config/db.php";

$course_id = isset($_GET["course_id"]) ? (int) $_GET["course_id"] : 0;
$course = null;
$can_view = false;
$not_found = false;

if ($course_id > 0) {
    $course_stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.course_code, c.name, c.description, c.course_credits, c.course_duration, c.teacher_id, u.name AS teacher_name
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.id = ?
        LIMIT 1"
    );
    if ($course_stmt) {
        mysqli_stmt_bind_param($course_stmt, "i", $course_id);
        mysqli_stmt_execute($course_stmt);
        $course_result = mysqli_stmt_get_result($course_stmt);
        $course = mysqli_fetch_assoc($course_result);
        mysqli_stmt_close($course_stmt);
    }
}

if (!$course) {
    $not_found = true;
} else {
    $role = $_SESSION["role"] ?? "";
    $user_id = null;
    $user_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($user_stmt) {
        mysqli_stmt_bind_param($user_stmt, "s", $_SESSION["username"]);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        $user_row = mysqli_fetch_assoc($user_result);
        $user_id = $user_row["id"] ?? null;
        mysqli_stmt_close($user_stmt);
    }

    if ($role === "teacher" && $user_id && (int) $course["teacher_id"] === (int) $user_id) {
        $can_view = true;
    } elseif ($role === "student" && $user_id) {
        $enroll_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1"
        );
        if ($enroll_stmt) {
            mysqli_stmt_bind_param($enroll_stmt, "ii", $user_id, $course_id);
            mysqli_stmt_execute($enroll_stmt);
            $enroll_result = mysqli_stmt_get_result($enroll_stmt);
            $can_view = (bool) mysqli_fetch_assoc($enroll_result);
            mysqli_stmt_close($enroll_stmt);
        }
    } elseif ($role === "admin") {
        $can_view = true;
    }
}

$back_link = "../index.php";
if (!empty($_SESSION["role"])) {
    if ($_SESSION["role"] === "student") {
        $back_link = "./student_dashboard.php";
    } elseif ($_SESSION["role"] === "teacher") {
        $back_link = "./teacher_dashboard.php";
    } elseif ($_SESSION["role"] === "admin") {
        $back_link = "./admin_dashboard.php";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management System</title>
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
        <div class="container">
            <a class="navbar-brand fw-semibold" href="../index.php">
                <span class="brand-mark">
                    <img class="brand-logo" src="../assets/images/logo.png" alt="Learnify logo">
                </span>
            </a>
            <div class="ms-auto">
                <a class="btn btn-outline-secondary btn-sm" href="<?php echo htmlspecialchars($back_link); ?>">Back to
                    dashboard</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if ($not_found): ?>
            <div class="alert alert-warning" role="alert">Course not found.</div>
        <?php elseif (!$can_view): ?>
            <div class="alert alert-danger" role="alert">You do not have access to this course.</div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h1 class="h3 mb-1"><?php echo htmlspecialchars($course["name"]); ?></h1>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars($course["course_code"]); ?></p>
                        </div>
                        <span class="badge text-bg-primary">Active</span>
                    </div>
                    <p class="text-muted mt-3">
                        <?php echo htmlspecialchars($course["description"] ?: "Course content details will be available soon."); ?>
                    </p>
                    <div class="row g-3 mt-2">
                        <div class="col-12 col-md-4">
                            <div class="border rounded p-3 bg-white">
                                <p class="text-muted small mb-1">Credits</p>
                                <p class="h5 mb-0"><?php echo htmlspecialchars($course["course_credits"] ?? "-"); ?></p>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="border rounded p-3 bg-white">
                                <p class="text-muted small mb-1">Duration</p>
                                <p class="h5 mb-0"><?php echo htmlspecialchars($course["course_duration"] ?? "-"); ?> days
                                </p>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="border rounded p-3 bg-white">
                                <p class="text-muted small mb-1">Instructor</p>
                                <p class="h5 mb-0"><?php echo htmlspecialchars($course["teacher_name"] ?? "TBD"); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h2 class="h5">Course Progress</h2>
                        <p class="text-muted mb-0">Progress tracking will be enabled once lessons are available.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>