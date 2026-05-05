<?php
$pageTitle = 'Manage Customers';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div style="text-align:center;padding:3rem;color:var(--text-muted)" id="loading">
  <span class="spinner"></span> Loading...
</div>

<script>
async function renderCustomers() {
  const d = await api('../../backend/reports.php?action=customers_report');
  const customers = d.customers || [];
  const summary = d.summary || {};
  const total = summary.total ?? customers.length;
  const active = summary.active ?? customers.filter(c => parseInt(c.is_active) === 1).length;
  const inactive = summary.inactive ?? customers.filter(c => parseInt(c.is_active) !== 1).length;

  document.getElementById('loading').style.display = 'none';
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.2rem">
      <div class="stat-card blue">
        <div class="stat-label">Total Customers</div>
        <div class="stat-value">${total}</div>
      </div>
      <div class="stat-card green">
        <div class="stat-label">Active</div>
        <div class="stat-value">${active}</div>
      </div>
      <div class="stat-card red">
        <div class="stat-label">Inactive</div>
        <div class="stat-value">${inactive}</div>
      </div>
    </div>
    <div class="table-container">
      <div class="table-header">
        <div class="table-title">All Customers</div>
        <input class="search-bar" id="custSearch" placeholder="Search name/email..." oninput="custSearch(this.value)">
      </div>
      <table class="data-table">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th>
          <th>Bookings</th><th>Completed</th><th>Spent</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody id="custBody">${renderCustRows(customers)}</tbody>
      </table>
    </div>
  </div>`;
  window._custAll = customers;
}

function renderCustRows(list) {
  if (!list.length) return `<tr><td colspan="9"><div class="empty-state"><div class="empty-icon">👥</div>No customers found.</div></td></tr>`;
  return list.map(c => {
    const isActive = parseInt(c.is_active) === 1;
    const initials = (c.full_name||'?').charAt(0).toUpperCase();
    const spent = parseFloat(c.total_spent||0).toFixed(2);
    const bookings = parseInt(c.total_bookings)||0;
    const completed = parseInt(c.completed_bookings)||0;
    const fullName = escHtml(c.full_name || '—');
    const email = escHtml(c.email || '—');
    const phone = escHtml(c.phone || '—');
    return `
  <tr>
    <td style="color:var(--text-muted);font-size:.68rem">${c.user_id}</td>
    <td>
      <div style="display:flex;align-items:center;gap:.55rem">
        <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent));display:flex;align-items:center;justify-content:center;font-size:.7rem;color:var(--bg-primary);font-weight:600;flex-shrink:0">${initials}</div>
        <div style="color:var(--text-primary);font-size:.82rem">${fullName}</div>
      </div>
    </td>
    <td style="font-size:.73rem">${email}</td>
    <td style="font-size:.72rem;color:var(--text-muted)">${phone}</td>
    <td style="text-align:center;font-size:.82rem">${bookings}</td>
    <td style="text-align:center;font-size:.82rem;color:${completed>0?'var(--success)':'var(--text-muted)'}">${completed}</td>
    <td style="color:var(--accent);font-weight:500">$${spent}</td>
    <td>
      <span class="badge ${isActive?'badge-active':'badge-inactive'}" style="font-size:.62rem;padding:.28rem .65rem">
        ${isActive ? '● Active' : '○ Inactive'}
      </span>
    </td>
    <td>
      <div style="display:flex;gap:.4rem;flex-wrap:wrap">
        <button class="btn btn-outline btn-sm" style="font-size:.62rem" onclick="showCustomerDetail(${c.user_id})">View</button>
        <button class="btn ${isActive?'btn-danger':'btn-success'} btn-sm" onclick="toggleCustomer(${c.user_id},${c.is_active})">
          ${isActive ? 'Deactivate' : 'Activate'}
        </button>
      </div>
    </td>
  </tr>`;
  }).join('');
}

window.custSearch = q => {
  const list = q ? window._custAll.filter(c =>
    c.full_name.toLowerCase().includes(q.toLowerCase()) ||
    c.email.toLowerCase().includes(q.toLowerCase())
  ) : window._custAll;
  document.getElementById('custBody').innerHTML = renderCustRows(list);
};

async function toggleCustomer(id, currentActive) {
  const action = currentActive == 1 ? 'deactivate' : 'activate';
  if (!confirm(`${action.charAt(0).toUpperCase()+action.slice(1)} this account?`)) return;
  const fd = new FormData(); fd.append('action', action); fd.append('user_id', id);
  const d = await api('../../backend/auth.php', {method:'POST',body:fd});
  toast(d.success ? `Account ${action}d.` : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) { renderCustomers(); }
}

async function showCustomerDetail(userId) {
  let drawer = document.getElementById('custDrawer');
  if (!drawer) {
    drawer = document.createElement('div');
    drawer.id = 'custDrawer';
    drawer.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:flex-start;justify-content:flex-end';
    drawer.innerHTML = `
      <div onclick="closeCustDrawer()" style="position:absolute;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px)"></div>
      <div id="custDrawerPanel" style="position:relative;width:min(520px,95vw);height:100vh;background:var(--bg-secondary);border-left:1px solid var(--border-light);overflow-y:auto;transform:translateX(100%);transition:transform .3s ease">
        <div id="custDrawerContent" style="padding:1.8rem"></div>
      </div>`;
    document.body.appendChild(drawer);
    setTimeout(() => document.getElementById('custDrawerPanel').style.transform = 'translateX(0)', 10);
  }

  document.getElementById('custDrawerContent').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary)">Customer Profile</div>
      <button onclick="closeCustDrawer()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>
    <div style="text-align:center;padding:1rem;color:var(--text-muted);font-size:.78rem">Loading customer profile…</div>`;

  const [rpt, bkgs] = await Promise.all([
    api('../../backend/reports.php?action=customers_report'),
    api('../../backend/booking.php?action=get_all'),
  ]);

  const customer = (rpt.customers||[]).find(c => c.user_id == userId);
  const bookings = (bkgs.bookings||[]).filter(b => b.customer_id == userId);
  if (!customer) { document.getElementById('custDrawerContent').innerHTML += '<p style="color:#e74c3c">Customer not found.</p>'; return; }

  const init = (customer.full_name||'?')[0].toUpperCase();
  const spent = parseFloat(customer.total_spent||0).toFixed(2);
  const customerName = escHtml(customer.full_name || '—');
  const customerEmail = escHtml(customer.email || '—');
  const customerPhone = customer.phone ? escHtml(customer.phone) : '';
  const profilePicture = customer.profile_picture ? escAttr(customer.profile_picture) : '';

  document.getElementById('custDrawerContent').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
      <div style="font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:300;color:var(--text-primary)">Customer Profile</div>
      <button onclick="closeCustDrawer()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.2rem">✕</button>
    </div>

    <div style="display:flex;align-items:center;gap:1rem;padding:1.2rem;background:var(--bg-elevated); backdrop-filter:blur(8px); border:1px solid var(--border-subtle);border-radius:10px;margin-bottom:1.2rem">
      <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent));display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:1.4rem;color:var(--bg-primary);font-weight:600;flex-shrink:0;overflow:hidden">
        ${profilePicture ? `<img src="${profilePicture}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">` : init}
      </div>
      <div>
        <div style="font-size:1.05rem;color:var(--text-primary)">${customerName}</div>
        <div style="font-size:.72rem;color:var(--text-muted)">${customerEmail}</div>
        ${customerPhone ? `<div style="font-size:.72rem;color:var(--text-muted)">${customerPhone}</div>` : ''}
      </div>
      <span class="badge ${parseInt(customer.is_active)?'badge-active':'badge-inactive'}" style="margin-left:auto;font-size:.62rem">
        ${parseInt(customer.is_active)?'● Active':'○ Inactive'}
      </span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem;margin-bottom:1.2rem">
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--text-primary)">${customer.total_bookings||0}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Bookings</div>
      </div>
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--success)">${customer.completed_bookings||0}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Completed</div>
      </div>
      <div style="background:var(--bg-tertiary);border:1px solid var(--border-subtle);border-radius:8px;padding:.9rem;text-align:center">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;color:var(--accent)">$${spent}</div>
        <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.12em;text-transform:uppercase">Total Spent</div>
      </div>
    </div>

    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.18em;text-transform:uppercase;margin-bottom:.7rem">Booking History</div>
    ${bookings.length === 0
      ? `<div style="font-size:.78rem;color:var(--text-muted);padding:.8rem 0">No bookings yet.</div>`
      : bookings.slice(0,8).map(b => `
        <div style="display:flex;align-items:center;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid var(--border-subtle);gap:.5rem;flex-wrap:wrap">
          <div>
            <div style="font-size:.8rem;color:var(--text-primary)">${escHtml(b.service_name||'—')}</div>
            <div style="font-size:.68rem;color:var(--text-muted)">${escHtml(b.booking_date||'—')} · ${escHtml((b.booking_time||'').slice(0,5))}</div>
          </div>
          ${badgeHtml(b.status)}
        </div>`).join('')}
    ${bookings.length > 8 ? `<div style="font-size:.7rem;color:var(--text-muted);margin-top:.5rem">+ ${bookings.length-8} more bookings</div>` : ''}

    <div style="display:flex;gap:.7rem;margin-top:1.5rem;flex-wrap:wrap">
      <button class="btn ${parseInt(customer.is_active)?'btn-danger':'btn-success'} btn-sm"
              onclick="closeCustDrawer(); toggleCustomer(${customer.user_id},${customer.is_active})">
        ${parseInt(customer.is_active)?'Deactivate Account':'Activate Account'}
      </button>
    </div>`;
}

function closeCustDrawer() {
  const panel = document.getElementById('custDrawerPanel');
  if (panel) {
    panel.style.transform = 'translateX(100%)';
    setTimeout(() => document.getElementById('custDrawer')?.remove(), 300);
  }
}

renderCustomers();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
