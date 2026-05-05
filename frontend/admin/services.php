<?php
$pageTitle = 'Manage Services';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div style="text-align:center;padding:3rem;color:var(--text-muted)" id="loading">
  <span class="spinner"></span> Loading...
</div>

<script>
async function renderServices() {
  const d = await api('../../backend/services.php?action=get_all');
  const services = d.services || [];
  document.getElementById('loading').style.display = 'none';
  document.getElementById('content').innerHTML = `
  <div class="section-inner">
    <div class="table-container">
      <div class="table-header">
        <div class="table-title">All Services</div>
        <button class="btn btn-gold" onclick="openServiceModal(null)">+ Add Service</button>
      </div>
      <table class="data-table"><thead><tr><th>#</th><th>Name</th><th>Price</th><th>Duration</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>${services.map(s => `
      <tr>
        <td style="color:var(--text-muted);font-size:.68rem">${s.service_id}</td>
        <td style="color:var(--text-primary)">${escHtml(s.name)}</td>
        <td style="color:var(--accent)">$${parseFloat(s.price).toFixed(2)}</td>
        <td>${s.duration_min} min</td>
        <td style="font-size:.72rem;color:var(--text-muted);max-width:200px">${(s.description||'').substring(0,60)}${s.description?.length>60?'…':''}</td>
        <td><span class="badge ${s.is_available==1?'badge-active':'badge-inactive'}">${s.is_available==1?'Active':'Inactive'}</span></td>
        <td style="display:flex;gap:.3rem">
          <button class="btn btn-outline btn-sm" onclick="openServiceModal(${JSON.stringify(s).replace(/"/g,'&quot;')})">Edit</button>
          <button class="btn ${s.is_available==1?'btn-danger':'btn-success'} btn-sm"
            onclick="toggleService(${s.service_id},${s.is_available})">${s.is_available==1?'Disable':'Enable'}</button>
          <button class="btn btn-danger btn-sm" onclick="deleteService(${s.service_id})">Delete</button>
        </td>
      </tr>`).join('')}
      </tbody></table>
    </div>
  </div>`;
}

window.openServiceModal = function(svc) {
  const editing = svc && svc.service_id;
  openModal(editing ? 'Edit Service' : 'Add New Service', `
    <div class="form-row"><label class="lbl">Service Name</label>
      <input class="inp" id="svcName" value="${editing?escHtml(svc.name):''}" placeholder="e.g. Oil Change"></div>
    <div class="form-grid">
      <div><label class="lbl">Price ($)</label>
        <input class="inp" id="svcPrice" type="number" step="0.01" value="${editing?svc.price:''}"></div>
      <div><label class="lbl">Duration (minutes)</label>
        <input class="inp" id="svcDur" type="number" value="${editing?svc.duration_min:''}"></div>
    </div>
    <div class="form-row"><label class="lbl">Description</label>
      <textarea class="txtarea" id="svcDesc">${editing?escHtml(svc.description):''}</textarea></div>
  `, [
    {label: editing ? 'Save Changes' : 'Create Service', cls:'btn-gold', fn:`saveService(${editing?svc.service_id:'null'})`},
    {label:'Cancel', cls:'btn-outline', fn:'closeModal()'},
  ]);
};

window.saveService = async function(id) {
  const fd = new FormData();
  fd.append('action', id ? 'update' : 'create');
  if (id) fd.append('service_id', id);
  fd.append('name', document.getElementById('svcName').value.trim());
  fd.append('price', document.getElementById('svcPrice').value);
  fd.append('duration_min', document.getElementById('svcDur').value);
  fd.append('description', document.getElementById('svcDesc').value.trim());
  const d = await api('../../backend/services.php', {method:'POST',body:fd});
  toast(d.success ? (id?'Service updated.':'Service created.') : (d.message||'Failed.'), d.success?'success':'error');
  if (d.success) { closeModal(); renderServices(); }
};

async function toggleService(id, current) {
  const fd = new FormData(); fd.append('action','toggle'); fd.append('service_id',id);
  const d = await api('../../backend/services.php',{method:'POST',body:fd});
  toast(d.success ? `Service ${current==1?'disabled':'enabled'}.` : 'Failed.', d.success?'success':'error');
  if (d.success) { renderServices(); }
}

async function deleteService(id) {
  if (!confirm('Delete this service? This cannot be undone.')) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('service_id',id);
  const d = await api('../../backend/services.php',{method:'POST',body:fd});
  toast(d.success ? 'Service deleted.' : (d.message||'Cannot delete — active bookings exist.'), d.success?'success':'error');
  if (d.success) { renderServices(); }
}

renderServices();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
