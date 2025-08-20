<?php
// app/controller/IngresosController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Ingresos.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo   = Conexion::getPDO();
    $model = new Ingresos($pdo);

    echo json_encode([
        'success'            => true,
        'totalAsistentes'    => $model->getTotalAsistentes(),
        'visitantesNuevos'   => $model->getVisitantesNuevos(),
        'visitantesAntiguos' => $model->getVisitantesAntiguos(),
        'asistentesPorHora'  => $model->getAsistentesPorHora()
    ]);
} catch (Exception $e) {
    // NO enviamos status 500, devolvemos JSON con éxito=false
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar KPIs.',
        'error'   => $e->getMessage()
    ]);
}
