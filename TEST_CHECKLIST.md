# Manual Test Checklist

Run `php artisan migrate:fresh --seed` and `php artisan serve --port=8001` first.
Use `B=http://localhost:8001/api` and headers `-H "Accept: application/json" -H "Content-Type: application/json"`.

- [ ] **Valid booking** — `POST $B/bookings -d '{"trip_id":1,"customer_name":"Alice","seats":["1A","1B"],"notes":"Please refund my ticket"}'`
      → 201, `status:"open"`, seats `["1A","1B"]`, route/trip info present. `GET $B/trips/1/seats` lists 1A, 1B.
- [ ] **Invalid seat format** — seats `["11A","1E","A1"]` → 422 with `errors.seats.0…`. Also try 6 seats, empty array, duplicate `["3A","3A"]`, `customer_name:"E"`, `trip_id:999` → all 422.
- [ ] **Duplicate seat 409** — repeat the valid booking for trip 1 with seat `1A` → 409 `{"message":"Seat 1A is already booked"}`. Booking with `["2A","1A"]` must also 409 and `2A` must NOT appear in `/trips/1/seats` (rollback). Same seat on trip 2 → 201.
- [ ] **Concurrency** — fire ~6 parallel POSTs for one seat → exactly one 201, rest 409.
- [ ] **Invalid transition 400** — new booking (`open`) `PATCH {"status":"completed"}` → 400 with `message` and `errors.status`. Valid chain: open→in_progress→completed→in_progress → 200; completed→open → 400.
- [ ] **Assign** — `POST $B/bookings/1/assign -d '{"assigned_to":2}'` → 200, `assignee:{id:2,name}`. Second assign (any user) → 409.
- [ ] **Assign nonexistent user** — `{"assigned_to":999}` → 422.
- [ ] **AI success** (LLM configured in `.env`) — create a booking with notes "I want to change to a later bus" → `ai_source:"llm"`, valid `ai_category`, `ai_summary` set. `POST $B/bookings/{id}/ai-analyze` → same.
- [ ] **AI failure fallback** — start the server with a broken URL, e.g. `LLM_API_URL=http://127.0.0.1:9/x php artisan serve --port=8001` (or set `LLM_ENABLED=false`), create a booking with notes "Need money back" → still 201, `ai_source:"rules"`, `ai_category:"refund"`.
- [ ] **No notes** — booking without notes → `ai_*` all null; `POST …/ai-analyze` → 200 with "AI analysis skipped" message.
- [ ] **Lists/stats** — `GET /routes`, `/routes/1/trips`, `/bookings?status=open`, `/bookings?status=bogus` (422), `/users`, `/stats` return expected shapes; `/stats` counts match.
- [ ] **Demo page** — open `http://localhost:8001/demo.html`: pick route → trip → seats, book, see it in the table; change status, assign.
