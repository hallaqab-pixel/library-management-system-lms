<?php
/**
 * Boundary Screen: UserManagementUI (UC2 - Manage User Accounts)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/UserManagement/UserControl.php';
require_once __DIR__ . '/includes/helpers.php';

AuthControl::requireRole(['Admin']);

$userControl = new UserControl();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        if ($userControl->createUserAccount($_POST)) {
            setFlash('success', 'New user account created successfully.');
        } else {
            setFlash('error', $userControl->getLastError());
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'toggle_status' && !empty($_POST['user_id'])) {
        $newStatus = $_POST['new_status'] === 'Active' ? 'Active' : 'Suspended';
        if ($userControl->suspendUser((int) $_POST['user_id'], $newStatus)) {
            setFlash('success', "Account status updated to $newStatus.");
        } else {
            setFlash('error', $userControl->getLastError());
        }
        header('Location: users.php');
        exit;
    }
}

$users = $userControl->listAllUsers();
$pageTitle = 'Manage User Accounts';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage User Accounts</h1>
        <p class="subtitle">Register new staff or student accounts and control account status.</p>
    </div>
</div>

<section class="card">
    <h2>Create New User Account</h2>
    <form method="POST" action="users.php" class="form-grid">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" required>
        </div>
        <div class="form-group">
            <label for="email">Institutional Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Initial Password</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>
        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="Student">Student / Faculty</option>
                <option value="Librarian">Librarian</option>
                <option value="Admin">Library Administrator</option>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Account</button>
        </div>
    </form>
</section>

<section class="card">
    <h2>Registered Users</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= (int) $u['user_id'] ?></td>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="tag"><?= e($u['role']) ?></span></td>
                    <td>
                        <span class="badge badge-<?= $u['status'] === 'Active' ? 'success' : 'danger' ?>">
                            <?= e($u['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((int) $u['user_id'] !== (int) $_SESSION['user_id']): ?>
                            <form method="POST" action="users.php" class="inline-form">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $u['status'] === 'Active' ? 'Suspended' : 'Active' ?>">
                                <button type="submit" class="btn btn-outline btn-sm">
                                    <?= $u['status'] === 'Active' ? 'Suspend' : 'Activate' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="muted">Current Admin</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
