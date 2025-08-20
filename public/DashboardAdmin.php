<?php 
// public/dashboardAdmin.php

session_start();

if (!isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['rol']) || (int)$_SESSION['rol'] !== 1) {
    header('Location: index.php?error=Acceso denegado');
    exit;
}

require_once __DIR__ . '/../config/functions.php';

$title  = 'Panel de Administración';
$modulo = $_GET['mod'] ?? 'crearUsuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <!-- Animaciones -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen flex flex-col">

  <!-- Navbar -->
  <?php renderLayout('navbarAdmin'); ?>

  <div class="flex flex-1">
    <!-- Sidebar -->
    <?php renderLayout('sidebarAdmin'); ?>

    <!-- Contenido principal -->
    <main class="flex-1 p-6 animate__animated animate__fadeIn">
      <?php loadModule($modulo); ?>
    </main>
  </div>

</body>
</html>
