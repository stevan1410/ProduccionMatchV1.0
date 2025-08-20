<?php
// app/controller/SubmarcaController.php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Submarca.php';

header('Content-Type: application/json; charset=utf-8');

$pdo   = Conexion::getPDO();
$model = new Submarca($pdo);

if (isset($_GET['term'])) {
    // endpoint para autocomplete
    echo json_encode(
      $model->searchByName((string)$_GET['term'])
    );
} else {
    // listado completo
    echo json_encode($model->getAll());
}
