<?php
// STEP 1: Check login and allow customers only.
require_once __DIR__ . '/../includes/auth.php';

if (!isCustomer()) {
    // Come back to this page after logging in.
    $_SESSION['after_login'] = 'customer/consultation.php';
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/catalogue.php';

// Preferred contact times are entered and displayed in Malaysia time.
date_default_timezone_set('Asia/Kuala_Lumpur');

// STEP 2: Prepare the form and messages.
$userId = $_SESSION['user']['user_id'];
$contactNumber = '';
$preferredDatetime = '';
$question = '';
$error = '';
$message = $_SESSION['customer_consultation_message'] ?? '';
unset($_SESSION['customer_consultation_message']);

// STEP 3: Check the form before saving a request.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contactNumber     = trim($_POST['contact_number'] ?? '');
    $preferredDatetime = $_POST['preferred_datetime'] ?? '';
    $question          = trim($_POST['question'] ?? '');

    // Read the date and time in the exact format the date picker sends, for example 2027-01-15T10:30.
    $preferred = DateTime::createFromFormat('Y-m-d\TH:i', $preferredDatetime);

    if (empty($contactNumber) || empty($preferredDatetime) || empty($question)) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^\+?[0-9 -]{9,20}$/', $contactNumber)) {
        $error = 'Enter a valid contact number, for example 012-3456789.';
    } elseif (!$preferred || $preferred->format('Y-m-d\TH:i') !== $preferredDatetime) {
        $error = 'Please choose a valid date and time.';
    } elseif ($preferred->getTimestamp() <= time()) {
        $error = 'Please choose a future date and time.';
    } elseif (mb_strlen($question) > 2000) {
        $error = 'Your question must be 2000 characters or fewer.';
    } else {
        $preferredTime = $preferred->getTimestamp();

        // STEP 4: Save it under the logged-in customer's account.
        $stmt = $pdo->prepare("INSERT INTO consultations
            (user_id, contact_number, preferred_datetime, question, status)
            VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$userId, $contactNumber, date('Y-m-d H:i:s', $preferredTime), $question]);

        $_SESSION['customer_consultation_message'] = 'Your request has been sent. You can check its status below.';
        // Redirect so refreshing does not submit the form again.
        header('Location: consultation.php');
        exit;
    }
}

// STEP 5: Read only this customer's consultation history.
$stmt = $pdo->prepare('SELECT * FROM consultations WHERE user_id = ? ORDER BY created_at DESC, consultation_id DESC');
$stmt->execute([$userId]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cartCount = getCartCount($pdo);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ask a pharmacist | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/navbar.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/customer.css">
    <script src="../js/site.js" defer></script>
</head>
<body>
<?php $navBase = '../'; $currentPage = 'consultation'; require __DIR__ . '/../includes/navbar.php'; ?>
    <main id="main-content">
        <div class="page-head">
            <div class="container">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <ol>
                        <li><a href="../homepage.php">Home</a></li>
                        <li><a href="orders.php">My account</a></li>
                        <li aria-current="page">Ask a pharmacist</li>
                    </ol>
                </nav>
                <h1>Ask a pharmacist</h1>
                <p class="lead">Send a question and tell us when you would prefer to be contacted.</p>
            </div>
        </div>

        <div class="container page-body">
            <?php if ($message !== ''): ?>
                <p class="customer-success" role="status"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="customer-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <div class="consult-layout">
                <section class="panel" aria-labelledby="request-heading">
                    <div class="panel-title">
                        <span class="icon-tile"><?php echo icon('message', 20); ?></span>
                        <div>
                            <h2 id="request-heading">Request a consultation</h2>
                            <p class="hint">All fields are required. Times are Malaysia time.</p>
                        </div>
                    </div>
                    <form action="consultation.php" method="POST">
                        <div class="field">
                            <label for="contact-number">Contact number</label>
                            <p class="hint" id="contact-hint">For example, 012-345 6789.</p>
                            <input type="tel" id="contact-number" name="contact_number" maxlength="30" autocomplete="tel" aria-describedby="contact-hint" value="<?php echo htmlspecialchars($contactNumber); ?>" required>
                        </div>
                        <div class="field">
                            <label for="preferred-datetime">Preferred date and time</label>
                            <p class="hint" id="datetime-hint">This is a request, not a confirmed appointment.</p>
                            <input type="datetime-local" id="preferred-datetime" name="preferred_datetime" min="<?php echo date('Y-m-d\TH:i', time() + 60); ?>" aria-describedby="datetime-hint" value="<?php echo htmlspecialchars($preferredDatetime); ?>" required>
                        </div>
                        <div class="field">
                            <label for="question">Your question</label>
                            <p class="hint" id="question-hint">Up to 2000 characters.</p>
                            <textarea id="question" name="question" rows="6" maxlength="2000" aria-describedby="question-hint" required><?php echo htmlspecialchars($question); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-blue">Send request</button>
                    </form>
                </section>

                <aside class="panel panel-muted consult-info" aria-labelledby="before-heading">
                    <h2 id="before-heading" class="panel-heading">Before you send a request</h2>
                    <ul class="check-list">
                        <li><?php echo icon('check', 18); ?>A pharmacist will contact you using the number you give.</li>
                        <li><?php echo icon('check', 18); ?>Your preferred time is a request and may change.</li>
                        <li><?php echo icon('check', 18); ?>You can follow the status of each request below.</li>
                    </ul>
                    <p class="alert alert-warning consult-urgent"><?php echo icon('alert', 18); ?><span>This service is not for emergencies. If you need urgent medical help, call 999 or go to the nearest hospital.</span></p>
                </aside>
            </div>

            <section class="consult-history" aria-labelledby="history-heading">
                <div class="section-head">
                    <div>
                        <h2 id="history-heading">My requests</h2>
                        <p class="muted">Pending means your request is waiting for contact. Contacted means a pharmacist has been in touch.</p>
                    </div>
                </div>
                <?php if (empty($requests)): ?>
                    <div class="empty-state">
                        <span class="icon-tile"><?php echo icon('message', 26); ?></span>
                        <h3>No requests yet</h3>
                        <p>Requests you send appear here with their status.</p>
                    </div>
                <?php else: ?>
                    <ul class="request-list">
                        <?php foreach ($requests as $request): ?>
                            <li class="request-card">
                                <div class="request-card-head">
                                    <h3>Request #<?php echo (int) $request['consultation_id']; ?></h3>
                                    <?php echo statusBadge($request['status']); ?>
                                </div>
                                <p class="request-question"><?php echo nl2br(htmlspecialchars($request['question'])); ?></p>
                                <dl class="detail-grid">
                                    <div><dt>Preferred time</dt><dd><?php echo formatDate($request['preferred_datetime'], true); ?> (Malaysia time)</dd></div>
                                    <div><dt>Contact number</dt><dd><?php echo htmlspecialchars($request['contact_number']); ?></dd></div>
                                    <div><dt>Sent</dt><dd><?php echo formatDate($request['created_at'], true); ?></dd></div>
                                </dl>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </main>

<?php $footerBase = '../'; require __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
