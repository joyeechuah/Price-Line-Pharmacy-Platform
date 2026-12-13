<?php
// STEP 1: Start the session. Visitors can browse without logging in.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

$user = $_SESSION['user'] ?? null;
$canBuy = !$user || isCustomer();
$error = '';
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

// STEP 2: Read the search and filters. Unknown values fall back to "show everything".
$search = trim($_GET['q'] ?? '');

$categoryId = $_GET['category'] ?? '';
$activeCategory = findCategory($categoryId);
if (!$activeCategory || $activeCategory['id'] !== $categoryId) {
    $activeCategory = null;
    $categoryId = '';
}

$priceRanges = [
    'under-50' => ['Under RM 50',       ' AND price < 50'],
    '50-100'   => ['RM 50 to RM 100',   ' AND price >= 50 AND price <= 100'],
    'over-100' => ['Over RM 100',       ' AND price > 100'],
];
$price = $_GET['price'] ?? '';
if (!isset($priceRanges[$price])) {
    $price = '';
}

$inStock = ($_GET['instock'] ?? '') === '1';

$sortOptions = [
    'featured'   => ['Featured',            'product_id'],
    'price-asc'  => ['Price: low to high',  'price, name'],
    'price-desc' => ['Price: high to low',  'price DESC, name'],
    'name'       => ['Name: A to Z',        'name'],
];
$sort = $_GET['sort'] ?? 'featured';
if (!isset($sortOptions[$sort])) {
    $sort = 'featured';
}

// Keep the same search and filters after adding a product.
$filters = array_filter([
    'q'        => $search,
    'category' => $categoryId,
    'price'    => $price,
    'instock'  => $inStock ? '1' : '',
    'sort'     => $sort === 'featured' ? '' : $sort,
]);
$pageUrl = 'products.php' . ($filters ? '?' . http_build_query($filters) : '');

// STEP 3: Add a product to a guest or customer cart (checks are in includes/cart.php).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = addToCartFromForm($pdo);
    if ($error === '') {
        header('Location: ' . $pageUrl);
        exit;
    }
}

// STEP 4: Read the matching products. Only fixed SQL pieces are added; values are bound.
$where = 'is_active = 1 AND (name LIKE ? OR description LIKE ? OR category LIKE ?)';
$keyword = '%' . $search . '%';
$params = [$keyword, $keyword, $keyword];
if ($price !== '') {
    $where .= $priceRanges[$price][1];
}
if ($inStock) {
    $where .= ' AND stock > 0';
}

// Count the matches in each category for the filter list.
$stmt = $pdo->prepare('SELECT category, COUNT(*) AS total FROM products WHERE ' . $where . ' GROUP BY category');
$stmt->execute($params);
$categoryCounts = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $categoryCounts[$row['category']] = (int) $row['total'];
}
$allCount = array_sum($categoryCounts);

if ($activeCategory) {
    $where .= ' AND category = ?';
    $params[] = $activeCategory['db'];
}
$stmt = $pdo->prepare('SELECT * FROM products WHERE ' . $where . ' ORDER BY ' . $sortOptions[$sort][1]);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cartCount = getCartCount($pdo);
$activeFilters = ($price !== '' ? 1 : 0) + ($inStock ? 1 : 0) + ($activeCategory ? 1 : 0);

$pageHeading = $activeCategory ? $activeCategory['name'] : 'All products';
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageHeading); ?> | Price Line Pharmacy</title>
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
$navCategory = $categoryId;
$searchValue = $search;
$liveFilter = true;
require __DIR__ . '/../includes/navbar.php';
?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="../homepage.php">Home</a></li>
                        <?php if ($activeCategory): ?>
                            <li><a href="products.php">All products</a></li>
                            <li aria-current="page"><?php echo htmlspecialchars($activeCategory['name']); ?></li>
                        <?php else: ?>
                            <li aria-current="page">All products</li>
                        <?php endif; ?>
                    </ol>
                </nav>
                <h1><?php echo htmlspecialchars($pageHeading); ?></h1>
                <?php if ($search !== ''): ?>
                    <p class="lead">Results for "<?php echo htmlspecialchars($search); ?>". <a href="<?php echo $activeCategory ? 'products.php?category=' . $categoryId : 'products.php'; ?>">Clear search</a></p>
                <?php else: ?>
                    <p class="lead">Browse health and personal care essentials from Price Line Pharmacy.</p>
                <?php endif; ?>
                <?php if ($user && !isCustomer()): ?>
                    <p class="alert alert-info">You are signed in with a staff account. Use a customer account to add products to a cart.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="container catalogue">
            <details class="filters" open>
                <summary>
                    <span><?php echo icon('grid', 18); ?> Filters</span>
                    <?php if ($activeFilters > 0): ?><span class="badge badge-info"><?php echo $activeFilters; ?> active</span><?php endif; ?>
                </summary>
                <form action="products.php" method="GET" id="catalogue-filters" class="filter-form" data-auto-submit>
                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>

                    <fieldset>
                        <legend>Category</legend>
                        <label class="filter-option">
                            <input type="radio" name="category" value=""<?php if (!$activeCategory) echo ' checked'; ?>>
                            <span>All products</span><span class="filter-count"><?php echo $allCount; ?></span>
                        </label>
                        <?php foreach (shopCategories() as $category): ?>
                            <label class="filter-option">
                                <input type="radio" name="category" value="<?php echo $category['id']; ?>"<?php if ($categoryId === $category['id']) echo ' checked'; ?>>
                                <span><?php echo htmlspecialchars($category['name']); ?></span><span class="filter-count"><?php echo $categoryCounts[$category['db']] ?? 0; ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <fieldset>
                        <legend>Price</legend>
                        <label for="price" class="visually-hidden">Price range</label>
                        <select id="price" name="price">
                            <option value="">Any price</option>
                            <?php foreach ($priceRanges as $value => $range): ?>
                                <option value="<?php echo $value; ?>"<?php if ($price === $value) echo ' selected'; ?>><?php echo $range[0]; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </fieldset>

                    <fieldset>
                        <legend>Availability</legend>
                        <label class="checkbox">
                            <input type="checkbox" name="instock" value="1"<?php if ($inStock) echo ' checked'; ?>>
                            In stock only
                        </label>
                    </fieldset>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-secondary btn-sm">Apply filters</button>
                        <?php if ($activeFilters > 0 || $sort !== 'featured'): ?>
                            <a href="products.php<?php echo $search !== '' ? '?q=' . urlencode($search) : ''; ?>" class="btn-link">Clear filters</a>
                        <?php endif; ?>
                    </div>
                </form>
            </details>

            <div class="catalogue-results">
                <?php if ($message !== ''): ?>
                    <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <?php if ($activeCategory): ?>
                    <img class="category-banner" src="../<?php echo htmlspecialchars($activeCategory['banner']); ?>" alt="" width="2172" height="724">
                <?php endif; ?>

                <div class="results-bar">
                    <p class="catalogue-count"><?php echo count($products) === 1 ? '1 product' : count($products) . ' products'; ?></p>
                    <div class="sort-field">
                        <label for="sort">Sort by</label>
                        <select id="sort" name="sort" form="catalogue-filters">
                            <?php foreach ($sortOptions as $value => $option): ?>
                                <option value="<?php echo $value; ?>"<?php if ($sort === $value) echo ' selected'; ?>><?php echo $option[0]; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <p class="live-filter-status" role="status"></p>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <span class="icon-tile is-blue"><?php echo icon('search', 26); ?></span>
                        <h2>No products found</h2>
                        <?php if ($search !== ''): ?>
                            <p>Nothing matches "<?php echo htmlspecialchars($search); ?>" with these filters. Try a different word or clear the filters.</p>
                        <?php else: ?>
                            <p>No products match these filters right now. Try another category or price range.</p>
                        <?php endif; ?>
                        <a href="products.php" class="btn btn-secondary">View all products</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid catalogue-grid">
                        <?php foreach ($products as $product): ?>
                            <?php renderProductCard($product, '../', $canBuy, 2, $pageUrl); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
