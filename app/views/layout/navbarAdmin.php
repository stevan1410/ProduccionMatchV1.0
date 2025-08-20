<?php
// 1) Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2) Incluir la nueva clase de conexión
require_once dirname(__DIR__, 3) . '/config/Conexion.php';
$pdo = Conexion::getPDO('ejecutivo');

// 3) Obtener el rol del usuario
$idRol = $_SESSION['rol'] ?? null;
$rolName = 'Usuario';

if ($idRol) {
    try {
        $stmt = $pdo->prepare("SELECT rol FROM roles WHERE id_rol = ?");
        $stmt->execute([$idRol]);
        if ($nombre = $stmt->fetchColumn()) {
            $rolName = $nombre;
        }
    } catch (PDOException $e) {
        error_log("Navbar error: " . $e->getMessage());
    }
}

// 4) Calcular ruta base
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
?>
<nav class="flex justify-between items-center px-6 py-4 bg-[#0f172a] text-white shadow-md border-b border-indigo-600">
  <!-- Branding -->
  <div class="flex items-center gap-3">
    <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-8 h-8 object-contain" />
    <h1 class="text-lg font-semibold"><?= htmlspecialchars($title ?? 'Panel Evento - Match') ?></h1>
  </div>

  <!-- Usuario / Rol -->
  <div class="flex items-center gap-4">
    <span class="text-sm font-medium text-gray-200"><?= htmlspecialchars($rolName) ?></span>
    <div class="relative group">
      <button class="flex items-center gap-2 focus:outline-none">
        <img src="<?= $basePath ?>/static/images/account.png" class="w-9 h-9 rounded-full border-2 border-indigo-400" />
        <svg class="w-4 h-4 transition-transform group-hover:rotate-180" fill="currentColor" viewBox="0 0 20 20">
          <path d="M5.5 7l4.5 4 4.5-4H5.5z" />
        </svg>
      </button>
      <div class="absolute right-0 mt-2 w-44 bg-white text-gray-800 rounded-md shadow-lg opacity-0 group-hover:opacity-100 transition z-50">
        <a href="<?= $basePath ?>/logout.php" class="block px-4 py-2 hover:bg-gray-100">Cerrar sesión</a>
      </div>
    </div>
  </div>
</nav>
