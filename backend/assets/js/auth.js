// ── API Base ──
const API = (() => {
  if (location.protocol === 'file:') return '../../api';
  const p          = location.pathname;
  const backendIdx = p.indexOf('/backend/');
  if (backendIdx !== -1) return location.origin + p.substring(0, backendIdx) + '/api';
  const parts = p.split('/').filter(Boolean);
  return location.origin + (parts[0] ? '/' + parts[0] : '') + '/api';
})();

// ── Redirect ke Login ──
function redirectLogin() {
  const backendIdx = location.pathname.indexOf('/backend/');
  if (backendIdx !== -1) {
    window.location.replace(
      location.origin + location.pathname.substring(0, backendIdx) + '/backend/login.html'
    );
  } else {
    const parts = location.pathname.split('/').filter(Boolean);
    window.location.replace(
      location.origin + (parts[0] ? '/' + parts[0] : '') + '/backend/login.html'
    );
  }
}

// ── Helpers ──
function esc(s = '') {
  return String(s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function fmt(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric'
  });
}

function showAlert(id, msg, type = 'error') {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = `alert alert-${type} show`;
  el.textContent = msg;
}

function hideAlert(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.remove('show');
  el.textContent = '';
}

function showToast(msg, type = 'success') {
  let t = document.getElementById('_adminToast');
  if (!t) {
    t = document.createElement('div');
    t.id = '_adminToast';
    Object.assign(t.style, {
      position    : 'fixed',
      bottom      : '24px',
      right       : '24px',
      zIndex      : '9999',
      padding     : '10px 18px',
      borderRadius: '8px',
      fontSize    : '13px',
      fontFamily  : 'var(--font-sans)',
      boxShadow   : '0 4px 16px rgba(0,0,0,.2)',
      transition  : 'opacity .3s',
      color       : '#fff',
      maxWidth    : '320px',
      lineHeight  : '1.5',
    });
    document.body.appendChild(t);
  }
  t.style.background = type === 'error' ? '#dc2626' : '#16a34a';
  t.textContent  = msg;
  t.style.opacity = '1';
  clearTimeout(t._t);
  t._t = setTimeout(() => { t.style.opacity = '0'; }, 2800);
}

function confirmDelete(msg = 'Yakin ingin menghapus?') {
  return window.confirm(msg);
}

// ── Dark Mode ──
function toggleTheme() {
  const cur  = document.documentElement.getAttribute('data-theme') || 'light';
  const next = cur === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('wb_admin_theme', next);
  const btn = document.getElementById('themeToggle');
  if (btn) btn.textContent = next === 'dark' ? '☀ Terang' : '☾ Gelap';
}

function _initAdminTheme() {
  const t = localStorage.getItem('wb_admin_theme') || 'light';
  document.documentElement.setAttribute('data-theme', t);
  const btn = document.getElementById('themeToggle');
  if (btn) btn.textContent = t === 'dark' ? '☀ Terang' : '☾ Gelap';
}

// ── Auth Check ──
async function requireAuth(options = {}) {
  const { adminOnly = false } = options;
  _initAdminTheme();
  try {
    const res  = await fetch(`${API}/auth/check.php`, { credentials: 'include' });
    const data = await res.json();
    if (data.status === 'ok') {
      const user = data.data;

      if (adminOnly && user.role !== 'admin') {
        redirectLogin();
        return null;
      }

      const elNama   = document.getElementById('sidebarNama');
      const elRole   = document.getElementById('sidebarRoleBadge');
      const elAvatar = document.getElementById('sidebarAvatar');
      if (elNama) elNama.textContent = user.nama;
      if (elRole) {
        elRole.textContent = user.role === 'admin' ? '⚡ Admin' : '✏️ Editor';
        elRole.className   = `role-badge role-${user.role}`;
      }
      if (elAvatar) {
        if (user.foto) {
          elAvatar.innerHTML = `<img src="${API.replace('/api','')}/uploads/${user.foto}"
            style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />`;
        } else {
          elAvatar.textContent = (user.nama || '?').charAt(0).toUpperCase();
        }
      }

      if (user.role !== 'admin') {
        document.querySelectorAll('.admin-only').forEach(el => el.style.display = 'none');
      }

      return user;
    }
  } catch {}

  redirectLogin();
  return null;
}

// ── Logout ──
async function doLogout() {
  try {
    await fetch(`${API}/auth/logout.php`, { method: 'POST', credentials: 'include' });
  } catch {}
  redirectLogin();
}

// ── Sidebar Builder ──
function buildSidebar(activePage = '') {
  const afterBackend = (location.pathname.split('/backend/')[1] || '').replace(/^\//, '');
  const parts        = afterBackend.split('/').filter(Boolean);
  const depth        = parts.length > 1 ? parts.length - 1 : 0;
  const prefix       = depth > 0 ? '../'.repeat(depth) : '';

  return `
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
  <nav class="sidebar" id="mainSidebar">
    <div class="sidebar-brand">Lensa<span></span>Ilmu</div>
    <div class="sidebar-user">
      <div style="display:flex;align-items:center;gap:10px;">
        <div id="sidebarAvatar" style="
          width:40px;height:40px;border-radius:50%;
          background:var(--accent-light);color:var(--accent);
          display:flex;align-items:center;justify-content:center;
          font-weight:700;font-size:15px;flex-shrink:0;overflow:hidden;
        ">—</div>
        <div>
          <strong id="sidebarNama" style="display:block;">—</strong>
          <span id="sidebarRoleBadge" class="role-badge">—</span>
        </div>
      </div>
    </div>
    <div class="sidebar-nav">
      <a class="nav-link ${activePage==='dashboard'?'active':''}"
         href="${prefix}index.html">📊 Dashboard</a>

      <a class="nav-link ${activePage==='profil'?'active':''}"
        href="${prefix}profil.html">👤 Profil Saya</a>

      <div class="nav-sep">Konten</div>
      <a class="nav-link ${activePage==='artikel'?'active':''}"
         href="${prefix}artikel/index.html">📄 Artikel</a>
      <a class="nav-link ${activePage==='artikel-tambah'?'active':''}"
         href="${prefix}artikel/tambah.html">✏️ Tulis Artikel</a>

      <div class="nav-sep admin-only">Master Data</div>
      <a class="nav-link admin-only ${activePage==='kategori'?'active':''}"
         href="${prefix}kategori/index.html">🗂 Kategori</a>
      <a class="nav-link admin-only ${activePage==='tag'?'active':''}"
         href="${prefix}tag/index.html">🏷 Tag</a>

      <div class="nav-sep admin-only">Moderasi</div>
      <a class="nav-link admin-only ${activePage==='komentar'?'active':''}"
         href="${prefix}komentar/index.html">💬 Komentar</a>

      <div class="nav-sep admin-only">Admin</div>
      <a class="nav-link admin-only ${activePage==='pengguna'?'active':''}"
         href="${prefix}pengguna/index.html">👤 Pengguna</a>
    </div>
    <div class="sidebar-footer">
      <a href="${prefix}../index.html" class="btn-back">← Lihat Blog</a>
      <button onclick="doLogout()" class="btn-logout">Keluar</button>
    </div>
  </nav>`;
}

// ── Sidebar Mobile Toggle ──
function openSidebar() {
  document.getElementById('mainSidebar')?.classList.add('open');
  document.getElementById('sidebarOverlay')?.classList.add('show');
}
function closeSidebar() {
  document.getElementById('mainSidebar')?.classList.remove('open');
  document.getElementById('sidebarOverlay')?.classList.remove('show');
}

// ── Loading State Helper ──
function btnLoading(btnId, text = 'Menyimpan…') {
  const btn = document.getElementById(btnId);
  if (!btn) return;
  btn.disabled = true;
  btn._origText = btn.textContent;
  btn.textContent = text;
}
function btnReset(btnId) {
  const btn = document.getElementById(btnId);
  if (!btn) return;
  btn.disabled = false;
  btn.textContent = btn._origText || 'Simpan';
}