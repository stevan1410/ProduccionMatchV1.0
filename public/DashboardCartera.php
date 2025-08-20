<?php
// public/dashboardCartera.php
session_start();

// ✅ Verifica rol: sólo usuarios de Cartera (rol 2)
if (!isset($_SESSION['id_user']) || (int)$_SESSION['rol'] !== 2) {
    header('Location: index.php?error=Acceso denegado');
    exit;
}

// ✅ Helpers y configuración
require_once __DIR__ . '/../config/functions.php';

// ✅ Título y módulo dinámico
$title = 'Panel Cartera';
$mod   = $_GET['mod'] ?? 'homecartera';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen flex flex-col">

  <!-- ✅ Navbar de Cartera -->
  <?php renderLayout('navbarCartera'); ?>

  <div class="flex flex-1">
    <!-- ✅ Sidebar de Cartera -->
    <?php renderLayout('sidebarCartera'); ?>

    <!-- ✅ Contenido principal -->
    <main class="flex-1 p-6 animate__animated animate__fadeIn">
      <?php loadModule($mod); ?>
    </main>
  </div>

</body>
</html>
