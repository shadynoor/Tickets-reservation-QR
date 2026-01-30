<?php
namespace Controllers;

use Models\Event;
use Models\Ticket;

class EventController {
    private $db;
    private $event;
    private $ticket;

    public function __construct($db) {
        $this->db = $db;
        $this->event = new Event($db);
        $this->ticket = new Ticket($db);
    }

    public function getAllEvents() {
        $stmt = $this->event->getAll();
        $events = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Add remaining tickets for each event (quota - registered)
        foreach ($events as &$event) {
            $registered = $this->ticket->countByEvent($event['id']);
            $remaining = max(0, (int)$event['quota'] - (int)$registered);
            $event['remaining_tickets'] = $remaining;
        }

        echo json_encode($events);
    }

    public function getEvent($id) {
        $event = $this->event->getById($id);
        if ($event) {
            echo json_encode($event);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Event not found"]);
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
}
