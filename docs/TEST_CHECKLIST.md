# Manual Test Checklist

Setup: `php artisan migrate:fresh --seed` then `php artisan serve --port=8001`.
`B=http://localhost:8001/api`, headers `-H "Accept: application/json" -H "Content-Type: application/json"`.
Seed data: 5 engineers (ids 1–5), 6 tickets (ids 1–6; mixed statuses, some assigned).

- [ ] **Valid create** — `POST $B/tickets -d '{"description":"The checkout page crashes with an error when I click pay."}'`
      → 201, `status:"open"`, generated `title`, `category:"bug"`, `ai_summary` set, `ai_source` `llm` or `rules`, `assignee:null`.
      With `"title":"Checkout crash"` and `"assigned_to":2` → the given title kept, assignee `{id:2,…}`.
- [ ] **Invalid create 422** — `{}` (description required); `{"description":"short"}` (min 10); `{"title":"abc","description":"long enough text here"}` (title min 5); `{"description":"long enough text here","assigned_to":999}` → each 422 with `message` + `errors`.
- [ ] **Invalid transition 400** — `PATCH $B/tickets/<open id> -d '{"status":"completed"}'` → 400 with `message` and `errors.status`. Also completed→open and `{"status":"foo"}` → 400. Valid: open→in_progress→completed→in_progress→open → 200. Missing `status` → 422.
- [ ] **Assign** — `POST $B/tickets/2/assign -d '{"assigned_to":2}'` (ticket 2 is unassigned) → 200, `assignee:{id:2,name}`.
- [ ] **Assign nonexistent user 422** — `{"assigned_to":999}` → 422.
- [ ] **Assign twice 409** — assign the same ticket again (any user) → 409 `{"message":"Ticket already assigned"}`; assignee unchanged.
- [ ] **AI success** (LLM configured in `.env`) — create or `POST $B/tickets/1/ai-analyze` → `ai_source:"llm"`, `category` ∈ bug|feature|question, one-sentence `ai_summary`.
- [ ] **AI failure falls back to rules** — start the server with a dead URL as a process variable only:
      PowerShell `$env:LLM_API_URL='http://127.0.0.1:9/x'; php artisan serve --port=8001` (bash: `LLM_API_URL=… php artisan serve --port=8001`).
      Create a ticket without a title → still **201**, `ai_source:"rules"`, a generated title and a category. `ai-analyze` → 200 with `ai_source:"rules"`.
- [ ] **Lists/stats** — `GET /tickets`, `/tickets?status=open`, `/tickets?status=bogus` (422), `/tickets/999` (404 JSON), `/users`, `/stats` (counts add up to `total`).
- [ ] **Demo page** — open `http://localhost:8001/demo.html`: list, create form, select a ticket → detail panel; change status (invalid moves show an error), assign, AI category/summary visible, empty state with a filter that matches nothing.
