// ===== ALL backend calls live here =====
// Every function returns parsed JSON or throws an Error with:
//   err.status  (HTTP code, 0 for network failure)
//   err.message (backend "message")
//   err.errors  (backend "errors" object, {} if none)

async function request(path, options = {}) {
  const headers = { Accept: "application/json" };
  const init = { method: options.method || "GET", headers };
  if (options.body !== undefined) {
    headers["Content-Type"] = "application/json";
    init.body = JSON.stringify(options.body);
  }

  let res;
  try {
    res = await fetch(API_BASE + path, init);
  } catch (e) {
    throw Object.assign(new Error("Cannot reach the server"), { status: 0, errors: {} });
  }

  const json = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw Object.assign(new Error(json.message || res.statusText || "Request failed"), {
      status: res.status,
      errors: json.errors || {},
    });
  }
  return json;
}

function listTickets(status, page) {
  const q = new URLSearchParams();
  if (status) q.set("status", status);
  if (page) q.set("page", page);
  const qs = q.toString();
  return request("/tickets" + (qs ? "?" + qs : ""));
}

function createTicket(body) {
  return request("/tickets", { method: "POST", body });
}

function getTicket(id) {
  return request("/tickets/" + encodeURIComponent(id));
}

function updateStatus(id, status) {
  return request("/tickets/" + encodeURIComponent(id), { method: "PATCH", body: { status } });
}

function assignTicket(id, assignedTo) {
  return request("/tickets/" + encodeURIComponent(id) + "/assign", {
    method: "POST",
    body: { assigned_to: assignedTo },
  });
}

// Re-run the AI (LLM, or keyword rules as fallback) on an existing ticket.
function reanalyzeTicket(id) {
  return request("/tickets/" + encodeURIComponent(id) + "/ai-analyze", { method: "POST" });
}

function listUsers() {
  return request("/users?per_page=100");
}

// Optional: summary counts for the dashboard cards. Callers must tolerate failure.
function getStats() {
  return request("/stats");
}
