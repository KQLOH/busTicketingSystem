# AI Service Desk – Frontend

Plain HTML, CSS and JavaScript (no frameworks, no build step, no CDN) for the AI Service Desk ticket API.
The UI only displays the `category`, `priority`, `ai_summary` and `ai_source` returned by the backend; it contains no AI logic.

## How to run
1. Set the backend URL in `js/config.js` (the only place):
   ```js
   const API_BASE = "http://127.0.0.1:8000/api";
   ```
   Use the lead's LAN IP when the backend runs on another machine.
2. Serve this folder with any static server, e.g.
   `python -m http.server 5500` or `php -S 127.0.0.1:5500`, then open `http://127.0.0.1:5500/`.
3. The backend must allow CORS from the origin you serve this page from.

## Pages
| Page | File | What it does |
|---|---|---|
| Tickets | `index.html` | Create-ticket form (shows the AI result after creating), status filter, paginated list with priority column (urgent rows marked red), inline status/assignee dropdowns. The Open / In progress / Completed / Total stat cards are buttons that filter the list by status (server-side `?status=`, back to page 1); click the active card again to clear, and the cards stay in sync with the dropdown |
| Ticket detail | `ticket.html?id=ID` | Title, description, status, assignee, AI category/priority/summary/source (Gemini or keyword rules), Re-run AI analysis button, created time, status/assignee dropdowns |

## Folder structure
```
├── index.html
├── ticket.html
├── css/style.css     ← styling, status and category badges
└── js/
    ├── config.js     ← API_BASE only
    ├── api.js        ← ALL fetch calls; throws Error {status, message, errors}
    ├── common.js     ← DOM helpers (textContent only), badges, messages, dropdown builders
    ├── list.js       ← index.html logic
    └── detail.js     ← ticket.html logic
```

## API calls used
| Function (`js/api.js`) | Request |
|---|---|
| `listTickets(status, page)` | `GET /tickets?status=&page=` |
| `createTicket(body)` | `POST /tickets` |
| `getTicket(id)` | `GET /tickets/{id}` |
| `updateStatus(id, status)` | `PATCH /tickets/{id}` `{status}` |
| `assignTicket(id, userId)` | `POST /tickets/{id}/assign` `{assigned_to}` |
| `reanalyzeTicket(id)` | `POST /tickets/{id}/ai-analyze` |
| `listUsers()` | `GET /users?per_page=100` |

Errors: 400 (invalid status change) and 409 (already assigned) show the backend message and revert the dropdown;
422 shows each message next to its field; network failures show "Cannot reach the server".
