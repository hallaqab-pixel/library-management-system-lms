<?php
require_once __DIR__ . '/../../config/Database.php';

/**
 * Entity Class: Loan (Package: CirculationManagement)
 * Manages physical borrowing records in the `loans` table.
 */
class Loan
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Creates a new 14-day loan record and returns loanID.
     */
    public function createLoan(int $userID, int $bookID, int $days = 14): int
    {
        $sql = "INSERT INTO loans (user_id, book_id, borrow_date, due_date, status)
                VALUES (:user_id, :book_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :days DAY), 'Active')";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userID, PDO::PARAM_INT);
        $stmt->bindValue(':book_id', $bookID, PDO::PARAM_INT);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    /**
     * Fetches a single loan record by loanID.
     */
    public function getLoanDetails(int $loanID): ?array
    {
        $sql = 'SELECT l.*, b.title, u.full_name
                FROM loans l
                INNER JOIN books b ON l.book_id = b.book_id
                INNER JOIN users u ON l.user_id = u.user_id
                WHERE l.loan_id = :loan_id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':loan_id' => $loanID]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Records the actual return date and marks the loan as Returned.
     */
    public function updateReturnDate(int $loanID): bool
    {
        $sql = "UPDATE loans
                SET return_date = CURDATE(), status = 'Returned'
                WHERE loan_id = :loan_id AND status != 'Returned'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':loan_id' => $loanID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Returns all recent loans joined with book and borrower names.
     */
    public function getAllLoans(): array
    {
        $sql = 'SELECT l.loan_id, l.borrow_date, l.due_date, l.return_date, l.status,
                       b.title, b.isbn, u.full_name, u.email,
                       COALESCE(f.amount, 0) AS fine_amount
                FROM loans l
                INNER JOIN books b ON l.book_id = b.book_id
                INNER JOIN users u ON l.user_id = u.user_id
                LEFT JOIN fines f ON l.loan_id = f.loan_id
                ORDER BY l.loan_id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Fetches active and overdue loan counts within an optional date range.
     */
    public function fetchActiveAndOverdueLoans(?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_loans,
                    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_loans,
                    SUM(CASE WHEN status = 'Active' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_loans,
                    SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) AS returned_loans
                FROM loans
                WHERE 1=1";
        $params = [];

        if (!empty($startDate)) {
            $sql .= ' AND borrow_date >= :start_date';
            $params[':start_date'] = $startDate;
        }
        if (!empty($endDate)) {
            $sql .= ' AND borrow_date <= :end_date';
            $params[':end_date'] = $endDate;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: [
            'total_loans'    => 0,
            'active_loans'   => 0,
            'overdue_loans'  => 0,
            'returned_loans' => 0,
        ];
    }
}
