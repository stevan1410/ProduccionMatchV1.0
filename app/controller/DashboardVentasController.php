<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/OrdenCompra.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $usuario = $_GET['usuario'] ?? null;
    if (!$usuario) {
        throw new Exception('Parámetro usuario requerido');
    }

    $pdo = Conexion::getPDO();
    $ocModel = new OrdenCompra($pdo);
    $data = $ocModel->getDashboardData($usuario);

    echo json_encode([
        'success' => true,
        'data'    => $data
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
