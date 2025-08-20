<?php
// Define rutas base absolutas
define('LAYOUT_PATH', __DIR__ . '/../app/views/layout/');
define('MODULE_PATH', __DIR__ . '/../app/views/modules/');

/**
 * Cargar un layout como navbar o sidebar
 */
function renderLayout($name) {
  $file = LAYOUT_PATH . basename($name) . '.php';
  if (file_exists($file)) {
    include $file;
  } else {
    echo "<!-- Layout '$name' no encontrado -->";
  }
}

/**
 * Cargar un módulo de contenido
 */
function loadModule($name) {
  $file = MODULE_PATH . basename($name) . '.php';
  if (file_exists($file)) {
    include $file;
  } else {
    echo "<p class='text-red-400'>Módulo '$name' no encontrado.</p>";
  }
}
