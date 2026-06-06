/* ── API Base ── */
const API_BASE = (() => {
  if (location.protocol === 'file:') return '../api';
  const p = location.pathname;
  const idx = p.lastIndexOf('/PROJECT_WEBBLOG/');
  if (idx !== -1) return location.origin + p.substring(0, idx) + '/PROJECT_WEBBLOG/api';
  // fallback: 1 level up dari root project
  const parts = p.split('/').filter(Boolean);
  // Hapus bagian setelah nama project folder
  const root = parts[0] ? '/' + parts[0] : '';
  return location.origin + root + '/api';
})();

/* ── Helpers ── */
function esc(s = '') {
  return String(s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function setHTML(id, html) {
  const el = document.getElementById(id);
  if (el) el.innerHTML = html;
}
function truncate(str = '', len = 160) {
  return str.length > len ? str.substring(0, len) + '…' : str;
}
function formatDate(d) {
  if (!d) return '';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
function initials(name = '') {
  return name.trim().split(/\s+/).map(w => w[0]).join('').toUpperCase().substring(0, 2) || '?';
}
function estRead(html = '') {
  const words = html.replace(/<[^>]+>/g, ' ').split(/\s+/).filter(Boolean).length;
  return Math.max(1, Math.round(words / 200));
}

/* ── LocalStorage: Saved articles ── */
function getSaved()         { try { return JSON.parse(localStorage.getItem('wb_saved') || '[]'); } catch { return []; } }
function isSaved(id)        { return getSaved().includes(Number(id)); }
function toggleSave(btn, id) {
  let saved = getSaved();
  id = Number(id);
  if (saved.includes(id)) {
    saved = saved.filter(s => s !== id);
    if (btn) { btn.textContent = '+ Simpan'; btn.classList.remove('active'); }
  } else {
    saved.push(id);
    if (btn) { btn.textContent = '✓ Disimpan'; btn.classList.add('active'); }
  }
  localStorage.setItem('wb_saved', JSON.stringify(saved));
}

/* ── Dark Mode ── */
function initDarkMode() {
  const t = localStorage.getItem('wb_theme') || 'light';
  document.documentElement.setAttribute('data-theme', t);
  const btn = document.getElementById('themeToggle');
  if (btn) btn.textContent = t === 'dark' ? '☀ Terang' : '☾ Gelap';
}
function toggleTheme() {
  const cur  = document.documentElement.getAttribute('data-theme') || 'light';
  const next = cur === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('wb_theme', next);
  const btn = document.getElementById('themeToggle');
  if (btn) btn.textContent = next === 'dark' ? '☀ Terang' : '☾ Gelap';
}

/* ── Search ── */
let _filterType = 'all';
let _sortMode   = 'relevan';
let _currentPage = 1;

function doSearch(q, forceFilter) {
  q = q ?? document.getElementById('heroSearchInput')?.value ?? document.getElementById('searchInput')?.value ?? '';
  if (!q.trim()) { loadArtikel(); return; }
  const filter = forceFilter || _filterType;
  if (filter === 'kategori') {
    loadArtikelByKategori(q.trim());
    return;
  }
  window.location.href = `hasil.html?q=${encodeURIComponent(q.trim())}&filter=${filter}`;
}

function searchByTag(nama) {
  window.location.href = `hasil.html?q=${encodeURIComponent(nama)}&filter=tag`;
}

function setFilterChip(el, type) {
  document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
  el.classList.add('active');
  _filterType = type;

  // Jika ada kata kunci di search box, langsung filter
  const q = document.getElementById('heroSearchInput')?.value?.trim();
  if (q) {
    if (type === 'kategori') {
      window.location.href = `hasil.html?q=${encodeURIComponent(q)}&filter=kategori`;
    } else {
      window.location.href = `hasil.html?q=${encodeURIComponent(q)}&filter=${type}`;
    }
  } else if (type === 'kategori') {
    document.getElementById('sidebarCategories')?.scrollIntoView({ behavior: 'smooth' });
  }
}

function setFilterTab(el, type, katId) {
  document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  _currentPage = 1;
  const page = document.body.getAttribute('data-page');
  if (page === 'index') {
    if (type === 'all' || type === 'terbaru' || type === 'populer') {
      loadArtikel(type);
    } else {
      loadArtikelByKategori(katId, type);
    }
  } else if (page === 'hasil') {
    const q = new URLSearchParams(location.search).get('q') || '';
    loadHasil(q, type);
  }
}

function changeSort(val) {
  _sortMode = val;
  _currentPage = 1;
  const page = document.body.getAttribute('data-page');
  if (page === 'index') loadArtikel();
  else if (page === 'hasil') {
    const q = new URLSearchParams(location.search).get('q') || '';
    loadHasil(q);
  }
}

/* ── Load Articles (index) ── */
async function loadArtikel(mode = 'all') {
  setHTML('resultInfo', 'Memuat artikel…');
  setHTML('articleList', skeletonCards(3));
  try {
    const params = new URLSearchParams({ page: _currentPage, per_page: 8 });
    const res  = await fetch(`${API_BASE}/artikel/index.php?${params}`);
    const data = await res.json();
    if (data.status === 'ok') {
      renderArtikelList(data.data.items || []);
      renderPagination(data.data.total_pages, data.data.total);
    } else {
      setHTML('articleList', '<div class="no-result">Gagal memuat artikel.</div>');
    }
  } catch(e) {
    setHTML('articleList', '<div class="no-result">⚠ Tidak dapat terhubung ke server.</div>');
  }
}

async function loadArtikelByKategori(katId, nama) {
  setHTML('resultInfo', 'Memuat…');
  setHTML('articleList', skeletonCards(3));
  try {
    const params = new URLSearchParams({ page: _currentPage, per_page: 8, kategori_id: katId });
    const res  = await fetch(`${API_BASE}/artikel/index.php?${params}`);
    const data = await res.json();
    if (data.status === 'ok') {
      const items = data.data.items || [];
      renderArtikelList(items);
      renderPagination(data.data.total_pages || 1, data.data.total || items.length);
      setHTML('resultInfo', `${data.data.total || items.length} artikel dalam kategori "${nama}"`);
    } else {
      setHTML('articleList', `<div class="no-result">📭 Tidak ada artikel dalam kategori "${nama}".</div>`);
      setHTML('resultInfo', '0 artikel ditemukan');
    }
  } catch {
    setHTML('articleList', '<div class="no-result">⚠ Gagal memuat artikel.</div>');
  }
}

function renderArtikelList(items) {
  if (!items.length) {
    setHTML('articleList', '<div class="no-result">📭 Belum ada artikel tersedia.</div>');
    setHTML('resultInfo', '0 artikel ditemukan');
    return;
  }
  setHTML('resultInfo', `${items.length} artikel`);
  document.getElementById('articleList').innerHTML = items.map((a, i) => `
    <div class="article-card fade-up" style="animation-delay:${i * 0.05}s">
      ${a.gambar_utama ? `<img src="${API_BASE.replace('/api','')}/uploads/${esc(a.gambar_utama)}" 
        alt="${esc(a.judul)}" 
        style="width:100%;height:180px;object-fit:cover;border-radius:var(--radius-md);margin-bottom:12px;">` : ''}
      <div class="article-meta">
        <span class="badge-cat">${esc(a.kategori_nama || 'Umum')}</span>
        <span class="article-date">${formatDate(a.dibuat)}</span>
      </div>
      <a class="article-title" href="artikel.html?slug=${esc(a.slug)}">${esc(a.judul)}</a>
      <div class="article-author">
        <div style="display:flex;align-items:center;gap:8px;">
          <div style="width:28px;height:28px;border-radius:50%;background:var(--accent-light);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;overflow:hidden;flex-shrink:0;">
            ${a.penulis_foto
              ? `<img src="${API_BASE.replace('/api','')}/uploads/${esc(a.penulis_foto)}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />`
              : initials(a.penulis_nama || '?')}
          </div>
          <span>Oleh <span onclick="doSearch('${esc(a.penulis_nama || '')}','penulis')" style="cursor:pointer;color:var(--accent);">${esc(a.penulis_nama || 'Anonim')}</span></span>
        </div>
      </div>    
      <p class="article-excerpt">${esc(truncate(a.ringkasan || '', 180))}</p>
      <div class="article-footer">
        <div class="tags">
          ${(a.tags || []).map(t => `<span class="tag" onclick="searchByTag('${esc(t.nama)}')">${esc(t.nama)}</span>`).join('')}
        </div>
        <div class="card-actions">
          <button class="act-btn ${isSaved(a.id) ? 'saved' : ''}"
            onclick="toggleSave(this,${a.id})">
            ${isSaved(a.id) ? '✓ Disimpan' : '+ Simpan'}
          </button>
        </div>
      </div>
    </div>`).join('');
}

/* ── Load Hasil Pencarian ── */
async function loadHasil(q, filter) {
  filter = filter || _filterType;
  const infoEl = document.getElementById('resultInfo');
  if (infoEl) infoEl.textContent = `Mencari "${q}"…`;
  setHTML('articleList', skeletonCards(3));
  try {
    const ql = q ? q.toLowerCase() : '';

    const params = new URLSearchParams({ page: 1, per_page: 100 });

    const res  = await fetch(`${API_BASE}/artikel/index.php?${params}`);
    const data = await res.json();
    if (data.status === 'ok') {
      let items = data.data.items || [];

      // ── Filter berdasarkan tab ──
      if (ql) {
        if (filter === 'tag') {
          items = items.filter(a => (a.tags || []).some(t => t.nama.toLowerCase().includes(ql)));
        } else if (filter === 'penulis') {
          items = items.filter(a => (a.penulis_nama || '').toLowerCase().includes(ql));
        } else if (filter === 'judul') {
          items = items.filter(a => a.judul.toLowerCase().includes(ql));
        } else {
          // filter 'all' — cari di semua kolom
          items = items.filter(a =>
            a.judul.toLowerCase().includes(ql) ||
            (a.ringkasan || '').toLowerCase().includes(ql) ||
            (a.penulis_nama || '').toLowerCase().includes(ql) ||
            (a.tags || []).some(t => t.nama.toLowerCase().includes(ql))
          );
        }
      }

      // ── Sorting berdasarkan dropdown ──
      if (_sortMode === 'terbaru') {
        items.sort((a, b) => new Date(b.dibuat) - new Date(a.dibuat));
      } else if (_sortMode === 'terlama') {
        items.sort((a, b) => new Date(a.dibuat) - new Date(b.dibuat));
      }

      if (infoEl) infoEl.textContent = `${items.length} artikel ditemukan`;

      if (items.length === 0) {
        setHTML('articleList', '<div class="no-result">💬 Belum ada artikel tersedia.</div>');
      } else {
        renderArtikelList(items);
      }
      renderPagination(data.data.total_pages, data.data.total);
    }
  } catch {
    setHTML('articleList', '<div class="no-result">⚠ Gagal memuat hasil pencarian.</div>');
  }
}

/* ── Pagination ── */
function renderPagination(totalPages, total) {
  const el = document.getElementById('pagination');
  if (!el || totalPages <= 1) { if (el) el.innerHTML = ''; return; }
  let html = '';
  if (_currentPage > 1) html += `<button class="page-btn" onclick="goPage(${_currentPage-1})">‹ Prev</button>`;
  for (let i = 1; i <= Math.min(totalPages, 7); i++) {
    html += `<button class="page-btn ${i===_currentPage?'active':''}" onclick="goPage(${i})">${i}</button>`;
  }
  if (_currentPage < totalPages) html += `<button class="page-btn" onclick="goPage(${_currentPage+1})">Next ›</button>`;
  el.innerHTML = html;
}
function goPage(p) {
  _currentPage = p;
  window.scrollTo({ top: 0, behavior: 'smooth' });
  const page = document.body.getAttribute('data-page');
  if (page === 'index') loadArtikel();
  else {
    const q = new URLSearchParams(location.search).get('q') || '';
    loadHasil(q);
  }
}

/* ── Sidebar: Kategori ── */
async function loadSidebarKategori() {
  try {
    const res  = await fetch(`${API_BASE}/kategori/index.php`);
    const data = await res.json();

    // Isi sidebar kategori
    const el = document.getElementById('sidebarCategories');
    if (el) {
      if (data.status === 'ok' && data.data.length) {
        el.innerHTML = data.data.map(k => `
          <div class="cat-item" onclick="filterByKategori('${esc(k.nama)}', ${k.id})">
            <span>${esc(k.nama)}</span>
          </div>`).join('');
      } else {
        el.innerHTML = '<div style="font-size:12px;color:var(--text-tertiary)">Belum ada kategori.</div>';
      }
    }

    // Isi filter tab dinamis
    const filterBar = document.getElementById('filterBar');
    if (filterBar && data.status === 'ok' && data.data.length) {
      data.data.forEach(k => {
        const btn = document.createElement('button');
        btn.className = 'filter-tab';
        btn.textContent = k.nama;
        btn.dataset.katId = k.id;
        btn.onclick = function() { setFilterTab(this, k.nama, k.id); };
        filterBar.appendChild(btn);
      });
    }
  } catch {}
}

function filterByKategori(nama, katId) {
  document.querySelectorAll('.filter-tab').forEach(t => {
    t.classList.toggle('active', t.textContent === nama);
  });
  _currentPage = 1;
  loadArtikelByKategori(katId, nama);
}

/* ── Sidebar: Quote ── */
const QUOTES = [
  { text: 'Ilmu pengetahuan adalah cahaya yang menerangi jalan kebijaksanaan.', src: '— Pepatah' },
  { text: 'Membaca adalah jendela dunia yang selalu terbuka.', src: '— Anonym' },
  { text: 'Berbagi pengetahuan adalah cara terbaik untuk mengabadikannya.', src: '— Anonym' },
  { text: 'Setiap artikel yang kamu baca adalah langkah menuju pemahaman baru.', src: '— Lensa Ilmu' },
];
function loadQuote() {
  const el = document.getElementById('quoteBox');
  if (!el) return;
  const q = QUOTES[new Date().getDay() % QUOTES.length];
  el.innerHTML = `<div style="margin-bottom:6px;">"${q.text}"</div><div style="font-size:11px;color:var(--text-tertiary);margin-top:4px;">${q.src}</div>`;
}

/* ── Skeleton ── */
function skeletonCards(n) {
  return Array(n).fill(`
    <div class="article-card">
      <div class="skeleton" style="height:14px;width:30%;margin-bottom:10px;"></div>
      <div class="skeleton skel-title" style="width:85%;"></div>
      <div class="skeleton skel-title" style="width:60%;"></div>
      <div class="skeleton" style="height:13px;margin-top:8px;"></div>
      <div class="skeleton" style="height:13px;width:75%;"></div>
      <div class="skeleton" style="height:13px;width:55%;"></div>
    </div>`).join('');
}

/* ── Share & Copy ── */
function shareArticle(title, url) {
  if (navigator.share) {
    navigator.share({ title, url }).catch(() => {});
  } else {
    navigator.clipboard.writeText(url).then(() => showToastMsg('Tautan disalin!'));
  }
}
function copyLink() {
  navigator.clipboard.writeText(window.location.href).then(() => showToastMsg('Tautan disalin!'));
}
function showToastMsg(msg) {
  let t = document.getElementById('_toast');
  if (!t) {
    t = document.createElement('div');
    t.id = '_toast';
    Object.assign(t.style, {
      position:'fixed', bottom:'24px', right:'24px', zIndex:'9999',
      background:'var(--accent)', color:'#fff', padding:'10px 18px',
      borderRadius:'8px', fontSize:'13px', fontFamily:'var(--font-sans)',
      boxShadow:'0 4px 16px rgba(0,0,0,.15)', transition:'opacity .3s',
    });
    document.body.appendChild(t);
  }
  t.textContent = msg;
  t.style.opacity = '1';
  clearTimeout(t._t);
  t._t = setTimeout(() => { t.style.opacity = '0'; }, 2500);
}

/* ── INIT per page ── */
document.addEventListener('DOMContentLoaded', () => {
  initDarkMode();

  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) themeBtn.addEventListener('click', toggleTheme);

  const page = document.body.getAttribute('data-page');

  // ── Event listener search input ──
  const si = document.getElementById('heroSearchInput') || document.getElementById('searchInput');
  if (si) {
    si.addEventListener('keydown', e => {
      if (e.key === 'Enter') doSearch(si.value);
    });
  }

  if (page === 'index') {
    loadArtikel();
    loadSidebarKategori();
    loadQuote();
  }

  if (page === 'hasil') {
    const params = new URLSearchParams(location.search);
    const q      = params.get('q') || '';
    const filter = params.get('filter') || 'all';
    _filterType  = filter;

    // Set active tab berdasarkan filter di URL
    document.querySelectorAll('.filter-tab').forEach(t => {
      t.classList.toggle('active', t.getAttribute('data-filter') === filter);
    });

    // Set active chip
    document.querySelectorAll('.filter-chip').forEach(c => {
      c.classList.toggle('active', c.getAttribute('onclick')?.includes(`'${filter}'`));
    });
    // Isi search box
    const si = document.getElementById('heroSearchInput') || document.getElementById('searchInput');
    if (si) si.value = q;

    loadHasil(q, filter);
    loadSidebarKategori();
  }

  // ── Cek session untuk tombol header ──
  (async function checkSession() {
    try {
      const res  = await fetch(`${API_BASE}/../backend/api/auth/me.php`, { credentials: 'include' });
      const data = await res.json();
      if (data.status === 'ok') {
        const btn = document.querySelector('a.btn-primary[href*="login"]');
        if (btn) {
          btn.textContent = 'Dashboard';
          btn.href = `${location.origin}${location.pathname.split('/').slice(0,-1).join('/')}/backend/index.html`;
        }
      }
    } catch {}
  })();
});