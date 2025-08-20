<?php 
// app/views/layout/navbarVentas.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__, 3) . '/config/Conexion.php';
$pdo = Conexion::getPDO('ejecutivo');

// ---- Rol visible (solo UI) ----
$idRol   = $_SESSION['rol'] ?? null;
$rolName = 'Usuario';
if ($idRol) {
  $stmt = $pdo->prepare("SELECT rol FROM roles WHERE id_rol = :id");
  $stmt->execute([':id' => $idRol]);
  if ($r = $stmt->fetchColumn()) $rolName = $r;
}

// ---- Identidad WS: id_user numérico ----
$userId = $_SESSION['id_user'] ?? null;
if (!$userId) {
  $alias = trim((string)($_SESSION['user'] ?? '')); // p.ej. "ejecutivo1"
  if ($alias !== '') {
    $st = $pdo->prepare("SELECT id_user FROM Usuarios WHERE user = :u LIMIT 1");
    $st->execute([':u' => $alias]);
    $userId = (int)$st->fetchColumn();
  }
}
$userId = (int)($userId ?: 0);

// ---- Paths y WS ----
// basePath usado para recursos estáticos relativos
$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');

// IMPORTANTE: para clientes de la red, no uses 127.0.0.1
$wsHost   = getenv('WS_HOST') ?: '10.20.1.132';
$wsPort   = (int)(getenv('WS_PORT') ?: (getenv('HTTP_PORT') ?: 3001));

// Protocolo (si tu sitio está en HTTPS, cambia a 'https')
$isHttps  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$wsProto  = $isHttps ? 'https' : 'http';

// Si montas proxy inverso hacia /socket.io, define aquí la ruta; si no, déjalo vacío
$wsPath   = getenv('WS_PATH') ?: '';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

<nav class="flex justify-between items-center px-6 py-4 bg-[#0f172a] text-white shadow-md border-b border-indigo-600">
  <div class="flex items-center gap-3">
    <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-8 h-8 object-contain"/>
    <h1 class="text-lg font-semibold"><?= htmlspecialchars($title ?? 'Panel Ventas') ?></h1>
  </div>

  <div class="flex items-center gap-5">
    <!-- Campanita -->
    <div class="relative">
      <button id="bellBtn" class="relative p-2 rounded-full hover:bg-white/10" aria-label="Notificaciones">
        <i class="fa-regular fa-bell text-xl"></i>
        <span id="bellBadge" class="absolute -top-1 -right-1 text-[11px] bg-red-600 text-white min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center hidden">0</span>
      </button>
      <div id="bellMenu" class="hidden absolute right-0 mt-2 w-80 bg-white text-gray-800 rounded-md shadow-lg border border-gray-200 z-50 overflow-hidden">
        <div class="px-3 py-2 text-sm font-medium text-[#024014] bg-[#F8F6EB]">Notificaciones</div>
        <ul id="notifList" class="max-h-80 overflow-auto divide-y divide-gray-100"></ul>
        <div class="p-2 text-center">
          <button id="clearNotifs" class="text-xs text-gray-500 hover:text-gray-700">Limpiar</button>
        </div>
      </div>
    </div>

    <span class="text-sm font-medium text-gray-200"><?= htmlspecialchars($rolName) ?></span>
    <div class="relative group">
      <button class="flex items-center gap-2 focus:outline-none">
        <img src="<?= $basePath ?>/static/images/account.png" alt="User" class="w-9 h-9 rounded-full border-2 border-indigo-400 object-cover"/>
        <svg class="w-4 h-4 transition-transform group-hover:rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M5.5 7l4.5 4 4.5-4H5.5z" /></svg>
      </button>
      <div class="absolute right-0 mt-2 w-44 bg-white text-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition z-50">
        <a href="<?= $basePath ?>/logout.php" class="block px-4 py-2 hover:bg-gray-100">Cerrar sesión</a>
      </div>
    </div>
  </div>
</nav>

<!-- Variables para el cliente realtime -->
<script>
  window.WS_HOST      = <?= json_encode($wsHost) ?>;
  window.WS_PORT      = <?= json_encode($wsPort) ?>;
  window.WS_PROTO     = <?= json_encode($wsProto) ?>;  // 'http' o 'https'
  window.WS_PATH      = <?= json_encode($wsPath) ?>;   // ej. '/socket.io' si usas proxy
  window.SERVER_USER  = <?= json_encode($userId) ?>;   // id numérico
  window.SESSION_ROLE = 'ventas';                      // rol fijo para este navbar
</script>

<!-- CDN y cliente -->
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js" defer></script>
<script src="<?= $basePath ?>/static/js/realtime.js" defer></script>
