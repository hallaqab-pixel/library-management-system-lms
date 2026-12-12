<?php
/**
 * Boundary Screen: LoginUI (UC1 - User Login)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');
    $password   = (string) ($_POST['password'] ?? '');

    $authControl = new AuthControl();
    if ($authControl->authenticate($emailValue, $password)) {
        setFlash('success', 'Welcome back, ' . $_SESSION['full_name'] . '!');
        header('Location: dashboard.php');
        exit;
    } else {
        $error = $authControl->getLastError();
    }
}

$pageTitle = 'Sign In';
include __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Sign In to LMS</h1>
        <p class="subtitle">Enter your university email and password to access your library portal.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="form-stack" novalidate>
            <div class="form-group">
                <label for="email">Institutional Email</label>
                <input type="email" id="email" name="email" value="<?= e($emailValue) ?>" placeholder="student@iugaza.edu.ps" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="demo-box">
            <h3>Demo Accounts (Seeded in database/lms_database.sql)</h3>
            <ul>
                <li><strong>Admin:</strong> admin@iugaza.edu.ps / <code>password</code></li>
                <li><strong>Librarian:</strong> librarian@iugaza.edu.ps / <code>password</code></li>
                <li><strong>Student:</strong> abdullah@iugaza.edu.ps / <code>password</code></li>
            </ul>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
