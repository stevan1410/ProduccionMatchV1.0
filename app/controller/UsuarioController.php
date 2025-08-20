<?php
require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/Usuario.php';

header('Content-Type: application/json');

$pdo = Conexion::getPDO('ejecutivo');

$user = trim($_POST['user'] ?? '');
$pws  = $_POST['pws'] ?? '';
$rol  = (int)($_POST['rol'] ?? 0);

if (!$user || !$pws || !$rol) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
    exit;
}

$usuarioModel = new Usuario($pdo);

if ($usuarioModel->findByUsername($user)) {
    echo json_encode(['success' => false, 'message' => 'El usuario ya existe.']);
    exit;
}


$hash = password_hash($pws, PASSWORD_DEFAULT);
$creado = $usuarioModel->create($user, $hash, $rol);

echo json_encode([
    'success' => $creado,
    'message' => $creado
        ? 'Usuario creado exitosamente.'
        : 'Error al crear el usuario.'
]);
