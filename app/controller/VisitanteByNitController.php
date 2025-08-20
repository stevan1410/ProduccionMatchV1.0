<?php
// app/controller/VisitanteByNitController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

class VisitanteByNitController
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
            echo json_encode(['success'=>false,'message'=>'NIT requerido']);
            return;
        }

        $items = $this->model->getByNit($nit);
        echo json_encode([
          'success' => true,
          'data'    => $items
        ]);
    }
}

(new VisitanteByNitController())->index();
