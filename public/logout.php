<?php
// public/logout.php

// 1) Configuración y debug
require_once __DIR__ . '/../config/app.php';

// 2) Conexión PDO
require_once __DIR__ . '/../config/conexion.php';

// 3) Controlador
require_once __DIR__ . '/../app/controller/AuthController.php';

// 4) Ejecuta logout
$auth = new AuthController();
$auth->logout();
