# Bus Ticket Booking API

Base URL: `http://localhost:8001/api` · JSON in/out · send `Accept: application/json`.

All successful responses are wrapped as `{"data": ...}`. Lists are paginated Laravel-style
(`data`, `links`, `meta`) and accept `?per_page=` (1–100, default 20) and `?page=`.
Exception: `GET /trips/{trip}/seats` returns the full list of taken labels.

## Error format

```json
{ "message": "Human readable text", "errors": { "field": ["detail"] } }
```

`errors` is present for validation (422) and invalid status transition (400) errors.
Seat conflicts and assignment conflicts (409) and 404s return only `message`.

| Code | Meaning |
|------|---------|
| 200 / 201 | OK / created |
| 400 | Invalid status transition |
| 404 | Route, trip or booking not found |
| 409 | Seat already booked / booking already assigned |
| 422 | Validation failed |

## Endpoints

### GET /routes
Paginated list. Item: `{id, origin, destination, duration_minutes}`.

### GET /routes/{route}/trips
Paginated trips for a route. Item: `{id, route_id, departs_at (ISO 8601), bus_number, price}`.

### GET /trips/{trip}/seats
`{"data": ["1A","1B","10D"]}` — seat labels already taken. Seat labels: row `1`–`10` + column `A`–`D`.

### POST /bookings
| Field | Rules |
|-------|-------|
| `trip_id` | required, must exist |
| `customer_name` | required, 2–100 chars |
| `seats` | required array, 1–5 items, no duplicates, each matches `^([1-9]|10)[A-D]$` |
| `notes` | optional text, max 2000 |

Returns **201** with a booking object (below). Status starts as `open`.
The whole booking is created in one transaction; if any seat is taken the transaction rolls back
and the API returns **409** `{"message":"Seat 1A is already booked"}`. This relies on the
`UNIQUE(trip_id, seat_label)` index, so concurrent requests for the same seat yield exactly one 201.
If `notes` is non-empty, AI analysis runs after the booking is committed.

### GET /bookings
Paginated, newest first. Optional `?status=open|in_progress|completed` (otherwise 422).

### GET /bookings/{booking}
Single booking.

### PATCH /bookings/{booking}
Body `{"status": "..."}`. Allowed transitions:

| From | To |
|------|----|
| open | in_progress |
| in_progress | open, completed |
| completed | in_progress |

Anything else (including same status or unknown values) → **400** with `message` and `errors.status`.
Missing `status` → 422.

### POST /bookings/{booking}/assign
Body `{"assigned_to": <user id>}`. Unknown user → **422**. Implemented as
`UPDATE ... WHERE id = ? AND assigned_to IS NULL`; if no row changes the booking is already
assigned → **409** `{"message":"Booking already assigned"}`. Status is not changed by assignment.

### POST /bookings/{booking}/ai-analyze
Re-runs analysis on the booking's notes and stores the result. Returns the booking (200).
With empty notes AI is skipped: the booking is returned unchanged with an extra top-level
`"message": "Booking has no notes; AI analysis skipped"`.

### GET /users
Paginated staff list: `{id, name}`.

### GET /stats
`{"data": {"open": 0, "in_progress": 0, "completed": 0, "total": 0}}`

## Booking object

```json
{
  "id": 1,
  "customer_name": "Alice",
  "notes": "Please refund my ticket",
  "status": "open",
  "route": {"id": 1, "origin": "Kuala Lumpur", "destination": "Penang"},
  "trip": {"id": 1, "departs_at": "2026-12-16T07:30:00+00:00", "bus_number": "BUS-001", "price": "35.00"},
  "seats": ["1A", "1B"],
  "assignee": {"id": 2, "name": "Staff Name"},
  "ai_summary": "…", "ai_category": "refund", "ai_source": "llm",
  "created_at": "2026-12-15T02:04:00+00:00"
}
```
`assignee` is `null` when unassigned; the `ai_*` fields are `null` until analysed.

## AI analysis & failure behavior

`BookingAnalyzer` classifies the notes into `ai_category` ∈ `booking_change | refund | question | other`
and writes a one-sentence `ai_summary`.

1. If `LLM_ENABLED`, `LLM_API_KEY` and `LLM_API_URL` are configured (`config/services.php` → `llm`),
   the LLM is called (20 s timeout). Its JSON reply is validated: category must be one of the four
   values and summary a non-empty string. Success → `ai_source = "llm"`.
2. On *any* failure (disabled/unconfigured, timeout, HTTP error, unparsable or invalid output) the
   analyzer silently falls back to keyword rules → `ai_source = "rules"`. The failure is only logged;
   the API response is still successful.
3. Empty notes → AI is skipped, `ai_*` stay `null`.

Rule keywords (first match wins): `refund` (refund, money back, cancel…), `booking_change`
(change, reschedule, move, switch…), `question` (`?`, how, what, when, can i…), else `other`.
