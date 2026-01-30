<?php
namespace Controllers;

use Models\Admin;
use Models\Ticket;
use Models\Event;

class AdminController {
    private $db;
    private $admin;
    private $ticket;
    private $event;

    public function __construct($db) {
        $this->db = $db;
        $this->admin = new Admin($db);
        $this->ticket = new Ticket($db);
        $this->event = new Event($db);
    }

    public function login() {
        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->username) || !isset($data->password)) {
            http_response_code(400);
            echo json_encode(["message" => "Missing credentials"]);
            return;
        }

        $adminData = $this->admin->findByUsername($data->username);

        // Debugging: If login fails, uncomment these lines to see what's happening
        // error_log("Login attempt: " . $data->username);
        // if ($adminData) {
        //     error_log("User found. Hash: " . $adminData['password_hash']);
        //     error_log("Verify result: " . (password_verify($data->password, $adminData['password_hash']) ? 'true' : 'false'));
        // } else {
        //     error_log("User not found");
        // }

        if ($adminData && password_verify($data->password, $adminData['password_hash'])) {
            // In a real app, generate JWT here.
            // For this task, we return a simple success and a dummy token.
            echo json_encode([
                "message" => "Login successful",
                "token" => "admin-secret-token-123", // Simplified
                "admin_id" => $adminData['id']
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["message" => "Invalid credentials"]);
        }
    }

    public function getDashboardStats() {
        // Verify token (Mock check)
        // if (!isset($_SERVER['HTTP_AUTHORIZATION'])) ...

        $totalTickets = $this->ticket->countTotal();
        $eventsStmt = $this->event->getAll();
        $events = $eventsStmt->fetchAll(\PDO::FETCH_ASSOC);

        // Add registered count to each event
        foreach ($events as &$event) {
            $event['registered_count'] = $this->ticket->countByEvent($event['id']);
        }

        $stats = [
            "total_registered_users" => $totalTickets, 
            "events" => $events
        ];

        echo json_encode($stats);
    }

    public function updateQuota() {
        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->event_id) || !isset($data->quota)) {
            http_response_code(400);
            echo json_encode(["message" => "Incomplete data"]);
            return;
        }

        if ($this->event->updateQuota($data->event_id, $data->quota)) {
            echo json_encode(["message" => "Quota updated successfully"]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to update quota"]);
        }
    }
    
    public function createEvent() {
        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->name) || !isset($data->event_date) || !isset($data->quota)) {
            http_response_code(400);
            echo json_encode(["message" => "Incomplete data"]);
            return;
        }

        $this->event->name = $data->name;
        $this->event->description = $data->description ?? '';
        $this->event->event_date = $data->event_date;
        $this->event->quota = $data->quota;

        if ($this->event->create()) {
            http_response_code(201);
            echo json_encode(["message" => "Event created successfully"]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to create event"]);
        }
    }

    public function deleteEvent() {
        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->event_id)) {
            http_response_code(400);
            echo json_encode(["message" => "Missing event ID"]);
            return;
        }

        if ($this->event->delete($data->event_id)) {
            echo json_encode(["message" => "Event deleted successfully"]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to delete event"]);
        }
    }
}
