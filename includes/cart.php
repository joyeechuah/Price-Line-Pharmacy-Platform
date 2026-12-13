<?php
// Cart functions shared by the shop pages.
// Guests:    the cart is kept in $_SESSION['guest_cart'] as product_id => quantity.
// Customers: the cart is kept in the cart_items table.

// How many of one product are already in a customer's cart?
function getCartQuantity($pdo, $userId, $productId)
{
    $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
    $stmt->execute([$userId, $productId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        return $item['quantity'];
    }
    return 0;
}

// Add a product to a customer's cart, or increase its quantity.
function addToCart($pdo, $userId, $productId, $quantity)
{
    if (getCartQuantity($pdo, $userId, $productId) > 0) {
        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$quantity, $userId, $productId]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $productId, $quantity]);
    }
}

// Check a submitted Add to cart form and add the product to the guest or customer cart.
// Returns '' when the product was added (a success message is saved for the next page),
// or an error message when it was not. Used by the catalogue and the product page.
function addToCartFromForm($pdo)
{
    $user       = $_SESSION['user'] ?? null;
    $isCustomer = isCustomer();
    $productId  = (int) ($_POST['product_id'] ?? 0);
    $quantity   = (int) ($_POST['quantity'] ?? 0);

    $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE product_id = ? AND is_active = 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    // Count what is already in the cart, so the stock is not exceeded.
    if ($isCustomer) {
        $inCart = getCartQuantity($pdo, $user['user_id'], $productId);
    } else {
        $inCart = $_SESSION['guest_cart'][$productId] ?? 0;
    }

    if ($user && !$isCustomer) {
        return 'Only customer accounts can add products to a cart.';
    }
    if (!$product) {
        return 'This product is no longer available.';
    }
    if ($quantity < 1) {
        return 'Enter a quantity of at least 1.';
    }
    if ($inCart + $quantity > $product['stock']) {
        return 'There is not enough stock for this quantity, including items already in your cart.';
    }

    if ($isCustomer) {
        addToCart($pdo, $user['user_id'], $productId, $quantity);
    } else {
        // Guest carts store product IDs and quantities in the session.
        $_SESSION['guest_cart'][$productId] = $inCart + $quantity;
    }

    $_SESSION['cart_message'] = 'Added ' . $quantity . ' × ' . $product['name'] . ' to your cart.';
    return '';
}

// After login, move the guest's items into the customer's saved cart.
function saveGuestCart($pdo, $userId)
{
    // Nothing to move if the guest did not add any products.
    if (!isset($_SESSION['guest_cart'])) {
        return;
    }

    foreach ($_SESSION['guest_cart'] as $productId => $quantity) {
        // Skip products that were removed from the shop.
        $stmt = $pdo->prepare('SELECT product_id FROM products WHERE product_id = ? AND is_active = 1');
        $stmt->execute([$productId]);

        if ($stmt->fetch()) {
            addToCart($pdo, $userId, $productId, $quantity);
        }
    }
    unset($_SESSION['guest_cart']);
}

// Count the items in the cart. The navbar shows this number.
function getCartCount($pdo)
{
    if (isCustomer()) {
        $stmt = $pdo->prepare('SELECT SUM(quantity) AS total FROM cart_items WHERE user_id = ?');
        $stmt->execute([$_SESSION['user']['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $row['total'];
    }

    // Guests: add up the quantities saved in the session.
    $count = 0;
    if (isset($_SESSION['guest_cart'])) {
        foreach ($_SESSION['guest_cart'] as $quantity) {
            $count += $quantity;
        }
    }
    return $count;
}
