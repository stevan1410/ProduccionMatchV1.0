<?php
// app/controller/ObtenerRegistroController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/RegistroAsistencia.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $cedula = trim($_GET['cedula'] ?? '');
    if ($cedula === '') {
        throw new Exception('Debe especificar una cédula.');
    }

    $pdo = Conexion::getPDO();
    $dv  = new DetalleVisitante($pdo);
    $rv  = new RegistroAsistencia($pdo);

    $det = $dv->findByCedula($cedula);
    if (!$det) {
        throw new Exception("No existe visitante con cédula {$cedula}.");
    }
    $id_detalle = (int)$det['id_detalle'];

    $reg = $rv->findByDetalle($id_detalle);
    if (!$reg) {
        throw new Exception("Sin registro de asistencia para esta cédula.");
    }

    echo json_encode([
      'success' => true,
      'data'    => ['id_registro' => (int)$reg['id_registro']]
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
      'success' => false,
      'message' => $e->getMessage()
    ]);
}
