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

// STEP 3: Set starting values.
$error = '';
$id = 0; // Zero means a new staff account. An existing ID means editing a user.
$name = '';
$email = '';
$role = 'pharmacist';
$myId = (int) $_SESSION['user']['user_id']; // The admin who is logged in.
$message = $_SESSION['users_message'] ?? '';
unset($_SESSION['users_message']);

// STEP 4: Handle the submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['user_id'] ?? 0);

    // A user ID that is not in the database cannot be edited or removed.
    $userExists = false;
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ?');
        $stmt->execute([$id]);
        $userExists = (bool) $stmt->fetch();
    }

    if (!$userExists && ($id > 0 || $action === 'delete')) {
        $error = 'User not found.';
        $id = 0;
    } elseif ($action === 'delete') {
        // STEP 5 - DELETE: Accounts with orders are kept, so the order history is not lost.
        $stmt = $pdo->prepare('SELECT order_id FROM orders WHERE user_id = ?');
        $stmt->execute([$id]);
        $hasOrders = $stmt->fetch();

        // Count the admins, so the website is never left without one.
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $adminCount = (int) $row['total'];

        if ($id === $myId && $adminCount === 1) {
            $error = 'You are the only admin, so your account cannot be removed.';
        } elseif ($hasOrders) {
            $error = 'This user has orders, so the account cannot be removed.';
        } else {
            // Clear the user's cart and consultation requests first.
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $stmt->execute([$id]);

            $stmt = $pdo->prepare('DELETE FROM consultations WHERE user_id = ?');
            $stmt->execute([$id]);

            $stmt = $pdo->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->execute([$id]);

            // Admins who remove their own account are logged out.
            if ($id === $myId) {
                session_destroy();
                header('Location: ../homepage.php');
                exit;
            }

            $_SESSION['users_message'] = 'User removed.';
            header('Location: users.php');
            exit;
        }

        // The user was not removed, so show the empty form again.
        $id = 0;
    } elseif ($action === 'save') {
        // STEP 6: Read and check the Create / Edit form.
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';

        // Check whether another account already uses this email.
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
        $stmt->execute([$email, $id]);

        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (mb_strlen($name) > 100 || strlen($email) > 255) {
            $error = 'The name must be 100 characters or fewer, and the email 255 or fewer.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif ($stmt->fetch()) {
            $error = 'That email is already registered.';
        } elseif ($id === 0 && strlen($password) < 8) {
            $error = 'Use at least 8 characters for the password.';
        } elseif ($id === 0 && $role === 'customer') {
            $error = 'Select a valid staff role.';
        } elseif ($role !== 'admin' && $role !== 'pharmacist' && $role !== 'storekeeper' && $role !== 'customer') {
            $error = 'Select a valid role.';
        } elseif ($id === $myId && $role !== 'admin') {
            $error = 'You cannot change your own role.';
        } elseif ($id > 0) {
            // STEP 7 - UPDATE: Save the changes to an existing user.
            $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE user_id = ?');
            $stmt->execute([$name, $email, $role, $id]);

            // Keep the welcome message correct when admins edit their own account.
            if ($id === $myId) {
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;
            }

            // Redirect so refreshing the page does not submit the form again.
            $_SESSION['users_message'] = 'User updated.';
            header('Location: users.php');
            exit;
        } else {
            // STEP 7 - CREATE: Hash the password and save the new staff account.
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $hashedPassword, $role]);

            $_SESSION['users_message'] = 'Staff account created successfully.';
            header('Location: users.php');
            exit;
        }
    }
}

// STEP 8: Fill in the form when an Edit User link is clicked.
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT user_id, name, email, role FROM users WHERE user_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $id    = (int) $user['user_id'];
        $name  = $user['name'];
        $email = $user['email'];
        $role  = $user['role'];
    } else {
        $error = 'User not found.';
    }
}

// STEP 9 - READ: Load the users. Password hashes are not needed for this list.
$stmt = $pdo->query('SELECT user_id, name, email, role, created_at FROM users ORDER BY user_id DESC');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// STEP 10: Filter the list by name or email, and by role.
$roleNames = ['admin' => 'Administrator', 'pharmacist' => 'Pharmacist', 'storekeeper' => 'Storekeeper', 'customer' => 'Customer'];
$search = trim($_GET['q'] ?? '');
$filterRole = $_GET['role'] ?? '';
if (!isset($roleNames[$filterRole])) {
    $filterRole = '';
}
$allCount = count($users);
$users = array_filter($users, function ($user) use ($search, $filterRole) {
    if ($search !== '' && stripos($user['name'], $search) === false && stripos($user['email'], $search) === false) {
        return false;
    }
    return $filterRole === '' || $user['role'] === $filterRole;
});
$isFiltered = $search !== '' || $filterRole !== '';

// Show the form when creating, editing, or when a save needs correcting.
$showForm = isset($_GET['add']) || $id > 0
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save');

// Set the labels here so the HTML below stays easy to read.
$formTitle = 'Create a staff account';
$buttonText = 'Create staff account';
if ($id > 0) {
    $formTitle = 'Edit user';
    $buttonText = 'Save changes';
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users &amp; access | Price Line Pharmacy</title>
    <link rel="stylesheet" href="../CSS/base.css">
    <link rel="stylesheet" href="../CSS/footer.css">
    <link rel="stylesheet" href="../CSS/admin.css">
    <script src="../js/site.js" defer></script>
</head>
<body class="staff-page">
<?php $currentPage = 'users'; $pageTitle = 'Users & access'; require __DIR__ . '/../includes/staff-navbar.php'; ?>

    <main id="main-content" class="staff-main">
        <div class="staff-head">
            <div>
                <p class="eyebrow">Accounts</p>
                <h1>Users &amp; access</h1>
                <p>Create staff accounts, and edit or remove users. Customers register through the registration page.</p>
            </div>
            <?php if (!$showForm): ?>
                <a href="users.php?add=1#user-form" class="btn btn-blue"><?php echo icon('plus', 18); ?>Create staff account</a>
            <?php endif; ?>
        </div>

        <?php if ($message !== ''): ?>
            <p class="admin-success" role="status"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="admin-error" role="alert"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($showForm): ?>
            <section class="panel staff-form-card" id="user-form" aria-labelledby="form-heading">
                <h2 id="form-heading" class="panel-heading"><?php echo htmlspecialchars($formTitle); ?></h2>
                <form action="users.php" method="POST">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="user_id" value="<?php echo (int) $id; ?>">
                    <div class="staff-form-grid">
                        <div class="field">
                            <label for="name">Full name</label>
                            <input type="text" id="name" name="name" maxlength="100" autocomplete="off" required value="<?php echo htmlspecialchars($name); ?>">
                        </div>
                        <div class="field">
                            <label for="email">Email address</label>
                            <input type="email" id="email" name="email" maxlength="255" autocomplete="off" required value="<?php echo htmlspecialchars($email); ?>">
                        </div>
                        <?php if ($id === 0): ?>
                            <!-- A password is only set when a new account is created. -->
                            <div class="field">
                                <label for="password">Password</label>
                                <p class="hint" id="password-hint">At least 8 characters.</p>
                                <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-hint" required>
                            </div>
                        <?php endif; ?>
                        <div class="field">
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="pharmacist"<?php if ($role === 'pharmacist') echo ' selected'; ?>>Pharmacist</option>
                                <option value="storekeeper"<?php if ($role === 'storekeeper') echo ' selected'; ?>>Storekeeper</option>
                                <option value="admin"<?php if ($role === 'admin') echo ' selected'; ?>>Administrator</option>
                                <!-- New accounts made here are staff only. Customers register themselves. -->
                                <?php if ($id > 0): ?>
                                    <option value="customer"<?php if ($role === 'customer') echo ' selected'; ?>>Customer</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue"><?php echo htmlspecialchars($buttonText); ?></button>
                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section aria-labelledby="list-heading">
            <h2 id="list-heading" class="visually-hidden">Registered users</h2>
            <form action="users.php" method="GET" class="filter-bar" data-auto-submit>
                <div class="field">
                    <label for="filter-q">Search by name or email</label>
                    <input type="search" id="filter-q" name="q" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="field">
                    <label for="filter-role">Role</label>
                    <select id="filter-role" name="role">
                        <option value="">All roles</option>
                        <?php foreach ($roleNames as $value => $label): ?>
                            <option value="<?php echo $value; ?>"<?php if ($filterRole === $value) echo ' selected'; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-secondary">Apply</button>
                    <?php if ($isFiltered): ?><a href="users.php" class="btn-link">Clear</a><?php endif; ?>
                </div>
            </form>

            <p class="result-count" role="status">Showing <?php echo count($users); ?> of <?php echo $allCount; ?> users</p>

            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <h3>No users match these filters</h3>
                    <p>Try a different name or clear the filters.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Registered users and their roles</caption>
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Role</th>
                                <th scope="col">Joined</th>
                                <th scope="col" class="actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <?php $userId = (int) $user['user_id']; ?>
                                <tr<?php if ($userId === (int) $id) echo ' class="is-selected"'; ?>>
                                    <td>
                                        <span class="cell-title"><?php echo htmlspecialchars($user['name']); ?><?php if ($userId === $myId) echo ' (you)'; ?></span>
                                        <span class="cell-sub"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge<?php echo $user['role'] === 'customer' ? '' : ' badge-info'; ?>"><?php echo htmlspecialchars($roleNames[$user['role']] ?? ucfirst($user['role'])); ?></span>
                                    </td>
                                    <td><?php echo formatDate($user['created_at']); ?></td>
                                    <td class="actions">
                                        <a href="users.php?edit=<?php echo $userId; ?>#user-form" class="btn-link">Edit<span class="visually-hidden"> <?php echo htmlspecialchars($user['name']); ?></span></a>
                                        <form action="users.php" method="POST">
                                            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                                            <button type="submit" name="action" value="delete" class="btn-link is-danger"
                                                    data-confirm="Remove the account for <?php echo htmlspecialchars($user['name']); ?>? Their cart and consultation requests are also removed. Accounts with orders cannot be removed."
                                                    data-confirm-action="Remove user">Remove<span class="visually-hidden"> <?php echo htmlspecialchars($user['name']); ?></span></button>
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
