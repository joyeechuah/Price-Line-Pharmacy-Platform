<?php
// STEP 1: Start the session. Visitors can browse without logging in.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';

$user = $_SESSION['user'] ?? null;
$isCustomer = isCustomer();
$error = '';
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

// STEP 2: Read the search and category filters.
$search   = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
$validCategories = ['vitamins', 'skincare', 'mom-baby', 'medical', 'healthy-food'];
if (!in_array($category, $validCategories)) {
    $category = ''; // Unknown category: show all categories.
}

// These five categories match the five product sections.
$sections = [
    ['id' => 'vitamins', 'name' => 'Vitamins & Supplements', 'category' => 'Vitamins and Supplements', 'banner' => '../images/customer-vitamins-banner.png'],
    ['id' => 'skincare', 'name' => 'Skincare', 'category' => 'Skincare', 'banner' => '../images/customer-skincare-banner.png'],
    ['id' => 'mom-baby', 'name' => 'Mom & Baby', 'category' => 'Mom and Baby', 'banner' => '../images/customer-mom-baby-banner.png'],
    ['id' => 'medical', 'name' => 'Medical Supplies', 'category' => 'Medical Supplies', 'banner' => '../images/customer-medical-banner.png'],
    ['id' => 'healthy-food', 'name' => 'Healthy Food & Beverages', 'category' => 'Healthy Food and Beverages', 'banner' => '../images/customer-healthy-food-banner.png']
];

// Keep the same search after adding a product.
$pageUrl = 'products.php?q=' . urlencode($search) . '&category=' . urlencode($category);

// STEP 3: Add a product to a guest or customer cart.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity  = (int) ($_POST['quantity'] ?? 0);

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
        $error = 'Only customer accounts can add products to a cart.';
    } elseif (!$product) {
        $error = 'This product is no longer available.';
    } elseif ($quantity < 1) {
        $error = 'Enter a quantity of at least 1.';
    } elseif ($inCart + $quantity > $product['stock']) {
        $error = 'There is not enough stock for this quantity, including items already in your cart.';
    } else {
        if ($isCustomer) {
            addToCart($pdo, $user['user_id'], $productId, $quantity);
        } else {
            // Guest carts store product IDs and quantities in the session.
            $_SESSION['guest_cart'][$productId] = $inCart + $quantity;
        }

        $_SESSION['cart_message'] = $quantity . ' x ' . $product['name'] . ' added to your cart.';
        header('Location: ' . $pageUrl);
        exit;
    }
}

// STEP 4: Read the matching products and the cart quantity.
$stmt = $pdo->prepare('SELECT * FROM products WHERE is_active = 1
    AND (name LIKE ? OR description LIKE ? OR category LIKE ?) ORDER BY name');
$keyword = '%' . $search . '%';
$stmt->execute([$keyword, $keyword, $keyword]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cartCount = getCartCount($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/customer.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/base.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="customer-page" id="page-top">
<?php $navBase = '../'; $currentPage = 'products'; require __DIR__ . '/../includes/navbar.php'; ?>
    <header class="customer-header">

        <div class="customer-intro">
            <h1>Shop everyday essentials</h1>
            <p>Browse our five categories and find what you need.</p>
            <?php if ($isCustomer): ?>
                <p>Welcome, <?php echo htmlspecialchars($user['name']); ?>! <strong>Items in cart: <span data-cart-count><?php echo $cartCount; ?></span></strong></p>
            <?php elseif ($user && !$isCustomer): ?>
                <p>Please use a customer account to add products to a cart.</p>
            <?php endif; ?>

            <form action="products.php" method="GET" class="customer-search" role="search">
                <div class="customer-search-field">
                    <label for="search">Search products</label>
                    <input type="search" class="customer-input" id="search" name="q" data-live-filter value="<?php echo htmlspecialchars($search); ?>" placeholder="Search vitamins, skincare and more...">
                </div>
                <div>
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($sections as $section): ?>
                            <option value="<?php echo htmlspecialchars($section['id']); ?>" <?php if ($category === $section['id']) echo 'selected'; ?>><?php echo htmlspecialchars($section['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Search</button>
                <a href="products.php">Clear filters</a>
            </form>
            <p class="live-filter-status" role="status"></p>
        </div>
    </header>

    <!-- Category buttons. With all categories shown they jump to each section;
         with one category chosen they switch category. -->
    <nav class="shop-chips" aria-label="Product categories">
        <?php if ($category !== ''): ?>
            <a href="products.php?q=<?php echo urlencode($search); ?>">All categories</a>
        <?php endif; ?>
        <?php foreach ($sections as $section): ?>
            <?php if ($category === ''): ?>
                <a href="#items-<?php echo htmlspecialchars($section['id']); ?>" data-section="<?php echo htmlspecialchars($section['id']); ?>"><?php echo htmlspecialchars($section['name']); ?></a>
            <?php elseif ($category === $section['id']): ?>
                <a href="products.php?q=<?php echo urlencode($search); ?>&amp;category=<?php echo htmlspecialchars($section['id']); ?>" class="chip-active" aria-current="page"><?php echo htmlspecialchars($section['name']); ?></a>
            <?php else: ?>
                <a href="products.php?q=<?php echo urlencode($search); ?>&amp;category=<?php echo htmlspecialchars($section['id']); ?>"><?php echo htmlspecialchars($section['name']); ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <main class="customer-content">
        <?php if ($message !== ''): ?>
            <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php foreach ($sections as $section): ?>
            <?php
            // Collect the products that belong to this section.
            $sectionProducts = [];
            foreach ($products as $product) {
                if ($product['category'] === $section['category']) {
                    $sectionProducts[] = $product;
                }
            }
            ?>
            <!-- Show every section, or only the one chosen in the category filter. -->
            <?php if ($category === '' || $category === $section['id']): ?>
                <section class="customer-category" id="<?php echo htmlspecialchars($section['id']); ?>" aria-labelledby="heading-<?php echo htmlspecialchars($section['id']); ?>">
                    <a class="customer-banner" href="#items-<?php echo htmlspecialchars($section['id']); ?>" aria-label="Browse <?php echo htmlspecialchars($section['name']); ?>">
                        <img src="<?php echo htmlspecialchars($section['banner']); ?>" alt="<?php echo htmlspecialchars($section['name']); ?>" width="2172" height="724" loading="lazy">
                    </a>
                    <div class="customer-category-heading" id="items-<?php echo htmlspecialchars($section['id']); ?>">
                        <h2 id="heading-<?php echo htmlspecialchars($section['id']); ?>"><?php echo htmlspecialchars($section['name']); ?></h2>
                        <?php if (count($sectionProducts) === 1): ?>
                            <p>1 product</p>
                        <?php else: ?>
                            <p><?php echo count($sectionProducts); ?> products</p>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($sectionProducts)): ?>
                        <?php if ($search !== ''): ?>
                            <p class="customer-empty">No products match your search in this category.</p>
                        <?php else: ?>
                            <p class="customer-empty">No products available in this category yet.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="customer-product-grid">
                            <?php foreach ($sectionProducts as $product): ?>
                                <article class="customer-product-card">
                                    <div class="product-shelf">
                                        <img class="customer-product-image" src="../<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                    </div>
                                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="customer-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                    <p class="customer-price">RM <?php echo number_format((float) $product['price'], 2); ?></p>
                                    <?php if ($product['stock'] < 1): ?>
                                        <button type="button" class="disabled-button" disabled>Out of Stock</button>
                                    <?php else: ?>
                                        <?php if (!$user || $isCustomer): ?>
                                            <form action="<?php echo htmlspecialchars($pageUrl); ?>" method="POST" class="customer-cart-form">
                                                <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
                                                <label for="quantity-<?php echo (int) $product['product_id']; ?>">Quantity</label>
                                                <input type="number" class="customer-input quantity-input" id="quantity-<?php echo (int) $product['product_id']; ?>" name="quantity" min="1" max="<?php echo (int) $product['stock']; ?>" value="1" required>
                                                <button type="submit">Add to Cart</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="disabled-button" disabled>Customer Account Required</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
