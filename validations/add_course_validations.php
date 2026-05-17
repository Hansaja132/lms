<?php
session_start();

require_once "../config/db.php";

if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../public/add_courses.php");
    exit;
}

$redirect = $_POST["redirect_to"] ?? "add_courses.php";
$allowed_redirects = ["add_courses.php", "teacher_dashboard.php", "admin_dashboard.php"];
if (!in_array($redirect, $allowed_redirects, true)) {
    $redirect = "add_courses.php";
}

$redirect_path = "../public/" . $redirect;

$course_code = trim($_POST["course_code"] ?? "");
$course_name = trim($_POST["course_name"] ?? "");
$course_description = trim($_POST["course_description"] ?? "");
$course_duration = trim($_POST["course_duration"] ?? "");
$course_credits = trim($_POST["course_credits"] ?? "");
$teacher_id_input = trim($_POST["teacher_id"] ?? "");

$old = [
    "course_code" => $course_code,
    "course_name" => $course_name,
    "course_description" => $course_description,
    "course_duration" => $course_duration,
    "course_credits" => $course_credits,
    "teacher_id" => $teacher_id_input,
];

$errors = [];

if ($course_code === "" || $course_name === "" || $course_description === "" || $course_duration === "" || $course_credits === "") {
    $errors[] = "All fields are required.";
}

if ($course_code !== "" && !preg_match("/^[A-Za-z0-9-]{2,20}$/", $course_code)) {
    $errors[] = "Course code must be 2-20 characters and use letters, numbers, or dashes.";
}

if ($course_name !== "" && (strlen($course_name) < 3 || strlen($course_name) > 255)) {
    $errors[] = "Course name must be between 3 and 255 characters.";
}

if ($course_description !== "" && strlen($course_description) > 1000) {
    $errors[] = "Course description must be 1000 characters or fewer.";
}

$duration_value = filter_var($course_duration, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 365]]);
if ($course_duration !== "" && $duration_value === false) {
    $errors[] = "Course duration must be a whole number between 1 and 365.";
}

$credits_value = filter_var($course_credits, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 30]]);
if ($course_credits !== "" && $credits_value === false) {
    $errors[] = "Course credits must be a whole number between 1 and 30.";
}

$role = $_SESSION["role"] ?? "";
if ($role !== "admin") {
    $errors[] = "Only admins can add courses.";
}

if ($teacher_id_input === "") {
    $errors[] = "Assigned teacher is required.";
}

$teacher_id = filter_var($teacher_id_input, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if ($teacher_id_input !== "" && $teacher_id === false) {
    $errors[] = "Assigned teacher must be a valid selection.";
}

if (!empty($errors)) {
    $_SESSION["error"] = implode(" ", $errors);
    $_SESSION["old"] = $old;
    if ($redirect === "teacher_dashboard.php" || $redirect === "admin_dashboard.php") {
        $_SESSION["return_view"] = "add_course";
    }
    header("Location: $redirect_path");
    exit;
}
$teacher_check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? AND role = 'teacher' LIMIT 1");
if (!$teacher_check_stmt) {
    $_SESSION["error"] = "Unable to verify assigned teacher. Please try again.";
    $_SESSION["old"] = $old;
    if ($redirect === "admin_dashboard.php") {
        $_SESSION["return_view"] = "add_course";
    }
    header("Location: $redirect_path");
    exit;
}

mysqli_stmt_bind_param($teacher_check_stmt, "i", $teacher_id);
mysqli_stmt_execute($teacher_check_stmt);
$teacher_result = mysqli_stmt_get_result($teacher_check_stmt);
$teacher_row = mysqli_fetch_assoc($teacher_result);
mysqli_stmt_close($teacher_check_stmt);

if (!$teacher_row) {
    $_SESSION["error"] = "Assigned teacher is invalid.";
    $_SESSION["old"] = $old;
    if ($redirect === "admin_dashboard.php") {
        $_SESSION["return_view"] = "add_course";
    }
    header("Location: $redirect_path");
    exit;
}

$insert_query = "INSERT INTO courses (course_code, name, description, course_credits, course_duration, teacher_id) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insert_query);

if (!$stmt) {
    $_SESSION["error"] = "Failed to add course. Please try again.";
    $_SESSION["old"] = $old;
    if ($redirect === "teacher_dashboard.php" || $redirect === "admin_dashboard.php") {
        $_SESSION["return_view"] = "add_course";
    }
    header("Location: $redirect_path");
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "sssiii",
    $course_code,
    $course_name,
    $course_description,
    $credits_value,
    $duration_value,
    $teacher_id
);

$result = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$result) {
    $error_message = "Failed to add course. Please try again.";
    if (mysqli_errno($conn) === 1062) {
        $error_message = "Course code already exists.";
    }
    $_SESSION["error"] = $error_message;
    $_SESSION["old"] = $old;
    if ($redirect === "teacher_dashboard.php" || $redirect === "admin_dashboard.php") {
        $_SESSION["return_view"] = "add_course";
    }
    header("Location: $redirect_path");
    exit;
}

unset($_SESSION["error"], $_SESSION["old"]);
$_SESSION["success"] = "Course added successfully.";
if ($redirect === "teacher_dashboard.php" || $redirect === "admin_dashboard.php") {
    $_SESSION["return_view"] = "add_course";
}
header("Location: $redirect_path");
exit;
?>