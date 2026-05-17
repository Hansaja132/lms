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
unset($_SESSION["success"], $_SESSION["error"]);

$user_id = isset($_GET["user_id"]) ? (int) $_GET["user_id"] : 0;
$user = null;
$not_found = false;
$teaching_courses = [];
$enrolled_courses = [];
$available_courses = [];

if ($user_id > 0) {
    $user_stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, email, username, role, created_at FROM users WHERE id = ? LIMIT 1"
    );
    if ($user_stmt) {
        mysqli_stmt_bind_param($user_stmt, "i", $user_id);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        $user = mysqli_fetch_assoc($user_result);
        mysqli_stmt_close($user_stmt);
    }
}

if (!$user) {
    $not_found = true;
} else if ($user["role"] === "teacher") {
    $course_stmt = mysqli_prepare(
        $conn,
        "SELECT id, course_code, name FROM courses WHERE teacher_id = ? ORDER BY id DESC"
    );
    if ($course_stmt) {
        mysqli_stmt_bind_param($course_stmt, "i", $user_id);
        mysqli_stmt_execute($course_stmt);
        $course_result = mysqli_stmt_get_result($course_stmt);
        while ($row = mysqli_fetch_assoc($course_result)) {
            $teaching_courses[] = $row;
        }
        mysqli_stmt_close($course_stmt);
    }
} else if ($user["role"] === "student") {
    $enroll_stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.course_code, c.name
        FROM enrollments e
        INNER JOIN courses c ON e.course_id = c.id
        WHERE e.student_id = ?
        ORDER BY e.enrollment_date DESC"
    );
    if ($enroll_stmt) {
        mysqli_stmt_bind_param($enroll_stmt, "i", $user_id);
        mysqli_stmt_execute($enroll_stmt);
        $enroll_result = mysqli_stmt_get_result($enroll_stmt);
        while ($row = mysqli_fetch_assoc($enroll_result)) {
            $enrolled_courses[] = $row;
        }
        mysqli_stmt_close($enroll_stmt);
    }

    $available_stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.course_code, c.name
        FROM courses c
        WHERE c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = ?)
        ORDER BY c.name ASC"
    );
    if ($available_stmt) {
        mysqli_stmt_bind_param($available_stmt, "i", $user_id);
        mysqli_stmt_execute($available_stmt);
        $available_result = mysqli_stmt_get_result($available_stmt);
        while ($row = mysqli_fetch_assoc($available_result)) {
            $available_courses[] = $row;
        }
        mysqli_stmt_close($available_stmt);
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
        <div class="container-fluid">
            <a class="navbar-brand fw-semibold" href="../index.php">
                <span class="brand-mark">
                    <img class="brand-logo" src="../assets/images/logo.png" alt="Learnify logo">
                </span>
            </a>
            <div class="ms-auto">
                <a class="btn btn-outline-secondary btn-sm" href="./manage_users.php">Back to users</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if ($not_found): ?>
            <div class="alert alert-warning" role="alert">User not found.</div>
        <?php else: ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php elseif (!empty($success)): ?>
                <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <div class="row g-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h1 class="h3 mb-1"><?php echo htmlspecialchars($user["name"]); ?></h1>
                            <p class="text-muted mb-0">@<?php echo htmlspecialchars($user["username"]); ?></p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5">Profile Details</h2>
                            <ul class="list-unstyled text-muted mb-0">
                                <li>Email: <?php echo htmlspecialchars($user["email"]); ?></li>
                                <li>Role: <?php echo htmlspecialchars($user["role"]); ?></li>
                                <li>Joined: <?php echo htmlspecialchars($user["created_at"]); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <?php if ($user["role"] === "teacher"): ?>
                                <h2 class="h5">Teaching</h2>
                                <?php if (empty($teaching_courses)): ?>
                                    <p class="text-muted mb-0">No courses assigned yet.</p>
                                <?php else: ?>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($teaching_courses as $course): ?>
                                            <li>
                                                <a class="link-primary"
                                                    href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">
                                                    <?php echo htmlspecialchars($course["name"]); ?>
                                                </a>
                                                <span
                                                    class="text-muted small">(<?php echo htmlspecialchars($course["course_code"]); ?>)</span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php elseif ($user["role"] === "student"): ?>
                                <h2 class="h5">Enrollments</h2>
                                <div class="mb-3">
                                    <form action="../validations/enroll_student_validations.php" method="POST"
                                        class="row g-2 align-items-end">
                                        <input type="hidden" name="student_id"
                                            value="<?php echo (int) $user["id"]; ?>">
                                        <input type="hidden" name="redirect_to" value="user_details.php">
                                        <input type="hidden" name="redirect_user_id"
                                            value="<?php echo (int) $user["id"]; ?>">

                                        <div class="col-12">
                                            <label class="form-label" for="course_id">Enroll in course</label>
                                            <select class="form-select" id="course_id" name="course_id" required
                                                <?php echo empty($available_courses) ? "disabled" : ""; ?>>
                                                <option value="" disabled selected>Select a course</option>
                                                <?php foreach ($available_courses as $course): ?>
                                                    <option value="<?php echo (int) $course["id"]; ?>">
                                                        <?php echo htmlspecialchars($course["name"]); ?>
                                                        (<?php echo htmlspecialchars($course["course_code"]); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if (empty($available_courses)): ?>
                                                <div class="form-text">All courses are already assigned to this student.</div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary"
                                                <?php echo empty($available_courses) ? "disabled" : ""; ?>>Enroll student</button>
                                        </div>
                                    </form>
                                </div>
                                <?php if (empty($enrolled_courses)): ?>
                                    <p class="text-muted mb-0">No enrollments yet.</p>
                                <?php else: ?>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($enrolled_courses as $course): ?>
                                            <li>
                                                <a class="link-primary"
                                                    href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">
                                                    <?php echo htmlspecialchars($course["name"]); ?>
                                                </a>
                                                <span
                                                    class="text-muted small">(<?php echo htmlspecialchars($course["course_code"]); ?>)</span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            <?php else: ?>
                                <h2 class="h5">Admin Notes</h2>
                                <p class="text-muted mb-0">This user has administrative access.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>