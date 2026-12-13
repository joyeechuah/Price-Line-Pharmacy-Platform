<?php
// Confirmation shown after checkout. Customers can only open their own orders.
require_once __DIR__ . '/../includes/auth.php';

if (!isCustomer()) {
    $_SESSION['after_login'] = 'customer/orders.php';
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

$orderId = (int) ($_GET['order'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
$stmt->execute([$orderId, $_SESSION['user']['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Unknown order, or an order that belongs to someone else: go to the order list.
if (!$order) {
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT SUM(quantity) AS total FROM order_items WHERE order_id = ?');
$stmt->execute([$orderId]);
$itemCount = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$cartCount = getCartCount($pdo);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order placed | Price Line Pharmacy</title>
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
                        <li aria-current="page">Order placed</li>
                    </ol>
                </nav>
                <h1>Order placed</h1>
            </div>
        </div>

        <div class="container page-body confirmation">
            <ol class="steps" aria-label="Checkout progress">
                <li class="is-done"><span class="step-number"><?php echo icon('check', 14); ?></span>Cart</li>
                <li class="is-done"><span class="step-number"><?php echo icon('check', 14); ?></span>Checkout</li>
                <li class="is-current" aria-current="step"><span class="step-number">3</span>Confirmation</li>
            </ol>

            <section class="panel confirmation-card" aria-labelledby="confirmation-heading">
                <div class="panel-title">
                    <span class="icon-tile"><?php echo icon('check', 22); ?></span>
                    <div>
                        <h2 id="confirmation-heading">Order #<?php echo (int) $order['order_id']; ?> received</h2>
                        <p class="hint" role="status">Thank you. We have received your order. No online payment was collected.</p>
                    </div>
                </div>
                <dl class="summary-list confirmation-list">
                    <div><dt>Items</dt><dd><?php echo $itemCount === 1 ? '1 item' : $itemCount . ' items'; ?></dd></div>
                    <div><dt>Order total</dt><dd><strong><?php echo formatPrice($order['total_amount']); ?></strong></dd></div>
                    <div><dt>Status</dt><dd><?php echo statusBadge($order['status']); ?></dd></div>
                    <div><dt>Delivery address</dt><dd><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></dd></div>
                    <div><dt>Contact number</dt><dd><?php echo htmlspecialchars($order['phone']); ?></dd></div>
                </dl>
                <div class="form-actions">
                    <a href="orders.php?order=<?php echo (int) $order['order_id']; ?>#order-<?php echo (int) $order['order_id']; ?>" class="btn btn-blue">View order details<?php echo icon('arrow-right', 18); ?></a>
                    <a href="products.php" class="btn btn-secondary">Continue shopping</a>
                </div>
            </section>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
