<?php
/**
 * Boundary Screen: ReservationUI (UC5 - Reserve Book Online)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/CirculationManagement/CirculationControl.php';
require_once __DIR__ . '/includes/helpers.php';

AuthControl::requireLogin();

$circulationControl = new CirculationControl();
$userID = (int) $_SESSION['user_id'];
$role   = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reserve' && !empty($_POST['book_id'])) {
        if ($circulationControl->requestReservation($userID, (int) $_POST['book_id'])) {
            setFlash('success', 'Book reserved successfully! Please pick it up at the library desk within 48 hours.');
        } else {
            setFlash('error', $circulationControl->getLastError());
        }
        header('Location: reserve.php');
        exit;
    }

    if ($action === 'cancel' && !empty($_POST['reservation_id'])) {
        if ($circulationControl->cancelUserReservation((int) $_POST['reservation_id'], $userID)) {
            setFlash('success', 'Reservation cancelled and the book copy has been released.');
        } else {
            setFlash('error', $circulationControl->getLastError());
        }
        header('Location: reserve.php');
        exit;
    }
}

// Students see their own reservations; Librarians/Admins see all reservations
$reservations = $circulationControl->getReservations($role === 'Student' ? $userID : null);

$pageTitle = 'Online Book Reservations';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><?= $role === 'Student' ? 'My Book Reservations' : 'All Online Reservations' ?></h1>
        <p class="subtitle">Reservations use MySQL transactions with row-level locking to guarantee accurate availability.</p>
    </div>
    <a href="search.php" class="btn btn-primary">+ Reserve Another Book</a>
</div>

<section class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ref #</th>
                    <?php if ($role !== 'Student'): ?>
                        <th>Member</th>
                    <?php endif; ?>
                    <th>Book Title</th>
                    <th>ISBN</th>
                    <th>Reserved On</th>
                    <th>Pickup Deadline</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($reservations)): ?>
                <tr>
                    <td colspan="<?= $role !== 'Student' ? 8 : 7 ?>" class="empty-cell">No reservations recorded yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td>#<?= (int) $res['reservation_id'] ?></td>
                        <?php if ($role !== 'Student'): ?>
                            <td><?= e($res['full_name']) ?></td>
                        <?php endif; ?>
                        <td><strong><?= e($res['title']) ?></strong></td>
                        <td><code><?= e($res['isbn']) ?></code></td>
                        <td><?= e($res['reservation_date']) ?></td>
                        <td><?= e($res['expiry_date']) ?></td>
                        <td>
                            <span class="badge badge-<?= $res['status'] === 'Active' ? 'success' : 'neutral' ?>">
                                <?= e($res['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($res['status'] === 'Active' && $role === 'Student'): ?>
                                <form method="POST" action="reserve.php" class="inline-form" onsubmit="return confirmAction('Cancel this reservation?');">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="reservation_id" value="<?= (int) $res['reservation_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">&mdash;</span>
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
