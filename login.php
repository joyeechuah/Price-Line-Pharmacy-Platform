<?php
// STEP 1: Start the session and connect to the database.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart.php';

$error = '';
$email = '';

// STEP 2: Check the email and password when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        // STEP 3: Password is correct, so save the user to the session.
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => $user['user_id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'role'    => $user['role'],
        ];
    } else {
        $error = 'Invalid email or password.';
    }
}

// STEP 4: Send logged-in users to the correct area for their role.
if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit;
}

if (isPharmacist()) {
    header('Location: pharmacist/dashboard.php');
    exit;
}

if (isStorekeeper()) {
    header('Location: admin/products.php');
    exit;
}

if (isCustomer()) {
    // Keep the items the customer added before logging in.
    saveGuestCart($pdo, $_SESSION['user']['user_id']);

    // Return to the page that asked the customer to log in.
    $nextPage = $_SESSION['after_login'] ?? 'customer/products.php';
    unset($_SESSION['after_login']);

    header('Location: ' . $nextPage);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | Price Line Pharmacy</title>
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
            <h1>Log in</h1>
            <p class="muted">Welcome back to Price Line Pharmacy.</p>
            <?php $nextPage = $_SESSION['after_login'] ?? ''; ?>
            <?php if ($nextPage === 'customer/checkout.php'): ?>
                <p class="alert alert-info"><?php echo icon('info', 18); ?><span>Log in to continue to checkout. Your items stay in your cart.</span></p>
            <?php elseif ($nextPage === 'customer/consultation.php'): ?>
                <p class="alert alert-info"><?php echo icon('info', 18); ?><span>Log in to send a question to a pharmacist.</span></p>
            <?php elseif ($nextPage !== ''): ?>
                <p class="alert alert-info"><?php echo icon('info', 18); ?><span>Please log in to view that page.</span></p>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-blue btn-block">Log in</button>
            </form>

            <p class="auth-switch">New to Price Line Pharmacy? <a href="register.php">Create an account</a></p>
        </div>
        <a href="homepage.php" class="back-link"><?php echo icon('arrow-left', 18); ?>Back to the shop</a>
    </main>

    <footer class="auth-footer">
        <p>&copy; <?php echo date('Y'); ?> Price Line Pharmacy. Malaysia.</p>
    </footer>
</body>
</html>
