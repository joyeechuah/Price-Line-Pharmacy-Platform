<?php
// STEP 1: Check login and allow admins and storekeepers.
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin() && !isStorekeeper()) {
    header('Location: ../login.php');
    exit;
}

// STEP 2: Include the database connection.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

// STEP 3: Set the starting values for the form.
$error = '';
$id = 0; // Zero means a new product. An existing ID means editing a product.
$name = '';
$description = '';
$category = '';
$price = '';
$stock = 0;
$image_url = '';
$categories = [
    'Vitamins and Supplements',
    'Skincare',
    'Mom and Baby',
    'Medical Supplies',
    'Healthy Food and Beverages'
];
$message = $_SESSION['products_message'] ?? '';
unset($_SESSION['products_message']);

// STEP 4: Handle the submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['product_id'] ?? 0);

    // A product ID that is not in the database cannot be deleted, restored or edited.
    $productExists = false;
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT product_id FROM products WHERE product_id = ?');
        $stmt->execute([$id]);
        $productExists = (bool) $stmt->fetch();
    }

    if (!$productExists && ($id > 0 || $action === 'delete' || $action === 'restore')) {
        $error = 'Product not found.';
        $id = 0;
    } elseif ($action === 'delete') {
        // STEP 5 - DELETE: Clear the product from carts first.
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE product_id = ?');
        $stmt->execute([$id]);

        // Purchased products are archived, so the order history is kept.
        $stmt = $pdo->prepare('SELECT order_item_id FROM order_items WHERE product_id = ?');
        $stmt->execute([$id]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE product_id = ?');
            $stmt->execute([$id]);
            $_SESSION['products_message'] = 'Product archived. Existing orders are kept.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
            $stmt->execute([$id]);
            $_SESSION['products_message'] = 'Product deleted.';
        }

        header('Location: products.php');
        exit;
    } elseif ($action === 'restore') {
        $stmt = $pdo->prepare('UPDATE products SET is_active = 1 WHERE product_id = ?');
        $stmt->execute([$id]);

        $_SESSION['products_message'] = 'Product restored.';
        header('Location: products.php');
        exit;
    } elseif ($action === 'save') {
        // STEP 6: Read and check the Add / Edit form.
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category    = $_POST['category'] ?? '';
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock'] ?? 0);
        $image_url   = trim($_POST['image_url'] ?? '');

        if (empty($name) || empty($description) || empty($category) || empty($image_url)) {
            $error = 'All fields are required.';
        } elseif (!in_array($category, $categories, true)) {
            $error = 'Choose a category from the list.';
        } elseif (mb_strlen($name) > 150) {
            $error = 'The product name must be 150 characters or fewer.';
        } elseif ($price < 0 || $stock < 0) {
            $error = 'The price and stock cannot be negative.';
        } elseif (!str_starts_with($image_url, 'images/') || str_contains($image_url, '..') || !file_exists(__DIR__ . '/../' . $image_url)) {
            // The image must already be in the project's images folder.
            $error = 'Image not found. Put the image in the images folder and enter its path, for example images/vitamin-c.png.';
        } elseif ($id > 0) {
            // STEP 7 - UPDATE: Save the changes to an existing product.
            $stmt = $pdo->prepare(
                'UPDATE products SET name = :name, description = :description, category = :category,
                 price = :price, stock = :stock, image_url = :image_url WHERE product_id = :product_id'
            );
            $stmt->execute([
                ':name'        => $name,
                ':description' => $description,
                ':category'    => $category,
                ':price'       => $price,
                ':stock'       => $stock,
                ':image_url'   => $image_url,
                ':product_id'  => $id,
            ]);

            // Redirect so refreshing the page does not submit the form again.
            $_SESSION['products_message'] = 'Product updated.';
            header('Location: products.php');
            exit;
        } else {
            // STEP 7 - CREATE: Add a new product.
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, description, category, price, stock, image_url)
                 VALUES (:name, :description, :category, :price, :stock, :image_url)'
            );
            $stmt->execute([
                ':name'        => $name,
                ':description' => $description,
                ':category'    => $category,
                ':price'       => $price,
                ':stock'       => $stock,
                ':image_url'   => $image_url,
            ]);

            $_SESSION['products_message'] = 'Product added.';
            header('Location: products.php');
            exit;
        }
    }
}

// STEP 8: Fill in the form when an Edit Product link is clicked.
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        $id          = $product['product_id'];
        $name        = $product['name'];
        $description = $product['description'];
        $category    = $product['category'];
        $price       = $product['price'];
        $stock       = $product['stock'];
        $image_url   = $product['image_url'];
    } else {
        $error = 'Product not found.';
    }
}

// STEP 9 - READ: Load the product list.
$stmt = $pdo->query('SELECT * FROM products ORDER BY product_id DESC');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STEP 10: Filter the list. The values only choose between fixed options.
$search = trim($_GET['q'] ?? '');
$filterCategory = $_GET['category'] ?? '';
if (!in_array($filterCategory, $categories, true)) {
    $filterCategory = '';
}
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['active', 'archived'], true)) {
    $filterStatus = '';
}
$filterStock = ($_GET['stock'] ?? '') === 'low' ? 'low' : '';

$allCount = count($products);
$products = array_filter($products, function ($product) use ($search, $filterCategory, $filterStatus, $filterStock) {
    if ($search !== '' && stripos($product['name'], $search) === false) {
        return false;
    }
    if ($filterCategory !== '' && $product['category'] !== $filterCategory) {
        return false;
    }
    if ($filterStatus === 'active' && !$product['is_active']) {
        return false;
    }
    if ($filterStatus === 'archived' && $product['is_active']) {
        return false;
    }
    if ($filterStock === 'low' && $product['stock'] > LOW_STOCK_LEVEL) {
        return false;
    }
    return true;
});
$isFiltered = $search !== '' || $filterCategory !== '' || $filterStatus !== '' || $filterStock !== '';

// Show the form when adding, editing, or when a save needs correcting.
$showForm = isset($_GET['add']) || $id > 0
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save');

// Set the labels here so the HTML below stays easy to read.
$formTitle = 'Add product';
$buttonText = 'Add product';
if ($id > 0) {
    $formTitle = 'Edit product';
    $buttonText = 'Save changes';
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products &amp; inventory | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'products'; $pageTitle = 'Products & inventory'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Catalogue</p>
                <h1>Products &amp; inventory</h1>
                <p>Add products, update prices and stock, and archive products you no longer sell.</p>
            </div>
            <?php if (!$showForm): ?>
                <a href="products.php?add=1#product-form" class="btn btn-blue"><?php echo icon('plus', 18); ?>Add product</a>
            <?php endif; ?>
        </div>

        <?php if ($message !== ''): ?>
            <p class="admin-success" role="status"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="admin-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($showForm): ?>
            <section class="panel staff-form-card" id="product-form" aria-labelledby="form-heading">
                <h2 id="form-heading" class="panel-heading"><?php echo htmlspecialchars($formTitle); ?></h2>
                <form action="products.php" method="POST">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="product_id" value="<?php echo (int) $id; ?>">
                    <div class="staff-form-grid">
                        <div class="field span-2">
                            <label for="name">Product name</label>
                            <input id="name" name="name" maxlength="150" required value="<?php echo htmlspecialchars($name); ?>">
                        </div>
                        <div class="field span-2">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4" required><?php echo htmlspecialchars($description); ?></textarea>
                        </div>
                        <div class="field">
                            <label for="category">Category</label>
                            <select id="category" name="category" required>
                                <option value="">Choose a category</option>
                                <?php foreach ($categories as $choice): ?>
                                    <option value="<?php echo htmlspecialchars($choice); ?>"<?php if ($category === $choice) echo ' selected'; ?>><?php echo htmlspecialchars(categoryName($choice)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="image_url">Image path</label>
                            <p class="hint" id="image-hint">The image must already be in the images folder, for example images/vitamin-c.png.</p>
                            <input id="image_url" name="image_url" maxlength="255" aria-describedby="image-hint" required value="<?php echo htmlspecialchars($image_url); ?>">
                        </div>
                        <div class="field">
                            <label for="price">Price (RM)</label>
                            <input id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" required value="<?php echo htmlspecialchars($price); ?>">
                        </div>
                        <div class="field">
                            <label for="stock">Stock quantity</label>
                            <input id="stock" name="stock" type="number" min="0" max="2147483647" step="1" required value="<?php echo htmlspecialchars($stock); ?>">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue"><?php echo htmlspecialchars($buttonText); ?></button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section aria-labelledby="list-heading">
            <h2 id="list-heading" class="visually-hidden">Product list</h2>
            <form action="products.php" method="GET" class="filter-bar" data-auto-submit>
                <div class="field">
                    <label for="filter-q">Search by name</label>
                    <input type="search" id="filter-q" name="q" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="field">
                    <label for="filter-category">Category</label>
                    <select id="filter-category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $choice): ?>
                            <option value="<?php echo htmlspecialchars($choice); ?>"<?php if ($filterCategory === $choice) echo ' selected'; ?>><?php echo htmlspecialchars(categoryName($choice)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="filter-status">Status</label>
                    <select id="filter-status" name="status">
                        <option value="">All statuses</option>
                        <option value="active"<?php if ($filterStatus === 'active') echo ' selected'; ?>>Active</option>
                        <option value="archived"<?php if ($filterStatus === 'archived') echo ' selected'; ?>>Archived</option>
                    </select>
                </div>
                <div class="field">
                    <label for="filter-stock">Stock</label>
                    <select id="filter-stock" name="stock">
                        <option value="">Any stock level</option>
                        <option value="low"<?php if ($filterStock === 'low') echo ' selected'; ?>>Low or out of stock</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-secondary">Apply</button>
                    <?php if ($isFiltered): ?><a href="products.php" class="btn-link">Clear</a><?php endif; ?>
                </div>
            </form>

            <p class="result-count" role="status">Showing <?php echo count($products); ?> of <?php echo $allCount; ?> products</p>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <h3><?php echo $isFiltered ? 'No products match these filters' : 'No products yet'; ?></h3>
                    <p><?php echo $isFiltered ? 'Try a different name or clear the filters.' : 'Add your first product to start selling.'; ?></p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Products, with price, stock and status</caption>
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col">Category</th>
                                <th scope="col" class="num">Price</th>
                                <th scope="col" class="num">Stock</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <?php
                                $productId = (int) $product['product_id'];
                                [$state, $stockText] = stockStatus($product['stock']);
                                ?>
                                <tr<?php if ($productId === (int) $id) echo ' class="is-selected"'; ?>>
                                    <td>
                                        <div class="product-cell">
                                            <img src="../<?php echo htmlspecialchars($product['image_url']); ?>" alt="" width="44" height="44" loading="lazy">
                                            <div>
                                                <span class="cell-title"><?php echo htmlspecialchars($product['name']); ?></span>
                                                <span class="cell-sub">ID <?php echo $productId; ?> &middot; <?php echo htmlspecialchars($product['image_url']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars(categoryName($product['category'])); ?></td>
                                    <td class="num"><?php echo formatPrice($product['price']); ?></td>
                                    <td class="num">
                                        <?php echo (int) $product['stock']; ?>
                                        <?php if ($state !== 'in'): ?><span class="stock stock-<?php echo $state; ?>"><?php echo $state === 'out' ? 'Out of stock' : 'Low'; ?></span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($product['is_active']): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge">Archived</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <a href="products.php?edit=<?php echo $productId; ?>#product-form" class="btn-link">Edit<span class="visually-hidden"> <?php echo htmlspecialchars($product['name']); ?></span></a>
                                        <form action="products.php" method="POST">
                                            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                                            <?php if (!$product['is_active']): ?>
                                                <button type="submit" name="action" value="restore" class="btn-link">Restore<span class="visually-hidden"> <?php echo htmlspecialchars($product['name']); ?></span></button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="delete" class="btn-link is-danger"
                                                        data-confirm="Remove <?php echo htmlspecialchars($product['name']); ?> from the shop and all carts? Products that have been ordered are archived, so order history is kept."
                                                        data-confirm-action="Remove product">Remove<span class="visually-hidden"> <?php echo htmlspecialchars($product['name']); ?></span></button>
                                            <?php endif; ?>
                                        </form>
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
