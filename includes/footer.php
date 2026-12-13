<?php
// Shared footer for every page.
// Pages inside a folder set $footerBase = '../' before including this file.
// Staff pages set $footerVariant = 'staff' for the compact footer.
require_once __DIR__ . '/catalogue.php';

$footerBase    = $footerBase ?? '';
$footerVariant = $footerVariant ?? 'shop';
?>
<?php if ($footerVariant === 'staff'): ?>
    <footer class="staff-footer">
        <p>&copy; <?php echo date('Y'); ?> Price Line Pharmacy. Staff workspace.</p>
        <a href="<?php echo $footerBase; ?>homepage.php">View the shop</a>
    </footer>
<?php else: ?>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="<?php echo $footerBase; ?>homepage.php" class="brand" aria-label="Price Line Pharmacy home">
                    <img src="<?php echo $footerBase; ?>images/logo-mark.png" alt="" width="44" height="44">
                    <span class="brand-text">
                        <span class="brand-name">Price <span>Line</span></span>
                        <span class="brand-sub">Pharmacy</span>
                    </span>
                </a>
                <p>Everyday health essentials and pharmacist support for customers in Malaysia.</p>
            </div>
            <nav aria-labelledby="footer-shop-heading">
                <h2 id="footer-shop-heading">Shop by category</h2>
                <ul>
                    <?php foreach (shopCategories() as $footerCategory): ?>
                        <li><a href="<?php echo $footerBase; ?>customer/products.php?category=<?php echo $footerCategory['id']; ?>"><?php echo htmlspecialchars($footerCategory['name']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <nav aria-labelledby="footer-services-heading">
                <h2 id="footer-services-heading">Customer services</h2>
                <ul>
                    <li><a href="<?php echo $footerBase; ?>customer/consultation.php">Pharmacist consultations</a></li>
                    <li><a href="<?php echo $footerBase; ?>membership-benefits.php">Membership benefits</a></li>
                    <li><a href="<?php echo $footerBase; ?>customer/cart.php">Shopping cart</a></li>
                    <li><a href="<?php echo $footerBase; ?>customer/orders.php">My orders</a></li>
                </ul>
            </nav>
        </div>
        <div class="container footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Price Line Pharmacy</p>
            <p>Malaysia. Prices in Malaysian ringgit (RM).</p>
        </div>
    </footer>
<?php endif; ?>
