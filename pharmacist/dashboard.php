<?php
// STEP 1: Check login and allow pharmacists only.
require_once __DIR__ . '/../includes/auth.php';

if (!isPharmacist()) {
    header('Location: ../login.php');
    exit;
}

// STEP 2: Connect to the database.
require_once __DIR__ . '/../config/database.php';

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/pharmacist.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/base.css">
    <script src="../js/site.js" defer></script>
</head>
<!-- Reuse the existing panel styles to keep the pages consistent. -->
<body class="admin-page" id="page-top">
<?php $currentPage = 'dashboard'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main class="admin-content">
        <h2>Pharmacist Dashboard</h2>
        <p>Welcome, <?php echo htmlspecialchars($name); ?>!</p>
        <p>Review consultation requests and contact customers at their preferred times.</p>

        <p><strong>Total Requests:</strong> <?php echo $total; ?></p>

        <div class="dashboard-cards">
            <article class="dashboard-card">
                <h3>Pending Requests</h3>
                <p>Awaiting contact: <strong><?php echo $pending; ?></strong></p>
                <a href="consultation.php?status=pending">View Pending Requests</a>
            </article>

            <article class="dashboard-card">
                <h3>Contacted Customers</h3>
                <p>Marked as contacted: <strong><?php echo $contacted; ?></strong></p>
                <a href="consultation.php?status=contacted">View Contacted Requests</a>
            </article>
        </div>

        <p><a href="consultation.php">View All Consultation Requests</a></p>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
