<?php
require_once "../config/db.php";

session_start();
$old = $_SESSION["old"] ?? [];
$error = $_SESSION["error"] ?? null;
unset($_SESSION["old"], $_SESSION["error"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Management System</title>
    <link href="../assets/images/logo.png" sizes="32x32" type="image/png" rel="icon">
    <link href="../assets/images/logo.png" sizes="48x48" type="image/png" rel="icon">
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

<body class="min-vh-100 d-flex align-items-center auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6">
                <div class="card shadow-sm hero-card">
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img class="brand-logo hero-logo" src="../assets/images/logo.png" alt="Learnify logo">
                        </div>
                        <h1 class="h2 mb-3 fw-normal text-center">Create an Account</h1>
                        <form action="../validations/registration_validations.php" method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name:</label>
                                <input class="form-control" type="text" id="name" name="name"
                                    value="<?php echo htmlspecialchars($old["name"] ?? ""); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <input class="form-control" type="email" id="email" name="email"
                                    value="<?php echo htmlspecialchars($old["email"] ?? ""); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="username" class="form-label">Username:</label>
                                <input class="form-control" type="text" id="username" name="username"
                                    value="<?php echo htmlspecialchars($old["username"] ?? ""); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password:</label>
                                <input class="form-control" type="password" id="password" name="password" required>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password:</label>
                                <input class="form-control" type="password" id="confirm_password"
                                    name="confirm_password" required>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label">Role:</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="student" <?php echo (($old["role"] ?? "") === "student") ? "selected" : ""; ?>>Student</option>
                                    <option value="teacher" <?php echo (($old["role"] ?? "") === "teacher") ? "selected" : ""; ?>>Teacher</option>
                                    <option value="admin" <?php echo (($old["role"] ?? "") === "admin") ? "selected" : ""; ?>>Admin</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary">Register</button>

                            <a href="./login.php" class="btn btn-link">Already have an account? Login</a>

                            <?php
                            if (!empty($error)) {
                                echo "<div class='alert alert-danger mt-3 mb-0' role='alert'>" . htmlspecialchars($error) . "</div>";
                            }
                            ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>