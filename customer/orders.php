<?php
// STEP 1: Check login and allow customers only.
require_once __DIR__ . '/../includes/auth.php';

if (!isCustomer()) {
    // Come back to this page after logging in.
    $_SESSION['after_login'] = 'customer/orders.php';
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

$userId = $_SESSION['user']['user_id'];
$message = $_SESSION['order_message'] ?? '';
unset($_SESSION['order_message']);

// STEP 2: Read only the logged-in customer's orders.
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, order_id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STEP 3: Read only items belonging to those orders, with their product names and images.
$stmt = $pdo->prepare('SELECT order_items.order_id, order_items.quantity, order_items.price_at_purchase,
        products.name AS product_name, products.image_url
    FROM order_items
    JOIN orders ON order_items.order_id = orders.order_id
    JOIN products ON order_items.product_id = products.product_id
    WHERE orders.user_id = ?
    ORDER BY order_items.order_item_id');
$stmt->execute([$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group the items by order, so each order lists its own items.
$itemsByOrder = [];
foreach ($items as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}

// Open the order named in the address (from the confirmation page), or the newest one.
$openOrder = (int) ($_GET['order'] ?? 0);
if ($openOrder === 0 && !empty($orders)) {
    $openOrder = (int) $orders[0]['order_id'];
}

$cartCount = getCartCount($pdo);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My account | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/customer.css">
    <script src="../js/site.js" defer></script>
</head>
<body>
<?php $navBase = '../'; $currentPage = 'orders'; require __DIR__ . '/../includes/navbar.php'; ?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="../homepage.php">Home</a></li>
                        <li aria-current="page">My account</li>
                    </ol>
                </nav>
                <h1>My account</h1>
                <p class="lead">Signed in as <?php echo htmlspecialchars($_SESSION['user']['name']); ?>.</p>
            </div>
        </div>

        <div class="container page-body account-layout">
            <nav class="account-nav" aria-label="Account">
                <ul>
                    <li><a href="orders.php" aria-current="page"><?php echo icon('package', 18); ?>My orders</a></li>
                    <li><a href="consultation.php"><?php echo icon('message', 18); ?>Consultations</a></li>
                    <li><a href="../membership-benefits.php"><?php echo icon('user-check', 18); ?>Membership benefits</a></li>
                    <li>
                        <form action="../logout.php" method="POST">
                            <button type="submit"><?php echo icon('log-out', 18); ?>Log out</button>
                        </form>
                    </li>
                </ul>
            </nav>

            <section class="account-content" aria-labelledby="orders-heading">
                <h2 id="orders-heading" class="account-heading">My orders</h2>
                <p class="muted">View order items, delivery details and status.</p>

                <?php if ($message !== ''): ?>
                    <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>

                <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <span class="icon-tile"><?php echo icon('package', 26); ?></span>
                        <h3>No orders yet</h3>
                        <p>Your orders appear here after you complete checkout. Items in your cart are not orders yet.</p>
                        <a href="products.php" class="btn">Browse products</a>
                    </div>
                <?php else: ?>
                    <div class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $orderId = (int) $order['order_id'];
                            $orderItems = $itemsByOrder[$orderId] ?? [];
                            $quantity = 0;
                            foreach ($orderItems as $item) {
                                $quantity += $item['quantity'];
                            }
                            ?>
                            <details class="order-row" id="order-<?php echo $orderId; ?>"<?php if ($orderId === $openOrder) echo ' open'; ?>>
                                <summary>
                                    <span class="order-row-id">
                                        <strong>Order #<?php echo $orderId; ?></strong>
                                        <span><?php echo formatDate($order['created_at']); ?> &middot; <?php echo $quantity === 1 ? '1 item' : $quantity . ' items'; ?></span>
                                    </span>
                                    <?php echo statusBadge($order['status']); ?>
                                    <strong class="order-row-total"><?php echo formatPrice($order['total_amount']); ?></strong>
                                    <span class="order-row-toggle" aria-hidden="true">Details<?php echo icon('chevron-down', 16); ?></span>
                                </summary>
                                <div class="order-row-body">
                                    <h3>Items ordered</h3>
                                    <ul class="line-items">
                                        <?php if (empty($orderItems)): ?>
                                            <li>No purchased items were recorded for this order.</li>
                                        <?php endif; ?>
                                        <?php foreach ($orderItems as $item): ?>
                                            <li>
                                                <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="" width="48" height="48">
                                                <span>
                                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                    <!-- Use the price saved at checkout, not today's product price. -->
                                                    <span class="cell-sub"><?php echo (int) $item['quantity']; ?> &times; <?php echo formatPrice($item['price_at_purchase']); ?></span>
                                                </span>
                                                <span class="line-total"><?php echo formatPrice($item['price_at_purchase'] * $item['quantity']); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <dl class="detail-grid">
                                        <div><dt>Delivery address</dt><dd><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></dd></div>
                                        <div><dt>Contact number</dt><dd><?php echo htmlspecialchars($order['phone']); ?></dd></div>
                                        <div><dt>Order total</dt><dd><strong><?php echo formatPrice($order['total_amount']); ?></strong></dd></div>
                                    </dl>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
