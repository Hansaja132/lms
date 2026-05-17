<?php
session_start();
if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}
require_once "../config/db.php";

$success = $_SESSION["success"] ?? null;
$error = $_SESSION["error"] ?? null;
unset($_SESSION["success"], $_SESSION["error"]);

$student = null;
$enrollments = [];
$calendar_events = [];
$calendar_month_label = "";
$calendar_start_weekday = 1;
$calendar_days_in_month = 0;

$user_stmt = mysqli_prepare($conn, "SELECT id, name, role FROM users WHERE username = ? LIMIT 1");
if ($user_stmt) {
    mysqli_stmt_bind_param($user_stmt, "s", $_SESSION["username"]);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    $student = mysqli_fetch_assoc($user_result);
    mysqli_stmt_close($user_stmt);
}

if ($student && isset($student["id"])) {
    $enroll_stmt = mysqli_prepare(
        $conn,
        "SELECT c.id, c.course_code, c.name, c.description, c.course_credits, c.course_duration, u.name AS teacher_name, e.enrollment_date
        FROM enrollments e
        INNER JOIN courses c ON e.course_id = c.id
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE e.student_id = ?
        ORDER BY e.enrollment_date DESC"
    );
    if ($enroll_stmt) {
        $student_id = (int) $student["id"];
        mysqli_stmt_bind_param($enroll_stmt, "i", $student_id);
        mysqli_stmt_execute($enroll_stmt);
        $enroll_result = mysqli_stmt_get_result($enroll_stmt);
        while ($row = mysqli_fetch_assoc($enroll_result)) {
            $enrollments[] = $row;
        }
        mysqli_stmt_close($enroll_stmt);
    }
}

$calendar_month = new DateTime("first day of this month");
$calendar_month_label = $calendar_month->format("F Y");
$calendar_days_in_month = (int) $calendar_month->format("t");
$calendar_start_weekday = (int) $calendar_month->format("N");

if (!empty($enrollments)) {
    foreach ($enrollments as $course) {
        if (empty($course["enrollment_date"])) {
            continue;
        }
        $start_date = new DateTime($course["enrollment_date"]);
        $duration_days = (int) ($course["course_duration"] ?? 0);
        $end_date = (clone $start_date)->modify("+" . max($duration_days, 0) . " days");

        if ($start_date->format("Y-m") === $calendar_month->format("Y-m")) {
            $day = (int) $start_date->format("j");
            $calendar_events[$day][] = "Start: " . $course["course_code"];
        }
        if ($duration_days > 0 && $end_date->format("Y-m") === $calendar_month->format("Y-m")) {
            $day = (int) $end_date->format("j");
            $calendar_events[$day][] = "End: " . $course["course_code"];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student | Learning Management System</title>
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
                        <h2 class="h5 mb-1"><?php echo htmlspecialchars($student["name"] ?? $_SESSION["username"]); ?>
                        </h2>
                        <p class="text-muted small mb-0">Student dashboard</p>
                    </div>
                </div>
                <div class="list-group shadow-sm mb-4">
                    <a class="list-group-item list-group-item-action" href="#overview">Overview</a>
                    <a class="list-group-item list-group-item-action" href="#courses">Enrolled Courses</a>
                    <a class="list-group-item list-group-item-action" href="#progress">Progress Snapshot</a>
                    <a class="list-group-item list-group-item-action" href="#calendar">Calendar</a>
                </div>
                <div class="card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted small mb-1">Enrolled</p>
                        <p class="h3 mb-0"><?php echo count($enrollments); ?></p>
                    </div>
                </div>
            </aside>

            <div class="col-12 col-lg-9">
                <div class="row g-4">
                    <div class="col-12" id="overview">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h1 class="h3 mb-1">Student Dashboard</h1>
                                <p class="text-muted mb-0">Welcome back,
                                    <?php echo htmlspecialchars($student["name"] ?? $_SESSION["username"]); ?>.
                                </p>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="col-12">
                            <div class="alert alert-danger mb-0" role="alert"><?php echo htmlspecialchars($error); ?></div>
                        </div>
                    <?php elseif (!empty($success)): ?>
                        <div class="col-12">
                            <div class="alert alert-success mb-0" role="alert"><?php echo htmlspecialchars($success); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="col-12" id="courses">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="h5 mb-0">Your Enrolled Courses</h2>
                            <span class="badge text-bg-light border"><?php echo count($enrollments); ?> total</span>
                        </div>
                        <div class="row g-3">
                            <?php if (empty($enrollments)): ?>
                                <div class="col-12">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-body">
                                            <h3 class="h6">No courses yet</h3>
                                            <p class="text-muted mb-0">Your enrolled courses will show up here once you join
                                                a
                                                class.</p>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($enrollments as $course): ?>
                                    <?php
                                    $duration_days = (int) ($course["course_duration"] ?? 0);
                                    $progress_percent = 0;
                                    $start_date_label = "-";
                                    if (!empty($course["enrollment_date"])) {
                                        $start_date = new DateTime($course["enrollment_date"]);
                                        $start_date_label = $start_date->format("M d, Y");
                                        if ($duration_days > 0) {
                                            $today = new DateTime("now");
                                            $days_elapsed = (int) $start_date->diff($today)->format("%r%a");
                                            $days_elapsed = max($days_elapsed, 0);
                                            $progress_percent = (int) min(100, round(($days_elapsed / $duration_days) * 100));
                                        }
                                    }
                                    ?>
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <div class="card h-100 shadow-sm">
                                            <div class="card-body d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <h3 class="h6 mb-1"><?php echo htmlspecialchars($course["name"]); ?>
                                                        </h3>
                                                        <p class="text-muted small mb-0">
                                                            <?php echo htmlspecialchars($course["course_code"]); ?>
                                                        </p>
                                                    </div>
                                                    <span class="badge text-bg-primary">In progress</span>
                                                </div>
                                                <p class="text-muted small mb-3">
                                                    <?php echo htmlspecialchars($course["description"] ?: "Course details will be available soon."); ?>
                                                </p>
                                                <ul class="list-unstyled small text-muted mb-3">
                                                    <li>Credits:
                                                        <?php echo htmlspecialchars($course["course_credits"] ?? "-"); ?>
                                                    </li>
                                                    <li>Duration:
                                                        <?php echo htmlspecialchars($course["course_duration"] ?? "-"); ?>
                                                        days
                                                    </li>
                                                    <li>Registered:
                                                        <?php echo htmlspecialchars($start_date_label); ?>
                                                    </li>
                                                    <li>Instructor:
                                                        <?php echo htmlspecialchars($course["teacher_name"] ?? "TBD"); ?>
                                                    </li>
                                                </ul>
                                                <div class="mb-3">
                                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                                        <span>Progress</span>
                                                        <span><?php echo $progress_percent; ?>%</span>
                                                    </div>
                                                    <div class="progress" role="progressbar"
                                                        aria-valuenow="<?php echo $progress_percent; ?>" aria-valuemin="0"
                                                        aria-valuemax="100">
                                                        <div class="progress-bar"
                                                            style="width: <?php echo $progress_percent; ?>%"></div>
                                                    </div>
                                                </div>
                                                <div class="mt-auto d-flex gap-2">
                                                    <a class="btn btn-outline-primary btn-sm"
                                                        href="./course_details.php?course_id=<?php echo (int) $course["id"]; ?>">View
                                                        details</a>
                                                    <button class="btn btn-outline-secondary btn-sm" type="button"
                                                        disabled>Resume</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-12" id="progress">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h2 class="h5">Progress Snapshot</h2>
                                <?php if (empty($enrollments)): ?>
                                    <p class="text-muted mb-0">Progress tracking will appear once you enroll in a course.
                                    </p>
                                <?php else: ?>
                                    <div class="row g-3">
                                        <?php foreach ($enrollments as $course): ?>
                                            <?php
                                            $duration_days = (int) ($course["course_duration"] ?? 0);
                                            $progress_percent = 0;
                                            $start_date_label = "-";
                                            $end_date_label = "-";
                                            if (!empty($course["enrollment_date"])) {
                                                $start_date = new DateTime($course["enrollment_date"]);
                                                $start_date_label = $start_date->format("M d, Y");
                                                if ($duration_days > 0) {
                                                    $today = new DateTime("now");
                                                    $days_elapsed = (int) $start_date->diff($today)->format("%r%a");
                                                    $days_elapsed = max($days_elapsed, 0);
                                                    $progress_percent = (int) min(100, round(($days_elapsed / $duration_days) * 100));
                                                    $end_date = (clone $start_date)->modify("+" . $duration_days . " days");
                                                    $end_date_label = $end_date->format("M d, Y");
                                                }
                                            }
                                            ?>
                                            <div class="col-12 col-lg-6">
                                                <div class="border rounded p-3 bg-white h-100">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h3 class="h6 mb-1"><?php echo htmlspecialchars($course["name"]); ?>
                                                            </h3>
                                                            <p class="text-muted small mb-0">
                                                                <?php echo htmlspecialchars($course["course_code"]); ?>
                                                            </p>
                                                        </div>
                                                        <span
                                                            class="badge text-bg-light border"><?php echo $progress_percent; ?>%</span>
                                                    </div>
                                                    <div class="progress mb-2" role="progressbar"
                                                        aria-valuenow="<?php echo $progress_percent; ?>" aria-valuemin="0"
                                                        aria-valuemax="100">
                                                        <div class="progress-bar"
                                                            style="width: <?php echo $progress_percent; ?>%"></div>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-3 small text-muted">
                                                        <span>Registered:
                                                            <?php echo htmlspecialchars($start_date_label); ?></span>
                                                        <span>Target end:
                                                            <?php echo htmlspecialchars($end_date_label); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-12" id="calendar">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h2 class="h5 mb-0">Calendar</h2>
                                    <span
                                        class="badge text-bg-light border"><?php echo htmlspecialchars($calendar_month_label); ?></span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered text-center align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col">Mon</th>
                                                <th scope="col">Tue</th>
                                                <th scope="col">Wed</th>
                                                <th scope="col">Thu</th>
                                                <th scope="col">Fri</th>
                                                <th scope="col">Sat</th>
                                                <th scope="col">Sun</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $current_day = 1;
                                            $total_cells = $calendar_days_in_month + ($calendar_start_weekday - 1);
                                            $rows = (int) ceil($total_cells / 7);
                                            for ($row = 0; $row < $rows; $row++): ?>
                                                <tr>
                                                    <?php for ($col = 1; $col <= 7; $col++): ?>
                                                        <?php
                                                        $cell_index = ($row * 7) + $col;
                                                        if ($cell_index < $calendar_start_weekday || $current_day > $calendar_days_in_month): ?>
                                                            <td class="bg-body-tertiary"></td>
                                                        <?php else: ?>
                                                            <td class="p-2">
                                                                <div class="fw-semibold mb-1"><?php echo $current_day; ?></div>
                                                                <?php if (!empty($calendar_events[$current_day])): ?>
                                                                    <div class="d-grid gap-1">
                                                                        <?php foreach ($calendar_events[$current_day] as $event): ?>
                                                                            <span class="badge text-bg-primary text-wrap">
                                                                                <?php echo htmlspecialchars($event); ?>
                                                                            </span>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span class="text-muted small">&nbsp;</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <?php $current_day++; ?>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                </tr>
                                            <?php endfor; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="text-muted small mb-0 mt-3">Calendar highlights course start and end dates for
                                    this month.</p>
                            </div>
                        </div>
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