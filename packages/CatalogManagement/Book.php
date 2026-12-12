<?php
require_once __DIR__ . '/../../config/Database.php';

/**
 * Entity Class: Book (Package: CatalogManagement)
 * Manages bibliographic records, search queries, and row-locked copy inventory.
 */
class Book
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Inserts a new book or updates an existing book record. Returns bookID.
     */
    public function saveBookRecord(array $bookData): int
    {
        if (!empty($bookData['book_id'])) {
            $sql = 'UPDATE books
                    SET isbn = :isbn, title = :title, author = :author,
                        category = :category, publication_year = :pub_year,
                        total_copies = :total_copies, available_copies = :available_copies
                    WHERE book_id = :book_id';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':isbn'             => trim($bookData['isbn']),
                ':title'            => trim($bookData['title']),
                ':author'           => trim($bookData['author']),
                ':category'         => trim($bookData['category']),
                ':pub_year'         => (int) ($bookData['publication_year'] ?? date('Y')),
                ':total_copies'     => (int) $bookData['total_copies'],
                ':available_copies' => (int) $bookData['available_copies'],
                ':book_id'          => (int) $bookData['book_id'],
            ]);
            return (int) $bookData['book_id'];
        }

        $sql = 'INSERT INTO books (isbn, title, author, category, publication_year, total_copies, available_copies, is_archived)
                VALUES (:isbn, :title, :author, :category, :pub_year, :total_copies, :available_copies, 0)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':isbn'             => trim($bookData['isbn']),
            ':title'            => trim($bookData['title']),
            ':author'           => trim($bookData['author']),
            ':category'         => trim($bookData['category']),
            ':pub_year'         => (int) ($bookData['publication_year'] ?? date('Y')),
            ':total_copies'     => (int) $bookData['total_copies'],
            ':available_copies' => (int) ($bookData['available_copies'] ?? $bookData['total_copies']),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Searches active catalog books by keyword (title, author, ISBN) and optional category.
     */
    public function queryMatchingBooks(string $keyword = '', string $category = ''): array
    {
        $sql = 'SELECT book_id, isbn, title, author, category, publication_year, total_copies, available_copies
                FROM books
                WHERE is_archived = 0';
        $params = [];

        if (trim($keyword) !== '') {
            $sql .= ' AND (title LIKE :kw1 OR author LIKE :kw2 OR isbn LIKE :kw3)';
            $like = '%' . trim($keyword) . '%';
            $params[':kw1'] = $like;
            $params[':kw2'] = $like;
            $params[':kw3'] = $like;
        }

        if (trim($category) !== '' && $category !== 'All') {
            $sql .= ' AND category = :category';
            $params[':category'] = trim($category);
        }

        $sql .= ' ORDER BY title ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Locks the target book row inside an active MySQL transaction (FOR UPDATE)
     * and returns true only if at least one copy is currently available.
     * Directly mitigates Risk #2 (concurrency double-booking).
     */
    public function checkAndLockCopy(int $bookID): bool
    {
        $sql = 'SELECT available_copies FROM books WHERE book_id = :book_id AND is_archived = 0 FOR UPDATE';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':book_id' => $bookID]);
        $row = $stmt->fetch();

        return $row !== false && (int) $row['available_copies'] > 0;
    }

    /**
     * Decrements available copies by 1 safely (guarding against negative counts).
     */
    public function decrementAvailableCopies(int $bookID): bool
    {
        $sql = 'UPDATE books
                SET available_copies = available_copies - 1
                WHERE book_id = :book_id AND available_copies > 0';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':book_id' => $bookID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Increments available copies by 1 up to total_copies.
     */
    public function incrementAvailableCopies(int $bookID): bool
    {
        $sql = 'UPDATE books
                SET available_copies = LEAST(total_copies, available_copies + 1)
                WHERE book_id = :book_id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':book_id' => $bookID]);
    }

    /**
     * Checks if an ISBN already exists in the catalog.
     */
    public function isbnExists(string $isbn, ?int $excludeBookId = null): bool
    {
        if ($excludeBookId !== null) {
            $sql = 'SELECT COUNT(*) FROM books WHERE isbn = :isbn AND book_id != :id';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':isbn' => trim($isbn), ':id' => $excludeBookId]);
        } else {
            $sql = 'SELECT COUNT(*) FROM books WHERE isbn = :isbn';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':isbn' => trim($isbn)]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Retrieves a single book record by ID.
     */
    public function findById(int $bookID): ?array
    {
        $sql = 'SELECT * FROM books WHERE book_id = :book_id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':book_id' => $bookID]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Deletes a book if unused, or archives it if linked to existing loans/reservations.
     */
    public function deleteOrArchive(int $bookID): string
    {
        $checkSql = 'SELECT
            (SELECT COUNT(*) FROM loans WHERE book_id = :id1) +
            (SELECT COUNT(*) FROM reservations WHERE book_id = :id2) AS refs';
        $stmt = $this->db->prepare($checkSql);
        $stmt->execute([':id1' => $bookID, ':id2' => $bookID]);
        $refs = (int) $stmt->fetchColumn();

        if ($refs > 0) {
            $archiveStmt = $this->db->prepare('UPDATE books SET is_archived = 1 WHERE book_id = :id');
            $archiveStmt->execute([':id' => $bookID]);
            return 'archived';
        }

        $delStmt = $this->db->prepare('DELETE FROM books WHERE book_id = :id');
        $delStmt->execute([':id' => $bookID]);
        return 'deleted';
    }

    /**
     * Returns distinct book categories for search dropdown filters.
     */
    public function getCategories(): array
    {
        $sql = 'SELECT DISTINCT category FROM books WHERE is_archived = 0 ORDER BY category ASC';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Returns high-level inventory metrics for administrative reports.
     */
    public function fetchInventoryStats(): array
    {
        $sql = 'SELECT
                    COUNT(*) AS total_titles,
                    COALESCE(SUM(total_copies), 0) AS total_copies,
                    COALESCE(SUM(available_copies), 0) AS available_copies
                FROM books
                WHERE is_archived = 0';
        return $this->db->query($sql)->fetch() ?: [
            'total_titles'     => 0,
            'total_copies'     => 0,
            'available_copies' => 0,
        ];
    }
}
