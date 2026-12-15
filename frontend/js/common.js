// ===== SHARED HELPERS (no fetch calls here) =====

const STATUSES = ["open", "in_progress", "completed"];

function getParam(name) {
  return new URLSearchParams(window.location.search).get(name);
}

// Kept for any place that must build an HTML string. API data is NOT rendered this way.
function escapeHtml(text) {
  return String(text)
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

// Build a DOM node; text always goes through textContent.
function h(tag, props = {}, ...kids) {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(props)) {
    if (k === "class") el.className = v;
    else if (k === "text") el.textContent = v;
    else el.setAttribute(k, v);
  }
  for (const kid of kids) if (kid != null) el.append(kid);
  return el;
}

function labelOf(value) {
  return String(value).replace(/_/g, " ");
}

function statusBadge(status) {
  return h("span", { class: "badge " + status, text: labelOf(status) });
}

function categoryBadge(category) {
  if (!category) return h("span", { class: "muted", text: "Not analysed" });
  return h("span", { class: "badge " + category, text: category });
}

// AI priority: urgent / high / normal (null for tickets the AI has not analysed).
function priorityBadge(priority) {
  if (!priority) return h("span", { class: "muted", text: "-" });
  return h("span", { class: "badge " + priority, text: priority });
}

// Where the AI result came from: the LLM, or the keyword rules fallback.
function aiSourceBadge(source) {
  if (source === "llm") return h("span", { class: "badge source-llm", title: "Analysed by the LLM (Gemini)", text: "Gemini" });
  if (source === "rules") return h("span", { class: "badge source-rules", title: "LLM unavailable, keyword rules were used", text: "Keyword rules" });
  return h("span", { class: "muted", text: "-" });
}

// One line describing the AI result, e.g. "bug, urgent priority (Gemini)".
function aiResultText(t) {
  const parts = [];
  if (t.category) parts.push(t.category);
  if (t.priority) parts.push(t.priority + " priority");
  const src = t.ai_source === "llm" ? "Gemini" : t.ai_source === "rules" ? "keyword rules" : "";
  return parts.join(", ") + (src ? " (" + src + ")" : "");
}

function initials(name) {
  const parts = String(name).trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return "?";
  return (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : "")).toUpperCase();
}

// Assignee shown as initials circle + name, or a muted "Unassigned".
function assigneeView(assignee) {
  if (!assignee) return h("span", { class: "muted", text: "Unassigned" });
  return h("span", { class: "assignee" },
    h("span", { class: "avatar", "aria-hidden": "true", text: initials(assignee.name) }),
    h("span", { class: "assignee-name", text: assignee.name }));
}

function formatDateTime(iso) {
  const d = new Date(iso);
  if (!iso || isNaN(d)) return "-";
  return d.toLocaleString("en-GB", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });
}

// ----- Toasts -----
function toastBox() {
  let box = document.getElementById("toasts");
  if (!box) {
    box = h("div", { id: "toasts", class: "toasts", "aria-live": "polite", role: "status" });
    document.body.append(box);
  }
  return box;
}
function toast(text, ok) {
  const t = h("div", { class: "toast " + (ok ? "ok" : "err"), text });
  toastBox().append(t);
  const remove = () => t.remove();
  t.addEventListener("click", remove);
  setTimeout(remove, 4000);
}

// ----- Messages -----
// Success/error go to a toast (backend text verbatim); the inline element is only used for "loading".
function showMessage(el, text, ok) {
  el.className = "message";
  el.textContent = "";
  toast(text, ok);
}
function showLoading(el, text) {
  el.className = "message";
  el.replaceChildren(h("span", { class: "spinner" }), text);
}
function clearMessage(el) {
  el.className = "message";
  el.textContent = "";
}

// ----- Field errors (422) -----
function clearFieldErrors(form) {
  form.querySelectorAll(".field-error-text").forEach((n) => n.remove());
  form.querySelectorAll(".field-error").forEach((n) => {
    n.classList.remove("field-error");
    n.removeAttribute("aria-invalid");
  });
}
function showFieldErrors(form, errors) {
  let shown = false;
  for (const [field, msgs] of Object.entries(errors || {})) {
    const input = form.querySelector('[name="' + field + '"]');
    if (!input) continue;
    input.classList.add("field-error");
    input.setAttribute("aria-invalid", "true");
    const anchor = form.querySelector('[data-hint-for="' + field + '"]') || input;
    anchor.insertAdjacentElement("afterend", h("div", { class: "field-error-text", role: "alert", text: [].concat(msgs).join(" ") }));
    shown = true;
  }
  return shown;
}

// ----- Dropdown builders -----
function buildStatusSelect(current) {
  const sel = h("select", { "aria-label": "Status" });
  for (const s of STATUSES) sel.append(h("option", { value: s, text: labelOf(s) }));
  sel.value = current;
  return sel;
}

function buildAssigneeSelect(users, assignee) {
  const sel = h("select", { "aria-label": "Assignee" }, h("option", { value: "", text: "Unassigned" }));
  for (const u of users) sel.append(h("option", { value: u.id, text: u.name }));
  sel.value = assignee ? String(assignee.id) : "";
  return sel;
}

// Message to show for a failed update/assign call.
function errorText(e) {
  const detail = e.errors && Object.values(e.errors).flat()[0];
  if (e.status === 422 && detail) return detail;
  return e.message || "Something went wrong";
}

// Highlight the current page in the navbar
document.addEventListener("DOMContentLoaded", () => {
  const page = window.location.pathname.split("/").pop() || "index.html";
  document.querySelectorAll(".nav-links a").forEach((a) => {
    if (a.getAttribute("href") === page) a.setAttribute("aria-current", "page");
  });
});
