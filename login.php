
<?php

require_once 'includes/db.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = sanitize($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc(); 
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] === 'admin') {
                redirect('admin.php');
            } else {
                redirect('index.php');
            }

        } else {
            $error = "Incorrect email or password. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">📚 CommunityBooks</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="browser.php">Browse</a>
            <a href="login.php" class="btn-login">Login</a>
            <a href="register.php" class="btn-register">Register</a>
        </div>
    </nav>

    <div class="page-wrapper">
        <div class="form-card">

            <div class="card-header">
                <div class="header-icon">📚</div>
                <h1>Welcome Back</h1>
                <p>Log in to your account</p>
            </div>

            <form class="login-form" action="login.php" method="POST">

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="e.g. khensani@email.com" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password"
                               placeholder="Enter your password" required>
                        <button type="button" id="toggle-password">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Log In</button>

            </form>

            <div class="divider"><span>or</span></div>

            <div class="card-footer">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
            </div>

        </div>
    </div>

    <script src="js/login.js"></script>
</body>
</html>
