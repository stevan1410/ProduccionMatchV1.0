<?php
// app/controller/VisitantePorNitController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

class VisitantePorNitController
{
    private PDO $pdo;
    private DetalleVisitante $model;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO();
        $this->model = new DetalleVisitante($this->pdo);
    }

    public function index(): void
    {
        $nit = trim($_GET['nit'] ?? '');
        if ($nit === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Parámetro nit es requerido'
            ]);
            return;
        }

        try {
            $visitantes = $this->model->getByNit($nit);
            echo json_encode([
                'success' => true,
                'data'    => $visitantes
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error interno al buscar visitantes'
            ]);
        }
    }
}

// dispatcher
$ctrl = new VisitantePorNitController();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
}
