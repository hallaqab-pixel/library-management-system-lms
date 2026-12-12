<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../CatalogManagement/Book.php';
require_once __DIR__ . '/Reservation.php';
require_once __DIR__ . '/Loan.php';
require_once __DIR__ . '/Fine.php';

/**
 * Control Class: CirculationControl (Package: CirculationManagement)
 * Orchestrates transactional book reservations, borrowing, returns, and overdue fines.
 */
class CirculationControl
{
    private PDO $db;
    private Book $bookEntity;
    private Reservation $reservationEntity;
    private Loan $loanEntity;
    private Fine $fineEntity;
    private string $lastError = '';

    public function __construct(?PDO $db = null)
    {
        $this->db                = $db ?? Database::getConnection();
        $this->bookEntity        = new Book($this->db);
        $this->reservationEntity = new Reservation($this->db);
        $this->loanEntity        = new Loan($this->db);
        $this->fineEntity        = new Fine($this->db);
    }

    /**
     * UC5: Reserve Book Online
     * Uses a MySQL ACID transaction with row-level locking (SELECT ... FOR UPDATE)
     * to prevent concurrent users from double-booking the last available copy.
     */
    public function requestReservation(int $userID, int $bookID): bool
    {
        try {
            $this->db->beginTransaction();

            // Prevent duplicate active reservations by the same user
            if ($this->reservationEntity->hasActiveReservation($userID, $bookID)) {
                $this->db->rollBack();
                $this->lastError = 'You already have an active reservation for this book.';
                return false;
            }

            // Lock the book row and verify availability
            if (!$this->bookEntity->checkAndLockCopy($bookID)) {
                $this->db->rollBack();
                $this->lastError = 'Sorry, no copies of this book are currently available.';
                return false;
            }

            // Create reservation and decrement available copies atomically
            $this->reservationEntity->createReservation($userID, $bookID);
            $this->bookEntity->decrementAvailableCopies($bookID);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Reservation failed due to a system error. Please try again.';
            return false;
        }
    }

    /**
     * Cancels an active reservation and atomically restores one available copy.
     */
    public function cancelUserReservation(int $reservationID, int $userID): bool
    {
        try {
            $this->db->beginTransaction();

            $bookID = $this->reservationEntity->cancelReservation($reservationID, $userID);
            if ($bookID === null) {
                $this->db->rollBack();
                $this->lastError = 'Active reservation not found.';
                return false;
            }

            $this->bookEntity->incrementAvailableCopies($bookID);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Could not cancel the reservation.';
            return false;
        }
    }

    /**
     * UC6 (Borrow): Issues a physical book loan to a borrower.
     */
    public function issueLoan(int $userID, int $bookID): int
    {
        try {
            $this->db->beginTransaction();

            // If the borrower already reserved this book, fulfill the reservation without double-decrementing
            $hadReservation = $this->reservationEntity->markFulfilled($userID, $bookID);

            if (!$hadReservation) {
                if (!$this->bookEntity->checkAndLockCopy($bookID)) {
                    $this->db->rollBack();
                    $this->lastError = 'No available copies left to loan for this book.';
                    return 0;
                }
                $this->bookEntity->decrementAvailableCopies($bookID);
            }

            $loanID = $this->loanEntity->createLoan($userID, $bookID);
            $this->db->commit();
            return $loanID;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Failed to issue loan. Verify user ID and book ID.';
            return 0;
        }
    }

    /**
     * UC6 (Return + <<extend>> Calculate Overdue Fine):
     * Marks a loan as returned, restores copy availability, and computes overdue fine if late.
     */
    public function processBookReturn(int $loanID): ?float
    {
        try {
            $this->db->beginTransaction();

            $loan = $this->loanEntity->getLoanDetails($loanID);
            if (!$loan || $loan['status'] === 'Returned') {
                $this->db->rollBack();
                $this->lastError = 'Loan record not found or already returned.';
                return null;
            }

            $this->loanEntity->updateReturnDate($loanID);
            $this->bookEntity->incrementAvailableCopies((int) $loan['book_id']);

            // Compute overdue days
            $dueDate   = new DateTime($loan['due_date']);
            $today     = new DateTime(date('Y-m-d'));
            $fineTotal = 0.00;

            if ($today > $dueDate) {
                $overdueDays = (int) $dueDate->diff($today)->days;
                $fineTotal   = $this->fineEntity->calculateFine($overdueDays);
                $this->fineEntity->recordFine($loanID, $overdueDays, $fineTotal);
            }

            $this->db->commit();
            return $fineTotal;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->lastError = 'Error processing book return.';
            return null;
        }
    }

    public function getReservations(?int $userID = null): array
    {
        return $this->reservationEntity->getReservationsByUser($userID);
    }

    public function getAllLoans(): array
    {
        return $this->loanEntity->getAllLoans();
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
