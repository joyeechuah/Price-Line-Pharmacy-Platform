<?php
// STEP 1: Check login and allow admins only.
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// STEP 2: Connect to the database.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

// STEP 3: Update the order status when a button is clicked.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['order_id'] ?? 0);

    // An order moves one step at a time: pending, then shipped, then delivered.
    $stmt = null;
    if ($action === 'shipped') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'shipped' WHERE order_id = ? AND status = 'pending'");
        $stmt->execute([$id]);
    }

    if ($action === 'delivered') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE order_id = ? AND status = 'shipped'");
        $stmt->execute([$id]);
    }

    // Say whether the change was saved. It is not saved if the order was already moved on.
    if ($stmt && $stmt->rowCount() === 1) {
        $_SESSION['admin_orders_message'] = 'Order #' . $id . ' marked as ' . $action . '.';
    } else {
        $_SESSION['admin_orders_error'] = 'Order #' . $id . ' was not changed. Its status may already have been updated.';
    }

    // Reload without repeating the action on refresh, and keep the order open.
    header('Location: orders.php?view=' . $id . '#order-detail');
    exit;
}

// STEP 4: Read orders and their customers' names and emails.
// JOIN combines matching records from two tables.
$stmt = $pdo->query(
    'SELECT orders.*, users.name AS customer_name, users.email AS customer_email
     FROM orders
     JOIN users ON orders.user_id = users.user_id
     ORDER BY orders.created_at DESC, orders.order_id DESC'
);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STEP 5: Read the items in the orders with their product names and images.
$stmt = $pdo->query(
    'SELECT order_items.*, products.name AS product_name, products.image_url
     FROM order_items
     JOIN products ON order_items.product_id = products.product_id
     ORDER BY order_items.order_item_id'
);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = $_SESSION['admin_orders_message'] ?? '';
$error = $_SESSION['admin_orders_error'] ?? '';
unset($_SESSION['admin_orders_message'], $_SESSION['admin_orders_error']);

// Group the items by order.
$itemsByOrder = [];
foreach ($items as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}

// Find the order being viewed, if any.
$viewId = (int) ($_GET['view'] ?? 0);
$viewOrder = null;
foreach ($orders as $order) {
    if ((int) $order['order_id'] === $viewId) {
        $viewOrder = $order;
    }
}

// Filter the list by status.
$statuses = ['pending' => 'Pending', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
$filterStatus = $_GET['status'] ?? '';
if (!isset($statuses[$filterStatus])) {
    $filterStatus = '';
}
$statusCounts = ['pending' => 0, 'shipped' => 0, 'delivered' => 0];
foreach ($orders as $order) {
    $statusCounts[$order['status']] = ($statusCounts[$order['status']] ?? 0) + 1;
}
$allCount = count($orders);
if ($filterStatus !== '') {
    $orders = array_filter($orders, function ($order) use ($filterStatus) {
        return $order['status'] === $filterStatus;
    });
}
$listQuery = $filterStatus !== '' ? '&status=' . $filterStatus : '';
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'orders'; $pageTitle = 'Orders'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Fulfilment</p>
                <h1>Orders</h1>
                <p>View customer orders and move each one from pending to shipped to delivered.</p>
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <p class="admin-success" role="status"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="admin-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($viewOrder): ?>
            <?php $orderId = (int) $viewOrder['order_id']; ?>
            <section class="panel detail-panel" id="order-detail" aria-labelledby="detail-heading">
                <div class="detail-head">
                    <h2 id="detail-heading">Order #<?php echo $orderId; ?></h2>
                    <?php echo statusBadge($viewOrder['status']); ?>
                </div>
                <dl class="detail-grid">
                    <div><dt>Customer</dt><dd><?php echo htmlspecialchars($viewOrder['customer_name']); ?><br><?php echo htmlspecialchars($viewOrder['customer_email']); ?></dd></div>
                    <div><dt>Contact number</dt><dd><?php echo htmlspecialchars($viewOrder['phone']); ?></dd></div>
                    <div><dt>Delivery address</dt><dd><?php echo nl2br(htmlspecialchars($viewOrder['delivery_address'])); ?></dd></div>
                    <div><dt>Placed</dt><dd><?php echo formatDate($viewOrder['created_at'], true); ?></dd></div>
                </dl>
                <ul class="line-items">
                    <?php foreach ($itemsByOrder[$orderId] ?? [] as $item): ?>
                        <li>
                            <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="" width="44" height="44">
                            <span>
                                <span class="cell-title"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                <span class="cell-sub"><?php echo (int) $item['quantity']; ?> &times; <?php echo formatPrice($item['price_at_purchase']); ?></span>
                            </span>
                            <span class="line-total"><?php echo formatPrice($item['price_at_purchase'] * $item['quantity']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="detail-total"><span>Order total</span><span><?php echo formatPrice($viewOrder['total_amount']); ?></span></p>
                <div class="form-actions">
                    <?php if ($viewOrder['status'] === 'pending' || $viewOrder['status'] === 'shipped'): ?>
                        <form action="orders.php" method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                            <?php if ($viewOrder['status'] === 'pending'): ?>
                                <button type="submit" name="action" value="shipped" class="btn btn-blue"><?php echo icon('truck', 18); ?>Mark as shipped</button>
                            <?php else: ?>
                                <button type="submit" name="action" value="delivered" class="btn btn-blue"><?php echo icon('check', 18); ?>Mark as delivered</button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <p class="muted">This order has been delivered. No further steps are needed.</p>
                    <?php endif; ?>
                    <a href="orders.php<?php echo $filterStatus !== '' ? '?status=' . $filterStatus : ''; ?>" class="btn btn-secondary">Close</a>
                </div>
            </section>
        <?php elseif ($viewId > 0): ?>
            <p class="admin-error" role="alert">Order #<?php echo $viewId; ?> was not found.</p>
        <?php endif; ?>

        <section aria-labelledby="list-heading">
            <h2 id="list-heading" class="visually-hidden">Order list</h2>
            <form action="orders.php" method="GET" class="filter-bar" data-auto-submit>
                <div class="field">
                    <label for="filter-status">Status</label>
                    <select id="filter-status" name="status">
                        <option value="">All statuses (<?php echo $allCount; ?>)</option>
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?php echo $value; ?>"<?php if ($filterStatus === $value) echo ' selected'; ?>><?php echo $label; ?> (<?php echo $statusCounts[$value]; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-secondary">Apply</button>
                    <?php if ($filterStatus !== ''): ?><a href="orders.php" class="btn-link">Clear</a><?php endif; ?>
                </div>
            </form>

            <p class="result-count" role="status">Showing <?php echo count($orders); ?> of <?php echo $allCount; ?> orders</p>

            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <h3><?php echo $filterStatus !== '' ? 'No orders with this status' : 'No orders yet'; ?></h3>
                    <p>Customer orders appear here after checkout.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Customer orders, newest first</caption>
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Placed</th>
                                <th scope="col" class="num">Items</th>
                                <th scope="col" class="num">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderId = (int) $order['order_id'];
                                $quantity = 0;
                                foreach ($itemsByOrder[$orderId] ?? [] as $item) {
                                    $quantity += $item['quantity'];
                                }
                                ?>
                                <tr<?php if ($orderId === $viewId) echo ' class="is-selected"'; ?>>
                                    <td><span class="cell-title">#<?php echo $orderId; ?></span></td>
                                    <td>
                                        <span class="cell-title"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                        <span class="cell-sub"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                                    </td>
                                    <td><?php echo formatDate($order['created_at']); ?></td>
                                    <td class="num"><?php echo $quantity; ?></td>
                                    <td class="num"><?php echo formatPrice($order['total_amount']); ?></td>
                                    <td><?php echo statusBadge($order['status']); ?></td>
                                    <td class="actions">
                                        <a href="orders.php?view=<?php echo $orderId . $listQuery; ?>#order-detail" class="btn-link">View<span class="visually-hidden"> order #<?php echo $orderId; ?></span></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

<?php $footerBase = '../'; $footerVariant = 'staff'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
