// ===== Ticket list page logic =====
let users = [];
let currentPage = 1;

const listEl = document.getElementById("list");
const listMsg = document.getElementById("listMsg");
const pagerEl = document.getElementById("pager");
const filterEl = document.getElementById("filter");
const form = document.getElementById("ticketForm");
const formMsg = document.getElementById("formMsg");
const submitBtn = document.getElementById("submitBtn");

function ticketRow(t) {
  const statusSel = buildStatusSelect(t.status);
  const assignSel = buildAssigneeSelect(users, t.assignee);
  let lastStatus = t.status;
  let lastAssignee = assignSel.value;

  statusSel.onchange = async () => {
    const wanted = statusSel.value;
    statusSel.disabled = true;
    showLoading(listMsg, "Updating status...");
    try {
      const res = await updateStatus(t.id, wanted);
      lastStatus = res.data.status;
      showMessage(listMsg, "Ticket #" + t.id + " status updated.", true);
      statusCell.replaceChildren(statusBadge(lastStatus));
      loadStats();
    } catch (e) {
      statusSel.value = lastStatus; // revert
      showMessage(listMsg, errorText(e), false);
    } finally {
      statusSel.disabled = false;
    }
  };

  assignSel.onchange = async () => {
    if (!assignSel.value) { assignSel.value = lastAssignee; return; }
    assignSel.disabled = true;
    showLoading(listMsg, "Assigning...");
    try {
      const res = await assignTicket(t.id, Number(assignSel.value));
      lastAssignee = assignSel.value;
      const who = res.data && res.data.assignee ? res.data.assignee : { name: assignSel.selectedOptions[0].text };
      assigneeCell.replaceChildren(assigneeView(who));
      showMessage(listMsg, "Ticket #" + t.id + " assigned.", true);
      loadStats();
    } catch (e) {
      assignSel.value = lastAssignee; // revert
      showMessage(listMsg, errorText(e), false);
    } finally {
      assignSel.disabled = false;
    }
  };

  const statusCell = h("td", { "data-label": "Status" }, statusBadge(t.status));
  const assigneeCell = h("td", { "data-label": "Assignee" }, assigneeView(t.assignee));
  return h("tr", { class: t.priority === "urgent" ? "is-urgent" : "" },
    h("td", { class: "col-title", "data-label": "Title" }, h("a", { class: "ticket-link", title: t.title, href: "ticket.html?id=" + encodeURIComponent(t.id), text: t.title })),
    statusCell,
    assigneeCell,
    h("td", { "data-label": "Priority" }, priorityBadge(t.priority)),
    h("td", { "data-label": "AI category" }, categoryBadge(t.category)),
    h("td", { "data-label": "Set status" }, statusSel),
    h("td", { "data-label": "Assign to" }, assignSel));
}

function skeletonRows() {
  const box = h("div", { class: "skeleton-list", "aria-busy": "true" }, h("span", { class: "sr-only", text: "Loading tickets..." }));
  for (let i = 0; i < 5; i++) {
    box.append(h("div", { class: "skeleton-row" }, h("span", { class: "skeleton w-40" }), h("span", { class: "skeleton w-15" }), h("span", { class: "skeleton w-20" }), h("span", { class: "skeleton w-15" })));
  }
  return box;
}

function emptyState(text) {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.setAttribute("viewBox", "0 0 64 64");
  svg.setAttribute("width", "64");
  svg.setAttribute("height", "64");
  svg.setAttribute("fill", "none");
  svg.setAttribute("aria-hidden", "true");
  svg.innerHTML = '<rect x="10" y="14" width="44" height="36" rx="6" stroke="currentColor" stroke-width="2.5"/><path d="M10 34h14l3 6h10l3-6h14" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>';
  return h("div", { class: "empty-state" }, svg, h("p", { class: "empty-title", text }));
}

async function loadStats() {
  try {
    const s = (await getStats()).data;
    for (const k of ["open", "in_progress", "completed", "total"]) {
      const el = document.getElementById("stat-" + k);
      if (el && s[k] != null) el.textContent = String(s[k]);
    }
  } catch (e) { /* stats are optional */ }
}

function renderPager(meta, links) {
  pagerEl.replaceChildren();
  const last = (meta && meta.last_page) || 1;
  if (last <= 1) return;
  const cur = meta.current_page || currentPage;
  const prev = h("button", { type: "button", class: "btn btn-outline", text: "Previous" });
  const next = h("button", { type: "button", class: "btn btn-outline", text: "Next" });
  prev.disabled = !(links && links.prev);
  next.disabled = !(links && links.next);
  prev.onclick = () => loadList(cur - 1);
  next.onclick = () => loadList(cur + 1);
  pagerEl.append(prev, h("span", { class: "muted", text: "Page " + cur + " of " + last }), next);
}

// Stat cards and the dropdown are two views of the same filter; keep them in sync.
const statCards = document.querySelectorAll("button.stat");

function syncCards() {
  statCards.forEach((c) => c.setAttribute("aria-pressed", String(c.dataset.status === filterEl.value)));
}

// Server-side filter: sets ?status= and goes back to page 1 (a search text, if added later, is kept).
function setStatus(value) {
  filterEl.value = value;
  syncCards();
  loadList(1);
}

statCards.forEach((card) => {
  card.addEventListener("click", () => {
    const wanted = card.dataset.status;
    setStatus(wanted === filterEl.value ? "" : wanted); // clicking the active card clears it
  });
});

let listRequest = 0;

async function loadList(page = 1) {
  currentPage = page;
  const mine = ++listRequest; // ignore answers from older, slower requests
  listEl.replaceChildren(skeletonRows());
  pagerEl.replaceChildren();
  try {
    const res = await listTickets(filterEl.value, page);
    if (mine !== listRequest) return;
    const items = res.data || [];
    if (!items.length) {
      listEl.replaceChildren(emptyState(filterEl.value ? "No tickets with this status" : "No tickets yet"));
      return;
    }
    const head = h("tr", {}, ...["Title", "Status", "Assignee", "Priority", "AI category", "Set status", "Assign to"].map((c) => h("th", { text: c })));
    listEl.replaceChildren(h("table", { class: "table" }, h("thead", {}, head), h("tbody", {}, ...items.map(ticketRow))));
    renderPager(res.meta, res.links);
  } catch (e) {
    if (mine !== listRequest) return;
    listEl.replaceChildren(h("div", { class: "empty-state err", text: e.message }));
  }
}

form.addEventListener("submit", async (ev) => {
  ev.preventDefault();
  clearFieldErrors(form);
  const body = { description: form.elements.description.value };
  const title = form.elements.title.value.trim();
  if (title) body.title = title;

  submitBtn.disabled = true;
  submitBtn.textContent = "Creating...";
  // The LLM can take a few seconds; say so, so the wait does not look like a freeze.
  showLoading(formMsg, "AI is analysing your ticket...");
  try {
    const res = await createTicket(body);
    const ai = aiResultText(res.data);
    showMessage(formMsg, "Ticket #" + res.data.id + " created" + (ai ? ": " + ai : "") + ".", true);
    form.reset();
    filterEl.value = "";
    syncCards();
    loadStats();
    await loadList(1);
  } catch (e) {
    const shown = e.status === 422 && showFieldErrors(form, e.errors);
    showMessage(formMsg, shown ? "Please fix the highlighted fields." : errorText(e), false);
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = "Create ticket";
  }
});

filterEl.addEventListener("change", () => setStatus(filterEl.value));

(async function init() {
  try {
    users = (await listUsers()).data || [];
  } catch (e) {
    showMessage(listMsg, "Could not load users: " + e.message, false);
  }
  loadStats();
  loadList(1);
})();
