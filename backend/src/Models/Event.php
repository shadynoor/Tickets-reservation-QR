<?php
namespace Models;

use PDO;

class Event {
    private $conn;
    private $table = 'events';

    public $id;
    public $name;
    public $description;
    public $event_date;
    public $quota;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY event_date ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " SET name=:name, description=:description, event_date=:event_date, quota=:quota";
        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->event_date = htmlspecialchars(strip_tags($this->event_date));
        $this->quota = htmlspecialchars(strip_tags($this->quota));

        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":event_date", $this->event_date);
        $stmt->bindParam(":quota", $this->quota);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function updateQuota($id, $quota) {
        $query = "UPDATE " . $this->table . " SET quota = :quota WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quota", $quota);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }
}
