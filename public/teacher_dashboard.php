<?php
session_start();
if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}
require_once "../config/db.php";
$old = $_SESSION["old"] ?? [];
$error = $_SESSION["error"] ?? null;
$success = $_SESSION["success"] ?? null;
$return_view = $_SESSION["return_view"] ?? "";
$show_add_course_modal = $return_view === "add_course";
$view = $_POST["view"] ?? ($return_view ?: "content");
unset($_SESSION["old"], $_SESSION["error"], $_SESSION["success"], $_SESSION["return_view"]);

$teacher = null;
$courses = [];
$students = [];
$course_enrollments = [];

$teacher_stmt = mysqli_prepare($conn, "SELECT id, name, role FROM users WHERE username = ? LIMIT 1");
if ($teacher_stmt) {
    mysqli_stmt_bind_param($teacher_stmt, "s", $_SESSION["username"]);
    mysqli_stmt_execute($teacher_stmt);
    $teacher_result = mysqli_stmt_get_result($teacher_stmt);
    $teacher = mysqli_fetch_assoc($teacher_result);
    mysqli_stmt_close($teacher_stmt);
}

if ($teacher && isset($teacher["id"])) {
    $course_stmt = mysqli_prepare(
        $conn,
        "SELECT id, course_code, name, description, course_credits, course_duration
        FROM courses
        WHERE teacher_id = ?
        ORDER BY id DESC"
    );
    if ($course_stmt) {
        $teacher_id = (int) $teacher["id"];
        mysqli_stmt_bind_param($course_stmt, "i", $teacher_id);
        mysqli_stmt_execute($course_stmt);
        $course_result = mysqli_stmt_get_result($course_stmt);
        while ($row = mysqli_fetch_assoc($course_result)) {
            $courses[] = $row;
        }
        mysqli_stmt_close($course_stmt);
    }
}

if ($view === "enrollments" && $teacher && isset($teacher["id"])) {
    $student_stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, username FROM users WHERE role = 'student' ORDER BY name ASC"
    );
    if ($student_stmt) {
        mysqli_stmt_execute($student_stmt);
        $student_result = mysqli_stmt_get_result($student_stmt);
        while ($row = mysqli_fetch_assoc($student_result)) {
            $students[] = $row;
        }
        mysqli_stmt_close($student_stmt);
    }

    $enrollment_stmt = mysqli_prepare(
        $conn,
        "SELECT e.id, e.enrollment_date, s.id AS student_id, s.name AS student_name, s.username,
                c.id AS course_id, c.name AS course_name, c.course_code
        FROM enrollments e
        INNER JOIN courses c ON e.course_id = c.id
        INNER JOIN users s ON e.student_id = s.id
        WHERE c.teacher_id = ?
        ORDER BY e.enrollment_date DESC"
    );
    if ($enrollment_stmt) {
        $teacher_id = (int) $teacher["id"];
        mysqli_stmt_bind_param($enrollment_stmt, "i", $teacher_id);
        mysqli_stmt_execute($enrollment_stmt);
        $enrollment_result = mysqli_stmt_get_result($enrollment_stmt);
        while ($row = mysqli_fetch_assoc($enrollment_result)) {
            $course_enrollments[] = $row;
        }
        mysqli_stmt_close($enrollment_stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher | Learning Management System</title>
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

    <div class="container-fluid py-4">
        <div class="row g-4">
            <aside class="col-12 col-lg-3">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h1 class="h5 mb-1"><?php echo htmlspecialchars($_SESSION['name']); ?></h1>
                        <p class="text-muted small mb-0">Teacher dashboard</p>
                    </div>
                </div>
                <form method="POST" class="mb-4">
                    <div class="list-group shadow-sm">
                        <button type="submit" name="view" value="content"
                            class="list-group-item list-group-item-action">
                            Manage Course Content
                        </button>
                        <button type="submit" name="view" value="enrollments"
                            class="list-group-item list-group-item-action">
                            View Enrollments
                        </button>
                        <button type="submit" name="view" value="performance"
                            class="list-group-item list-group-item-action">
                            View Performance
                        </button>
                        <a class="list-group-item list-group-item-action" href="#courses">Courses</a>
                    </div>
                </form>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Courses</p>
                        <p class="h3 mb-0"><?php echo count($courses); ?></p>
                    </div>
                </div>
            </aside>

            <main class="col-12 col-lg-9" name="content">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
                <?php elseif (!empty($success)): ?>
                    <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 mb-1">Teaching Overview</h2>
                        <p class="text-muted mb-0">Manage your courses, enrollments, and performance updates.</p>
                    </div>
                </div>

                <?php if ($view === "enrollments"): ?>
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Enrollments</h2>
                            <p class="text-muted mb-4">Enroll students into your courses and track active enrollments.</p>

                            <form class="row g-3 align-items-end" action="../validations/enroll_student_validations.php"
                                method="POST">
                                <input type="hidden" name="redirect_to" value="teacher_dashboard.php">
                                <input type="hidden" name="return_view" value="enrollments">

                                <div class="col-12 col-md-5">
                                    <label class="form-label" for="course_id">Course</label>
                                    <select class="form-select" id="course_id" name="course_id" required
                                        <?php echo empty($courses) ? "disabled" : ""; ?>>
                                        <option value="" disabled selected>Select a course</option>
                                        <?php foreach ($courses as $course): ?>
                                            <option value="<?php echo (int) $course["id"]; ?>">
                                                <?php echo htmlspecialchars($course["name"]); ?>
                                                (<?php echo htmlspecialchars($course["course_code"]); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-5">
                                    <label class="form-label" for="student_id">Student</label>
                                    <select class="form-select" id="student_id" name="student_id" required
                                        <?php echo empty($students) ? "disabled" : ""; ?>>
                                        <option value="" disabled selected>Select a student</option>
                                        <?php foreach ($students as $student): ?>
                                            <option value="<?php echo (int) $student["id"]; ?>">
                                                <?php echo htmlspecialchars($student["name"]); ?>
                                                (@<?php echo htmlspecialchars($student["username"]); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-2">
                                    <button type="submit" class="btn btn-primary w-100"
                                        <?php echo (empty($courses) || empty($students)) ? "disabled" : ""; ?>>Enroll</button>
                                </div>
                            </form>

                            <?php if (empty($courses)): ?>
                                <p class="text-muted small mb-0 mt-2">No courses assigned yet.</p>
                            <?php elseif (empty($students)): ?>
                                <p class="text-muted small mb-0 mt-2">No students available for enrollment.</p>
                            <?php endif; ?>

                            <hr class="my-4">

                            <?php if (empty($course_enrollments)): ?>
                                <p class="text-muted mb-0">No enrollments yet for your courses.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Student</th>
                                                <th scope="col">Course</th>
                                                <th scope="col">Enrolled</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($course_enrollments as $enrollment): ?>
                                                <tr>
                                                    <td>
                                                        <?php echo htmlspecialchars($enrollment["student_name"]); ?>
                                                        <span class="text-muted small">@<?php echo htmlspecialchars($enrollment["username"]); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($enrollment["course_name"]); ?>
                                                        <span class="text-muted small">(<?php echo htmlspecialchars($enrollment["course_code"]); ?>)</span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($enrollment["enrollment_date"]); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($view === "performance"): ?>
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Performance</h2>
                            <p class="text-muted mb-0">Performance analytics will appear here when assessments are enabled.
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-between mb-3" id="courses">
                        <h2 class="h5 mb-0">Your Courses</h2>
                        <span class="badge text-bg-light border"><?php echo count($courses); ?> total</span>
                    </div>
                    <div class="row g-3">
                        <?php if (empty($courses)): ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h3 class="h6">No courses yet</h3>
                                        <p class="text-muted mb-0">Courses will appear here once an admin assigns them.</p>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <div class="col-12 col-md-6 col-xl-4">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h3 class="h6 mb-1"><?php echo htmlspecialchars($course["name"]); ?></h3>
                                                    <p class="text-muted small mb-0">
                                                        <?php echo htmlspecialchars($course["course_code"]); ?>
                                                    </p>
                                                </div>
                                                <span class="badge text-bg-info">Active</span>
                                            </div>
                                            <p class="text-muted small mb-3">
                                                <?php echo htmlspecialchars($course["description"] ?: "Course description will be available soon."); ?>
                                            </p>
                                            <ul class="list-unstyled small text-muted mb-3">
                                                <li>Credits: <?php echo htmlspecialchars($course["course_credits"] ?? "-"); ?></li>
                                                <li>Duration: <?php echo htmlspecialchars($course["course_duration"] ?? "-"); ?>
                                                    days</li>
                                            </ul>
                                            <div class="mt-auto d-flex flex-wrap gap-2">
                                                <a class="btn btn-outline-primary btn-sm"
                                                    href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">View</a>
                                                <button class="btn btn-outline-secondary btn-sm" type="button"
                                                    disabled>Edit</button>
                                                <button class="btn btn-outline-secondary btn-sm" type="button"
                                                    disabled>Manage</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <?php
    if (isset($_POST["btn_logout"])) {
        session_destroy();
        header("Location: ../public/login.php");
        exit;
    }

    ?>
</body>

</html>