<?php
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
            <div class="col-12 col-sm-10 col-md-6 col-lg-4">
                <main class="form-signin w-100 m-auto">
                    <div class="card shadow-sm hero-card">
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <img class="brand-logo hero-logo" src="../assets/images/logo.png" alt="Learnify logo">
                            </div>
                            <h1 class="h3 mb-3 fw-normal">Welcome again</h1>
                            <form action="../validations/login_validation.php" method="POST">
                                <div class="form-floating mb-3">
                                    <input class="form-control" type="text" id="username" name="username"
                                        placeholder="example@email.com"
                                        value="<?php echo htmlspecialchars($old["username"] ?? ""); ?>" required>
                                    <label for="username">Username:</label>
                                </div>

                                <div class="form-floating mb-3">
                                    <input class="form-control" type="password" id="password" name="password"
                                        placeholder="Password" required>
                                    <label for="password">Password:</label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2">Login</button>
                                <a href="./register.php" class="btn btn-link w-100">Don't have an account? Register</a>


                                <?php
                                if (!empty($error)) {
                                    echo "<div class='alert alert-danger mt-3 mb-0' role='alert'>" . htmlspecialchars($error) . "</div>";
                                }
                                ?>
                            </form>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>
</body>

</html>