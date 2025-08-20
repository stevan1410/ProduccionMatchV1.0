<?php
// app/controller/ProductoController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Producto.php';

header('Content-Type: application/json; charset=utf-8');

class ProductoController
{
    private PDO $pdo;
    private Producto $model;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO();
        $this->model = new Producto($this->pdo);
    }

    /** GET → { success, data:{ sku,marca,nombre,valor_unitario }, message? } */
    public function index(): void
    {
        $sku = trim($_GET['sku'] ?? '');
        if ($sku === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Parámetro sku es requerido'
            ]);
            return;
        }

        $prod = $this->model->findBySku($sku);
        if (!$prod) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => "Producto con SKU {$sku} no encontrado"
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'data'    => $prod
        ]);
    }
}

// dispatcher
$ctrl = new ProductoController();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
}
