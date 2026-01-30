<?php
namespace Models;

use PDO;

class Ticket {
    private $conn;
    private $table = 'tickets';

    public $id;
    public $user_id;
    public $event_id;
    public $qr_code;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " SET user_id=:user_id, event_id=:event_id, qr_code=:qr_code";
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":event_id", $this->event_id);
        $stmt->bindParam(":qr_code", $this->qr_code);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function countByEvent($event_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE event_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $event_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function countTotal() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function hasTicketForEvent($userId, $eventId) {
        $query = "SELECT id FROM " . $this->table . " WHERE user_id = ? AND event_id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $userId);
        $stmt->bindParam(2, $eventId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function findByQrCode($qr_code) {
        $query = "SELECT t.*, e.name as event_name, u.email as user_email, u.phone as user_phone 
                  FROM " . $this->table . " t 
                  JOIN events e ON t.event_id = e.id 
                  JOIN users u ON t.user_id = u.id 
                  WHERE t.qr_code = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $qr_code);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function markAsUsed($id) {
        $query = "UPDATE " . $this->table . " SET status = 'used' WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }
}
