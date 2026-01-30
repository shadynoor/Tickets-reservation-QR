<?php
namespace Controllers;

use Models\User;
use Models\Ticket;
use Models\Event;

class UserController {
    private $db;
    private $user;
    private $ticket;
    private $event;

    public function __construct($db) {
        $this->db = $db;
        $this->user = new User($db);
        $this->ticket = new Ticket($db);
        $this->event = new Event($db);
    }

    public function register() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $isMultipart = stripos($contentType, 'multipart/form-data') !== false;

        $email = null; $phone = null; $eventId = null; $name = null; $photoUrl = null;

        if ($isMultipart) {
            $email = $_POST['email'] ?? null;
            $phone = $_POST['phone'] ?? null;
            $eventId = $_POST['event_id'] ?? null;
            $name = $_POST['name'] ?? null;

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg','jpeg','png'];
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed) && $_FILES['photo']['size'] <= 5 * 1024 * 1024) {
                    $uploadsDir = __DIR__ . '/../../uploads';
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    $filename = uniqid('photo_') . '.' . $ext;
                    $target = $uploadsDir . '/' . $filename;
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                        $photoUrl = 'uploads/' . $filename;
                    }
                }
            }
        } else {
            $data = json_decode(file_get_contents("php://input"));
            $email = $data->email ?? null;
            $phone = $data->phone ?? null;
            $eventId = $data->event_id ?? null;
            $name = $data->name ?? null;
        }

        if (!$email || !$phone || !$eventId || !$name) {
            http_response_code(400);
            echo json_encode(["message" => "Incomplete data"]);
            return;
        }

        // Check Event and Quota
        $eventData = $this->event->getById($eventId);
        if (!$eventData) {
            http_response_code(404);
            echo json_encode(["message" => "Event not found"]);
            return;
        }

        $currentTickets = $this->ticket->countByEvent($eventId);
        if ($currentTickets >= $eventData['quota']) {
            http_response_code(400);
            echo json_encode(["message" => "Event is fully booked"]);
            return;
        }

        // Check if user exists or create
        $userData = $this->user->findByEmail($email);
        $userId = null;

        if ($userData) {
            $userId = $userData['id'];
            // Check if user already has a ticket for THIS event
            if ($this->ticket->hasTicketForEvent($userId, $eventId)) {
                http_response_code(409); // Conflict
                echo json_encode(["message" => "You are already registered for this event."]);
                return;
            }
        } else {
            // Check if phone number is already used by another email
            if ($this->user->findByPhone($phone)) {
                 http_response_code(409);
                 echo json_encode(["message" => "Phone number already in use."]);
                 return;
            }

            $this->user->email = $email;
            $this->user->phone = $phone;
            $this->user->name = $name;
            $this->user->photo_url = $photoUrl;
            if ($this->user->create()) {
                $userId = $this->user->id;
            } else {
                http_response_code(503);
                echo json_encode(["message" => "Unable to register user"]);
                return;
            }
        }

        // Generate Ticket
        // Check if user already has ticket for this event? 
        // Requirement doesn't explicitly forbid multiple tickets, but usually 1 per user per event.
        // Let's assume 1 per user per event for simplicity to avoid spam, but the prompt says "User can register...".
        // Let's just create a new ticket.
        
        $this->ticket->user_id = $userId;
        $this->ticket->event_id = $eventId;
        $this->ticket->qr_code = uniqid() . '-' . $userId . '-' . $eventId; // Simple unique string

        if ($this->ticket->create()) {
            http_response_code(201);
            echo json_encode([
                "message" => "Registration successful",
                "ticket" => [
                    "qr_code" => $this->ticket->qr_code,
                    "event_name" => $eventData['name']
                ]
            ]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to create ticket"]);
        }
    }
}
