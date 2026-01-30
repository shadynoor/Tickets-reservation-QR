<?php
namespace Models;

use PDO;

class User {
    private $conn;
    private $table = 'users';

    public $id;
    public $email;
    public $phone;
    public $name;
    public $photo_url;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " SET email=:email, phone=:phone, name=:name, photo_url=:photo_url";
        $stmt = $this->conn->prepare($query);

        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->photo_url = $this->photo_url ? htmlspecialchars(strip_tags($this->photo_url)) : null;

        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":photo_url", $this->photo_url);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function findByEmail($email) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByPhone($phone) {
        $query = "SELECT * FROM " . $this->table . " WHERE phone = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $phone);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
