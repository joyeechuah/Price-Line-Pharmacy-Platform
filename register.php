<?php
// STEP 1: Start the session.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

// Registration is for guests. Logged-in users already have an account.
if (!isGuest()) {
    header('Location: homepage.php');
    exit;
}

// STEP 2: Include the database connection.
require_once __DIR__ . '/config/database.php';

// STEP 3: Set up the starting values for the error message and the form.
$error = '';
$name = '';
$email = '';

// STEP 4: Run this code only when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // STEP 5: Get the submitted values.
    $name            = trim($_POST['name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // STEP 6: Check whether the email is already registered.
    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$email]);

    // STEP 7: Check the submitted information.
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please complete all fields.';
    } elseif (mb_strlen($name) > 100 || strlen($email) > 255) {
        $error = 'Your name must be 100 characters or fewer, and your email 255 or fewer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must have at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The passwords do not match.';
    } elseif ($stmt->fetch()) {
        $error = 'That email is already registered.';
    } else {
        // STEP 8: Hash the password and create the account.
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
        $stmt->execute([$name, $email, $hashedPassword]);

        // STEP 9: Log the new customer in.
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => $pdo->lastInsertId(),
            'name'    => $name,
            'email'   => $email,
            'role'    => 'customer',
        ];

        // STEP 10: login.php sends logged-in users to the correct page.
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create an account | Price Line Pharmacy</title>
    <link rel="stylesheet" href="CSS/base.css">
    <link rel="stylesheet" href="CSS/navbar.css">
    <link rel="stylesheet" href="CSS/customer.css">
    <script src="js/site.js" defer></script>
</head>
<body class="auth-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header class="auth-header">
        <a href="homepage.php" class="brand">
            <img src="images/logo-mark.png" alt="" width="40" height="40">
            <span class="brand-text">
                <span class="brand-name">Price <span>Line</span></span>
                <span class="brand-sub">Pharmacy</span>
            </span>
            <span class="visually-hidden">, back to the homepage</span>
        </a>
    </header>
    <main id="main-content" class="auth-main">
        <div class="auth-card">
            <h1>Create an account</h1>
            <p class="muted">Check out, follow your orders and ask a pharmacist.</p>

            <?php if ($error !== ''): ?>
                <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" maxlength="100" autocomplete="name" required>
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" maxlength="255" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <p class="hint" id="password-hint">At least 8 characters.</p>
                    <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-hint" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-blue btn-block">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
        </div>
        <a href="homepage.php" class="back-link"><?php echo icon('arrow-left', 18); ?>Back to the shop</a>
    </main>

    <footer class="auth-footer">
        <p>&copy; <?php echo date('Y'); ?> Price Line Pharmacy. Malaysia.</p>
    </footer>
</body>
</html>
