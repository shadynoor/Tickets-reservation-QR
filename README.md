# Tickets Reservation with QR Verification

Angular frontend with a native PHP/MySQL backend providing RESTful APIs for event reservations, ticket QR generation, and gate verification.

## Features

- Event listing with remaining tickets
- User registration with name and optional photo upload
- QR code ticket generation and gate verification (verified / used / invalid)
- Admin dashboard: login, event creation, quota update, per-event registration counts, delete event

## Tech Stack

- Frontend: Angular (Standalone Components, Signals, Tailwind CSS)
- Backend: PHP (PDO), MySQL, Apache + .htaccess routing

## Project Structure

- `tickets-reservation-app/` — Angular app
- `backend/` — PHP API
  - `index.php` — Router + CORS
  - `src/` — Controllers, Models, Config
  - `uploads/` — stored user photos (publicly served)
  - `setup.sql` — database schema

## Setup

1. Import `backend/setup.sql` into your MySQL database
2. Configure credentials in `backend/src/Config/Database.php`
3. Ensure `backend/uploads/` exists and is writable (0755)
4. Serve `backend/` via Apache with the included `.htaccess`
5. Build and deploy the Angular app in `tickets-reservation-app/`

## API Endpoints

- `GET /events` — list events (includes `remaining_tickets`)
- `POST /users/register` — register user (multipart: `email`, `phone`, `event_id`, `name`, optional `photo`)
- `POST /tickets/verify` — verify ticket by QR token
- `POST /admin/login` — admin login
- `GET /admin/dashboard` — dashboard stats with per-event registrations
- `POST /admin/events` — create event
- `POST /admin/tickets` — update quota
- `DELETE /admin/events` — delete event

## Notes

- On shared hosting, you cannot create databases; use an existing DB and import tables.
- `.htaccess` rewrites non-file requests to `index.php` while serving real files (e.g., uploads) directly.

