# AI Service Desk

A small service-desk ticket system. Users create tickets; the backend categorises each one
(`bug` / `feature` / `question`), writes a one-line summary and can generate a title, using an
optional LLM with an automatic keyword-rules fallback. Staff can change ticket status and assign
tickets to engineers. Built with a Laravel 12 JSON API and a plain HTML/CSS/JS frontend.

## Repository structure

```
.
├── app/            Laravel app code (Controllers/Api, Requests, Resources, Services, Models, Exceptions)
├── bootstrap/ config/ database/ resources/ routes/ storage/ tests/   Laravel standard folders
├── public/         Web root; contains demo.html (built-in demo page)
├── frontend/       Plain HTML/CSS/JS frontend (index.html, ticket.html, css/, js/, README.md)
├── docs/           API.md, TEST_CHECKLIST.md, SYSTEM_OVERVIEW.md
├── artisan, composer.json, composer.lock, phpunit.xml, .env.example
└── README.md
```

## Run the backend

```bash
composer install
cp .env.example .env
php artisan key:generate
# edit .env: set DB_* (defaults: MySQL 127.0.0.1:3306, database ticket_api, user root) and create that database
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0
```

The API is at `http://127.0.0.1:8000/api`. Seeding creates 5 engineers and 6 sample tickets.

## Run the frontend

```bash
php -S 127.0.0.1:5500 -t frontend
```

Open `http://127.0.0.1:5500/`. Set `API_BASE` in `frontend/js/config.js` (default
`http://127.0.0.1:8000/api`; change it locally to the lead's LAN IP if the backend is on another
machine). The backend must allow CORS from the origin serving the frontend. See
[frontend/README.md](frontend/README.md).

There is also a self-contained demo page served by Laravel itself at `/demo.html`
(e.g. `http://127.0.0.1:8000/demo.html`).

## Optional AI

Add to `.env` (never commit `.env`):

```
LLM_ENABLED=true
LLM_API_KEY=your-key
LLM_API_URL=https://your-provider/v1/chat/completions
LLM_MODEL=your-model
```

The LLM is called with a 20 s timeout and its output is validated. If it is disabled, unconfigured,
times out or returns something invalid, the API silently falls back to keyword rules
(`ai_source: "rules"`); ticket creation never fails because of AI.

## API summary

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/tickets` | Create ticket (`title?`, `description`, `assigned_to?`) → 201 |
| GET | `/api/tickets` | List, paginated, `?status=open\|in_progress\|completed` |
| GET | `/api/tickets/{ticket}` | Ticket detail |
| PATCH | `/api/tickets/{ticket}` | Change status (400 on invalid transition) |
| POST | `/api/tickets/{ticket}/assign` | Assign (422 unknown user, 409 already assigned) |
| POST | `/api/tickets/{ticket}/ai-analyze` | Re-run AI analysis |
| GET | `/api/users` | Engineers |
| GET | `/api/stats` | Counts per status |

Responses are wrapped as `{"data": ...}`; errors are `{"message", "errors"}`.
Full details: [docs/API.md](docs/API.md). Manual test cases: [docs/TEST_CHECKLIST.md](docs/TEST_CHECKLIST.md).
Design notes (to be completed): [docs/SYSTEM_OVERVIEW.md](docs/SYSTEM_OVERVIEW.md).

## Tests

PHPUnit is configured, but only Laravel's example tests exist (`tests/Feature/ExampleTest.php`,
`tests/Unit/ExampleTest.php`). Run them with `php artisan test`. API behaviour is covered by the
manual cases in `docs/TEST_CHECKLIST.md`.
