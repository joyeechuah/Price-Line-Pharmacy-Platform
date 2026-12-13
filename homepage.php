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

// Hero slides reuse the existing shop banners.
$slides = [
    [
        'image'  => 'images/Price Line Pharmacy Hero Banner.png',
        'title'  => 'Everyday care,',
        'accent' => 'closer to home.',
        'text'   => 'Shop vitamins, personal care and family essentials from a Malaysian pharmacy.',
        'link'   => 'customer/products.php',
        'button' => 'Shop now',
    ],
    [
        'image'  => 'images/HOT ITEMS Pharmacy banner 2.png',
        'title'  => 'Popular picks',
        'accent' => 'for every day.',
        'text'   => 'Browse skincare, mum and baby care, medical supplies and healthy food in one place.',
        'link'   => 'customer/products.php',
        'button' => 'Browse all products',
    ],
    [
        'image'  => 'images/customer-vitamins-banner.png',
        'title'  => 'Vitamins for',
        'accent' => 'the whole family.',
        'text'   => 'Compare everyday vitamins and supplements, then ask a pharmacist if you are not sure what suits you.',
        'link'   => 'customer/products.php?category=vitamins',
        'button' => 'Shop vitamins',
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
                <div class="hero-slides">
                    <?php foreach ($slides as $i => $slide): ?>
                        <div class="hero-slide" role="group" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' of ' . count($slides); ?>"<?php if ($i > 0) echo ' hidden'; ?>>
                            <div class="hero-copy">
                                <p class="hero-brand" aria-hidden="true">
                                    <img src="images/logo-mark.png" alt="" width="40" height="40">
                                    <span class="brand-text">
                                        <span class="brand-name">Price <span>Line</span></span>
                                        <span class="brand-sub">Pharmacy</span>
                                    </span>
                                </p>
                                <?php if ($i === 0): ?>
                                    <h1 class="hero-title"><?php echo htmlspecialchars($slide['title']); ?> <span><?php echo htmlspecialchars($slide['accent']); ?></span></h1>
                                <?php else: ?>
                                    <p class="hero-title"><?php echo htmlspecialchars($slide['title']); ?> <span><?php echo htmlspecialchars($slide['accent']); ?></span></p>
                                <?php endif; ?>
                                <p class="hero-text"><?php echo htmlspecialchars($slide['text']); ?></p>
                                <a href="<?php echo htmlspecialchars($slide['link']); ?>" class="btn"><?php echo htmlspecialchars($slide['button']); ?><?php echo icon('arrow-right', 18); ?></a>
                            </div>
                            <div class="hero-media">
                                <img src="<?php echo htmlspecialchars($slide['image']); ?>" alt="" width="2172" height="724"<?php if ($i > 0) echo ' loading="lazy"'; ?>>
                            </div>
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
