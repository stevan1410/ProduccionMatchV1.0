<?php
// public/index.php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/conexion.php';
// Apunta a “controller”, no “controllers”
require_once __DIR__ . '/../app/controller/AuthController.php';

$auth = new AuthController();
$auth->showLoginForm();
