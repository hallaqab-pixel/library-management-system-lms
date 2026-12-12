<?php
require_once __DIR__ . '/../../config/Database.php';

/**
 * Entity Class: Fine (Package: CirculationManagement)
 * Composition child of Loan; computes and stores overdue penalties.
 */
class Fine
{
    public const DAILY_RATE = 1.00; // $1.00 per overdue day

    private ?PDO $db;

    public function __construct(?PDO $db = null, bool $lazyDb = false)
    {
        $this->db = $lazyDb ? null : ($db ?? Database::getConnection());
    }

    /**
     * Calculates overdue fine based on the number of late days.
     */
    public function calculateFine(int $overdueDays): float
    {
        if ($overdueDays <= 0) {
            return 0.00;
        }
        return round($overdueDays * self::DAILY_RATE, 2);
    }

    /**
     * Persists a new overdue fine record linked to a loan.
     */
    public function recordFine(int $loanID, int $overdueDays, float $amount): int
    {
        $sql = "INSERT INTO fines (loan_id, overdue_days, amount, paid_status)
                VALUES (:loan_id, :overdue_days, :amount, 'Unpaid')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':loan_id'      => $loanID,
            ':overdue_days' => $overdueDays,
            ':amount'       => $amount,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Sums assessed fines across loans within an optional date range.
     */
    public function fetchTotalFines(?string $startDate = null, ?string $endDate = null): float
    {
        $sql = 'SELECT COALESCE(SUM(f.amount), 0) AS total_fines
                FROM fines f
                INNER JOIN loans l ON f.loan_id = l.loan_id
                WHERE 1=1';
        $params = [];

        if (!empty($startDate)) {
            $sql .= ' AND l.borrow_date >= :start_date';
            $params[':start_date'] = $startDate;
        }
        if (!empty($endDate)) {
            $sql .= ' AND l.borrow_date <= :end_date';
            $params[':end_date'] = $endDate;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }
}
