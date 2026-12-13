<?php
// STEP 1: Check login and allow admins only.
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// STEP 2: Connect to the database.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalogue.php';

// Read the status selected in the filter. Show all requests by default.
$status = $_GET['status'] ?? 'all';
if ($status !== 'pending' && $status !== 'contacted') {
    $status = 'all';
}

// STEP 3: Update or delete a request when a button is clicked.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['consultation_id'] ?? 0);

    if ($action === 'contacted') {
        $stmt = $pdo->prepare("UPDATE consultations SET status = 'contacted' WHERE consultation_id = ?");
        $stmt->execute([$id]);
        $_SESSION['admin_consultation_message'] = 'Request #' . $id . ' marked as contacted.';
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM consultations WHERE consultation_id = ?');
        $stmt->execute([$id]);
        $_SESSION['admin_consultation_message'] = 'Request #' . $id . ' deleted.';
    }

    // Reload without repeating the action on refresh.
    header('Location: consultation.php?status=' . $status);
    exit;
}

// STEP 4: Load requests to display on the page.
$sql = 'SELECT consultations.*, users.name AS customer_name
     FROM consultations
     JOIN users ON consultations.user_id = users.user_id';
if ($status === 'all') {
    $stmt = $pdo->prepare($sql . ' ORDER BY consultations.created_at DESC');
    $stmt->execute();
} else {
    $stmt = $pdo->prepare($sql . ' WHERE consultations.status = ? ORDER BY consultations.created_at DESC');
    $stmt->execute([$status]);
}
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count the requests in each status for the filter.
$statusCounts = ['pending' => 0, 'contacted' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM consultations GROUP BY status') as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$message = $_SESSION['admin_consultation_message'] ?? '';
unset($_SESSION['admin_consultation_message']);
$canDelete = true;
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
                <p class="eyebrow">Customer care</p>
                <h1>Consultations</h1>
                <p>Review customer requests, mark them as contacted, or delete them. Newest requests first.</p>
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
