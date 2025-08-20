<?php
// app/controller/CargarProductosController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success'=>false, 'message'=>'Método no permitido']);
        exit;
    }

    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
        throw new InvalidArgumentException('Payload inválido. Esperado {"rows":[...]}');
    }

    require_once __DIR__ . '/../../config/Conexion.php';
    require_once __DIR__ . '/../models/Helpers.php';
    require_once __DIR__ . '/../models/CargaProductos.php';

    $pdo = Conexion::getPDO('admin');
    $svc = new CargaProductos($pdo);

    $inserted = 0;
    $updated  = 0;
    $errors   = [];

    foreach ($data['rows'] as $i => $row) {
        try {
            $status = $svc->upsertFromRow($row);
            if ($status === 'inserted') $inserted++;
            else $updated++;
        } catch (Throwable $e) {
            $errors[] = [
                'row'   => $i + 2,                 // +1 header, +1 base-cero
                'error' => $e->getMessage()
            ];
        }
    }

    echo json_encode([
  'success'  => true,                 // <- siempre true
  'partial'  => count($errors) > 0,   // <- bandera de parcial
  'imported' => $inserted + $updated,
  'inserted' => $inserted,
  'updated'  => $updated,
  'errors'   => $errors,
]);


} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
