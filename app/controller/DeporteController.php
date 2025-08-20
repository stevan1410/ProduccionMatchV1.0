<?php
// app/controller/DeporteController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Deporte.php';

header('Content-Type: application/json; charset=utf-8');

class DeporteController
{
    private PDO $pdo;
    public function __construct()
    {
        $this->pdo = Conexion::getPDO();
    }

    /** GET → lista de strings */
    public function index(): void
    {
        $items = (new Deporte($this->pdo))->getAll();
        echo json_encode($items);
    }
}

(new DeporteController())->index();
