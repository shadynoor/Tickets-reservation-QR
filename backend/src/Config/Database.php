<?php
namespace Config;

use PDO;
use PDOException;

class Database {
    private $host = 'localhost'; // Change if necessary
    private $db_name = 'u242125381_ticket'; // UPDATE THIS: Your database name
    private $username = 'u242125381_ticket'; // UPDATE THIS: Your database username
    private $password = 'Shady2010@'; // UPDATE THIS: Your database password
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            // Return JSON error so API clients can handle it
            header("Content-Type: application/json; charset=UTF-8");
            http_response_code(500);
            echo json_encode(["message" => "Connection error: " . $exception->getMessage()]);
            exit();
        }

        return $this->conn;
    }
}
