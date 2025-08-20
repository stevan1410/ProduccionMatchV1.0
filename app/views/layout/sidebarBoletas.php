<?php
// app/views/layouts/sidebarBoletas.php

// 1) Módulo activo: inicio, aprobaciones u ordenes u imprimir
$mod = $_GET['mod'] ?? 'inicio';

// 2) basePath igual que navbar
$basePath = rtrim(
    str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);
?>
<aside class="hidden md:flex flex-col justify-between bg-[#0f172a] text-white w-64 min-h-screen shadow-md">
  <div class="p-6">
    <div class="text-center mb-8">
      <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-24 mx-auto" />
    </div>

    <nav class="space-y-2">
      <!-- Inicio -->
      <a href="<?= $basePath ?>/dashboardBoletas.php?mod=inicio"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition
                <?= $mod==='inicio'
                     ? 'bg-indigo-600 text-white font-semibold'
                     : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-home"></i>
        <span>Inicio</span>
      </a>

      <!-- Órdenes de Compra -->
      <a href="<?= $basePath ?>/dashboardBoletas.php?mod=ordenes"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition
                <?= $mod==='ordenes'
                     ? 'bg-indigo-600 text-white font-semibold'
                     : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-shopping-cart"></i>
        <span>Órdenes de Compra</span>
      </a>

      <!-- Imprimir Boletas -->
      <a href="<?= $basePath ?>/dashboardBoletas.php?mod=imprimir"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition
         
                <?= $mod==='imprimir'
                     ? 'bg-indigo-600 text-white font-semibold'
                     : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-print"></i>
        <span>Imprimir Boletas</span>
      </a>
    </nav>
  </div>

  <div class="p-4 border-t border-gray-700 text-sm text-center text-gray-400">
    <span>© <?= date('Y') ?> MPS</span>
  </div>
</aside>
