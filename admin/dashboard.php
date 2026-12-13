<?php
require_once __DIR__ . '/../includes/auth.php';

// Only admins can open this page.
if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

$name = $_SESSION['user']['name'];

// Numbers for the overview tiles. Each query is fixed text with no user input.
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$lowStock = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= ' . LOW_STOCK_LEVEL)->fetchColumn();
$pendingRequests = (int) $pdo->query("SELECT COUNT(*) FROM consultations WHERE status = 'pending'")->fetchColumn();
$customers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// The five newest orders.
$recentOrders = $pdo->query('SELECT orders.order_id, orders.total_amount, orders.status, orders.created_at, users.name AS customer_name
    FROM orders
    JOIN users ON orders.user_id = users.user_id
    ORDER BY orders.created_at DESC, orders.order_id DESC
    LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview | Admin | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'dashboard'; $pageTitle = 'Overview'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Administrator</p>
                <h1>Overview</h1>
                <p>Welcome, <?php echo htmlspecialchars($name); ?>. Here is what needs attention today.</p>
            </div>
        </div>

        <div class="stat-grid">
            <a href="orders.php?status=pending" class="stat-tile">
                <span class="icon-tile is-blue"><?php echo icon('clipboard', 20); ?></span>
                <span><strong><?php echo $pendingOrders; ?></strong>Pending orders</span>
            </a>
            <a href="products.php?stock=low" class="stat-tile">
                <span class="icon-tile"><?php echo icon('package', 20); ?></span>
                <span><strong><?php echo $lowStock; ?></strong>Products low or out of stock</span>
            </a>
            <a href="consultation.php" class="stat-tile">
                <span class="icon-tile"><?php echo icon('message', 20); ?></span>
                <span><strong><?php echo $pendingRequests; ?></strong>Pending consultations</span>
            </a>
            <a href="users.php?role=customer" class="stat-tile">
                <span class="icon-tile is-blue"><?php echo icon('users', 20); ?></span>
                <span><strong><?php echo $customers; ?></strong>Customer accounts</span>
            </a>
        </div>

        <?php if ($pendingOrders > 0): ?>
            <section class="staff-banner staff-section" aria-labelledby="banner-heading">
                <div>
                    <p class="eyebrow">Orders</p>
                    <h2 id="banner-heading">Keep orders moving</h2>
                    <p><?php echo $pendingOrders === 1 ? '1 order is' : $pendingOrders . ' orders are'; ?> waiting to be shipped.</p>
                </div>
                <a href="orders.php?status=pending" class="btn btn-secondary">Review pending orders<?php echo icon('arrow-right', 18); ?></a>
            </section>
        <?php endif; ?>

        <div class="staff-columns staff-section">
            <section aria-labelledby="recent-heading">
                <div class="staff-section-head">
                    <h2 id="recent-heading">Recent orders</h2>
                    <a href="orders.php" class="section-link">View all orders<?php echo icon('arrow-right', 18); ?></a>
                </div>
                <?php if (empty($recentOrders)): ?>
                    <div class="empty-state"><h3>No orders yet</h3><p>New customer orders will appear here.</p></div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <caption class="visually-hidden">The five newest orders</caption>
                            <thead>
                                <tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col" class="num">Total</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><a href="orders.php?view=<?php echo (int) $order['order_id']; ?>#order-detail">#<?php echo (int) $order['order_id']; ?></a></td>
                                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                        <td><?php echo formatDate($order['created_at']); ?></td>
                                        <td><?php echo statusBadge($order['status']); ?></td>
                                        <td class="num"><?php echo formatPrice($order['total_amount']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel" aria-labelledby="links-heading">
                <h2 id="links-heading" class="panel-heading">Quick links</h2>
                <ul class="quick-links">
                    <li><a href="products.php?add=1#product-form"><?php echo icon('plus', 18); ?>Add a product<?php echo icon('chevron-right', 16); ?></a></li>
                    <li><a href="users.php?add=1#user-form"><?php echo icon('user-check', 18); ?>Create a staff account<?php echo icon('chevron-right', 16); ?></a></li>
                    <li><a href="consultation.php"><?php echo icon('message', 18); ?>Review consultations<?php echo icon('chevron-right', 16); ?></a></li>
                    <li><a href="../homepage.php"><?php echo icon('store', 18); ?>View the shop<?php echo icon('chevron-right', 16); ?></a></li>
                </ul>
            </section>
        </div>
    </main>

<?php $footerBase = '../'; $footerVariant = 'staff'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
