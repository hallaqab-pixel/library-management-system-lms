<?php
require_once __DIR__ . '/../../config/Database.php';

/**
 * Entity Class: Reservation (Package: CirculationManagement)
 * Manages online book reservations in the `reservations` table.
 */
class Reservation
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Checks whether the user already holds an active reservation for the same book.
     */
    public function hasActiveReservation(int $userID, int $bookID): bool
    {
        $sql = "SELECT COUNT(*) FROM reservations
                WHERE user_id = :user_id AND book_id = :book_id AND status = 'Active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userID, ':book_id' => $bookID]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Inserts a new active reservation valid for 48 hours and returns reservationID.
     */
    public function createReservation(int $userID, int $bookID): int
    {
        $sql = "INSERT INTO reservations (user_id, book_id, reservation_date, expiry_date, status)
                VALUES (:user_id, :book_id, NOW(), DATE_ADD(NOW(), INTERVAL 48 HOUR), 'Active')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userID,
            ':book_id' => $bookID,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Cancels an active reservation and returns its book_id (or null if not found).
     */
    public function cancelReservation(int $reservationID, int $userID): ?int
    {
        $find = $this->db->prepare(
            "SELECT book_id FROM reservations WHERE reservation_id = :id AND user_id = :uid AND status = 'Active' FOR UPDATE"
        );
        $find->execute([':id' => $reservationID, ':uid' => $userID]);
        $row = $find->fetch();

        if (!$row) {
            return null;
        }

        $upd = $this->db->prepare("UPDATE reservations SET status = 'Cancelled' WHERE reservation_id = :id");
        $upd->execute([':id' => $reservationID]);

        return (int) $row['book_id'];
    }

    /**
     * Marks a user's active reservation as Fulfilled when converted to a loan.
     */
    public function markFulfilled(int $userID, int $bookID): bool
    {
        $sql = "UPDATE reservations
                SET status = 'Fulfilled'
                WHERE user_id = :uid AND book_id = :bid AND status = 'Active'
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userID, ':bid' => $bookID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Returns reservations belonging to a specific user (or all for librarians/admins).
     */
    public function getReservationsByUser(?int $userID = null): array
    {
        $sql = 'SELECT r.reservation_id, r.reservation_date, r.expiry_date, r.status,
                       b.book_id, b.isbn, b.title, b.author,
                       u.full_name, u.email
                FROM reservations r
                INNER JOIN books b ON r.book_id = b.book_id
                INNER JOIN users u ON r.user_id = u.user_id';
        $params = [];

        if ($userID !== null) {
            $sql .= ' WHERE r.user_id = :uid';
            $params[':uid'] = $userID;
        }

        $sql .= ' ORDER BY r.reservation_date DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
