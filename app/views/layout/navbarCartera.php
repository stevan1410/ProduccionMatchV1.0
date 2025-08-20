<?php
// app/views/layout/navbarCartera.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__, 3) . '/config/Conexion.php';
$pdo = Conexion::getPDO('ejecutivo');

// Rol visible
$idRol   = $_SESSION['rol'] ?? null;
$rolName = 'Usuario';
if ($idRol) {
  $stmt = $pdo->prepare("SELECT rol FROM roles WHERE id_rol = :id");
  $stmt->execute([':id' => $idRol]);
  if ($r = $stmt->fetchColumn()) $rolName = $r;
}

// ID del usuario logueado (para WS)
$userId = $_SESSION['id_user'] ?? null;
if (!$userId) {
  $u = $_SESSION['user'] ?? null;
  if ($u) {
    $st = $pdo->prepare("SELECT id_user FROM Usuarios WHERE user=:u LIMIT 1");
    $st->execute([':u' => $u]);
    $userId = (int)$st->fetchColumn();
  }
}
$userId = (int)($userId ?: 0);

// base path público
$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');

// WS vars (clientes no deben ver 127.0.0.1)
$wsHost  = getenv('WS_HOST') ?: '10.20.1.132';
$wsPort  = (int)(getenv('WS_PORT') ?: (getenv('HTTP_PORT') ?: 3001));
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$wsProto = $isHttps ? 'https' : 'http';
$wsPath  = getenv('WS_PATH') ?: '';
?>
<nav class="flex justify-between items-center px-6 py-2 bg-[#0f172a] text-white shadow-md border-b border-indigo-600">
  <div class="flex items-center gap-3">
    <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-7 h-7 object-contain" />
    <h1 class="text-base font-semibold tracking-wide text-white"><?= htmlspecialchars($title ?? 'Panel Cartera') ?></h1>
  </div>

  <div class="flex items-center gap-5">
    <!-- Ícono notificaciones moderno -->
    <div class="relative">
      <button id="bellBtn" class="relative w-9 h-9 flex items-center justify-center rounded-md bg-indigo-600 hover:bg-indigo-500 focus:outline-none">
        <i class="fas fa-bell text-white text-lg"></i>
        <span id="bellBadge" class="hidden absolute -top-1.5 -right-1.5 text-xs bg-red-500 text-white rounded-full px-1.5 py-0.5">0</span>
      </button>

      <!-- Dropdown -->
      <div id="bellMenu" class="hidden absolute right-0 mt-2 w-72 bg-white text-gray-800 rounded-md shadow-lg z-50">
        <div class="px-4 py-2 border-b text-sm font-medium text-[#024014]">Notificaciones</div>
        <ul id="notifList" class="max-h-80 overflow-auto divide-y"></ul>
        <div class="px-4 py-2 border-t bg-gray-50 text-right">
          <button id="clearNotifs" class="text-sm text-indigo-700 hover:underline">Marcar todas como leídas</button>
        </div>
      </div>
    </div>

    <!-- Usuario / Rol -->
    <div class="flex items-center gap-3">
      <span class="text-sm text-gray-300"><?= htmlspecialchars($rolName) ?></span>
      <div class="relative group">
        <button class="flex items-center gap-1 focus:outline-none">
          <img src="<?= $basePath ?>/static/images/account.png" class="w-8 h-8 rounded-full border-2 border-indigo-400 object-cover" />
          <svg class="w-4 h-4 text-white transition-transform duration-300 group-hover:rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M5.5 7l4.5 4 4.5-4H5.5z" /></svg>
        </button>
        <div class="absolute right-0 mt-2 w-44 bg-white text-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition duration-200 z-50">
          <a href="<?= $basePath ?>/logout.php" class="block px-4 py-2 hover:bg-gray-100">Cerrar sesión</a>
        </div>
      </div>
    </div>
  </div>
</nav>

<!-- Inyecta variables para realtime.js -->
<script>
  window.WS_HOST      = <?= json_encode($wsHost) ?>;
  window.WS_PORT      = <?= json_encode($wsPort) ?>;
  window.WS_PROTO     = <?= json_encode($wsProto) ?>;
  window.WS_PATH      = <?= json_encode($wsPath) ?>;
  window.SERVER_USER  = <?= json_encode($userId) ?>;
  window.SESSION_ROLE = 'cartera';
</script>
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js" defer></script>
<script src="<?= $basePath ?>/static/js/realtime.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const list  = document.getElementById('notifList');
  const badge = document.getElementById('bellBadge');
  const clear = document.getElementById('clearNotifs');

  async function loadUnread(){
    try{
      const r = await fetch('../app/controller/NotificationController.php?action=unread');
      const j = await r.json();
      if (!j.success) return;

      const items = j.data || [];
      list.innerHTML = items.map(n => `
        <li class="px-4 py-2 text-sm">
          <div class="font-medium text-[#024014]">${escapeHtml(n.title)}</div>
          <div class="text-gray-600">${escapeHtml(n.body || '')}</div>
          <div class="text-xs text-gray-400 mt-1">${n.created_at || ''}</div>
        </li>
      `).join('');
      if (items.length){ badge.textContent = items.length; badge.classList.remove('hidden'); }
      else { badge.classList.add('hidden'); }
    }catch(e){ console.error(e); }
  }

  clear?.addEventListener('click', async () => {
    try{
      const r = await fetch('../app/controller/NotificationController.php?action=mark-all-read',{method:'POST'});
      const j = await r.json();
      if (j.success){
        list.innerHTML = '';
        badge.classList.add('hidden');
      }
    }catch(e){ console.error(e); }
  });

  function escapeHtml(s){ return String(s).replace(/[&<>"']/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;', "'":'&#039;' }[c])); }

  loadUnread();
});
</script>
