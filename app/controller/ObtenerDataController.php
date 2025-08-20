<?php
// app/controller/ObtenerDataController.php

// 1) Silenciar notices/warnings para no contaminar el JSON
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 2) Sólo aceptamos GET
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        throw new Exception('Método no permitido. Use GET.');
    }

    // 3) Validar parámetro
    $cedula = trim($_GET['cedula'] ?? '');
    if ($cedula === '') {
        http_response_code(400);
        throw new Exception('Debe especificar una cédula.');
    }

    // 4) Buscar en la base de datos
    $pdo   = Conexion::getPDO();
    $model = new DetalleVisitante($pdo);
    $row   = $model->findByCedula($cedula);

    if (!$row) {
        http_response_code(404);
        throw new Exception("No se encontró visitante con cédula {$cedula}.");
    }

    // 5) Mapear sólo los campos que necesitas
    $data = [
        'id_detalle'       => (int)($row['id_detalle'] ?? 0),
        'cedula'           => $row['cedula']           ?? null,
        'nombre_completo'  => $row['nombre_completo']  ?? null,
        'cargo'            => $row['cargo']            ?? null,
        'ciudad'           => $row['ciudad']           ?? null,
        'nit'              => $row['nit']              ?? null,
        'empresa'          => $row['nombre_empresa']   ?? null,
        'deporte'          => $row['deporte']          ?? null,
        'como_llegara'     => $row['como_llegara']     ?? null,
        'tipo_usuario'     => $row['tipo_usuario']     ?? null,
        'canal_autorizado' => isset($row['canal_autorizado']) ? (bool)$row['canal_autorizado'] : null,
        'talla_camiseta'   => $row['talla_camiseta']   ?? null,
        'correo'           => $row['correo']           ?? null,
        'celular'          => $row['celular']          ?? null,
        'origen'           => $row['origen']           ?? null,
    ];

    // 6) Devolvemos el JSON limpio
    echo json_encode([
        'success' => true,
        'data'    => $data
    ]);

} catch (Exception $e) {
    // Cualquier error cae aquí
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
