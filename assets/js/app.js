// Loading overlay (kept)
(function ensureOverlay(){
  if (!document.getElementById('loadingOverlay')){
    const ov = document.createElement('div');
    ov.className = 'loading-overlay';
    ov.id = 'loadingOverlay';
    ov.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(ov);
  }
})();
function showLoading(v){
  const ov = document.getElementById('loadingOverlay');
  if (ov) ov.classList.toggle('show', !!v);
}

let CURRENT_SEARCH_ID = null;
let TOTAL = 0;

function renderNotice(msg){
  const totalEl = document.getElementById('totalCount');
  if (totalEl) totalEl.textContent = '0';
  const tbody = document.querySelector('#results tbody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="6"><span class="muted">${msg}</span></td></tr>`;
}

function renderTable(payload){
  const tbody = document.querySelector('#results tbody');
  const totalEl = document.getElementById('totalCount');
  tbody.innerHTML = '';
  const rows = payload?.results || [];
  if (totalEl) totalEl.textContent = payload?.total ?? rows.length ?? 0;
  for(const r of rows){
    const phone = r.phone || '-';
    const urlText = r.website || null;
    const website = urlText ? `<a href="${urlText}" target="_blank" rel="noopener">${urlText}</a>` : '<span class="muted">-</span>';
    const hours = r.opening_hours_human || '-';
    const rubro = r.primary_type_human || r.primary_type || '-';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${r.name ?? ''}</td>
      <td>${r.address ?? ''}</td>
      <td class="phone">${r.phone ?? ''}</td>
      <td>${r.website ? `<a href="${r.website}" target="_blank" rel="noopener">${r.website}</a>` : ''}</td>
    `;
    tbody.appendChild(tr);
  }
}

async function doSearch(ev){
  ev.preventDefault();
  showLoading(true);
  try {
    const form = ev.target.closest('form');
    const data = new FormData(form);

    // Add a defensive default country server expects (Argentina)
    if (!data.has('country')) data.set('country', 'Argentina');

    const ctrl = new AbortController();
    const to = setTimeout(() => ctrl.abort(), 35000); // 35s client timeout

    const res = await fetch('search.php', { method: 'POST', body: data, signal: ctrl.signal });
    clearTimeout(to);
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const payload = await res.json();

    if (payload?.error){
      renderNotice(payload.error || 'Error en la búsqueda');
    } else {
      CURRENT_SEARCH_ID = payload?.search_id || null;
      TOTAL = payload?.total || 0;
      renderTable(payload);
      const exportBtn = document.getElementById('exportBtn');
      if (exportBtn) {
        exportBtn.disabled = !CURRENT_SEARCH_ID;
        exportBtn.setAttribute('data-search-id', CURRENT_SEARCH_ID || '');
      }
      if ((payload?.total || 0) === 0) {
        renderNotice('Sin resultados. Probá otra palabra clave o área.');
      }
    }
  } catch (e) {
    console.error(e);
    renderNotice('La búsqueda tardó demasiado o falló. Probá de nuevo o ajustá los filtros.');
  } finally {
    showLoading(false);
  }
}

async function exportXlsx(ev){
  const btn = ev.currentTarget;
  const searchId = btn.getAttribute('data-search-id');
  if(!searchId){ alert('Realiza una búsqueda primero.'); return; }
  window.location.href = 'export_xlsx.php?search_id=' + encodeURIComponent(searchId);
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('searchForm')?.addEventListener('submit', doSearch);
  document.getElementById('exportBtn')?.addEventListener('click', exportXlsx);
});
