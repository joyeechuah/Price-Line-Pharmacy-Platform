<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/icons.php';

$user = $_SESSION['user'] ?? null;
$isCustomer = isCustomer();
$cartCount = getCartCount($pdo);

// Staff members get a link back to their own panel.
$staffPage = '';
if (isAdmin()) {
    $staffPage = 'admin/dashboard.php';
} elseif (isPharmacist()) {
    $staffPage = 'pharmacist/dashboard.php';
} elseif (isStorekeeper()) {
    $staffPage = 'admin/products.php';
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership benefits | Price Line Pharmacy</title>
    <link rel="stylesheet" href="CSS/base.css">
    <link rel="stylesheet" href="CSS/navbar.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/membership-benefits.css">
    <script src="js/site.js" defer></script>
</head>
<body>
<?php $currentPage = 'membership'; require __DIR__ . '/includes/navbar.php'; ?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="homepage.php">Home</a></li>
                        <li aria-current="page">Membership benefits</li>
                    </ol>
                </nav>
                <h1>Membership benefits</h1>
                <p class="lead">A free customer account lets you check out, follow your orders and ask a pharmacist.</p>
            </div>
        </div>

        <div class="container page-body">
            <section class="membership-panel" aria-labelledby="account-heading">
                <div>
                    <?php if (!$user): ?>
                        <h2 id="account-heading">Create your free account</h2>
                        <p>You can browse and fill your cart as a guest. Create an account when you are ready to check out.</p>
                    <?php elseif ($isCustomer): ?>
                        <h2 id="account-heading">Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
                        <p>Your account is ready. Shop, view your orders or send a question to a pharmacist.</p>
                    <?php else: ?>
                        <h2 id="account-heading">Customer account benefits</h2>
                        <p>These benefits are for customer accounts. Staff accounts use the staff workspace.</p>
                    <?php endif; ?>
                </div>
                <div class="membership-actions">
                    <?php if (!$user): ?>
                        <a href="register.php" class="btn btn-blue">Create an account</a>
                        <a href="login.php" class="btn btn-secondary">Log in</a>
                    <?php elseif ($isCustomer): ?>
                        <a href="customer/products.php" class="btn btn-blue">Browse products</a>
                        <a href="customer/orders.php" class="btn btn-secondary">My orders</a>
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($staffPage); ?>" class="btn btn-blue">Back to staff workspace</a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="membership-benefits" aria-labelledby="benefits-heading">
                <h2 id="benefits-heading">What your account includes</h2>
                <ul class="benefits-grid">
                    <li class="benefit-card">
                        <span class="icon-tile"><?php echo icon('cart', 22); ?></span>
                        <h3>Shop online</h3>
                        <p>Add products to your cart, change quantities and place an order with your delivery details.</p>
                    </li>
                    <li class="benefit-card">
                        <span class="icon-tile"><?php echo icon('package', 22); ?></span>
                        <h3>Follow your orders</h3>
                        <p>See every order you have placed, the items in it and its current status.</p>
                    </li>
                    <li class="benefit-card">
                        <span class="icon-tile"><?php echo icon('message', 22); ?></span>
                        <h3>Ask a pharmacist</h3>
                        <p>Send a question with your preferred contact time, and follow its status in your account.</p>
                    </li>
                </ul>
                <p class="membership-note"><?php echo icon('info', 18); ?>This platform does not track or redeem reward points.</p>
            </section>

            <?php if (!$user): ?>
                <section class="membership-steps" aria-labelledby="join-heading">
                    <h2 id="join-heading">How to get started</h2>
                    <ol class="steps-list">
                        <li><strong>Create your account</strong> with your name, email address and a password.</li>
                        <li><strong>Log in</strong> with your email address and password.</li>
                        <li><strong>Shop or ask a pharmacist</strong>. Items in your guest cart are kept when you log in.</li>
                    </ol>
                </section>
            <?php endif; ?>
        </div>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
