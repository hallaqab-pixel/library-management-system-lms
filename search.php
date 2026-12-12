<?php
/**
 * Boundary Screen: SearchUI (UC4 - Search Book Catalog)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/CatalogManagement/CatalogControl.php';

AuthControl::requireLogin();

$catalogControl = new CatalogControl();
$keyword    = trim($_GET['keyword'] ?? '');
$category   = trim($_GET['category'] ?? 'All');
$books      = $catalogControl->searchBooks($keyword, $category);
$categories = $catalogControl->getCategories();

$pageTitle = 'Search Book Catalog';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Search Book Catalog</h1>
        <p class="subtitle">Search by book title, author name, or ISBN and filter by subject category.</p>
    </div>
</div>

<section class="card">
    <form method="GET" action="search.php" class="search-bar">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="Search by title, author, or ISBN...">
        <select name="category">
            <option value="All">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($keyword !== '' || $category !== 'All'): ?>
            <a href="search.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>
</section>

<section class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ISBN</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Year</th>
                    <th>Availability</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($books)): ?>
                <tr>
                    <td colspan="7" class="empty-cell">No matching books found. Try clearing your filters.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><code><?= e($book['isbn']) ?></code></td>
                        <td><strong><?= e($book['title']) ?></strong></td>
                        <td><?= e($book['author']) ?></td>
                        <td><span class="tag"><?= e($book['category']) ?></span></td>
                        <td><?= (int) $book['publication_year'] ?></td>
                        <td>
                            <?php if ((int) $book['available_copies'] > 0): ?>
                                <span class="badge badge-success">
                                    <?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?> Available
                                </span>
                            <?php else: ?>
                                <span class="badge badge-danger">Out of Stock (0 / <?= (int) $book['total_copies'] ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int) $book['available_copies'] > 0): ?>
                                <form method="POST" action="reserve.php" class="inline-form">
                                    <input type="hidden" name="action" value="reserve">
                                    <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Reserve Book</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-disabled btn-sm" disabled>Unavailable</button>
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
