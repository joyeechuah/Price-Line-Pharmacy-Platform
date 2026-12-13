<?php
// Shared shop data and the product card used on the homepage, the catalogue and product pages.
require_once __DIR__ . '/icons.php';

// The five shop categories. 'id' is used in links (?category=...), 'db' is the value stored in products.category.
function shopCategories()
{
    return [
        ['id' => 'vitamins',     'name' => 'Vitamins & supplements', 'db' => 'Vitamins and Supplements',   'icon' => 'pill',    'banner' => 'images/customer-vitamins-banner.png'],
        ['id' => 'skincare',     'name' => 'Skincare',               'db' => 'Skincare',                   'icon' => 'droplet', 'banner' => 'images/customer-skincare-banner.png'],
        ['id' => 'mom-baby',     'name' => 'Mum & baby',             'db' => 'Mom and Baby',               'icon' => 'baby',    'banner' => 'images/customer-mom-baby-banner.png'],
        ['id' => 'medical',      'name' => 'Medical supplies',       'db' => 'Medical Supplies',           'icon' => 'medical', 'banner' => 'images/customer-medical-banner.png'],
        ['id' => 'healthy-food', 'name' => 'Healthy food & drinks',  'db' => 'Healthy Food and Beverages', 'icon' => 'leaf',    'banner' => 'images/customer-healthy-food-banner.png'],
    ];
}

// Finds a category by its link id or by its stored database value.
function findCategory($idOrDbValue)
{
    foreach (shopCategories() as $category) {
        if ($category['id'] === $idOrDbValue || $category['db'] === $idOrDbValue) {
            return $category;
        }
    }
    return null;
}

// The display name for a stored category value, for example 'Mom and Baby' becomes 'Mum & baby'.
function categoryName($dbValue)
{
    $category = findCategory($dbValue);
    return $category ? $category['name'] : $dbValue;
}

// Products at or below this stock level are shown as low stock.
const LOW_STOCK_LEVEL = 5;

// Returns [state, text] for a stock level: 'in', 'low' or 'out'.
function stockStatus($stock)
{
    $stock = (int) $stock;
    if ($stock < 1) {
        return ['out', 'Out of stock'];
    }
    if ($stock <= LOW_STOCK_LEVEL) {
        return ['low', 'Only ' . $stock . ' left'];
    }
    return ['in', 'In stock'];
}

// A coloured badge for an order or consultation status.
function statusBadge($status)
{
    $styles = [
        'pending'   => ['badge-warning', 'Pending'],
        'shipped'   => ['badge-info', 'Shipped'],
        'delivered' => ['badge-success', 'Delivered'],
        'contacted' => ['badge-success', 'Contacted'],
    ];
    [$class, $text] = $styles[$status] ?? ['', ucfirst((string) $status)];
    return '<span class="badge ' . $class . '">' . htmlspecialchars($text) . '</span>';
}

// Dates are shown as "13 Dec 2026", and times as "13 Dec 2026, 14:30".
function formatDate($value, $withTime = false)
{
    $time = strtotime((string) $value);
    if ($time === false) {
        return htmlspecialchars((string) $value);
    }
    return date($withTime ? 'j M Y, H:i' : 'j M Y', $time);
}

function formatPrice($amount)
{
    return 'RM ' . number_format((float) $amount, 2);
}

// Prints one product card.
// $base is the path back to the site root ('' or '../').
// $canBuy is false for staff accounts, which do not have a cart.
// $action is where the Add form posts; by default the catalogue page, which returns to itself.
function renderProductCard($product, $base, $canBuy, $headingLevel = 3, $action = null)
{
    $action = $action ?? $base . 'customer/products.php';
    $id = (int) $product['product_id'];
    $url = $base . 'customer/product.php?id=' . $id;
    [$state, $stockText] = stockStatus($product['stock']);
    $h = 'h' . (int) $headingLevel;
    ?>
    <article class="product-card">
        <div class="product-card-image">
            <img src="<?php echo htmlspecialchars($base . $product['image_url']); ?>" alt="" loading="lazy" width="300" height="300">
        </div>
        <div class="product-card-body">
            <p class="product-card-category"><?php echo htmlspecialchars(categoryName($product['category'])); ?></p>
            <<?php echo $h; ?> class="product-card-name"><a href="<?php echo htmlspecialchars($url); ?>"><?php echo htmlspecialchars($product['name']); ?></a></<?php echo $h; ?>>
            <p class="stock stock-<?php echo $state; ?>"><?php echo htmlspecialchars($stockText); ?></p>
            <div class="product-card-foot">
                <p class="product-card-price"><?php echo formatPrice($product['price']); ?></p>
                <?php if ($state === 'out'): ?>
                    <button type="button" class="btn btn-secondary btn-sm" disabled>Sold out</button>
                <?php elseif ($canBuy): ?>
                    <form action="<?php echo htmlspecialchars($action); ?>" method="POST" class="customer-cart-form">
                        <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn btn-secondary btn-sm" aria-label="Add <?php echo htmlspecialchars($product['name']); ?> to cart"><?php echo icon('plus', 16); ?><span>Add</span></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}
