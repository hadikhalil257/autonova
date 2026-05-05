<?php
$pageTitle = 'Manage Bookings';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div style="text-align:center;padding:3rem;color:var(--text-muted)" id="loading">
  <span class="spinner"></span> Loading...
</div>

<script>
let allBookings = [];
let bkCurrentFilter = 'all';

async function renderBookings() {
  const d = await api('../../backend/booking.php?action=get_all');
  allBookings = d.bookings || [];
  renderBookingTable('all');
}

function renderBookingTable(filter) {
  const list = filter === 'all' ? allBookings : allBookings.filter(b => b.status === filter);
  document.getElementById('loading').style.display = 'none';
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.7rem;margin-bottom:1rem">
      <div class="filter-tabs" id="bkTabs">
        ${['all','pending','confirmed','in_progress','completed','cancelled'].map(s=>
          `<button class="filter-tab${s===filter?' active':''}" onclick="bkFilter('${s}')">${s.replace('_',' ')}</button>`
        ).join('')}
      </div>
      <input class="search-bar" id="bkSearch" placeholder="Search customer/service..." oninput="bkSearch(this.value)">
    </div>
    <div class="table-container">
      <table class="data-table"><thead><tr><th>#</th><th>Customer</th><th>Service</th><th>Date & Time</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
      <tbody id="bkBody">${renderBkRows(list)}</tbody>
      </table>
    </div>
  </div>`;
}

function renderBkRows(list) {
  if (!list.length) return `<tr><td colspan="7"><div class="empty-state"><div class="empty-icon">📋</div>No bookings.</div></td></tr>`;
  return list.map(b => `
  <tr>
    <td style="color:var(--text-muted);font-size:.68rem">#${b.booking_id}</td>
    <td style="color:var(--text-primary)">${escHtml(b.customer_name||'—')}</td>
    <td>${escHtml(b.service_name||'—')}</td>
    <td style="font-size:.7rem;color:var(--text-muted)">${escHtml(b.booking_date||'—')} · ${fmtTime(b.booking_time)}</td>
    <td>${badgeHtml(b.status)}</td>
    <td>${badgeHtml(b.payment_status||'pending')}</td>
    <td style="display:flex;gap:.3rem;flex-wrap:wrap">
      <button class="btn btn-outline btn-sm" onclick="openBookingDetail(${b.booking_id})">Detail</button>
      ${b.status==='pending' ? `<button class="btn btn-success btn-sm" onclick="updateBkStatus(${b.booking_id},'confirmed')">Approve</button>` : ''}
      ${['pending','confirmed'].includes(b.status) ? `<button class="btn btn-danger btn-sm" onclick="updateBkStatus(${b.booking_id},'cancelled')">Cancel</button>` : ''}
      ${b.status==='confirmed' ? `<button class="btn btn-blue btn-sm" onclick="updateBkStatus(${b.booking_id},'in_progress')">Start</button>` : ''}
      ${b.status==='in_progress' ? `<button class="btn btn-gold btn-sm" onclick="updateBkStatus(${b.booking_id},'completed')">Complete</button>` : ''}
    </td>
  </tr>`).join('');
}

window.bkFilter = f => {
  bkCurrentFilter = f;
  document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
  event.target.classList.add('active');
  const list = f === 'all' ? allBookings : allBookings.filter(b => b.status === f);
  document.getElementById('bkBody').innerHTML = renderBkRows(list);
};

window.bkSearch = q => {
  const base = bkCurrentFilter === 'all' ? allBookings : allBookings.filter(b => b.status === bkCurrentFilter);
  const list = q ? base.filter(b =>
    (b.customer_name||'').toLowerCase().includes(q.toLowerCase()) ||
    (b.service_name||'').toLowerCase().includes(q.toLowerCase())
  ) : base;
  document.getElementById('bkBody').innerHTML = renderBkRows(list);
};

async function updateBkStatus(id, status) {
  const labels = {confirmed:'Approve',in_progress:'Start',completed:'Complete',cancelled:'Cancel'};
  if (!confirm(`${labels[status]||'Update'} this booking?`)) return;
  const fd = new FormData(); fd.append('action','update_status'); fd.append('booking_id',id); fd.append('status',status);
  const d = await api('../../backend/booking.php', {method:'POST',body:fd});
  toast(d.success ? `Booking ${status.replace('_',' ')}.` : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) {
    location.reload();
  }
}

async function openBookingDetail(id) {
  const d = await api(`../../backend/booking.php?action=get_one&booking_id=${id}`);
  const b = d.booking; if (!b) return;
  const ld = await api(`../../backend/progress.php?action=get_timeline&booking_id=${id}`);
  const entries = ld.entries || ld.progress || [];
  const customerName = escHtml(b.customer_name || '—');
  const serviceName = escHtml(b.service_name || '—');
  const bookingDate = escHtml(b.booking_date || '—');
  const bookingNotes = b.notes ? escHtml(b.notes) : '';
  const vehicleLabel = b.v_make
    ? escHtml(
        `${b.v_year || ''} ${b.v_make || ''} ${b.v_model || ''}`.trim() +
        (b.v_nickname ? ` "${b.v_nickname}"` : '')
      )
    : '';

  openModal('Booking #' + id, `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-bottom:1.2rem">
      ${[['Customer', customerName],['Service', serviceName],['Date', bookingDate],
         ['Time', escHtml(fmtTime(b.booking_time))],['Status', badgeHtml(b.status)],
         ['Payment', badgeHtml(b.payment_status || 'pending')],
         ...(vehicleLabel ? [['Vehicle', vehicleLabel]] : [])
      ].map(([k,v]) => `
      <div style="background:var(--bg-tertiary);border-radius:5px;padding:.65rem .85rem">
        <div style="font-size:.58rem;color:var(--text-muted);letter-spacing:.15em;text-transform:uppercase;margin-bottom:.25rem">${k}</div>
        <div style="font-size:.82rem;color:var(--text-primary)">${v}</div>
      </div>`).join('')}
    </div>
    ${bookingNotes ? `<div style="background:var(--bg-tertiary);border-radius:5px;padding:.7rem .85rem;margin-bottom:1rem;font-size:.78rem;color:var(--text-muted)"><b style="color:var(--text-primary)">Notes:</b> ${bookingNotes}</div>` : ''}
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.6rem">Assign Technician</div>
    <div class="form-row" style="margin-bottom:1.2rem">
      <div style="display:flex;gap:.5rem;align-items:center">
        <select class="sel" id="staffAssignSel" style="flex:1"><option value="">Loading staff…</option></select>
        <button class="btn btn-outline btn-sm" onclick="assignStaff(${id})">Assign</button>
      </div>
    </div>
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin-bottom:.6rem">Add Progress Update</div>
    <div class="form-row">
      <label class="lbl">Status Label</label>
      <input class="inp" id="progLabel" placeholder="e.g. Parts ordered, Diagnostics done...">
    </div>
    <div class="form-row">
      <label class="lbl">Description</label>
      <textarea class="txtarea" id="progDesc" placeholder="Details about this update..." style="min-height:60px"></textarea>
    </div>
    <div class="form-row">
      <label class="lbl">Update Booking Status (optional)</label>
      <select class="sel" id="progStatus">
        <option value="">— keep current —</option>
        <option value="confirmed">Confirmed</option>
        <option value="in_progress">In Progress</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    ${entries.length ? `
    <div style="font-size:.6rem;color:var(--text-muted);letter-spacing:.2em;text-transform:uppercase;margin:1rem 0 .6rem">Progress Log</div>
    ${entries.map(e => `
    <div style="display:flex;gap:.7rem;background:var(--bg-tertiary);border-radius:5px;padding:.65rem .85rem;margin-bottom:.4rem">
      <div style="width:7px;height:7px;border-radius:50%;background:var(--accent);flex-shrink:0;margin-top:5px"></div>
      <div>
        <div style="font-size:.78rem;color:var(--text-primary)">${e.status_label}</div>
        ${e.description?`<div style="font-size:.7rem;color:var(--text-muted);margin-top:.15rem">${e.description}</div>`:''}
        <div style="font-size:.62rem;color:var(--text-muted);opacity:.6;margin-top:.15rem">${e.created_at}</div>
      </div>
    </div>`).join('')}` : ''}
  `, [
    {label:'Add Update', cls:'btn-gold', fn:`addProgress(${id})`},
    {label:'Close', cls:'btn-outline', fn:'closeModal()'},
  ]);
  loadStaffOpts(null, b.assigned_staff_id || 0);
}

window.addProgress = async function(bookingId) {
  const label  = document.getElementById('progLabel')?.value.trim();
  const desc   = document.getElementById('progDesc')?.value.trim();
  const status = document.getElementById('progStatus')?.value;
  if (!label) { toast('Please enter a status label.','error'); return; }
  const fd = new FormData();
  fd.append('action','add_entry'); fd.append('booking_id',bookingId);
  fd.append('status_label',label); fd.append('description',desc);
  if (status) fd.append('booking_status',status);
  const d = await api('../../backend/progress.php',{method:'POST',body:fd});
  toast(d.success?'Update added.':'Failed to add update.', d.success?'success':'error');
  if (d.success) { closeModal(); location.reload(); }
};

window.loadStaffOpts = async function(btn, currentId) {
  const sel = document.getElementById('staffAssignSel');
  if (!sel) return;
  sel.innerHTML = '<option value="">— Unassigned —</option>';
  const d = await api('../../backend/staff.php?action=get_all&active_only=1');
  (d.staff||[]).forEach(s => {
    const opt = new Option(s.full_name + (s.speciality?' ('+s.speciality+')':''), s.staff_id);
    if (s.staff_id == currentId) opt.selected = true;
    sel.appendChild(opt);
  });
};

window.assignStaff = async function(bookingId) {
  const staffId = document.getElementById('staffAssignSel')?.value || '';
  const fd = new FormData();
  fd.append('action','assign'); fd.append('booking_id',bookingId);
  if (staffId) fd.append('staff_id',staffId);
  const d = await api('../../backend/staff.php',{method:'POST',body:fd});
  toast(d.message||'Done.', d.success?'success':'error');
  if (d.success) {
    closeModal();
    renderBookings();
  }
};

renderBookings();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
