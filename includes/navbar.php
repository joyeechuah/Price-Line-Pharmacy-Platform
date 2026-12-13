<?php
// Shared header for the shop pages (home, catalogue, product, cart, account and so on).
// Pages set $currentPage and $cartCount before including this file.
// Optional: $navBase = '../' for pages in a folder, $navCategory for the open category,
// $searchValue to keep the search text, $liveFilter = true on the catalogue page.
require_once __DIR__ . '/catalogue.php';

$navBase     = $navBase ?? '';
$currentPage = $currentPage ?? '';
$navCategory = $navCategory ?? '';
$searchValue = $searchValue ?? '';
$liveFilter  = $liveFilter ?? false;
$canShop     = isGuest() || isCustomer();

// Where the account link goes for each role.
$accountLink = 'login.php';
$accountText = 'Log in';
if (isCustomer()) {
    $accountLink = 'customer/orders.php';
    $accountText = 'Account';
} elseif (isAdmin()) {
    $accountLink = 'admin/dashboard.php';
    $accountText = 'Staff workspace';
} elseif (isPharmacist()) {
    $accountLink = 'pharmacist/dashboard.php';
    $accountText = 'Staff workspace';
} elseif (isStorekeeper()) {
    $accountLink = 'admin/products.php';
    $accountText = 'Staff workspace';
}

// Marks the link for the page that is open.
function navCurrent($isCurrent)
{
    return $isCurrent ? ' aria-current="page"' : '';
}
?>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header class="site-header">
        <div class="top-strip">
            <div class="container top-strip-inner">
                <p><?php echo icon('truck', 16); ?> Delivery to Malaysian addresses</p>
                <p class="top-strip-links">
                    <a href="<?php echo $navBase; ?>membership-benefits.php"<?php echo navCurrent($currentPage === 'membership'); ?>>Membership</a>
                    <span>Malaysia, prices in RM</span>
                </p>
            </div>
        </div>

        <div class="container header-main">
            <button type="button" class="menu-button" aria-expanded="false" aria-controls="site-menu" hidden>
                <?php echo icon('menu', 22); ?><span class="visually-hidden">Menu</span>
            </button>

            <a href="<?php echo $navBase; ?>homepage.php" class="brand" aria-label="Price Line Pharmacy home"<?php echo navCurrent($currentPage === 'home'); ?>>
                <img src="<?php echo $navBase; ?>images/logo-mark.png" alt="" width="48" height="48">
                <span class="brand-text">
                    <span class="brand-name">Price <span>Line</span></span>
                    <span class="brand-sub">Pharmacy</span>
                </span>
            </a>

            <form action="<?php echo $navBase; ?>customer/products.php" method="GET" class="header-search" role="search">
                <label for="header-search" class="visually-hidden">Search products</label>
                <?php echo icon('search', 18); ?>
                <input type="search" id="header-search" name="q" placeholder="Search products or brands" value="<?php echo htmlspecialchars($searchValue); ?>"<?php if ($liveFilter) echo ' data-live-filter'; ?>>
                <?php if ($navCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($navCategory); ?>">
                <?php endif; ?>
                <button type="submit" class="btn btn-blue">Search</button>
            </form>

            <div class="header-actions">
                <a href="<?php echo $navBase . $accountLink; ?>" class="header-action"<?php echo navCurrent($currentPage === 'orders' || $currentPage === 'login'); ?>>
                    <?php echo icon('user', 22); ?><span class="header-action-text"><?php echo $accountText; ?></span>
                </a>
                <?php if ($canShop): ?>
                    <a href="<?php echo $navBase; ?>customer/cart.php" class="header-action navbar-cart"<?php echo navCurrent($currentPage === 'cart'); ?>>
                        <?php echo icon('cart', 22); ?>
                        <span class="header-action-text">Cart</span>
                        <span class="cart-count"><span data-cart-count><?php echo (int) $cartCount; ?></span><span class="visually-hidden"> items</span></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <nav class="category-nav" id="site-menu" aria-label="Shop">
            <div class="container category-nav-inner">
                <ul class="category-links">
                    <li><a href="<?php echo $navBase; ?>customer/products.php" class="category-all"<?php echo navCurrent($currentPage === 'products' && $navCategory === ''); ?>><?php echo icon('grid', 16); ?>All products</a></li>
                    <?php foreach (shopCategories() as $navItem): ?>
                        <li><a href="<?php echo $navBase; ?>customer/products.php?category=<?php echo $navItem['id']; ?>"<?php echo navCurrent($currentPage === 'products' && $navCategory === $navItem['id']); ?>><?php echo htmlspecialchars($navItem['name']); ?></a></li>
                    <?php endforeach; ?>
                    <li class="menu-only"><a href="<?php echo $navBase; ?>membership-benefits.php"<?php echo navCurrent($currentPage === 'membership'); ?>>Membership benefits</a></li>
                </ul>
                <div class="category-extra">
                    <?php if ($canShop): ?>
                        <a href="<?php echo $navBase; ?>customer/consultation.php" class="consult-link"<?php echo navCurrent($currentPage === 'consultation'); ?>><?php echo icon('message', 18); ?>Ask a pharmacist</a>
                    <?php endif; ?>
                    <?php if (isGuest()): ?>
                        <a href="<?php echo $navBase; ?>register.php" class="register-link">Create account</a>
                    <?php else: ?>
                        <form action="<?php echo $navBase; ?>logout.php" method="POST" class="logout-form">
                            <button type="submit" class="btn-link"><?php echo icon('log-out', 16); ?>Log out</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>
