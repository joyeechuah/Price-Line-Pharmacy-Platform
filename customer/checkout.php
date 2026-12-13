<?php
// STEP 1: Only logged-in customers can place orders.
require_once __DIR__ . '/../includes/auth.php';

if (!isCustomer()) {
    // Come back to checkout after logging in.
    $_SESSION['after_login'] = 'customer/checkout.php';
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

$userId = $_SESSION['user']['user_id'];
$address = '';
$phone = '';
$error = '';

// STEP 2: Read prices and quantities from the database, not the form.
$stmt = $pdo->prepare('SELECT cart_items.product_id, cart_items.quantity,
        products.name, products.price, products.stock
    FROM cart_items
    JOIN products ON cart_items.product_id = products.product_id
    WHERE cart_items.user_id = ? AND products.is_active = 1
    ORDER BY cart_items.cart_item_id');
$stmt->execute([$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STEP 3: Add up the total and check the stock.
$cartCount = 0;
$total = 0;
$cartIssue = '';

foreach ($items as $item) {
    $cartCount += $item['quantity'];
    $total += $item['price'] * $item['quantity'];

    if ($item['quantity'] > $item['stock']) {
        $cartIssue = 'There is not enough stock for ' . $item['name'] . '. Please update your cart before checking out.';
    }
}

// STEP 4: Place the order when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['delivery_address'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');

    if (empty($address) || empty($phone)) {
        $error = 'Please enter your delivery address and contact number.';
    } elseif (!preg_match('/^\+?[0-9 -]{9,20}$/', $phone)) {
        $error = 'Enter a valid contact number, for example 012-3456789.';
    } elseif (mb_strlen($address) > 500) {
        $error = 'The delivery address must be 500 characters or fewer.';
    } elseif (empty($items)) {
        $error = 'Your cart is empty. No order was placed.';
    } elseif ($cartIssue !== '') {
        $error = $cartIssue;
    } else {
        // A transaction saves the order, its items, the new stock and the empty cart together.
        // If any step fails, everything is undone, so a half-finished order is never saved.
        $stockProblem = '';
        $pdo->beginTransaction();

        try {
            // STEP 5: Create the order and remember its new ID.
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, delivery_address, phone, total_amount) VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId, $address, $phone, $total]);
            $orderId = $pdo->lastInsertId();

            // STEP 6: Save each purchase price and reduce its stock.
            foreach ($items as $item) {
                $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)');
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);

                // Only reduce the stock if there is still enough. This stops two customers
                // from both buying the last item at the same time.
                $stmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?');
                $stmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);

                if ($stmt->rowCount() === 0) {
                    $stockProblem = $item['name'];
                    throw new Exception('Not enough stock.');
                }
            }

            // STEP 7: Empty the customer's cart.
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $stmt->execute([$userId]);

            $pdo->commit();

            // Show the confirmation page for this order.
            header('Location: order-confirmation.php?order=' . (int) $orderId);
            exit;
        } catch (Exception $e) {
            // Undo everything saved in this order.
            $pdo->rollBack();

            if ($stockProblem !== '') {
                $error = 'There is not enough stock for ' . $stockProblem . '. Please update your cart before checking out.';
            } else {
                $error = 'Your order could not be placed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/customer.css">
    <script src="../js/site.js" defer></script>
</head>
<body>
<?php $navBase = '../'; $currentPage = 'checkout'; require __DIR__ . '/../includes/navbar.php'; ?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="../homepage.php">Home</a></li>
                        <li><a href="cart.php">Shopping cart</a></li>
                        <li aria-current="page">Checkout</li>
                    </ol>
                </nav>
                <h1>Checkout</h1>
                <p class="lead">Enter your delivery details, then review and place your order.</p>
            </div>
        </div>

        <div class="container page-body">
            <ol class="steps" aria-label="Checkout progress">
                <li class="is-done"><span class="step-number"><?php echo icon('check', 14); ?></span><a href="cart.php">Cart</a></li>
                <li class="is-current" aria-current="step"><span class="step-number">2</span>Checkout</li>
                <li><span class="step-number">3</span>Confirmation</li>
            </ol>

            <?php if ($error !== ''): ?>
                <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <?php if (empty($items)): ?>
                <div class="empty-state">
                    <span class="icon-tile"><?php echo icon('cart', 26); ?></span>
                    <h2>Your cart is empty</h2>
                    <p>Add products to your cart before you check out.</p>
                    <a href="products.php" class="btn">Browse products</a>
                </div>
            <?php else: ?>
                <?php if ($cartIssue !== '' && $cartIssue !== $error): ?>
                    <p class="customer-error" role="alert"><?php echo htmlspecialchars($cartIssue); ?> <a href="cart.php">Go to your cart</a></p>
                <?php endif; ?>
                <div class="checkout-layout">
                    <section class="panel" aria-labelledby="delivery-heading">
                        <div class="panel-title">
                            <span class="icon-tile"><?php echo icon('truck', 20); ?></span>
                            <div>
                                <h2 id="delivery-heading">Delivery details</h2>
                                <p class="hint">Delivering to a Malaysian address. Both fields are required.</p>
                            </div>
                        </div>
                        <form action="checkout.php" method="POST" id="checkout-form">
                            <div class="field">
                                <label for="delivery-address">Delivery address</label>
                                <p class="hint" id="address-hint">Include the house number, street, postcode, town or city, and state.</p>
                                <textarea id="delivery-address" name="delivery_address" rows="4" maxlength="500" autocomplete="street-address" aria-describedby="address-hint" required><?php echo htmlspecialchars($address); ?></textarea>
                            </div>
                            <div class="field">
                                <label for="phone">Contact number</label>
                                <p class="hint" id="phone-hint">For example, 012-345 6789.</p>
                                <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel" aria-describedby="phone-hint" value="<?php echo htmlspecialchars($phone); ?>" required>
                            </div>
                        </form>
                    </section>

                    <aside class="panel panel-muted order-summary" aria-labelledby="order-summary-heading">
                        <h2 id="order-summary-heading" class="panel-heading">Order summary</h2>
                        <ul class="summary-items">
                            <?php foreach ($items as $item): ?>
                                <li>
                                    <span><strong><?php echo htmlspecialchars($item['name']); ?></strong><?php echo (int) $item['quantity']; ?> &times; <?php echo formatPrice($item['price']); ?></span>
                                    <span><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <dl class="summary-list">
                            <div><dt>Subtotal (<?php echo $cartCount === 1 ? '1 item' : $cartCount . ' items'; ?>)</dt><dd><?php echo formatPrice($total); ?></dd></div>
                            <div class="summary-total"><dt>Order total</dt><dd><?php echo formatPrice($total); ?></dd></div>
                        </dl>
                        <p class="summary-note">No online payment is collected. You do not need to enter payment details.</p>
                        <button type="submit" form="checkout-form" class="btn btn-blue btn-block"<?php if ($cartIssue !== '') echo ' disabled'; ?>>Place order<?php echo icon('arrow-right', 18); ?></button>
                    </aside>
                </div>
                <a href="cart.php" class="back-link"><?php echo icon('arrow-left', 18); ?>Back to cart</a>
            <?php endif; ?>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
