const ICONS = {
  calendar: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>',
  checkCircle: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
  box: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
  database: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',
  disk: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="12" x2="2" y2="12"></line><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path><line x1="6" y1="16" x2="6.01" y2="16"></line><line x1="10" y1="16" x2="10.01" y2="16"></line></svg>',
  file: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>',
  users: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
  activity: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>',
  list: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>',
  check: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
  cloud: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"></path></svg>'
};


const $ = id => document.getElementById(id);
const esc = x => String(x).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const bytes = n => `${(n / 1048576).toFixed(2)} MiB`;
let rows = [], busy = false;
function detail(r) {
  const values = {id:r?.filename, tipe:r?.type, waktu:r?.created_at, durasi:'Tidak tercatat', ukuran:r ? bytes(r.size):'—', eksekutor:'Tidak tercatat', status:r?'FILE TERSEDIA':'—'};
  Object.entries(values).forEach(([k,v]) => $('d-'+k).textContent = v ?? '—');
}
function render(state) {
  const latest = rows[0];
  const stats = [['Backup terakhir',latest?.created_at ?? '—','calendar'],['Status daftar',state,'checkCircle'],['Ukuran terakhir',latest?bytes(latest.size):'—','box'],['Total cadangan',state==='Tersedia'||state==='Kosong'?rows.length:'—','database'],['Kapasitas disk','Belum terverifikasi','disk']];
  $('stats-grid').innerHTML=stats.map(([k,v,i])=>`<article class="stat-card"><div><p class="stat-label">${esc(k)}</p><p class="stat-value">${esc(v)}</p></div><span class="stat-icon stat-icon--blue">${ICONS[i]}</span></article>`).join('');
  $('module-grid').innerHTML='<article class="module-card"><p class="module-name">Database SQL</p><p class="module-desc">Recoverability belum terverifikasi.</p></article><article class="module-card"><p class="module-name">Dokumen fisik</p><p class="module-desc">Tidak termasuk dump SQL.</p></article>';
  $('storage-summary').textContent = state==='Tersedia'||state==='Kosong'?`Total file: ${bytes(rows.reduce((a,r)=>a+r.size,0))}`:state;
  $('history-tbody').innerHTML=rows.length?rows.map((r,i)=>`<tr><td>${esc(r.filename)}</td><td>${esc(r.created_at)}</td><td>${esc(r.type)}</td><td>${bytes(r.size)}</td><td>File tersedia</td><td>—</td><td><button type="button" class="detail-btn" data-index="${i}">Lihat Detail</button> <button type="button" class="detail-btn" data-download="${i}">Unduh</button></td></tr>`).join(''):`<tr><td colspan="7">${esc(state)}</td></tr>`;
  detail(latest);
}
function validate(r) {
  if (!r || typeof r.filename!=='string' || !/^[a-zA-Z0-9_-][a-zA-Z0-9._-]*\.sql$/.test(r.filename) || !Number.isSafeInteger(r.size) || r.size<=0 || typeof r.created_at!=='string') throw new Error('Respons tidak valid');
  const m=r.filename.match(/_(manual|auto|pre_restore)_\d{8}_\d{6}(?:_[a-f0-9]{32})?\.sql$/);
  return {...r,type:m?({manual:'Manual',auto:'Otomatis',pre_restore:'Safety'})[m[1]]:'Tidak diketahui'};
}
function live(){return window.EOfficeAPI?.config?.LIVE===true;}
async function refresh(){
  rows=[]; render('Memuat…');
  try {
    if(!live()) throw new Error('LIVE tidak tersedia');
    const res=await EOfficeAPI.getBackup();
    if(res?.status!==true||!Array.isArray(res.data)) throw new Error('Respons tidak valid');
    rows=res.data.map(validate); render(rows.length?'Tersedia':'Kosong');
    return true;
  } catch { rows=[]; render('Daftar backup tidak dapat dimuat'); return false; }
}
let backupToastTimer;
function toast(msg) {
  let host = $('toast');
  let label = $('toast-text');

  if (!host || !label || !host.contains(label)) {
    host = $('backup-local-status');
    if (!host) {
      host = document.createElement('div');
      host.id = 'backup-local-status';
      host.setAttribute('role', 'status');
      host.setAttribute('aria-live', 'polite');
      const anchor = $('stats-grid');
      if (anchor?.parentNode) anchor.parentNode.insertBefore(host, anchor);
      else document.body.appendChild(host);
    }
    host.hidden = false;
    host.textContent = String(msg);
    clearTimeout(backupToastTimer);
    backupToastTimer = setTimeout(() => {
      host.hidden = true;
    }, 5000);
    return;
  }

  label.textContent = String(msg);
  host.classList.add('is-show');
  clearTimeout(backupToastTimer);
  backupToastTimer = setTimeout(() => {
    host.classList.remove('is-show');
  }, 3000);
}
async function action(create){
  if(busy)return; busy=true; $('btn-backup').disabled=true; $('refresh-backup').disabled=true;
  try {
    if(create){
      if(!live())return;
      try {const res=await EOfficeAPI.runBackup(); if(res?.status!==true)throw new Error(); validate(res.data); toast('Server melaporkan backup dibuat.');}
      catch {toast('Hasil backup belum dapat dikonfirmasi. Periksa riwayat sebelum mengulang.');}
    }
    await refresh();
  } finally {busy=false; $('btn-backup').disabled=!live(); $('refresh-backup').disabled=false;}
}
$('history-tbody').addEventListener('click', async e => {
  const download = e.target.closest('[data-download]');

  if (download) {
    const row = rows[Number(download.dataset.download)];

    if (!row || busy || !live()) return;

    if (!window.confirm(
      'Unduh cadangan database yang berisi informasi internal?'
    )) return;

    busy = true;
    download.disabled = true;
    $('btn-backup').disabled = true;
    $('refresh-backup').disabled = true;

    try {
      await EOfficeAPI.downloadBackup(row.filename);
      toast('File backup diteruskan ke browser.');
    } catch {
      toast('File backup tidak dapat diunduh.');
    } finally {
      busy = false;
      download.disabled = false;
      $('btn-backup').disabled = !live();
      $('refresh-backup').disabled = false;
    }
    return;
  }

  const button = e.target.closest('[data-index]');
  if (button) detail(rows[Number(button.dataset.index)]);
});
$('btn-backup').addEventListener('click',()=>action(true));
$('refresh-backup').addEventListener('click',()=>action(false));
action(false);
