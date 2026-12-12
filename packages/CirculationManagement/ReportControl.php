<?php
require_once __DIR__ . '/../CatalogManagement/Book.php';
require_once __DIR__ . '/Loan.php';
require_once __DIR__ . '/Fine.php';

/**
 * Control Class: ReportControl (Package: CirculationManagement)
 * Aggregates inventory, loan, and overdue fine statistics for Library Administrators.
 */
class ReportControl
{
    private Book $bookEntity;
    private Loan $loanEntity;
    private Fine $fineEntity;
    private string $lastError = '';

    public function __construct()
    {
        $this->bookEntity = new Book();
        $this->loanEntity = new Loan();
        $this->fineEntity = new Fine();
    }

    /**
     * Validates date criteria and compiles the administrative report summary.
     */
    public function generateReport(?string $startDate = null, ?string $endDate = null): ?array
    {
        if (!empty($startDate) && !empty($endDate) && $startDate > $endDate) {
            $this->lastError = 'Start date cannot be later than end date.';
            return null;
        }

        return $this->compileReportData($startDate, $endDate);
    }

    /**
     * Collects and consolidates data from Book, Loan, and Fine entities.
     */
    public function compileReportData(?string $startDate = null, ?string $endDate = null): array
    {
        $inventory  = $this->bookEntity->fetchInventoryStats();
        $loans      = $this->loanEntity->fetchActiveAndOverdueLoans($startDate, $endDate);
        $totalFines = $this->fineEntity->fetchTotalFines($startDate, $endDate);

        return [
            'inventory'   => $inventory,
            'loans'       => $loans,
            'total_fines' => $totalFines,
        ];
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
