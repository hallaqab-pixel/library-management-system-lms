<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/helpers.php';
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Library Management System') ?> | LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="dashboard.php" class="brand">
            <span class="brand-badge">LMS</span>
            <span>Library Management System</span>
        </a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <nav class="nav-links">
                <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <a href="search.php" class="<?= $currentPage === 'search.php' ? 'active' : '' ?>">Search Catalog</a>
                <a href="reserve.php" class="<?= $currentPage === 'reserve.php' ? 'active' : '' ?>">Reservations</a>
                <?php if (in_array($role, ['Librarian', 'Admin'], true)): ?>
                    <a href="catalog.php" class="<?= $currentPage === 'catalog.php' ? 'active' : '' ?>">Manage Catalog</a>
                    <a href="circulation.php" class="<?= $currentPage === 'circulation.php' ? 'active' : '' ?>">Circulation</a>
                <?php endif; ?>
                <?php if ($role === 'Admin'): ?>
                    <a href="users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">Users</a>
                    <a href="reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">Reports</a>
                <?php endif; ?>
            </nav>
            <div class="user-box">
                <span class="user-pill"><?= e($_SESSION['full_name']) ?> (<?= e($role) ?>)</span>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="container main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
