<?php
// public/dashboardVentas.php

session_start();
// 1) Sólo Ejecutivos (rol 6)
if (!isset($_SESSION['id_user']) || (int)$_SESSION['rol'] !== 3) {
    header('Location: index.php?error=Acceso denegado');
    exit;
}

// 2) Carga helpers
require_once __DIR__ . '/../config/functions.php';

// 3) Título y módulo activo: home, generar, estados
$title  = 'Panel Ventas';
$modulo = $_GET['mod'] ?? 'home_ventas';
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

  <!-- Navbar para Ejecutivos -->
  <?php renderLayout('navbarVentas'); ?>

  <div class="flex flex-1">
    <!-- Sidebar para Ejecutivos -->
    <?php renderLayout('sidebarVentas'); ?>

    <!-- Contenido dinámico -->
    <main class="flex-1 p-6 animate__animated animate__fadeIn">
      <?php loadModule($modulo); ?>
    </main>
  </div>

</body>
</html>
