<?php


require_once 'includes/db.php';


if (isLoggedIn()) {
    redirect('index.php');
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name          = sanitize($conn, $_POST['name'] ?? '');
    $email         = sanitize($conn, $_POST['email'] ?? '');
    $student_email = sanitize($conn, $_POST['student_email'] ?? '');
    $password      = $_POST['password'] ?? '';
    $confirm       = $_POST['confirm_password'] ?? '';
    $role          = in_array($_POST['role'], ['buyer','seller']) ? $_POST['role'] : 'buyer';

    if (empty($name)) {
        $errors[] = "Full name is required.";
    }
    if (empty($email)) {
        $errors[] = "Email address is required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $check = $conn->query("SELECT user_id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $errors[] = "An account with this email already exists.";
        }
    }

    if (empty($errors)) {

        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, student_email, password_hash, role)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("sssss", $name, $email, $student_email, $hash, $role);

        if ($stmt->execute()) {
           
            $success = "Registration successful! You can now log in.";
        } else {
            $errors[] = "Something went wrong. Please try again.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Community Books</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/register.css">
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
                <h1>Create Your Account</h1>
            </div>

            <form class="register-form" action="register.php" method="POST">
            
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= $success ?>
                        <a href="login.php">Log in here</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Full Name *</label>
                  
                    <input type="text" id="name" name="name"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                           placeholder="e.g. Khensani Baloyi" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="e.g. khensani@email.com" required>
                </div>

                <div class="form-group">
                    <label for="student_email">
                        Student Email <span class="optional">(optional)</span>
                    </label>
                    <input type="email" id="student_email" name="student_email"
                           value="<?= htmlspecialchars($_POST['student_email'] ?? '') ?>"
                           placeholder="e.g. PT12345@eduvos.ac.za">
                    <small class="hint">Used to verify your student status</small>
                </div>

                <div class="form-group">
                    <label for="role">I want to *</label>
                    <select id="role" name="role" required>
                        <option value="">-- Select an option --</option>
                        <option value="buyer"  <?= (($_POST['role'] ?? '') === 'buyer')  ? 'selected' : '' ?>>Buy books</option>
                        <option value="seller" <?= (($_POST['role'] ?? '') === 'seller') ? 'selected' : '' ?>>Sell books</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password"
                           placeholder="Minimum 8 characters" minlength="8" required>
                    <small class="hint">Must be at least 8 characters</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="Repeat your password" required>
                    <small class="hint" id="match-message"></small>
                </div>

                <button type="submit" class="btn-submit">Create Account</button>

            </form>

            <div class="card-footer">
                Already have an account? <a href="login.php">Log in here</a>
            </div>

        </div>
    </div>

    <script src="js/register.js"></script>
</body>
</html>