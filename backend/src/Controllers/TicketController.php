<?php
namespace Controllers;

use Models\Ticket;

class TicketController {
    private $db;
    private $ticket;

    public function __construct($db) {
        $this->db = $db;
        $this->ticket = new Ticket($db);
    }

    public function verify() {
        $data = json_decode(file_get_contents("php://input"));

        if (!isset($data->token)) {
            http_response_code(400);
            echo json_encode(["message" => "Missing token"]);
            return;
        }

        $ticketData = $this->ticket->findByQrCode($data->token);

        if (!$ticketData) {
            http_response_code(404);
            echo json_encode([
                "status" => "invalid",
                "message" => "Invalid Ticket"
            ]);
            return;
        }

        if ($ticketData['status'] === 'used') {
            http_response_code(409); // Conflict
            echo json_encode([
                "status" => "used",
                "message" => "Ticket Already Used",
                "ticket" => [
                    "event" => $ticketData['event_name'],
                    "user" => $ticketData['user_email'],
                    "phone" => $ticketData['user_phone'],
                    "name" => $ticketData['name'] ?? null,
                    "used_at" => $ticketData['created_at'] // Actually we don't track used_at yet, just showing created_at
                ]
            ]);
            return;
        }

        // Mark as used
        if ($this->ticket->markAsUsed($ticketData['id'])) {
            echo json_encode([
                "status" => "verified",
                "message" => "Ticket Verified Successfully",
                "ticket" => [
                    "event" => $ticketData['event_name'],
                    "user" => $ticketData['user_email'],
                    "phone" => $ticketData['user_phone'],
                    "name" => $ticketData['name'] ?? null
                ]
            ]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to verify ticket"]);
        }
    }
}
