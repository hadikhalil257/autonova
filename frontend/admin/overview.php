<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div style="text-align:center;padding:3rem;color:var(--text-muted)" id="loading">
  <div style="text-align:center;padding:3rem;color:var(--text-muted);font-size:.78rem"><span class="spinner"></span> Loading...</div>
</div>

<script>
async function renderOverview() {
  const [sd, bd, pd, ld] = await Promise.all([
    api('../../backend/reports.php?action=dashboard_summary'),
    api('../../backend/booking.php?action=get_all'),
    api('../../backend/payment.php?action=get_all'),
    api('../../backend/reports.php?action=activity_report'),
  ]);
  const s  = sd.summary || {};
  const bs = bd.bookings || [];
  const ps = pd.payments || [];
  const recent = [...bs].sort((a,b) => b.booking_id - a.booking_id).slice(0,6);
  const statuses = ['pending','confirmed','in_progress','completed','cancelled'];
  const statusCounts = {};
  statuses.forEach(st => statusCounts[st] = bs.filter(b => b.status === st).length);
  const revenue = ps.filter(p => p.payment_status === 'successful').reduce((t,p) => t+parseFloat(p.amount),0);

  document.getElementById('loading').style.display = 'none';
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="stats-grid">
      <div class="stat-card gold"><div class="stat-label">Total Bookings</div>
        <div class="stat-value">${bs.length}</div>
        <div class="stat-sub">${statusCounts.pending||0} pending</div>
        <div class="stat-icon">📋</div></div>
      <div class="stat-card green"><div class="stat-label">Total Revenue</div>
        <div class="stat-value">$${revenue.toFixed(0)}</div>
        <div class="stat-sub">Successful payments</div>
        <div class="stat-icon">💰</div></div>
      <div class="stat-card blue"><div class="stat-label">Customers</div>
        <div class="stat-value">${s.total_customers||'—'}</div>
        <div class="stat-sub">Registered users</div>
        <div class="stat-icon">👥</div></div>
      <div class="stat-card red"><div class="stat-label">In Progress</div>
        <div class="stat-value">${statusCounts.in_progress||0}</div>
        <div class="stat-sub">Active repairs</div>
        <div class="stat-icon">🔧</div></div>
    </div>
    <div class="two-col">
      <div class="table-container" style="margin-bottom:0">
        <div class="table-header">
          <div class="table-title">Recent Bookings</div>
          <button class="btn btn-outline btn-sm" onclick="window.location.href='bookings.php'">View All</button>
        </div>
        <table class="data-table"><thead><tr><th>Customer</th><th>Service</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>${recent.map(b=>`
          <tr>
            <td style="color:var(--text-primary);font-size:.75rem">${escHtml(b.customer_name||'—')}</td>
            <td style="font-size:.73rem">${escHtml(b.service_name||'—')}</td>
            <td style="color:var(--text-muted);font-size:.7rem">${escHtml(b.booking_date||'—')}</td>
            <td>${badgeHtml(b.status)}</td>
            <td><button class="btn btn-outline btn-sm" onclick="openBookingDetail(${b.booking_id})">Manage</button></td>
          </tr>`).join('')}
        </tbody></table>
      </div>
      <div>
        <div class="table-container" style="margin-bottom:.9rem">
          <div class="table-header"><div class="table-title">Status Breakdown</div></div>
          <div style="padding:1rem 1.3rem">
            ${statuses.map(st => {
              const cnt = statusCounts[st]||0;
              const pct = bs.length ? Math.round(cnt/bs.length*100) : 0;
              const colors = {pending:'var(--warning)',confirmed:'var(--info)',in_progress:'var(--accent)',completed:'var(--success)',cancelled:'var(--danger)'};
              return `<div style="margin-bottom:.75rem">
                <div style="display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:.3rem">
                  <span style="text-transform:capitalize;color:var(--text-secondary)">${st.replace('_',' ')}</span>
                  <span style="color:var(--text-muted)">${cnt} (${pct}%)</span>
                </div>
                <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width:${pct}%;background:${colors[st]}"></div></div>
              </div>`;
            }).join('')}
          </div>
        </div>
        ${(statusCounts.pending||0) > 0 ? `
        <div style="background:rgba(241,196,15,.06);border:1px solid rgba(241,196,15,.2);border-radius:6px;padding:.9rem 1.1rem;display:flex;align-items:center;justify-content:space-between">
          <div>
            <div style="font-size:.78rem;color:#f1c40f">⚠ ${statusCounts.pending} booking${statusCounts.pending>1?'s':''} awaiting approval</div>
            <div style="font-size:.67rem;color:var(--text-muted);margin-top:.2rem">Review and approve or cancel.</div>
          </div>
          <button class="btn btn-outline btn-sm" onclick="window.location.href='bookings.php'" style="border-color:rgba(241,196,15,.3);color:#f1c40f">Review</button>
        </div>` : ''}
      </div>
    </div>
  </div>`;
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
    renderOverview();
  }
};

renderOverview();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
