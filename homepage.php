<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/catalogue.php';

$cartCount = getCartCount($pdo);
$canBuy = isGuest() || isCustomer();

// Homepage cards always use the same names, prices and stock as the shop.
$stmt = $pdo->query('SELECT product_id, name, category, price, stock, image_url FROM products WHERE is_active = 1 ORDER BY product_id');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count the products in each category, and pick "Everyday essentials":
// the first product in stock from each category, up to four cards.
$categoryCounts = [];
$essentials = [];
$picked = [];
foreach ($products as $product) {
    $categoryCounts[$product['category']] = ($categoryCounts[$product['category']] ?? 0) + 1;

    if (count($essentials) < 4 && $product['stock'] > 0 && !isset($picked[$product['category']])) {
        $picked[$product['category']] = true;
        $essentials[] = $product;
    }
}

// Hero slides are the existing shop banners, shown whole. Each banner has its own
// headline and "Shop Now" button printed on it, so the whole banner is one link and
// its alt text repeats the printed words for screen readers.
$slides = [
    [
        'image' => 'images/Price Line Pharmacy Hero Banner.png',
        'link'  => 'customer/products.php',
        'alt'   => 'Quality healthcare within your reach. Shop wellness essentials, personal care, mum and baby products, vitamins and everyday medical supplies. Shop now.',
    ],
    [
        'image' => 'images/HOT ITEMS Pharmacy banner 2.png',
        'link'  => 'customer/products.php',
        'alt'   => 'Hot items. Shop everyday wellness essentials at great prices: vitamins, skincare, mum and baby, medical supplies and healthy food. Shop now.',
    ],
    [
        'image' => 'images/customer-vitamins-banner.png',
        'link'  => 'customer/products.php?category=vitamins',
        'alt'   => 'Vitamins and supplements. Support a healthier, stronger you every day. Shop now.',
    ],
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Price Line Pharmacy | Health essentials delivered in Malaysia</title>
    <meta name="description" content="Shop vitamins, skincare, mum and baby care, medical supplies and healthy food from Price Line Pharmacy, and request a pharmacist consultation.">
    <link rel="stylesheet" href="CSS/base.css">
    <link rel="stylesheet" href="CSS/navbar.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/customer.css">
    <link rel="stylesheet" href="CSS/homepage.css">
    <link rel="preload" as="image" href="images/Price Line Pharmacy Hero Banner.png">
    <script src="js/site.js" defer></script>
</head>
<body>
<?php $currentPage = 'home'; require __DIR__ . '/includes/navbar.php'; ?>

    <main id="main-content">
        <div class="container">
            <section class="hero" aria-roledescription="carousel" aria-label="Shop highlights" data-carousel>
                <h1 class="visually-hidden">Price Line Pharmacy: health essentials delivered in Malaysia</h1>
                <div class="hero-slides">
                    <?php foreach ($slides as $i => $slide): ?>
                        <div class="hero-slide" role="group" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' of ' . count($slides); ?>"<?php if ($i > 0) echo ' hidden'; ?>>
                            <a href="<?php echo htmlspecialchars($slide['link']); ?>" class="hero-banner">
                                <img src="<?php echo htmlspecialchars($slide['image']); ?>" alt="<?php echo htmlspecialchars($slide['alt']); ?>" width="2172" height="724"<?php if ($i > 0) echo ' loading="lazy"'; ?>>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="hero-controls" data-carousel-controls hidden>
                    <p class="hero-count"><span data-carousel-current>01</span> / <?php echo str_pad(count($slides), 2, '0', STR_PAD_LEFT); ?></p>
                    <div class="hero-dots">
                        <?php foreach ($slides as $i => $slide): ?>
                            <button type="button" class="hero-dot" aria-label="Show slide <?php echo $i + 1; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="hero-arrows">
                        <button type="button" class="hero-arrow" data-carousel-prev aria-label="Previous slide"><?php echo icon('chevron-left'); ?></button>
                        <button type="button" class="hero-arrow" data-carousel-next aria-label="Next slide"><?php echo icon('chevron-right'); ?></button>
                    </div>
                </div>
            </section>

            <ul class="trust-row" aria-label="Why shop with us">
                <li>
                    <?php echo icon('shield', 22); ?>
                    <span><strong>Review before ordering</strong> <span class="trust-desc">Check your items and total before you place an order.</span></span>
                </li>
                <li>
                    <?php echo icon('truck', 22); ?>
                    <span><strong>Delivery in Malaysia</strong> <span class="trust-desc">Shop for essentials from home.</span></span>
                </li>
                <li>
                    <?php echo icon('message', 22); ?>
                    <span><strong>Pharmacist support</strong> <span class="trust-desc">Request a consultation online.</span></span>
                </li>
            </ul>
        </div>

        <section class="home-section" aria-labelledby="categories-heading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="eyebrow">Find what you need</p>
                        <h2 id="categories-heading">Shop by category</h2>
                    </div>
                    <a href="customer/products.php" class="section-link">View all products<?php echo icon('arrow-right', 18); ?></a>
                </div>
                <ul class="category-grid">
                    <?php foreach (shopCategories() as $category): ?>
                        <?php $count = $categoryCounts[$category['db']] ?? 0; ?>
                        <li>
                            <a href="customer/products.php?category=<?php echo $category['id']; ?>" class="category-card">
                                <span class="category-icon"><?php echo icon($category['icon'], 26); ?></span>
                                <span class="category-name"><?php echo htmlspecialchars($category['name']); ?></span>
                                <span class="category-count"><?php echo $count === 1 ? '1 product' : $count . ' products'; ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <section class="home-section home-shelf" aria-labelledby="essentials-heading" id="essentials">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="eyebrow">From the pharmacy shelf</p>
                        <h2 id="essentials-heading">Everyday essentials</h2>
                    </div>
                    <a href="customer/products.php" class="section-link">Shop all essentials<?php echo icon('arrow-right', 18); ?></a>
                </div>
                <?php if (empty($essentials)): ?>
                    <div class="empty-state">
                        <h3>No products in stock right now</h3>
                        <p>Please check back soon, or ask a pharmacist for help.</p>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($essentials as $product): ?>
                            <?php renderProductCard($product, '', $canBuy); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($canBuy): ?>
        <section class="container" aria-labelledby="consult-heading">
            <div class="cta-band">
                <div>
                    <p class="eyebrow">Pharmacist consultations</p>
                    <h2 id="consult-heading">Not sure what to choose?</h2>
                    <p>Send a question and request a follow-up from a pharmacist.</p>
                </div>
                <a href="customer/consultation.php" class="btn btn-secondary"><?php echo icon('message', 18); ?>Ask a pharmacist</a>
            </div>
        </section>
        <?php endif; ?>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
