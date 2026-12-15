// ===== Ticket detail page logic =====
const detailEl = document.getElementById("detail");
const detailMsg = document.getElementById("detailMsg");

function row(label, node) {
  return h("div", { class: "detail-row" }, h("dt", { text: label }), h("dd", {}, node));
}
function text(value) {
  return document.createTextNode(value == null || value === "" ? "-" : String(value));
}

function renderTicket(t, users) {
  const statusSel = buildStatusSelect(t.status);
  const assignSel = buildAssigneeSelect(users, t.assignee);
  let lastStatus = t.status;
  let lastAssignee = assignSel.value;
  const statusBadgeBox = h("span", {}, statusBadge(t.status));
  const assigneeBox = h("span", {}, assigneeView(t.assignee));

  statusSel.onchange = async () => {
    statusSel.disabled = true;
    showLoading(detailMsg, "Updating status...");
    try {
      const res = await updateStatus(t.id, statusSel.value);
      lastStatus = res.data.status;
      statusBadgeBox.replaceChildren(statusBadge(lastStatus));
      showMessage(detailMsg, "Status updated.", true);
    } catch (e) {
      statusSel.value = lastStatus;
      showMessage(detailMsg, errorText(e), false);
    } finally {
      statusSel.disabled = false;
    }
  };

  assignSel.onchange = async () => {
    if (!assignSel.value) { assignSel.value = lastAssignee; return; }
    assignSel.disabled = true;
    showLoading(detailMsg, "Assigning...");
    try {
      const res = await assignTicket(t.id, Number(assignSel.value));
      lastAssignee = assignSel.value;
      assigneeBox.replaceChildren(assigneeView(res.data.assignee || { name: assignSel.selectedOptions[0].text }));
      showMessage(detailMsg, "Ticket assigned.", true);
    } catch (e) {
      assignSel.value = lastAssignee;
      showMessage(detailMsg, errorText(e), false);
    } finally {
      assignSel.disabled = false;
    }
  };

  detailEl.replaceChildren(
    h("div", { class: "card detail-main" },
      h("p", { class: "eyebrow", text: "Ticket #" + t.id }),
      h("h1", { class: "page-title", text: t.title }),
      h("h2", { class: "section-label", text: "Description" }),
      h("div", { class: "pre", text: t.description }),
      h("div", { class: "ai-box" },
        h("div", { class: "ai-box-head" }, h("span", { class: "ai-tag", text: "AI" }), h("span", { text: "AI summary" })),
        h("p", { class: "ai-text" }, text(t.ai_summary)))),
    h("aside", { class: "card detail-meta", "aria-label": "Ticket details" },
      h("dl", {},
        row("Status", statusBadgeBox),
        row("Change status", statusSel),
        row("Assignee", assigneeBox),
        row("Assign to", assignSel),
        row("AI category", categoryBadge(t.category)),
        row("AI source", text(t.ai_source)),
        row("Created", text(formatDateTime(t.created_at))))));
}

(async function init() {
  const id = getParam("id");
  if (!id) {
    showMessage(detailMsg, "No ticket id given.", false);
    detailEl.replaceChildren(h("div", { class: "card detail-error", text: "No ticket id given." }));
    return;
  }
  showLoading(detailMsg, "Loading ticket...");
  try {
    const [ticket, usersRes] = await Promise.all([getTicket(id), listUsers().catch(() => ({ data: [] }))]);
    clearMessage(detailMsg);
    renderTicket(ticket.data, usersRes.data || []);
  } catch (e) {
    const msg = e.status === 404 ? "Ticket not found." : e.message;
    clearMessage(detailMsg);
    showMessage(detailMsg, msg, false);
    detailEl.replaceChildren(h("div", { class: "card detail-error", text: msg }));
  }
})();
