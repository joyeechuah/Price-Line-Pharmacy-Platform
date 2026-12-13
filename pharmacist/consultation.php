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
$message = $_SESSION['pharmacist_message'] ?? '';
unset($_SESSION['pharmacist_message']);

// Read the status selected in the filter. Show all requests by default.
$status = $_GET['status'] ?? 'all';
if ($status !== 'pending' && $status !== 'contacted') {
    $status = 'all';
}

// STEP 4: Mark a request as contacted when its button is clicked.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['consultation_id'] ?? 0);

    $stmt = $pdo->prepare("UPDATE consultations SET status = 'contacted' WHERE consultation_id = ?");
    $stmt->execute([$id]);

    // Redirect so refreshing does not submit the form again.
    $_SESSION['pharmacist_message'] = 'Request marked as contacted.';
    header('Location: consultation.php?status=' . $status);
    exit;
}

// STEP 5: Read requests with their customers' names and emails.
// Show the earliest preferred date and time first.
if ($status === 'all') {
    $stmt = $pdo->prepare(
        'SELECT consultations.*, users.name AS customer_name, users.email AS customer_email
         FROM consultations
         JOIN users ON consultations.user_id = users.user_id
         ORDER BY consultations.preferred_datetime, consultations.consultation_id'
    );
    $stmt->execute();
} else {
    $stmt = $pdo->prepare(
        'SELECT consultations.*, users.name AS customer_name, users.email AS customer_email
         FROM consultations
         JOIN users ON consultations.user_id = users.user_id
         WHERE consultations.status = ?
         ORDER BY consultations.preferred_datetime, consultations.consultation_id'
    );
    $stmt->execute([$status]);
}
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count the requests in each status for the filter.
$statusCounts = ['pending' => 0, 'contacted' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM consultations GROUP BY status') as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}
$canDelete = false;
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'consultation'; $pageTitle = 'Consultations'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Pharmacist</p>
                <h1>Consultations</h1>
                <p>Contact customers about their questions, then mark each request as contacted. Earliest preferred time first.</p>
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <p class="admin-success" role="status"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

<?php require __DIR__ . '/../includes/consultation-table.php'; ?>
    </main>

<?php $footerBase = '../'; $footerVariant = 'staff'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
