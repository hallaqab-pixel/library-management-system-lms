<?php
require_once __DIR__ . '/Book.php';

/**
 * Control Class: CatalogControl (Package: CatalogManagement)
 * Validates bibliographic input and coordinates catalog CRUD and search workflows.
 */
class CatalogControl
{
    private ?Book $bookEntity;
    private string $lastError = '';

    public function __construct(?Book $bookEntity = null, bool $lazyDb = false)
    {
        $this->bookEntity = $lazyDb ? null : ($bookEntity ?? new Book());
    }

    /**
     * Validates book details before persistence.
     */
    public function validateBookData(array $bookData): bool
    {
        $isbn   = trim($bookData['isbn'] ?? '');
        $title  = trim($bookData['title'] ?? '');
        $author = trim($bookData['author'] ?? '');
        $cat    = trim($bookData['category'] ?? '');
        $total  = isset($bookData['total_copies']) ? (int) $bookData['total_copies'] : -1;
        $avail  = isset($bookData['available_copies']) ? (int) $bookData['available_copies'] : $total;

        if ($isbn === '' || $title === '' || $author === '' || $cat === '') {
            $this->lastError = 'ISBN, Title, Author, and Category are all required fields.';
            return false;
        }

        if ($total < 1) {
            $this->lastError = 'Total copies must be at least 1.';
            return false;
        }

        if ($avail < 0 || $avail > $total) {
            $this->lastError = 'Available copies must be between 0 and Total Copies.';
            return false;
        }

        return true;
    }

    /**
     * Adds a new book or updates an existing book after validation.
     */
    public function addOrUpdateBook(array $bookData): int
    {
        if (!$this->validateBookData($bookData)) {
            return 0;
        }

        $excludeId = !empty($bookData['book_id']) ? (int) $bookData['book_id'] : null;
        if ($this->bookEntity->isbnExists($bookData['isbn'], $excludeId)) {
            $this->lastError = 'A book with this ISBN already exists in the catalog.';
            return 0;
        }

        return $this->bookEntity->saveBookRecord($bookData);
    }

    /**
     * Deletes or archives a book depending on active circulation history.
     */
    public function deleteOrArchiveBook(int $bookID): string
    {
        return $this->bookEntity->deleteOrArchive($bookID);
    }

    /**
     * Executes filtered catalog search.
     */
    public function searchBooks(string $keyword = '', string $category = ''): array
    {
        return $this->bookEntity->queryMatchingBooks($keyword, $category);
    }

    public function getBookById(int $bookID): ?array
    {
        return $this->bookEntity->findById($bookID);
    }

    public function getCategories(): array
    {
        return $this->bookEntity->getCategories();
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
