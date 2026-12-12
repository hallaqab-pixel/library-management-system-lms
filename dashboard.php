<?php
/**
 * Role-based Main Dashboard Screen
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/CirculationManagement/ReportControl.php';

AuthControl::requireLogin();

$reportControl = new ReportControl();
$summary = $reportControl->compileReportData();
$role = $_SESSION['role'];

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Welcome, <?= e($_SESSION['full_name']) ?></h1>
        <p class="subtitle">Signed in as <strong><?= e($role) ?></strong> &mdash; Quick overview of library status and actions.</p>
    </div>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Catalog Titles</span>
        <strong class="stat-value"><?= (int) $summary['inventory']['total_titles'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Physical Copies</span>
        <strong class="stat-value"><?= (int) $summary['inventory']['total_copies'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Available Copies Now</span>
        <strong class="stat-value text-success"><?= (int) $summary['inventory']['available_copies'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Active Loans</span>
        <strong class="stat-value text-primary"><?= (int) $summary['loans']['active_loans'] ?></strong>
    </div>
</section>

<section class="card-grid">
    <div class="card">
        <h2>Search Book Catalog</h2>
        <p>Find books instantly by title, author, ISBN, or subject category and inspect real-time copy availability.</p>
        <a href="search.php" class="btn btn-primary">Open Catalog Search</a>
    </div>

    <div class="card">
        <h2>Online Reservations</h2>
        <p>Reserve an available copy online with transactional concurrency protection and track your pickup deadlines.</p>
        <a href="reserve.php" class="btn btn-primary">View Reservations</a>
    </div>

    <?php if (in_array($role, ['Librarian', 'Admin'], true)): ?>
    <div class="card">
        <h2>Manage Book Catalog</h2>
        <p>Add new bibliographic titles, update copy quantities, or archive outdated books.</p>
        <a href="catalog.php" class="btn btn-secondary">Manage Books</a>
    </div>

    <div class="card">
        <h2>Borrow &amp; Return Desk</h2>
        <p>Issue 14-day loans, check in returned books, and calculate overdue fines automatically.</p>
        <a href="circulation.php" class="btn btn-secondary">Open Circulation Desk</a>
    </div>
    <?php endif; ?>

    <?php if ($role === 'Admin'): ?>
    <div class="card">
        <h2>User Accounts</h2>
        <p>Create accounts for librarians or students, update roles, and activate or suspend access.</p>
        <a href="users.php" class="btn btn-secondary">Manage Users</a>
    </div>

    <div class="card">
        <h2>Inventory &amp; Fine Reports</h2>
        <p>Generate filtered statistical reports on holdings, active/overdue loans, and collected fines.</p>
        <a href="reports.php" class="btn btn-secondary">View Reports</a>
    </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
