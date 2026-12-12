<?php
/**
 * Boundary Screen: CirculationUI (UC6 - Borrow & Return Book + Overdue Fine)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/UserManagement/UserControl.php';
require_once __DIR__ . '/packages/CatalogManagement/CatalogControl.php';
require_once __DIR__ . '/packages/CirculationManagement/CirculationControl.php';
require_once __DIR__ . '/includes/helpers.php';

AuthControl::requireRole(['Librarian', 'Admin']);

$circulationControl = new CirculationControl();
$catalogControl     = new CatalogControl();
$userControl        = new UserControl();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'issue') {
        $loanID = $circulationControl->issueLoan((int) $_POST['user_id'], (int) $_POST['book_id']);
        if ($loanID > 0) {
            setFlash('success', "Loan #$loanID issued successfully (due in 14 days).");
        } else {
            setFlash('error', $circulationControl->getLastError());
        }
        header('Location: circulation.php');
        exit;
    }

    if ($action === 'return' && !empty($_POST['loan_id'])) {
        $fine = $circulationControl->processBookReturn((int) $_POST['loan_id']);
        if ($fine !== null) {
            $msg = $fine > 0
                ? sprintf('Book returned late. Overdue fine recorded: $%.2f', $fine)
                : 'Book returned on time. Fine: $0.00';
            setFlash('success', $msg);
        } else {
            setFlash('error', $circulationControl->getLastError());
        }
        header('Location: circulation.php');
        exit;
    }
}

$loans = $circulationControl->getAllLoans();
$books = $catalogControl->searchBooks();
$users = $userControl->listAllUsers();

$pageTitle = 'Circulation Desk';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Borrow &amp; Return Desk</h1>
        <p class="subtitle">Issue new loans to members and check in returned books with automatic overdue fine calculation.</p>
    </div>
</div>

<section class="card">
    <h2>Issue a New Book Loan</h2>
    <form method="POST" action="circulation.php" class="form-grid">
        <input type="hidden" name="action" value="issue">
        <div class="form-group">
            <label for="user_id">Select Borrower</label>
            <select id="user_id" name="user_id" required>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['user_id'] ?>"><?= e($u['full_name']) ?> (<?= e($u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="book_id">Select Book</label>
            <select id="book_id" name="book_id" required>
                <?php foreach ($books as $b): ?>
                    <option value="<?= (int) $b['book_id'] ?>">
                        <?= e($b['title']) ?> [Avail: <?= (int) $b['available_copies'] ?>]
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Issue 14-Day Loan</button>
        </div>
    </form>
</section>

<section class="card">
    <h2>Loan Records</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Loan #</th>
                    <th>Borrower</th>
                    <th>Book Title</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Fine</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($loans)): ?>
                <tr><td colspan="9" class="empty-cell">No loan records found.</td></tr>
            <?php else: ?>
                <?php foreach ($loans as $l): ?>
                    <tr>
                        <td>#<?= (int) $l['loan_id'] ?></td>
                        <td><?= e($l['full_name']) ?></td>
                        <td><strong><?= e($l['title']) ?></strong></td>
                        <td><?= e($l['borrow_date']) ?></td>
                        <td><?= e($l['due_date']) ?></td>
                        <td><?= e($l['return_date'] ?? '—') ?></td>
                        <td>
                            <span class="badge badge-<?= $l['status'] === 'Returned' ? 'neutral' : 'success' ?>">
                                <?= e($l['status']) ?>
                            </span>
                        </td>
                        <td>$<?= number_format((float) $l['fine_amount'], 2) ?></td>
                        <td>
                            <?php if ($l['status'] !== 'Returned'): ?>
                                <form method="POST" action="circulation.php" class="inline-form">
                                    <input type="hidden" name="action" value="return">
                                    <input type="hidden" name="loan_id" value="<?= (int) $l['loan_id'] ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">Mark Returned</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Closed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
