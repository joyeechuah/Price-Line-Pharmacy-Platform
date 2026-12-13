<?php
// Product details. Visitors can view products without logging in.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

$user = $_SESSION['user'] ?? null;
$canBuy = !$user || isCustomer();
$error = '';
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

// STEP 1: Find the product. Archived products are not shown in the shop.
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ? AND is_active = 1');
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// STEP 2: Add to cart, with the same checks as the catalogue page.
if ($product && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = addToCartFromForm($pdo);
    if ($error === '') {
        header('Location: product.php?id=' . $id);
        exit;
    }
}

$related = [];
$category = null;
if ($product) {
    $category = findCategory($product['category']);
    $stmt = $pdo->prepare('SELECT * FROM products WHERE category = ? AND product_id != ? AND is_active = 1 ORDER BY product_id LIMIT 4');
    $stmt->execute([$product['category'], $id]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    http_response_code(404);
}

$cartCount = getCartCount($pdo);
$title = $product ? $product['name'] : 'Product not found';
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/customer.css">
    <script src="../js/site.js" defer></script>
</head>
<body>
<?php
$navBase = '../';
$currentPage = 'products';
$navCategory = $category ? $category['id'] : '';
require __DIR__ . '/../includes/navbar.php';
?>
    <main id="main-content">
        <div class="container">
            <nav class="breadcrumb product-breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="../homepage.php">Home</a></li>
                    <li><a href="products.php">All products</a></li>
                    <?php if ($category): ?>
                        <li><a href="products.php?category=<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></a></li>
                    <?php endif; ?>
                    <li aria-current="page"><?php echo $product ? 'Product details' : 'Not found'; ?></li>
                </ol>
            </nav>

            <?php if (!$product): ?>
                <div class="empty-state">
                    <span class="icon-tile is-blue"><?php echo icon('search', 26); ?></span>
                    <h1 class="empty-title">Product not found</h1>
                    <p>This product is not available in the shop. It may have been removed.</p>
                    <a href="products.php" class="btn">Browse all products</a>
                </div>
            <?php else: ?>
                <?php [$state, $stockText] = stockStatus($product['stock']); ?>
                <div class="product-detail">
                    <div class="product-detail-media">
                        <img src="../<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?> packaging" width="600" height="600">
                    </div>

                    <div class="product-detail-info">
                        <?php if ($message !== ''): ?>
                            <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
                        <?php endif; ?>
                        <?php if ($error !== ''): ?>
                            <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
                        <?php endif; ?>

                        <p class="eyebrow"><?php echo htmlspecialchars(categoryName($product['category'])); ?></p>
                        <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                        <p class="product-detail-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

                        <div class="product-detail-price">
                            <p class="price-large"><?php echo formatPrice($product['price']); ?></p>
                            <p class="stock stock-<?php echo $state; ?>"><?php echo htmlspecialchars($stockText); ?></p>
                        </div>

                        <?php if ($state === 'out'): ?>
                            <p class="alert alert-warning">This product is out of stock. Please check again later.</p>
                        <?php elseif ($canBuy): ?>
                            <form action="product.php?id=<?php echo $id; ?>" method="POST" class="customer-cart-form buy-form">
                                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                                <div class="field">
                                    <label for="quantity">Quantity</label>
                                    <input type="number" class="quantity-input" id="quantity" name="quantity" min="1" max="<?php echo (int) $product['stock']; ?>" value="1" required>
                                </div>
                                <button type="submit" class="btn btn-blue buy-button"><?php echo icon('cart', 18); ?><span>Add to cart</span></button>
                            </form>
                        <?php else: ?>
                            <p class="alert alert-info">Staff accounts cannot add products to a cart.</p>
                        <?php endif; ?>

                        <?php if ($canBuy): ?>
                            <a href="consultation.php" class="consult-inline"><?php echo icon('message', 18); ?>Ask a pharmacist about this product</a>
                        <?php endif; ?>

                        <details class="info-disclosure">
                            <summary>Good to know</summary>
                            <p>Read the label for ingredients, directions and storage information. If you are not sure whether this product is suitable for you, ask a pharmacist before use.</p>
                        </details>
                        <details class="info-disclosure">
                            <summary>Ordering and delivery</summary>
                            <p>Prices are in Malaysian ringgit (RM). Check your cart before you place an order. Orders are delivered to the Malaysian address you enter at checkout, and no online payment is collected.</p>
                        </details>
                    </div>
                </div>

                <?php if (!empty($related)): ?>
                    <section class="related" aria-labelledby="related-heading">
                        <div class="section-head">
                            <div>
                                <p class="eyebrow"><?php echo htmlspecialchars(categoryName($product['category'])); ?></p>
                                <h2 id="related-heading">More in this category</h2>
                            </div>
                            <?php if ($category): ?>
                                <a href="products.php?category=<?php echo $category['id']; ?>" class="section-link">View this category<?php echo icon('arrow-right', 18); ?></a>
                            <?php endif; ?>
                        </div>
                        <div class="product-grid">
                            <?php foreach ($related as $item): ?>
                                <?php renderProductCard($item, '../', $canBuy, 3); ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
