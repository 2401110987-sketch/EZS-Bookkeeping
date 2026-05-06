<?php
require_once __DIR__ . '/../includes/auth.php';
requireClient();
$pageTitle  = 'Messages';
$activePage = 'chat';
$user = currentUser();
$uid  = (int)($user['id'] ?? 0);
include __DIR__ . '/../includes/header.php';
?>

<style>
.chat-full     { display:flex;flex-direction:column;height:calc(100vh - 140px);
                 background:#fff;border:1px solid var(--ezs-border);border-radius:14px;overflow:hidden; }
.chat-topbar   { padding:.85rem 1.25rem;border-bottom:1px solid var(--ezs-border);
                 display:flex;align-items:center;gap:.85rem;background:var(--ezs-navy); }
.chat-topbar-avatar { width:42px;height:42px;border-radius:50%;
                      background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-cyan));
                      color:#fff;display:grid;place-items:center;font-size:.9rem;font-weight:700; }
.chat-topbar-name   { font-weight:700;font-size:.95rem;color:#fff; }
.chat-topbar-status { font-size:.75rem;color:rgba(255,255,255,.6); }
.online-dot    { width:9px;height:9px;background:#2ed573;border-radius:50%;
                 box-shadow:0 0 6px #2ed573;animation:pulse 2s infinite;display:inline-block;margin-right:.3rem; }
@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.7;transform:scale(1.2)}}
.chat-messages { flex:1;overflow-y:auto;padding:1.25rem;display:flex;flex-direction:column;gap:.6rem;background:#f8fafc; }
.msg-row       { display:flex;gap:.6rem;align-items:flex-end;max-width:85%; }
.msg-row.mine  { margin-left:auto;flex-direction:row-reverse; }
.msg-avatar    { width:30px;height:30px;border-radius:50%;background:#e2e8f0;color:#64748b;
                 display:grid;place-items:center;font-size:.68rem;font-weight:700;flex-shrink:0; }
.msg-row.mine .msg-avatar { background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));color:#fff; }
.msg-bubble    { padding:.65rem .95rem;border-radius:14px;font-size:.95rem;line-height:1.55;word-break:break-word; }
.msg-row:not(.mine) .msg-bubble { background:#fff;border:1px solid var(--ezs-border);border-bottom-left-radius:4px;color:#1e293b; }
.msg-row.mine  .msg-bubble { background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));color:#fff;border-bottom-right-radius:4px; }
.msg-time      { font-size:.7rem;color:#94a3b8;margin-top:.2rem; }
.msg-row.mine .msg-time { text-align:right; }
.chat-input-area { padding:.85rem 1.1rem;border-top:1px solid var(--ezs-border);background:#fff;
                   display:flex;gap:.65rem;align-items:flex-end; }
.chat-input    { flex:1;resize:none;border:1.5px solid var(--ezs-border);border-radius:10px;
                 padding:.75rem .95rem;font-size:1rem;font-family:inherit;
                 max-height:120px;outline:none;transition:border-color .2s,box-shadow .2s; }
.chat-input:focus { border-color:var(--ezs-blue);box-shadow:0 0 0 3px rgba(46,134,222,.1); }
.chat-send     { width:46px;height:46px;border-radius:10px;border:none;cursor:pointer;flex-shrink:0;
                 background:linear-gradient(135deg,var(--ezs-blue),var(--ezs-navy-light));
                 color:#fff;display:grid;place-items:center;font-size:1.15rem;transition:all .2s; }
.chat-send:hover { transform:scale(1.06);box-shadow:0 4px 14px rgba(46,134,222,.4); }
.date-divider  { display:flex;align-items:center;gap:.75rem;margin:.4rem 0; }
.date-divider::before,.date-divider::after { content:'';flex:1;height:1px;background:#e2e8f0; }
.date-divider span { font-size:.75rem;color:#94a3b8;white-space:nowrap; }

@media(max-width:768px) {
  .chat-full { height:calc(100vh - 160px); border-radius:10px; }
  .chat-messages { padding:1rem 0.75rem; }
  .msg-row { max-width:92%; gap:0.4rem; }
  .msg-bubble { padding:.6rem .85rem; font-size:.9rem; }
  .chat-input-area { padding:.65rem .75rem; gap:.5rem; }
  .chat-input { padding:.6rem .8rem; font-size:.95rem; }
  .chat-send { width:42px; height:42px; font-size:1rem; }
  .chat-topbar { padding:.75rem 1rem; gap:.65rem; }
  .chat-topbar-avatar { width:36px; height:36px; font-size:.8rem; }
  .chat-topbar-name { font-size:.9rem; }
}
</style>

<div class="mb-3">
  <h1 class="page-heading"><i class="bi bi-chat-dots me-2"></i>Messages</h1>
  <p class="page-sub">Chat with EZS Bookkeeping support</p>
</div>

<div class="chat-full" id="chatFull">
  <!-- Topbar — filled by JS -->
  <div class="chat-topbar" id="chatTopbar">
    <div class="chat-topbar-avatar">EZS</div>
    <div>
      <div class="chat-topbar-name">EZS Bookkeeping Support</div>
      <div class="chat-topbar-status"><span class="online-dot"></span>Online</div>
    </div>
  </div>

  <!-- Messages -->
  <div class="chat-messages" id="msgBox">
    <div style="margin:auto;text-align:center;color:#94a3b8">
      <i class="bi bi-hourglass" style="font-size:1.5rem"></i>
      <div class="mt-2 small">Loading messages…</div>
    </div>
  </div>

  <!-- Input -->
  <div class="chat-input-area">
    <textarea class="chat-input" id="msgInput" placeholder="Type your message…" rows="1"></textarea>
    <button class="chat-send" id="sendBtn"><i class="bi bi-send-fill"></i></button>
  </div>
</div>

<script>
const MY_ID  = <?= $uid ?>;
const API    = '<?= APP_URL ?>/message_api.php';
const CSRF   = '<?= csrfToken() ?>';
let adminId  = null;
let pollTimer = null;

// ── Find admin to chat with ───────────────────────────────────
async function init() {
  const res  = await fetch(`${API}?action=threads`);
  const data = await res.json();
  if (data.threads && data.threads.length > 0) {
    adminId = data.threads[0].id;
    const name = data.threads[0].name;
    document.getElementById('chatTopbar').innerHTML = `
      <div class="chat-topbar-avatar">${name.substring(0,2).toUpperCase()}</div>
      <div>
        <div class="chat-topbar-name">${esc(name)}</div>
        <div class="chat-topbar-status"><span class="online-dot"></span>EZS Support</div>
      </div>`;
  } else {
    adminId = null;
  }
  fetchMessages();
  clearInterval(pollTimer);
  pollTimer = setInterval(fetchMessages, 3000);
}

async function fetchMessages() {
  if (!adminId) {
    document.getElementById('msgBox').innerHTML = `
      <div style="margin:auto;text-align:center;color:#94a3b8">
        <i class="bi bi-chat-square" style="font-size:2rem"></i>
        <div class="mt-2 small">No admin available. Send a message to start.</div>
      </div>`;
    return;
  }
  const res  = await fetch(`${API}?action=fetch&with=${adminId}`);
  const data = await res.json();
  const box  = document.getElementById('msgBox');
  if (!data.messages || data.messages.length === 0) {
    box.innerHTML = `<div style="margin:auto;text-align:center;color:#94a3b8">
      <i class="bi bi-chat" style="font-size:2rem"></i>
      <div class="mt-2 small">No messages yet. Say hello! 👋</div></div>`;
    return;
  }
  const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 60;
  let html = ''; let lastDate = '';
  data.messages.forEach(m => {
    const d = m.created_at.substring(0,10);
    if (d !== lastDate) {
      const today = new Date().toISOString().substring(0,10);
      const yest  = new Date(Date.now()-86400000).toISOString().substring(0,10);
      const label = d===today?'Today':d===yest?'Yesterday':new Date(d).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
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
}

async function sendMessage() {
  const input = document.getElementById('msgInput');
  const msg   = input.value.trim();
  if (!msg) return;

  // If no admin yet, find one first
  if (!adminId) {
    const res  = await fetch(`${API}?action=threads`);
    const data = await res.json();
    if (!data.threads || data.threads.length === 0) {
      // Get first admin from server
      const r2 = await fetch(`${API}?action=find_admin`);
      const d2 = await r2.json();
      if (d2.admin_id) adminId = d2.admin_id;
    } else { adminId = data.threads[0].id; }
  }
  if (!adminId) { alert('No support admin available.'); return; }

  input.value = ''; input.style.height = 'auto';
  const form = new FormData();
  form.append('action','send');
  form.append('receiver_id', adminId);
  form.append('message', msg);
  form.append('csrf_token', CSRF);
  const res  = await fetch(API, {method:'POST', body:form});
  const data = await res.json();
  if (data.success) fetchMessages();
}

document.getElementById('sendBtn').addEventListener('click', sendMessage);
document.getElementById('msgInput').addEventListener('keydown', e => {
  if (e.key==='Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});
document.getElementById('msgInput').addEventListener('input', function() {
  this.style.height='auto';
  this.style.height=Math.min(this.scrollHeight,120)+'px';
});

function esc(str) {
  if (!str) return '';
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

init();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>