<?php
// app/controller/ObtenerPerfilController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Usuario.php';

header('Content-Type: application/json; charset=utf-8');
session_start();

class ObtenerPerfilController
{
    private PDO $pdo;
    private Usuario $model;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO();
        $this->model = new Usuario($this->pdo);
    }

    public function index(): void
    {
        // cambia aquí de user_id a id_user
        $userId = $_SESSION['id_user'] ?? null;

        if (!$userId) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'No hay usuario autenticado'
            ]);
            return;
        }

        $user = $this->model->findById((int)$userId);
        if (!$user) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => "Usuario con ID {$userId} no encontrado"
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'data'    => $user
        ]);
    }
}

// Dispatcher
$ctrl = new ObtenerPerfilController();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
}
