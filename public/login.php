<?php
// public/login.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 1) Incluimos primero el modo debug
require_once __DIR__ . '/../config/app.php';

// 2) Ahora ya podemos usar APP_DEBUG
// (opcional) chequeo de existencia en modo debug
if (APP_DEBUG) {
    $ctrlPath = __DIR__ . '/../app/controller/AuthController.php';
    if (! file_exists($ctrlPath)) {
        die("DEBUG: No encuentro AuthController en $ctrlPath");
    }
}

// 3) Conexión a BD
require_once __DIR__ . '/../config/conexion.php';

// 4) Cargamos el controlador
require_once __DIR__ . '/../app/controller/AuthController.php';

// 5) Disparamos el login
$auth = new AuthController();
$auth->login();
