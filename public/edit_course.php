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

$course_id = isset($_GET["course_id"]) ? (int) $_GET["course_id"] : 0;
$course = null;
$not_found = false;

$old = $_SESSION["old"] ?? [];
$error = $_SESSION["error"] ?? null;
$success = $_SESSION["success"] ?? null;
unset($_SESSION["old"], $_SESSION["error"], $_SESSION["success"]);

if ($course_id > 0) {
    $course_stmt = mysqli_prepare(
        $conn,
        "SELECT id, course_code, name, description, course_credits, course_duration, teacher_id
        FROM courses
        WHERE id = ?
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

$form_values = [
    "course_code" => $old["course_code"] ?? ($course["course_code"] ?? ""),
    "course_name" => $old["course_name"] ?? ($course["name"] ?? ""),
    "course_description" => $old["course_description"] ?? ($course["description"] ?? ""),
    "course_credits" => $old["course_credits"] ?? ($course["course_credits"] ?? ""),
    "course_duration" => $old["course_duration"] ?? ($course["course_duration"] ?? ""),
    "teacher_id" => $old["teacher_id"] ?? ($course["teacher_id"] ?? ""),
];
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
                <a class="btn btn-outline-secondary btn-sm" href="./manage_courses.php">Back to courses</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <?php if ($not_found): ?>
            <div class="alert alert-warning" role="alert">Course not found.</div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h1 class="h4 mb-1">Edit Course</h1>
                            <p class="text-muted mb-0">Update course details and teacher assignment.</p>
                        </div>
                        <a class="btn btn-outline-primary"
                            href="./course_details.php?course_id=<?php echo (int) $course_id; ?>">View course</a>
                    </div>

                    <form action="../validations/edit_course_validations.php" method="POST">
                        <input type="hidden" name="course_id" value="<?php echo (int) $course_id; ?>">
                        <input type="hidden" name="redirect_to" value="edit_course.php">

                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" class="form-control" id="course_code" name="course_code"
                            value="<?php echo htmlspecialchars($form_values["course_code"]); ?>" required>

                        <label for="teacher_id" class="form-label mt-3">Assigned Teacher</label>
                        <select class="form-select" id="teacher_id" name="teacher_id" required>
                            <option value="" disabled <?php echo empty($form_values["teacher_id"]) ? "selected" : ""; ?>>
                                Select a teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo (int) $teacher["id"]; ?>" <?php echo ((string) $form_values["teacher_id"] === (string) $teacher["id"]) ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($teacher["name"] . " (@" . $teacher["username"] . ")"); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="course_name" class="form-label mt-3">Course Name</label>
                        <input type="text" class="form-control" id="course_name" name="course_name"
                            value="<?php echo htmlspecialchars($form_values["course_name"]); ?>" required>

                        <label for="course_description" class="form-label mt-3">Course Description</label>
                        <textarea class="form-control" id="course_description" name="course_description" rows="3"
                            required><?php echo htmlspecialchars($form_values["course_description"]); ?></textarea>

                        <label for="course_duration" class="form-label mt-3">Course Duration (days)</label>
                        <input type="number" class="form-control" id="course_duration" name="course_duration"
                            value="<?php echo htmlspecialchars($form_values["course_duration"]); ?>" min="1" required>

                        <label for="course_credits" class="form-label mt-3">Course Credits</label>
                        <input type="number" class="form-control" id="course_credits" name="course_credits"
                            value="<?php echo htmlspecialchars($form_values["course_credits"]); ?>" min="1" required>

                        <button type="submit" name="update_course_btn" class="btn btn-primary mt-3">Save Changes</button>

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
        <?php endif; ?>
    </main>
</body>

</html>