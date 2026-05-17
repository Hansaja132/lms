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

$courses = [];
$course_stmt = mysqli_prepare(
    $conn,
    "SELECT c.id, c.course_code, c.name, c.course_credits, c.course_duration, u.name AS teacher_name
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    ORDER BY c.id DESC"
);
if ($course_stmt) {
    mysqli_stmt_execute($course_stmt);
    $course_result = mysqli_stmt_get_result($course_stmt);
    while ($row = mysqli_fetch_assoc($course_result)) {
        $courses[] = $row;
    }
    mysqli_stmt_close($course_stmt);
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
                        <p class="text-muted small mb-0">Course management</p>
                    </div>
                </div>
                <div class="list-group shadow-sm">
                    <a class="list-group-item list-group-item-action" href="./admin_dashboard.php">Overview</a>
                    <a class="list-group-item list-group-item-action" href="./add_courses.php" target="_self">Add
                        Course</a>
                    <a class="list-group-item list-group-item-action" href="./manage_users.php">Manage Users</a>
                    <a class="list-group-item list-group-item-action active" href="./manage_courses.php">Manage
                        Courses</a>
                </div>
            </aside>

            <div class="col-12 col-lg-9">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h1 class="h4 mb-1">Manage Courses</h1>
                                <p class="text-muted mb-0">Review created courses and assigned teachers.</p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-primary" href="./add_courses.php" target="_self">Add Course</a>
                                <span
                                    class="badge text-bg-light border align-self-center"><?php echo count($courses); ?>
                                    total</span>
                            </div>
                        </div>

                        <?php if (empty($courses)): ?>
                            <p class="text-muted mb-0">No courses found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Course</th>
                                            <th scope="col">Code</th>
                                            <th scope="col">Teacher</th>
                                            <th scope="col">Credits</th>
                                            <th scope="col">Duration</th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courses as $course): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($course["name"]); ?></td>
                                                <td><?php echo htmlspecialchars($course["course_code"]); ?></td>
                                                <td><?php echo htmlspecialchars($course["teacher_name"] ?? "TBD"); ?></td>
                                                <td><?php echo htmlspecialchars($course["course_credits"] ?? "-"); ?></td>
                                                <td><?php echo htmlspecialchars($course["course_duration"] ?? "-"); ?> days</td>
                                                <td>
                                                    <div class="d-flex gap-2 flex-wrap">
                                                        <a class="btn btn-outline-primary btn-sm"
                                                            href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">View</a>
                                                        <a class="btn btn-outline-secondary btn-sm"
                                                            href="./edit_course.php?course_id=<?php echo (int) $course["id"]; ?>">Edit</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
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