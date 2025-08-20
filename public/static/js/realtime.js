// public/static/js/realtime.js
(() => {
  // Evita re-inicializar si el script se incluye 2 veces
  if (window.__RT_INIT__) return;
  window.__RT_INIT__ = true;

  // ==== Config inyectada desde la vista/layout ====
  // Puedes definir en el navbar:
  //   window.WS_HOST = '10.20.1.132';
  //   window.WS_PORT = 3001;
  //   window.WS_PATH = '';           // o '/socket.io' si usas proxy inverso
  //   window.WS_PROTO = 'http';      // o 'https'
  //   window.SERVER_USER = 123;      // id numérico o string
  //   window.SESSION_ROLE = 'cartera';
  const HOST  = (window.WS_HOST  || (location.hostname || '127.0.0.1'));
  const PORT  = Number(window.WS_PORT || 3001);
  const PATH  = (window.WS_PATH  || '');                    // ej. '/socket.io'
  const PROTO = (window.WS_PROTO || (location.protocol === 'https:' ? 'https' : 'http'));
  const USER  = (window.SERVER_USER ?? null);               // puede ser 0/null
  const ROLE  = (window.SESSION_ROLE || 'anon');

  if (!USER) {
    console.warn('[realtime] SERVER_USER vacío: se conectará como anónimo (sin room de usuario).');
  }

  // ==== Socket único (singleton) ====
  // Usa la librería de socket.io ya cargada en el navbar
  let socket;
  if (PATH) {
    // Modo proxy inverso (recomendado para HTTPS / intranet): ruta relativa
    console.log('[realtime] conectando por proxy:', { path: PATH });
    socket = io('/', {
      path: PATH,
      transports: ['websocket', 'polling'],   // fallback si WS está bloqueado
      withCredentials: true,
      auth: { userId: USER, role: ROLE }
    });
  } else {
    // Conexión directa al puerto del WS
    const url = `${PROTO}://${HOST}:${PORT}`;
    console.log('[realtime] conectando directo:', url);
    socket = io(url, {
      transports: ['websocket', 'polling'],
      withCredentials: true,
      auth: { userId: USER, role: ROLE }
    });
  }

  // Exponer para depuración manual
  window.__RT_SOCKET__ = socket;

  socket.on('connect', () => {
    console.log('[realtime] conectado, id=', socket.id, 'user=', USER, 'role=', ROLE);
  });
  socket.on('connect_error', (err) => {
    console.error('[realtime] connect_error:', err?.message || err, err);
  });
  socket.on('disconnect', (r) => console.log('[realtime] disconnect:', r));

  // ====== De-dupe simple de eventos ======
  const recent = new Set();
  const keepMs = 8000;
  function skipIfSeen(key) {
    if (recent.has(key)) return true;
    recent.add(key);
    setTimeout(() => recent.delete(key), keepMs);
    return false;
  }

  // ====== UI helpers (campana) ======
  const $badge = document.getElementById('bellBadge');
  const $menu  = document.getElementById('bellMenu');
  const $list  = document.getElementById('notifList');
  const $btn   = document.getElementById('bellBtn');
  const $clear = document.getElementById('clearNotifs');

  const state = { count: 0 };
  function addNotif({ title, body, ts }) {
    if (!$list) return;
    const li = document.createElement('li');
    li.className = 'px-3 py-2 text-sm';
    const when = ts ? new Date(ts * 1000).toLocaleString() : '';
    li.innerHTML = `
      <div class="font-medium text-[#024014]">${escapeHtml(title || 'Notificación')}</div>
      <div class="text-gray-600">${escapeHtml(body || '')}</div>
      <div class="text-xs text-gray-400 mt-1">${escapeHtml(when)}</div>`;
    $list.prepend(li);
    state.count++;
    if ($badge) {
      $badge.textContent = String(state.count);
      $badge.classList.remove('hidden');
    }
  }
  function escapeHtml(s){ return String(s).replace(/[&<>"']/g,c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;', "'":'&#039;' }[c])); }

  // Toggle del menú
  $btn?.addEventListener('click', () => $menu?.classList.toggle('hidden'));
  $clear?.addEventListener('click', () => {
    if ($list) $list.innerHTML = '';
    state.count = 0;
    $badge?.classList.add('hidden');
  });

  // ====== LISTENERS (idempotentes) ======
  socket.off('notify:oc_created');
  socket.off('notify:oc_status');

  socket.on('notify:oc_created', (p = {}) => {
    const key = `oc_created:${p.ocId}:${p.ts || ''}`;
    if (skipIfSeen(key)) return;
    console.log('[WS] notify:oc_created', p);
    addNotif({
      title: p.title || `Nueva OC #${p.ocId}`,
      body:  p.body  || '',
      ts:    Math.floor((p.ts || Date.now()) / 1000)
    });
  });

  socket.on('notify:oc_status', (p = {}) => {
    const key = `oc_status:${p.ocId}:${p.newStatus}:${p.ts || ''}`;
    if (skipIfSeen(key)) return;
    console.log('[WS] notify:oc_status', p);
    addNotif({
      title: `OC #${p.ocId} actualizada`,
      body:  `Estado: ${p.newStatus}${p.nota ? ' · ' + p.nota : ''}`,
      ts:    Math.floor((p.ts || Date.now()) / 1000)
    });
  });
})();
