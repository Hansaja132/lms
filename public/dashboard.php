<?php
session_start();
if (empty($_SESSION["username"])) {
    header("Location: ../public/login.php");
    exit;
}

$role = $_SESSION["role"] ?? "";
if ($role === "student") {
    header("Location: ../public/student_dashboard.php");
    exit;
}
if ($role === "teacher") {
    header("Location: ../public/teacher_dashboard.php");
    exit;
}
if ($role === "admin") {
    header("Location: ../public/admin_dashboard.php");
    exit;
}

header("Location: ../index.php");
exit;
?>