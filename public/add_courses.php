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
$old = $_SESSION["old"] ?? [];
$error = $_SESSION["error"] ?? null;
$success = $_SESSION["success"] ?? null;
unset($_SESSION["old"], $_SESSION["error"], $_SESSION["success"]);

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
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form action="../validations/add_course_validations.php" method="POST">
                            <h2 class="h4 mb-3">Add Course</h2>
                            <input type="hidden" name="redirect_to" value="add_courses.php">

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
                            <textarea class="form-control" id="course_description" name="course_description" rows="3"
                                required><?php echo htmlspecialchars($old["course_description"] ?? ""); ?></textarea>

                            <label for="course_duration" class="form-label mt-3">Course Duration (days)</label>
                            <input type="number" class="form-control" id="course_duration" name="course_duration"
                                value="<?php echo htmlspecialchars($old["course_duration"] ?? ""); ?>" min="1" required>

                            <label for="course_credits" class="form-label mt-3">Course Credits</label>
                            <input type="number" class="form-control" id="course_credits" name="course_credits"
                                value="<?php echo htmlspecialchars($old["course_credits"] ?? ""); ?>" min="1" required>

                            <button type="submit" name="add_course_btn" class="btn btn-primary mt-3">Add Course</button>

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
        </div>
    </main>
</body>

</html>