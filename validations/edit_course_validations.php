<?php
session_start();
require_once "../config/db.php";

if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../public/dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../public/manage_courses.php");
    exit;
}

$course_id = isset($_POST["course_id"]) ? (int) $_POST["course_id"] : 0;
$redirect = $_POST["redirect_to"] ?? "edit_course.php";
$allowed_redirects = ["edit_course.php", "manage_courses.php", "admin_dashboard.php"];
if (!in_array($redirect, $allowed_redirects, true)) {
    $redirect = "edit_course.php";
}
$redirect_path = "../public/" . $redirect . "?course_id=" . $course_id;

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

if ($course_id <= 0) {
    $errors[] = "Invalid course selection.";
}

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
    header("Location: $redirect_path");
    exit;
}

$course_check_stmt = mysqli_prepare($conn, "SELECT id FROM courses WHERE id = ? LIMIT 1");
if (!$course_check_stmt) {
    $_SESSION["error"] = "Unable to verify course. Please try again.";
    $_SESSION["old"] = $old;
    header("Location: $redirect_path");
    exit;
}

mysqli_stmt_bind_param($course_check_stmt, "i", $course_id);
mysqli_stmt_execute($course_check_stmt);
$course_result = mysqli_stmt_get_result($course_check_stmt);
$course_row = mysqli_fetch_assoc($course_result);
mysqli_stmt_close($course_check_stmt);

if (!$course_row) {
    $_SESSION["error"] = "Course not found.";
    $_SESSION["old"] = $old;
    header("Location: $redirect_path");
    exit;
}

$teacher_check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? AND role = 'teacher' LIMIT 1");
if (!$teacher_check_stmt) {
    $_SESSION["error"] = "Unable to verify assigned teacher. Please try again.";
    $_SESSION["old"] = $old;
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
    header("Location: $redirect_path");
    exit;
}

$update_stmt = mysqli_prepare(
    $conn,
    "UPDATE courses SET course_code = ?, name = ?, description = ?, course_credits = ?, course_duration = ?, teacher_id = ? WHERE id = ?"
);
if (!$update_stmt) {
    $_SESSION["error"] = "Failed to update course. Please try again.";
    $_SESSION["old"] = $old;
    header("Location: $redirect_path");
    exit;
}

mysqli_stmt_bind_param(
    $update_stmt,
    "sssiiii",
    $course_code,
    $course_name,
    $course_description,
    $credits_value,
    $duration_value,
    $teacher_id,
    $course_id
);

$result = mysqli_stmt_execute($update_stmt);
mysqli_stmt_close($update_stmt);

if (!$result) {
    $error_message = "Failed to update course. Please try again.";
    if (mysqli_errno($conn) === 1062) {
        $error_message = "Course code already exists.";
    }
    $_SESSION["error"] = $error_message;
    $_SESSION["old"] = $old;
    header("Location: $redirect_path");
    exit;
}

unset($_SESSION["error"], $_SESSION["old"]);
$_SESSION["success"] = "Course updated successfully.";
header("Location: $redirect_path");
exit;
?>