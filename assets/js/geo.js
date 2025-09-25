// Carga offline de provincias y departamentos desde JSON local
let AR_MAP = {};
let AR_PROVINCES = [];

async function loadARMap(){
  try{
    const res = await fetch('assets/data/ar_departments.json');
    const data = await res.json();
    if (data && typeof data === 'object'){
      AR_MAP = data;
      AR_PROVINCES = Object.keys(data);
    }
  }catch(e){
    AR_MAP = {};
    AR_PROVINCES = [];
  }
}

function setOptions(select, items, placeholder){
  if(!select) return;
  select.innerHTML = "";
  const opt0 = document.createElement('option');
  opt0.value = "";
  opt0.textContent = placeholder || "Seleccionar...";
  select.appendChild(opt0);
  (items || []).forEach(v => {
    const opt = document.createElement('option');
    opt.value = v;
    opt.textContent = v;
    select.appendChild(opt);
  });
}

async function initGeoSelects(){
  const provSel = document.getElementById('provinceSelect');
  const deptSel = document.getElementById('departmentSelect');

  await loadARMap();
  setOptions(provSel, AR_PROVINCES, "Provincia");
  setOptions(deptSel, [], "Departamento");

  provSel?.addEventListener('change', () => {
    const prov = provSel.value;
    const items = AR_MAP[prov] || [];
    setOptions(deptSel, items, "Departamento");
  });
}

document.addEventListener('DOMContentLoaded', initGeoSelects);
