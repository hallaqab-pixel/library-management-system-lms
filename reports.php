<?php
/**
 * Boundary Screen: ReportUI (UC7 - Generate Inventory Reports)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/CirculationManagement/ReportControl.php';

AuthControl::requireRole(['Admin']);

$reportControl = new ReportControl();
$startDate = trim($_GET['start_date'] ?? '');
$endDate   = trim($_GET['end_date'] ?? '');
$error     = '';
$report    = $reportControl->generateReport($startDate ?: null, $endDate ?: null);

if ($report === null) {
    $error  = $reportControl->getLastError();
    $report = $reportControl->compileReportData();
}

$pageTitle = 'Inventory & Circulation Reports';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Inventory &amp; Circulation Reports</h1>
        <p class="subtitle">Filter operational metrics by date range or print an instant summary.</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline">Print Report</button>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<section class="card">
    <form method="GET" action="reports.php" class="search-bar">
        <label>From: <input type="date" name="start_date" value="<?= e($startDate) ?>"></label>
        <label>To: <input type="date" name="end_date" value="<?= e($endDate) ?>"></label>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="reports.php" class="btn btn-outline">All Time</a>
    </form>
</section>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Distinct Titles</span>
        <strong class="stat-value"><?= (int) $report['inventory']['total_titles'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total / Available Copies</span>
        <strong class="stat-value"><?= (int) $report['inventory']['total_copies'] ?> / <?= (int) $report['inventory']['available_copies'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Active / Overdue Loans</span>
        <strong class="stat-value"><?= (int) $report['loans']['active_loans'] ?> / <?= (int) $report['loans']['overdue_loans'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Assessed Fines</span>
        <strong class="stat-value">$<?= number_format((float) $report['total_fines'], 2) ?></strong>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
