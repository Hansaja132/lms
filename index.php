<?php
session_start();
if (isset($_SESSION["username"]) && $_SESSION["username"] !== "") {
    $role = $_SESSION["role"] ?? "";
    if ($role === "student") {
        header("Location: public/student_dashboard.php");
    } else if ($role === "teacher") {
        header("Location: public/teacher_dashboard.php");
    } else if ($role === "admin") {
        header("Location: public/admin_dashboard.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management System</title>
    <link href="assets/images/logo.png" sizes="32x32" type="image/png" rel="icon">
    <link href="assets/images/logo.png" sizes="48x48" type="image/png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</head>

<body class="min-vh-100 d-flex align-items-center hero-page">
    <div class="container text-center d-flex flex-column justify-content-center gap-3">
        <div class="mx-auto">
            <img class="brand-logo hero-logo" src="assets/images/logo.png" alt="Learnify logo">
        </div>
        <h1 class="display-6 text-white">Welcome to the <br>Learning Management System</h1>
        <p class="lead text-white-50">Track courses, progress, and teaching in one place.</p>
        <div class="d-flex gap-2 flex-wrap justify-content-center">
            <a class="btn btn-primary" href="./public/register.php">Create an Account</a>
            <a class="btn btn-outline-secondary" href="./public/login.php">Login</a>
        </div>
    </div>
</body>

</html>