<?php
session_start();

require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../public/register.php");
    exit;
}

$required = ["name", "email", "username", "password", "confirm_password", "role"];
$missing = [];

foreach ($required as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === "") {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    $_SESSION["error"] = "All fields are required.";
    $_SESSION["old"] = [
        "name" => $_POST["name"] ?? "",
        "email" => $_POST["email"] ?? "",
        "username" => $_POST["username"] ?? "",
        "role" => $_POST["role"] ?? "",
    ];
    header("Location: ../public/register.php");
    exit;
}

if ($_POST["password"] !== $_POST["confirm_password"]) {
    $_SESSION["error"] = "Passwords do not match. Please try again.";
    $_SESSION["old"] = [
        "name" => $_POST["name"] ?? "",
        "email" => $_POST["email"] ?? "",
        "username" => $_POST["username"] ?? "",
        "role" => $_POST["role"] ?? "",
    ];
    header("Location: ../public/register.php");
    exit;
}

unset($_SESSION["error"], $_SESSION["old"]);

$name = trim($_POST["name"]);
$email = trim($_POST["email"]);
$username = trim($_POST["username"]);
$password = $_POST["password"];
$role = $_POST["role"];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION["error"] = "Please enter a valid email address.";
    $_SESSION["old"] = [
        "name" => $name,
        "email" => $email,
        "username" => $username,
        "role" => $role,
    ];
    header("Location: ../public/register.php");
    exit;
}

$allowed_roles = ["student", "teacher", "instructor", "admin"];
if (!in_array($role, $allowed_roles, true)) {
    $_SESSION["error"] = "Invalid role selected.";
    $_SESSION["old"] = [
        "name" => $name,
        "email" => $email,
        "username" => $username,
        "role" => "",
    ];
    header("Location: ../public/register.php");
    exit;
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
if ($role === "teacher" || $role === "instructor") {
    $db_role = "teacher";
} else if ($role === "admin") {
    $db_role = "admin";
} else {
    $db_role = "student";
}

$insert_user_query = "INSERT INTO users (name, email, username, password, role) VALUES (?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insert_user_query);

if (!$stmt) {
    $_SESSION["error"] = "Registration failed. Please try again.";
    $_SESSION["old"] = [
        "name" => $name,
        "email" => $email,
        "username" => $username,
        "role" => $role,
    ];
    header("Location: ../public/register.php");
    exit;
}

mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $username, $hashed_password, $db_role);
$result = mysqli_stmt_execute($stmt);

if (!$result) {
    $error_message = "Registration failed. Please try again.";
    if (mysqli_errno($conn) === 1062) {
        $error_message = "Username or email already exists.";
    }
    $_SESSION["error"] = $error_message;
    $_SESSION["old"] = [
        "name" => $name,
        "email" => $email,
        "username" => $username,
        "role" => $role,
    ];
    header("Location: ../public/register.php");
    exit;
}

mysqli_stmt_close($stmt);

$_SESSION["username"] = $username;

if ($role === "teacher" || $role === "instructor") {
    header("Location: ../public/teacher_dashboard.php");
    exit;
} else if ($role === "student") {
    header("Location: ../public/student_dashboard.php");
    exit;
} else if ($role === "admin") {
    header("Location: ../public/admin_dashboard.php");
    exit;
} else {
    $_SESSION["error"] = "Invalid role selected.";
    header("Location: ../public/register.php");
    exit;
}

exit;
?>