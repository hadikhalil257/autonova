<script>
// Shared utility functions
async function api(url, opts={}) {
  try {
    const r = await fetch(url, opts);
    const t = await r.text();
    const j = t.indexOf('{');
    return JSON.parse(j >= 0 ? t.slice(j) : '{}');
  } catch(_) { return {}; }
}

function escHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[ch]));
}

function escAttr(value) {
  return escHtml(value);
}

function badgeHtml(value, fallback='pending') {
  const status = String(value || fallback);
  const colors = {
    'pending': 'badge-pending',
    'confirmed': 'badge-confirmed',
    'in_progress': 'badge-in_progress',
    'completed': 'badge-completed',
    'cancelled': 'badge-cancelled',
    'successful': 'badge-success',
    'failed': 'badge-danger',
    'refunded': 'badge-warning',
    'refund_requested': 'badge-warning',
    'active': 'badge-active',
    'inactive': 'badge-inactive'
  };
  const cls = colors[status] || 'badge-pending';
  return `<span class="badge ${cls}">${escHtml(status.replace(/_/g, ' '))}</span>`;
}

function fmtTime(t) {
  if (!t) return '—';
  const [h,m] = t.split(':');
  const hr = parseInt(h);
  return `${hr%12||12}:${m} ${hr>=12?'PM':'AM'}`;
}

function toast(msg, type='success') {
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = msg;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}

// Modal functions
function openModal(title, body, buttons=[]) {
  document.getElementById('modalTitle').textContent = title;
  document.getElementById('modalBody').innerHTML = body;
  document.getElementById('modalFoot').innerHTML = buttons.map(b =>
    `<button class="btn ${b.cls}" onclick="${b.fn}">${b.label}</button>`
  ).join('');
  document.getElementById('modal').classList.add('open');
}

function closeModal() {
  document.getElementById('modal').classList.remove('open');
}

document.getElementById('modal')?.addEventListener('click', e => {
  if (e.target === document.getElementById('modal')) closeModal();
});

// Sidebar toggle
function toggleSidebar() {
  const s = document.getElementById('sidebar'), o = document.getElementById('overlay');
  s.classList.toggle('open');
  o.style.display = s.classList.contains('open') ? 'block' : 'none';
}

// Logout
async function doLogout() {
  const fd = new FormData();
  fd.append('action', 'logout');
  await api('../../backend/auth.php', {method:'POST', body:fd});
  window.location.href = '../../index.php';
}

// Set date subtitle
document.addEventListener('DOMContentLoaded', () => {
  const sub = document.getElementById('tbSub');
  if (sub) {
    sub.textContent = new Date().toLocaleDateString('en-US', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }
});

// Badge auto-refresh functions
async function loadPendingBadge() {
  const d = await api('../../backend/booking.php?action=get_all');
  const cnt = (d.bookings||[]).filter(b => b.status === 'pending').length;
  const badge = document.getElementById('pendingBadge');
  if (badge) {
    if (cnt > 0) { badge.textContent = cnt; badge.style.display = 'inline-block'; }
    else badge.style.display = 'none';
  }
}

async function loadRefundBadge() {
  const d = await api('../../backend/payment.php?action=get_all');
  const cnt = (d.payments||[]).filter(p => p.payment_status === 'refund_requested').length;
  const badge = document.getElementById('refundBadge');
  if (badge) {
    if (cnt > 0) { badge.textContent = cnt; badge.style.display = 'inline-block'; }
    else badge.style.display = 'none';
  }
}

async function loadPendingRevBadge() {
  const d = await api('../../backend/reviews.php?action=get_all&status=pending');
  const cnt = (d.reviews||[]).length;
  const badge = document.getElementById('pendingRevBadge');
  if (badge) {
    badge.textContent = cnt;
    badge.style.display = cnt > 0 ? 'inline' : 'none';
  }
}

// Initialize badges on pages that have sidebar
document.addEventListener('DOMContentLoaded', () => {
  loadPendingBadge();
  loadRefundBadge();
  loadPendingRevBadge();
  setInterval(loadRefundBadge, 30000);
  setInterval(loadPendingRevBadge, 30000);
});
</script>
