<?php
session_start();
require_once "../config/db.php";

if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../public/dashboard.php");
    exit;
}

$role = $_SESSION["role"] ?? "";
if ($role !== "admin" && $role !== "teacher") {
    $_SESSION["error"] = "Only admins or teachers can enroll students.";
    header("Location: ../public/dashboard.php");
    exit;
}

$student_id = isset($_POST["student_id"]) ? (int) $_POST["student_id"] : 0;
$course_id = isset($_POST["course_id"]) ? (int) $_POST["course_id"] : 0;

$redirect = $_POST["redirect_to"] ?? "teacher_dashboard.php";
$allowed_redirects = ["teacher_dashboard.php", "user_details.php", "manage_users.php"];
if (!in_array($redirect, $allowed_redirects, true)) {
    $redirect = "teacher_dashboard.php";
}

$redirect_path = "../public/" . $redirect;
if ($redirect === "user_details.php") {
    $redirect_user_id = isset($_POST["redirect_user_id"]) ? (int) $_POST["redirect_user_id"] : 0;
    if ($redirect_user_id > 0) {
        $redirect_path .= "?user_id=" . $redirect_user_id;
    }
}

$return_view = $_POST["return_view"] ?? "";
if ($redirect === "teacher_dashboard.php" && $return_view === "enrollments") {
    $_SESSION["return_view"] = "enrollments";
}

$errors = [];

if ($student_id <= 0) {
    $errors[] = "Invalid student selection.";
}

if ($course_id <= 0) {
    $errors[] = "Invalid course selection.";
}

$student_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
if ($student_stmt) {
    mysqli_stmt_bind_param($student_stmt, "i", $student_id);
    mysqli_stmt_execute($student_stmt);
    $student_result = mysqli_stmt_get_result($student_stmt);
    $student_row = mysqli_fetch_assoc($student_result);
    mysqli_stmt_close($student_stmt);
    if (!$student_row) {
        $errors[] = "Selected user is not a student.";
    }
} else {
    $errors[] = "Unable to verify student selection.";
}

$course_stmt = mysqli_prepare($conn, "SELECT id, teacher_id FROM courses WHERE id = ? LIMIT 1");
if ($course_stmt) {
    mysqli_stmt_bind_param($course_stmt, "i", $course_id);
    mysqli_stmt_execute($course_stmt);
    $course_result = mysqli_stmt_get_result($course_stmt);
    $course_row = mysqli_fetch_assoc($course_result);
    mysqli_stmt_close($course_stmt);
    if (!$course_row) {
        $errors[] = "Selected course was not found.";
    }
} else {
    $errors[] = "Unable to verify course selection.";
}

if ($role === "teacher" && empty($errors)) {
    $teacher_id = null;
    $teacher_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($teacher_stmt) {
        mysqli_stmt_bind_param($teacher_stmt, "s", $_SESSION["username"]);
        mysqli_stmt_execute($teacher_stmt);
        $teacher_result = mysqli_stmt_get_result($teacher_stmt);
        $teacher_row = mysqli_fetch_assoc($teacher_result);
        $teacher_id = $teacher_row["id"] ?? null;
        mysqli_stmt_close($teacher_stmt);
    }

    if (!$teacher_id || (int) $course_row["teacher_id"] !== (int) $teacher_id) {
        $errors[] = "You can only enroll students in your own courses.";
    }
}

if (empty($errors)) {
    $existing_stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1"
    );
    if ($existing_stmt) {
        mysqli_stmt_bind_param($existing_stmt, "ii", $student_id, $course_id);
        mysqli_stmt_execute($existing_stmt);
        $existing_result = mysqli_stmt_get_result($existing_stmt);
        $existing_row = mysqli_fetch_assoc($existing_result);
        mysqli_stmt_close($existing_stmt);
        if ($existing_row) {
            $errors[] = "Student is already enrolled in this course.";
        }
    } else {
        $errors[] = "Unable to verify existing enrollments.";
    }
}

if (!empty($errors)) {
    $_SESSION["error"] = implode(" ", $errors);
    header("Location: $redirect_path");
    exit;
}

$insert_stmt = mysqli_prepare(
    $conn,
    "INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)"
);
if (!$insert_stmt) {
    $_SESSION["error"] = "Failed to enroll student. Please try again.";
    header("Location: $redirect_path");
    exit;
}

mysqli_stmt_bind_param($insert_stmt, "ii", $student_id, $course_id);
$result = mysqli_stmt_execute($insert_stmt);
mysqli_stmt_close($insert_stmt);

if (!$result) {
    $_SESSION["error"] = "Failed to enroll student. Please try again.";
    header("Location: $redirect_path");
    exit;
}

$_SESSION["success"] = "Student enrolled successfully.";
header("Location: $redirect_path");
exit;
?>