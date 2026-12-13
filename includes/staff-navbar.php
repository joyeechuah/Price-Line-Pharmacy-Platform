<?php
// Shared sidebar and top bar for the admin, storekeeper and pharmacist workspaces.
// Pages set $currentPage and $pageTitle before including this file.
require_once __DIR__ . '/icons.php';

$currentPage = $currentPage ?? '';
$pageTitle   = $pageTitle ?? '';
$staffUser   = $_SESSION['user'];

$roleName = 'Pharmacist';
if (isAdmin()) {
    $roleName = 'Administrator';
} elseif (isStorekeeper()) {
    $roleName = 'Storekeeper';
}

// Each role only sees links to the pages it is allowed to open.
$staffLinks = [];
if (isAdmin()) {
    $staffLinks = [
        ['dashboard',    'dashboard.php',    'Overview',             'dashboard'],
        ['products',     'products.php',     'Products & inventory', 'package'],
        ['orders',       'orders.php',       'Orders',               'clipboard'],
        ['consultation', 'consultation.php', 'Consultations',        'message'],
        ['users',        'users.php',        'Users & access',       'users'],
    ];
} elseif (isStorekeeper()) {
    $staffLinks = [
        ['products', 'products.php', 'Products & inventory', 'package'],
    ];
} elseif (isPharmacist()) {
    $staffLinks = [
        ['dashboard',    'dashboard.php',    'Overview',      'dashboard'],
        ['consultation', 'consultation.php', 'Consultations', 'message'],
    ];
}

// Two initials for the small avatar, for example "Nadia Rahman" becomes "NR".
$initials = '';
foreach (preg_split('/\s+/', trim($staffUser['name'])) as $part) {
    if ($part !== '' && strlen($initials) < 2) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
?>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <aside class="staff-sidebar">
        <a href="../homepage.php" class="staff-brand">
            <img src="../images/logo-mark.png" alt="" width="40" height="40">
            <span>
                <strong>Price Line Pharmacy</strong>
                <small><?php echo htmlspecialchars($roleName); ?> workspace</small>
            </span>
        </a>
        <nav aria-label="Staff workspace">
            <p class="staff-nav-label" aria-hidden="true">Workspace</p>
            <ul class="staff-nav">
                <?php foreach ($staffLinks as [$key, $href, $text, $iconName]): ?>
                    <li>
                        <a href="<?php echo $href; ?>"<?php if ($currentPage === $key) echo ' aria-current="page"'; ?>>
                            <?php echo icon($iconName, 18); ?><span><?php echo htmlspecialchars($text); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <a href="../homepage.php" class="staff-shop-link"><?php echo icon('store', 18); ?><span>View the shop</span></a>
    </aside>

    <header class="staff-topbar">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><?php echo htmlspecialchars($roleName); ?> workspace</li>
                <li aria-current="page"><?php echo htmlspecialchars($pageTitle); ?></li>
            </ol>
        </nav>
        <div class="staff-user">
            <span class="staff-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
            <span class="staff-user-text">
                <strong><?php echo htmlspecialchars($staffUser['name']); ?></strong>
                <small><?php echo htmlspecialchars($roleName); ?></small>
            </span>
            <form action="../logout.php" method="POST">
                <button type="submit" class="btn btn-secondary btn-sm"><?php echo icon('log-out', 16); ?><span>Log out</span></button>
            </form>
        </div>
    </header>
