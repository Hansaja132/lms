<?php
session_start();
if (isset($_SESSION["username"]) && $_SESSION["username"] !== "") {
    if ($_SESSION["role"] == "student") {
        header("Location: ../public/student_dashboard.php");
    } else if ($_SESSION["role"] == "teacher") {
        header("Location: ../public/teacher_dashboard.php");
    } else {
        header("Location: ../public/dashboard.php");
    }
    exit;
}
require_once '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../public/login.php");
    exit;
}

$required = ["username", "password"];
$missing = [];

foreach ($required as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === "") {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    $_SESSION["error"] = "All fields are required.";
    $_SESSION["old"] = [
        "username" => $_POST["username"] ?? "",
    ];
    header("Location: ../public/login.php");
    exit;
}

$user_input_password = $_POST["password"];
$username = trim($_POST["username"]);

$select_user_query = "SELECT * FROM users WHERE username = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $select_user_query);

if (!$stmt) {
    $_SESSION["error"] = "Login failed. Please try again.";
    $_SESSION["old"] = [
        "username" => $username,
    ];
    header("Location: ../public/login.php");
    exit;
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION["error"] = "Invalid username or password.";
    $_SESSION["old"] = [
        "username" => $_POST["username"] ?? "",
    ];
    header("Location: ../public/login.php");
    exit;
}

$stored_password = $row["password"];
$role = $row["role"];
$name = $row["name"];

if (password_verify($user_input_password, $stored_password)) {
    $_SESSION["error"] = "";
    $_SESSION["username"] = $row["username"];
    $_SESSION["role"] = $role;
    $_SESSION["name"] = $name;
    unset($_SESSION["error"], $_SESSION["old"]);
    if ($role === "teacher") {
        header("Location: ../public/teacher_dashboard.php");
    } else if ($role === "student") {
        header("Location: ../public/student_dashboard.php");
    } else if ($role === "admin") {
        header("Location: ../public/admin_dashboard.php");
    }
    // else {
    //     header("Location: ../public/dashboard.php");
    // }
    exit;
}

if ($user_input_password === $stored_password) {
    $new_hash = password_hash($user_input_password, PASSWORD_DEFAULT);
    $update_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
    if ($update_stmt) {
        mysqli_stmt_bind_param($update_stmt, "ss", $new_hash, $username);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    }

    $_SESSION["error"] = "";
    $_SESSION["username"] = $row["username"];
    $_SESSION["role"] = $role;
    $_SESSION["name"] = $row["name"];
    unset($_SESSION["error"], $_SESSION["old"]);

    if ($role === "teacher") {
        header("Location: ../public/teacher_dashboard.php");
    } else if ($role === "student") {
        header("Location: ../public/student_dashboard.php");
    } else {
        header("Location: ../public/dashboard.php");
    }
    exit;
}

$_SESSION["error"] = "Invalid username or password.";
$_SESSION["old"] = [
    "username" => $username,
];
header("Location: ../public/login.php");
exit;
?>