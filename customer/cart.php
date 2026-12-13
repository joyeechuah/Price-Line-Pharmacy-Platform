<?php
// STEP 1: Guests and customers can view their own cart.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

// Staff accounts do not have a cart.
if (!isGuest() && !isCustomer()) {
    header('Location: ../login.php');
    exit;
}

$user = $_SESSION['user'] ?? null;
$error = '';
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

// STEP 2: Check a submitted Update or Remove form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity  = (int) ($_POST['quantity'] ?? 0);

    if ($action === 'remove') {
        // STEP 3: Remove the item from the saved cart or the guest cart.
        if ($user) {
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$user['user_id'], $productId]);
        } else {
            unset($_SESSION['guest_cart'][$productId]);
        }

        $_SESSION['cart_message'] = 'Item removed from your cart.';
        header('Location: cart.php');
        exit;
    } elseif ($action === 'update') {
        // STEP 4: Check stock before changing the quantity.
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE product_id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($quantity < 1) {
            $error = 'Enter a quantity of at least 1. Use Remove to delete an item.';
        } elseif (!$product || $quantity > $product['stock']) {
            $error = 'There is not enough stock for that quantity.';
        } elseif (!$user && !isset($_SESSION['guest_cart'][$productId])) {
            $error = 'This item is no longer in your cart.';
        } elseif ($user && getCartQuantity($pdo, $user['user_id'], $productId) < 1) {
            $error = 'This item is no longer in your cart.';
        } else {
            if ($user) {
                $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
                $stmt->execute([$quantity, $user['user_id'], $productId]);
            } else {
                $_SESSION['guest_cart'][$productId] = $quantity;
            }

            $_SESSION['cart_message'] = 'Cart quantity updated.';
            header('Location: cart.php');
            exit;
        }
    }
}

// STEP 5: Read the cart using current product names, prices and stock.
$items = [];

if ($user) {
    $stmt = $pdo->prepare('SELECT cart_items.product_id, cart_items.quantity,
            products.name, products.category, products.price, products.stock, products.image_url
        FROM cart_items
        JOIN products ON cart_items.product_id = products.product_id
        WHERE cart_items.user_id = ? AND products.is_active = 1
        ORDER BY cart_items.cart_item_id DESC');
    $stmt->execute([$user['user_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare('SELECT product_id, name, category, price, stock, image_url
        FROM products WHERE product_id = ? AND is_active = 1');

    foreach ($_SESSION['guest_cart'] ?? [] as $productId => $quantity) {
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            $product['quantity'] = $quantity;
            $items[] = $product;
        } else {
            // The product was removed from the shop.
            unset($_SESSION['guest_cart'][$productId]);
        }
    }
}

// STEP 6: Add up the quantity and the total price.
$cartCount = 0;
$total = 0;

foreach ($items as $item) {
    $cartCount += $item['quantity'];
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping cart | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/customer.css">
    <script src="../js/site.js" defer></script>
</head>
<body>
<?php $navBase = '../'; $currentPage = 'cart'; require __DIR__ . '/../includes/navbar.php'; ?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="../homepage.php">Home</a></li>
                        <li aria-current="page">Shopping cart</li>
                    </ol>
                </nav>
                <h1>Shopping cart</h1>
                <p class="lead">Review your items before you check out.</p>
            </div>
        </div>

        <div class="container page-body">
            <ol class="steps" aria-label="Checkout progress">
                <li class="is-current" aria-current="step"><span class="step-number">1</span>Cart</li>
                <li><span class="step-number">2</span>Checkout</li>
                <li><span class="step-number">3</span>Confirmation</li>
            </ol>

            <?php if ($message !== ''): ?>
                <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <?php if (empty($items)): ?>
                <div class="empty-state">
                    <span class="icon-tile"><?php echo icon('cart', 26); ?></span>
                    <h2>Your cart is empty</h2>
                    <p>Browse the shop and add products to your cart. You can shop as a guest and log in when you are ready to check out.</p>
                    <a href="products.php" class="btn">Browse products</a>
                </div>
            <?php else: ?>
                <div class="checkout-layout">
                    <section class="panel" aria-labelledby="cart-items-heading">
                        <h2 id="cart-items-heading" class="panel-heading">Items in your cart</h2>
                        <ul class="cart-lines">
                            <?php foreach ($items as $item): ?>
                                <?php $productId = (int) $item['product_id']; ?>
                                <li class="cart-line">
                                    <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="" class="cart-line-image" width="96" height="96">
                                    <div class="cart-line-main">
                                        <h3 class="cart-line-name"><a href="product.php?id=<?php echo $productId; ?>"><?php echo htmlspecialchars($item['name']); ?></a></h3>
                                        <p class="cart-line-meta"><?php echo htmlspecialchars(categoryName($item['category'])); ?> &middot; <?php echo formatPrice($item['price']); ?> each</p>

                                        <?php if ($item['stock'] < 1): ?>
                                            <p class="stock stock-out">Now out of stock. Please remove it from your cart.</p>
                                        <?php elseif ($item['quantity'] > $item['stock']): ?>
                                            <p class="stock stock-low">Only <?php echo (int) $item['stock']; ?> available. Please reduce the quantity.</p>
                                        <?php endif; ?>

                                        <div class="cart-line-actions">
                                            <form action="cart.php" method="POST" class="cart-update-form">
                                                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                                                <input type="hidden" name="action" value="update">
                                                <label for="quantity-<?php echo $productId; ?>" class="visually-hidden">Quantity for <?php echo htmlspecialchars($item['name']); ?></label>
                                                <input type="number" class="quantity-input" id="quantity-<?php echo $productId; ?>" name="quantity" min="1" max="<?php echo max(1, (int) $item['stock']); ?>" value="<?php echo (int) $item['quantity']; ?>" required<?php if ($item['stock'] < 1) echo ' disabled'; ?>>
                                                <button type="submit" class="btn btn-secondary btn-sm"<?php if ($item['stock'] < 1) echo ' disabled'; ?>>Update</button>
                                            </form>
                                            <form action="cart.php" method="POST">
                                                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                                                <button type="submit" name="action" value="remove" class="btn-link is-danger"><?php echo icon('trash', 16); ?>Remove<span class="visually-hidden"> <?php echo htmlspecialchars($item['name']); ?></span></button>
                                            </form>
                                        </div>
                                    </div>
                                    <p class="cart-line-total"><?php echo formatPrice($item['price'] * $item['quantity']); ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <aside class="panel panel-muted order-summary" aria-labelledby="summary-heading">
                        <h2 id="summary-heading" class="panel-heading">Order summary</h2>
                        <dl class="summary-list">
                            <div><dt>Subtotal (<?php echo $cartCount === 1 ? '1 item' : $cartCount . ' items'; ?>)</dt><dd><?php echo formatPrice($total); ?></dd></div>
                            <div class="summary-total"><dt>Order total</dt><dd><?php echo formatPrice($total); ?></dd></div>
                        </dl>
                        <p class="summary-note">No online payment is collected. Items in your cart are not reserved, so prices and stock may change.</p>
                        <?php if ($user): ?>
                            <a href="checkout.php" class="btn btn-blue btn-block">Proceed to checkout<?php echo icon('arrow-right', 18); ?></a>
                        <?php else: ?>
                            <a href="checkout.php" class="btn btn-blue btn-block">Log in to check out<?php echo icon('arrow-right', 18); ?></a>
                            <p class="summary-note summary-note-green"><?php echo icon('shield', 16); ?>Your items stay in your cart when you log in.</p>
                        <?php endif; ?>
                    </aside>
                </div>
                <a href="products.php" class="back-link"><?php echo icon('arrow-left', 18); ?>Continue shopping</a>
            <?php endif; ?>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
