# AI Service Desk â€” Ticket API

Base URL `http://localhost:8000/api` Â· JSON in/out Â· send `Accept: application/json`
(errors under `/api/*` are JSON regardless).

Successful responses are wrapped as `{"data": ...}`. Lists are paginated Laravel-style
(`data`, `links`, `meta`) and accept `?page=` and `?per_page=` (1â€“100, default 20).

## Error format

```json
{ "message": "Human readable text", "errors": { "field": ["detail"] } }
```
`errors` appears for validation (422) and invalid transitions (400). 404 and 409 carry only `message`.

| Code | Meaning |
|------|---------|
| 200 / 201 | OK / created |
| 204 | Deleted (no body) |
| 400 | Invalid status transition |
| 404 | Ticket not found |
| 409 | Ticket already assigned |
| 422 | Validation failed (including nonexistent `assigned_to`) |

## Ticket object

| Field | Type | Notes |
|-------|------|-------|
| `id` | int | |
| `title` | string | â‰¤150 chars; generated if not supplied on create |
| `description` | string | |
| `status` | `open` \| `in_progress` \| `completed` | default `open` |
| `category` | `bug` \| `feature` \| `question` \| null | set by AI |
| `priority` | `urgent` \| `high` \| `normal` \| null | set by AI |
| `ai_summary` | string \| null | one short sentence |
| `ai_source` | `llm` \| `rules` \| null | which analyzer produced category/summary |
| `assignee` | `{id, name}` \| null | |
| `created_at`, `updated_at` | ISO 8601 | |

## Endpoints

### POST /tickets â†’ 201
| Field | Rules |
|-------|-------|
| `title` | optional, 5â€“150 chars. If empty, AI generates it |
| `description` | required, 10â€“5000 chars |
| `assigned_to` | optional, must be an existing user id (else 422) |

AI runs on every create (category, summary, and title if missing). **Creation always succeeds even if AI fails** â€” see below.

### GET /tickets
Paginated, newest first. Optional query params (all combinable with `page` / `per_page`):

| Param | Rules |
|-------|-------|
| `status` | `open`, `in_progress` or `completed` (other values → 422) |
| `q` | optional search text, max 100 chars (longer → 422). Case-insensitive match on `title` **or** `description`; `%` and `_` are matched literally. Pagination links keep `q`/`status`. |

```
curl.exe -H "Accept: application/json" "http://localhost:8000/api/tickets?q=printer&status=open&per_page=10"
```

Each item includes `assignee`.

### GET /tickets/{ticket}
Single ticket. 404 if unknown.

### DELETE /tickets/{ticket} -> 204
Permanently deletes the ticket. Success returns **204 No Content** (empty body). An unknown or already-deleted id
returns **404** `{"message": "..."}`, so deleting twice gives 204 then 404.

```
curl.exe -i -X DELETE -H "Accept: application/json" http://localhost:8000/api/tickets/7
```

### PATCH /tickets/{ticket}
Body `{"status": "..."}` (required, else 422). Allowed transitions:

| From | To |
|------|----|
| open | in_progress |
| in_progress | open, completed |
| completed | in_progress |

Anything else (same status, unknown value) â†’ **400** with `message` and `errors.status`.

### POST /tickets/{ticket}/assign
Body `{"assigned_to": <user id>}`. Unknown/missing user â†’ **422**. Executed as
`UPDATE tickets SET assigned_to = ? WHERE id = ? AND assigned_to IS NULL`; if no row changes the
ticket is already assigned â†’ **409** `{"message":"Ticket already assigned"}`. Assigning does not change status.

### POST /tickets/{ticket}/ai-analyze
Re-runs the analyzer on the description and updates `category`, `ai_summary`, `ai_source`
(the title is never changed). Returns the ticket, 200.

### GET /users
Paginated engineers: `{id, name, email}`.

### GET /stats
`{"data": {"open": 0, "in_progress": 0, "completed": 0, "total": 0}}`

## AI behavior and failure handling

`TicketAnalyzer` produces `category` (bug|feature|question), a one-sentence `ai_summary`, and a
title when none was given.

1. If `LLM_ENABLED`, `LLM_API_KEY` and `LLM_API_URL` are set (plus `LLM_MODEL`; see `config/services.php`),
   the LLM is called with a **20 second timeout**. Its JSON reply is validated: `category` must be one of the three
   values and `summary` a non-empty string (a generated title shorter than 5 chars is replaced by a rule-based one).
   Success â†’ `ai_source = "llm"`.
2. On **any** failure â€” disabled/unconfigured, timeout, connection or HTTP error, non-JSON or invalid output â€”
   the analyzer falls back to keyword rules â†’ `ai_source = "rules"`. The failure is only logged. The API call still
   succeeds with the normal status code; clients never see an AI error.
3. Rules: category by first keyword match in order bug (error, crash, broken, fail, cannotâ€¦) â†’ feature (feature, add,
   support for, would be nice, requestâ€¦) â†’ question (`?`, how, what, whyâ€¦); default `question`. Summary is the first
   sentence (â‰¤120 chars); generated title is the first sentence (â‰¤80 chars).
