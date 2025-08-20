<?php
// app/controller/CargarUsuariosController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        exit;
    }

    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
        throw new InvalidArgumentException('Payload inválido. Esperado {"rows":[...]}');
    }

    require_once __DIR__ . '/../../config/Conexion.php';
    require_once __DIR__ . '/../models/Helpers.php';
    require_once __DIR__ . '/../models/CargaUsuarios.php';

    $pdo = Conexion::getPDO('admin');
    $svc = new CargaUsuarios($pdo);

    $inserted = 0;
    $updated  = 0;
    $errors   = [];

    foreach ($data['rows'] as $i => $row) {
        try {
            $res = $svc->upsert($row);
            if (($res['status'] ?? '') === 'inserted') $inserted++;
            else $updated++;
        } catch (Throwable $e) {
            $errors[] = ['row' => $i + 2, 'error' => $e->getMessage()];
        }
    }

    echo json_encode([
        'success'  => count($errors) === 0,
        'imported' => $inserted + $updated,
        'inserted' => $inserted,
        'updated'  => $updated,
        'errors'   => $errors
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
