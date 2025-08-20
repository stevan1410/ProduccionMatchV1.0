<?php
// app/controller/AsignarDeportesController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleRegistro.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido.');
    }

    $inp = json_decode(file_get_contents('php://input'), true);
    if (!is_array($inp) || empty($inp['id_registro']) || empty($inp['deportes']) || !is_array($inp['deportes'])) {
        throw new Exception('Parámetros inválidos.');
    }

    $pdo = Conexion::getPDO();
    $dr  = new DetalleRegistro($pdo);

    // Recorrer los deportes seleccionados y registrarlos
    foreach ($inp['deportes'] as $id_deporte) {
        $ok = $dr->create(
            (int)$id_deporte,
            (int)$inp['id_registro'],
            trim($inp['novedad'] ?? '')
        );
        if (!$ok) {
            throw new Exception("Error al asignar deporte {$id_deporte}.");
        }
    }

    echo json_encode(['success' => true, 'message' => 'Deportes asignados correctamente']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
