<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle  = 'Messages';
$activePage = 'chat';
$user = currentUser();
$uid  = (int)$user['id'];
$withId = (int)($_GET['with'] ?? 0);
include __DIR__ . '/../includes/header.php';
?>

<style>
.chat-layout   { display:flex;gap:0;height:calc(100vh - 140px);background:#fff;
                 border:1px solid var(--ezs-border);border-radius:14px;overflow:hidden; position: relative; }
/* Thread list */
.chat-sidebar  { width:280px;flex-shrink:0;border-right:1px solid var(--ezs-border);
                 display:flex;flex-direction:column;background:#fafbfc; transition: transform 0.3s ease; }
.chat-sidebar-header { padding:1rem 1.1rem;border-bottom:1px solid var(--ezs-border);
                       font-weight:700;font-size:.95rem;color:var(--ezs-navy); }
.thread-list   { flex:1;overflow-y:auto; }
.thread-item   { display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;
                 cursor:pointer;transition:background .15s;border-bottom:1px solid #f1f5f9;
                 text-decoration:none;color:inherit; }
.thread-item:hover,.thread-item.active { background:var(--ezs-blue-soft); }
.thread-item.active .thread-name { color:var(--ezs-blue);font-weight:700; }
.thread-avatar { width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));
                 color:#fff;display:grid;place-items:center;font-size:.9rem;font-weight:700;flex-shrink:0; }
.thread-name   { font-size:.9rem;font-weight:600;color:#1e293b; }
.thread-preview{ font-size:.8rem;color:#94a3b8;text-overflow:ellipsis;overflow:hidden;white-space:nowrap;max-width:160px; }
.thread-badge  { background:#ef4444;color:#fff;border-radius:999px;font-size:.7rem;
                 font-weight:700;padding:.2rem .5rem;margin-left:auto;flex-shrink:0; }
/* Chat area */
.chat-area     { flex:1;display:flex;flex-direction:column;min-width:0; transition: transform 0.3s ease; background: #fff; }
.chat-topbar   { padding:.85rem 1.25rem;border-bottom:1px solid var(--ezs-border);
                 display:flex;align-items:center;gap:.85rem;background:#fff; }
.chat-topbar-avatar { width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));
                      color:#fff;display:grid;place-items:center;font-size:.9rem;font-weight:700; }
.chat-topbar-name   { font-weight:700;font-size:.95rem;color:var(--ezs-navy); }
.chat-topbar-status { font-size:.8rem;color:#94a3b8; }
.chat-messages { flex:1;overflow-y:auto;padding:1.25rem;display:flex;flex-direction:column;gap:.6rem;background:#f8fafc; }
.chat-empty    { margin:auto;text-align:center;color:#94a3b8; }
.msg-row       { display:flex;gap:.6rem;align-items:flex-end;max-width:85%; }
.msg-row.mine  { margin-left:auto;flex-direction:row-reverse; }
.msg-avatar    { width:32px;height:32px;border-radius:50%;background:#e2e8f0;color:#64748b;
                 display:grid;place-items:center;font-size:.75rem;font-weight:700;flex-shrink:0; }
.msg-row.mine .msg-avatar { background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));color:#fff; }
.msg-bubble    { padding:.65rem .95rem;border-radius:14px;font-size:.95rem;line-height:1.55;
                 word-break:break-word;max-width:100%; }
.msg-row:not(.mine) .msg-bubble { background:#fff;border:1px solid var(--ezs-border);border-bottom-left-radius:4px;color:#1e293b; }
.msg-row.mine  .msg-bubble { background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));color:#fff;border-bottom-right-radius:4px; }
.msg-time      { font-size:.7rem;color:#94a3b8;margin-top:.25rem;white-space:nowrap; }
.msg-row.mine .msg-time { text-align:right; }
/* Input area */
.chat-input-area { padding:.85rem 1.1rem;border-top:1px solid var(--ezs-border);background:#fff;
                   display:flex;gap:.65rem;align-items:flex-end; }
.chat-input    { flex:1;resize:none;border:1.5px solid var(--ezs-border);border-radius:10px;
                 padding:.75rem .95rem;font-size:1rem;font-family:inherit;
                 max-height:120px;overflow-y:auto;transition:border-color .2s,box-shadow .2s;outline:none; }
.chat-input:focus { border-color:var(--ezs-blue);box-shadow:0 0 0 3px rgba(46,134,222,.1); }
.chat-send     { width:46px;height:46px;border-radius:10px;border:none;cursor:pointer;flex-shrink:0;
                 background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));color:#fff;
                 display:grid;place-items:center;font-size:1.15rem;transition:all .2s; }
.chat-send:hover { transform:scale(1.05);box-shadow:0 4px 14px rgba(46,134,222,.35); }
.chat-no-select{ display:flex;align-items:center;justify-content:center;
                 flex:1;flex-direction:column;gap:.75rem;color:#94a3b8; }
/* Date divider */
.date-divider  { display:flex;align-items:center;gap:.75rem;margin:.5rem 0; }
.date-divider::before,.date-divider::after { content:'';flex:1;height:1px;background:#e2e8f0; }
.date-divider span { font-size:.75rem;color:#94a3b8;white-space:nowrap; }

@media(max-width:768px){ 
  .chat-layout { height: calc(100vh - 160px); }
  .chat-sidebar { width:100%; border-right: none; display: flex; }
  .chat-area { display: none; width: 100%; position: absolute; inset: 0; z-index: 10; }
  .chat-layout.chat-active .chat-sidebar { display: none; }
  .chat-layout.chat-active .chat-area { display: flex; }
  .msg-row { max-width: 95%; gap: 0.4rem; }
  .chat-messages { padding: 1rem 0.75rem; }
  .chat-input-area { padding: 0.65rem 0.75rem; gap: 0.5rem; }
  .chat-input { padding: 0.6rem 0.8rem; font-size: 0.95rem; }
  .chat-send { width: 42px; height: 42px; font-size: 1rem; }
  .msg-bubble { padding: 0.6rem 0.85rem; font-size: 0.9rem; }
  .chat-topbar { padding: 0.75rem 1rem; gap: 0.65rem; }
}
</style>

<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h1 class="page-heading"><i class="bi bi-chat-dots me-2"></i>Messages</h1>
    <p class="page-sub">Communicate with your clients</p>
  </div>
</div>

<div class="chat-layout">
  <!-- Sidebar: thread list -->
  <div class="chat-sidebar">
    <div class="chat-sidebar-header">
      <i class="bi bi-people me-2" style="color:var(--ezs-blue)"></i>Clients
    </div>
    <div class="thread-list" id="threadList">
      <div class="text-center py-4 text-muted small">Loading…</div>
    </div>
  </div>

  <!-- Chat area -->
  <div class="chat-area" id="chatArea">
    <div class="chat-no-select" id="noSelect">
      <i class="bi bi-chat-square-dots" style="font-size:2.5rem;color:#cbd5e1"></i>
      <span>Select a client to start messaging</span>
    </div>
  </div>
</div>

<script>
const MY_ID     = <?= $uid ?>;
const API       = '<?= APP_URL ?>/message_api.php';
const CSRF      = '<?= csrfToken() ?>';
let currentWith = <?= $withId ?: 0 ?>;
let pollTimer   = null;
let lastCount   = 0;

// ── Load thread list ──────────────────────────────────────────
async function loadThreads() {
  const res  = await fetch(`${API}?action=threads`);
  const data = await res.json();
  const list = document.getElementById('threadList');
  if (!data.threads || data.threads.length === 0) {
    list.innerHTML = '<p class="text-center text-muted small py-4">No conversations yet.</p>';
    return;
  }
  list.innerHTML = data.threads.map(t => `
    <a class="thread-item ${currentWith==t.id?'active':''}" onclick="openChat(${t.id},'${esc(t.name)}')" href="javascript:void(0)">
      <div class="thread-avatar">${t.name.substring(0,2).toUpperCase()}</div>
      <div class="flex-grow-1 min-w-0">
        <div class="thread-name">${esc(t.name)}</div>
        <div class="thread-preview">${t.last_msg ? esc(t.last_msg) : 'No messages yet'}</div>
      </div>
      ${t.unread>0 ? `<span class="thread-badge">${t.unread}</span>` : ''}
    </a>`).join('');
}

// ── Open chat with a user ─────────────────────────────────────
function openChat(withId, withName) {
  currentWith = withId;
  document.querySelector('.chat-layout').classList.add('chat-active');
  document.getElementById('chatArea').innerHTML = `
    <div class="chat-topbar">
      <button class="d-md-none btn btn-sm btn-light me-2 border-0 bg-transparent text-secondary p-0" onclick="closeChat()">
        <i class="bi bi-arrow-left fs-4"></i>
      </button>
      <div class="chat-topbar-avatar">${withName.substring(0,2).toUpperCase()}</div>
      <div>
        <div class="chat-topbar-name">${esc(withName)}</div>
        <div class="chat-topbar-status">Client</div>
      </div>
    </div>
    <div class="chat-messages" id="msgBox"><div class="chat-empty"><i class="bi bi-hourglass" style="font-size:1.5rem"></i><div class="mt-2 small">Loading…</div></div></div>
    <div class="chat-input-area">
      <textarea class="chat-input" id="msgInput" placeholder="Type a message…" rows="1"></textarea>
      <button class="chat-send" id="sendBtn"><i class="bi bi-send-fill"></i></button>
    </div>`;

  // Provide back button function logic
  window.closeChat = function() {
    currentWith = 0;
    document.querySelector('.chat-layout').classList.remove('chat-active');
    document.getElementById('chatArea').innerHTML = `
      <div class="chat-no-select" id="noSelect">
        <i class="bi bi-chat-square-dots" style="font-size:2.5rem;color:#cbd5e1"></i>
        <span>Select a client to start messaging</span>
      </div>`;
    clearInterval(pollTimer);
    history.replaceState(null, '', `?`);
  };

  document.getElementById('sendBtn').addEventListener('click', sendMessage);
  document.getElementById('msgInput').addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
  });
  // Auto-grow textarea
  document.getElementById('msgInput').addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
  });

  loadThreads();
  fetchMessages();
  clearInterval(pollTimer);
  pollTimer = setInterval(fetchMessages, 3000);
  history.replaceState(null, '', `?with=${withId}`);
}

// ── Fetch messages ────────────────────────────────────────────
async function fetchMessages() {
  if (!currentWith) return;
  const res  = await fetch(`${API}?action=fetch&with=${currentWith}`);
  const data = await res.json();
  const box  = document.getElementById('msgBox');
  if (!box) return;
  if (!data.messages || data.messages.length === 0) {
    box.innerHTML = '<div class="chat-empty"><i class="bi bi-chat" style="font-size:1.5rem"></i><div class="mt-2 small">No messages yet. Say hello!</div></div>';
    return;
  }
  const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 60;
  let html = ''; let lastDate = '';
  data.messages.forEach(m => {
    const d = m.created_at.substring(0,10);
    if (d !== lastDate) {
      const label = d === new Date().toISOString().substring(0,10) ? 'Today' :
                    d === new Date(Date.now()-86400000).toISOString().substring(0,10) ? 'Yesterday' :
                    new Date(d).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
      html += `<div class="date-divider"><span>${label}</span></div>`;
      lastDate = d;
    }
    const mine = m.sender_id == MY_ID;
    const time = new Date(m.created_at).toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'});
    html += `<div class="msg-row${mine?' mine':''}">
      <div class="msg-avatar">${m.sender_name.substring(0,2).toUpperCase()}</div>
      <div><div class="msg-bubble">${esc(m.message)}</div><div class="msg-time">${time}</div></div>
    </div>`;
  });
  box.innerHTML = html;
  if (atBottom) box.scrollTop = box.scrollHeight;
  loadThreads();
}

// ── Send message ──────────────────────────────────────────────
async function sendMessage() {
  const input = document.getElementById('msgInput');
  const msg   = input.value.trim();
  if (!msg || !currentWith) return;
  input.value = ''; input.style.height = 'auto';
  const form = new FormData();
  form.append('action', 'send');
  form.append('receiver_id', currentWith);
  form.append('message', msg);
  form.append('csrf_token', CSRF);
  const res  = await fetch(API, { method:'POST', body: form });
  const data = await res.json();
  if (data.success) fetchMessages();
}

function esc(str) {
  if (!str) return '';
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Init
loadThreads();
if (currentWith) {
  // Need name — fetch from threads first
  fetch(`${API}?action=threads`).then(r=>r.json()).then(data=>{
    const t = (data.threads||[]).find(x=>x.id==currentWith);
    if (t) openChat(t.id, t.name);
  });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>