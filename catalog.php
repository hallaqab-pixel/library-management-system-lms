<?php
/**
 * Boundary Screen: CatalogUI (UC3 - Manage Book Catalog)
 */
require_once __DIR__ . '/packages/UserManagement/AuthControl.php';
require_once __DIR__ . '/packages/CatalogManagement/CatalogControl.php';
require_once __DIR__ . '/includes/helpers.php';

AuthControl::requireRole(['Librarian', 'Admin']);

$catalogControl = new CatalogControl();
$error = '';
$editBook = null;

// Handle delete/archive or create/update POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete' && !empty($_POST['book_id'])) {
        $result = $catalogControl->deleteOrArchiveBook((int) $_POST['book_id']);
        $msg = $result === 'archived'
            ? 'Book has existing circulation history, so it was archived safely.'
            : 'Book record deleted from the catalog.';
        setFlash('success', $msg);
        header('Location: catalog.php');
        exit;
    }

    $bookData = [
        'book_id'          => $_POST['book_id'] ?? null,
        'isbn'             => $_POST['isbn'] ?? '',
        'title'            => $_POST['title'] ?? '',
        'author'           => $_POST['author'] ?? '',
        'category'         => $_POST['category'] ?? '',
        'publication_year' => $_POST['publication_year'] ?? date('Y'),
        'total_copies'     => $_POST['total_copies'] ?? 1,
        'available_copies' => $_POST['available_copies'] ?? ($_POST['total_copies'] ?? 1),
    ];

    $savedId = $catalogControl->addOrUpdateBook($bookData);
    if ($savedId > 0) {
        setFlash('success', !empty($bookData['book_id']) ? 'Book updated successfully.' : 'New book added to the catalog.');
        header('Location: catalog.php');
        exit;
    } else {
        $error = $catalogControl->getLastError();
        $editBook = $bookData;
    }
}

if (isset($_GET['edit'])) {
    $editBook = $catalogControl->getBookById((int) $_GET['edit']);
}

$books = $catalogControl->searchBooks();
$pageTitle = 'Manage Book Catalog';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Manage Book Catalog</h1>
        <p class="subtitle">Add new titles, edit metadata or copy quantities, and archive outdated entries.</p>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<section class="card">
    <h2><?= !empty($editBook['book_id']) ? 'Edit Book Record' : 'Add New Book' ?></h2>
    <form method="POST" action="catalog.php" class="form-grid">
        <input type="hidden" name="action" value="save">
        <?php if (!empty($editBook['book_id'])): ?>
            <input type="hidden" name="book_id" value="<?= (int) $editBook['book_id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn" value="<?= e($editBook['isbn'] ?? '') ?>" placeholder="978-0133943030" required>
        </div>

        <div class="form-group">
            <label for="title">Book Title</label>
            <input type="text" id="title" name="title" value="<?= e($editBook['title'] ?? '') ?>" placeholder="Software Engineering (10th Ed.)" required>
        </div>

        <div class="form-group">
            <label for="author">Author</label>
            <input type="text" id="author" name="author" value="<?= e($editBook['author'] ?? '') ?>" placeholder="Ian Sommerville" required>
        </div>

        <div class="form-group">
            <label for="category">Category</label>
            <input type="text" id="category" name="category" value="<?= e($editBook['category'] ?? '') ?>" placeholder="Software Engineering" required>
        </div>

        <div class="form-group">
            <label for="publication_year">Publication Year</label>
            <input type="number" id="publication_year" name="publication_year" min="1900" max="2030" value="<?= e((string) ($editBook['publication_year'] ?? date('Y'))) ?>" required>
        </div>

        <div class="form-group">
            <label for="total_copies">Total Copies</label>
            <input type="number" id="total_copies" name="total_copies" min="1" value="<?= e((string) ($editBook['total_copies'] ?? 1)) ?>" required>
        </div>

        <?php if (!empty($editBook['book_id'])): ?>
        <div class="form-group">
            <label for="available_copies">Available Copies</label>
            <input type="number" id="available_copies" name="available_copies" min="0" value="<?= e((string) ($editBook['available_copies'] ?? 0)) ?>" required>
        </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= !empty($editBook['book_id']) ? 'Update Book' : 'Add Book to Catalog' ?></button>
            <?php if (!empty($editBook['book_id'])): ?>
                <a href="catalog.php" class="btn btn-outline">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Current Catalog (<?= count($books) ?> Titles)</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ISBN</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Copies (Avail / Total)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td>#<?= (int) $book['book_id'] ?></td>
                    <td><code><?= e($book['isbn']) ?></code></td>
                    <td><strong><?= e($book['title']) ?></strong></td>
                    <td><?= e($book['author']) ?></td>
                    <td><?= e($book['category']) ?></td>
                    <td><?= (int) $book['available_copies'] ?> / <?= (int) $book['total_copies'] ?></td>
                    <td class="actions-cell">
                        <a href="catalog.php?edit=<?= (int) $book['book_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form method="POST" action="catalog.php" class="inline-form" onsubmit="return confirmAction('Archive or delete this book?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
