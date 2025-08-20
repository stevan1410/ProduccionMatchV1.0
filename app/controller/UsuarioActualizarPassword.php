<?php
require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/Usuario.php';

header('Content-Type: application/json');

$pdo = Conexion::getPDO('ejecutivo');

$usuarioInput = trim($_POST['usuario'] ?? '');
$nuevaPass    = $_POST['nueva'] ?? '';

if (!$usuarioInput || !$nuevaPass) {
    echo json_encode([
        'success' => false,
        'message' => 'Usuario y nueva contraseña son obligatorios.'
    ]);
    exit;
}

$usuarioModel = new Usuario($pdo);
$usuarioData  = $usuarioModel->findByUsername($usuarioInput);

if (!$usuarioData) {
    echo json_encode([
        'success' => false,
        'message' => 'El usuario no existe.'
    ]);
    exit;
}

$hash = password_hash($nuevaPass, PASSWORD_DEFAULT);
$actualizado = $usuarioModel->updatePassword($usuarioInput, $hash);

echo json_encode([
    'success' => $actualizado,
    'message' => $actualizado
        ? '✅ Contraseña actualizada correctamente.'
        : '❌ No se pudo actualizar la contraseña.'
]);
