<?php
// STEP 1: Check login and allow pharmacists only.
require_once __DIR__ . '/../includes/auth.php';

if (!isPharmacist()) {
    header('Location: ../login.php');
    exit;
}

// STEP 2: Connect to the database.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

// STEP 3: Set starting values.
$name = $_SESSION['user']['name'];
$pending = 0;
$contacted = 0;

// STEP 4: Count the requests for each status.
$stmt = $pdo->query('SELECT status, COUNT(*) AS request_count FROM consultations GROUP BY status');
$counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($counts as $count) {
    if ($count['status'] === 'pending') {
        $pending = $count['request_count'];
    } elseif ($count['status'] === 'contacted') {
        $contacted = $count['request_count'];
    }
}

$total = $pending + $contacted;

// The next pending request by preferred time, so the pharmacist knows where to start.
$stmt = $pdo->query("SELECT consultations.consultation_id, consultations.preferred_datetime, users.name AS customer_name
    FROM consultations
    JOIN users ON consultations.user_id = users.user_id
    WHERE consultations.status = 'pending'
    ORDER BY consultations.preferred_datetime, consultations.consultation_id
    LIMIT 1");
$nextRequest = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview | Pharmacist | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'dashboard'; $pageTitle = 'Overview'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Pharmacist</p>
                <h1>Overview</h1>
                <p>Welcome, <?php echo htmlspecialchars($name); ?>. Here are the consultation requests from customers.</p>
            </div>
            <a href="consultation.php?status=pending" class="btn btn-blue">Open pending requests<?php echo icon('arrow-right', 18); ?></a>
        </div>

        <div class="stat-grid">
            <a href="consultation.php?status=pending" class="stat-tile">
                <span class="icon-tile is-blue"><?php echo icon('clock', 20); ?></span>
                <span><strong><?php echo (int) $pending; ?></strong>Pending requests</span>
            </a>
            <a href="consultation.php?status=contacted" class="stat-tile">
                <span class="icon-tile"><?php echo icon('check', 20); ?></span>
                <span><strong><?php echo (int) $contacted; ?></strong>Contacted</span>
            </a>
            <a href="consultation.php" class="stat-tile">
                <span class="icon-tile is-blue"><?php echo icon('message', 20); ?></span>
                <span><strong><?php echo (int) $total; ?></strong>All requests</span>
            </a>
        </div>

        <?php if ($nextRequest): ?>
            <section class="staff-banner staff-section" aria-labelledby="next-heading">
                <div>
                    <p class="eyebrow">Next to contact</p>
                    <h2 id="next-heading">Request #<?php echo (int) $nextRequest['consultation_id']; ?> from <?php echo htmlspecialchars($nextRequest['customer_name']); ?></h2>
                    <p>Preferred time: <?php echo formatDate($nextRequest['preferred_datetime'], true); ?> (Malaysia time)</p>
                </div>
                <a href="consultation.php?status=pending" class="btn btn-secondary">View request<?php echo icon('arrow-right', 18); ?></a>
            </section>
        <?php else: ?>
            <div class="empty-state staff-section">
                <span class="icon-tile"><?php echo icon('check', 26); ?></span>
                <h2>No pending requests</h2>
                <p>Every consultation request has been contacted.</p>
            </div>
        <?php endif; ?>
    </main>

<?php $footerBase = '../'; $footerVariant = 'staff'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
