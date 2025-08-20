<?php
// app/controller/DeporteNombreController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Deporte.php';  // reutiliza el mismo modelo

header('Content-Type: application/json; charset=utf-8');

class DeporteNombreController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::getPDO();
    }

    /** GET → ["Atletismo","Billar","Bolos", …] */
    public function index(): void
    {
        $model = new Deporte($this->pdo);
        $names = $model->getAllNames();
        echo json_encode($names);
    }
}

// se dispara con GET ../app/controller/DeporteNombreController.php
(new DeporteNombreController())->index();
