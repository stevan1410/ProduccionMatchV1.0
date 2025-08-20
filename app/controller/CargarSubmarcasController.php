<?php
// app/controller/CargarSubmarcasController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success'=>false, 'message'=>'Método no permitido']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
        throw new InvalidArgumentException('Payload inválido. Esperado {"rows":[...]}');
    }

    require_once __DIR__ . '/../../config/Conexion.php';
    require_once __DIR__ . '/../models/Helpers.php';
    require_once __DIR__ . '/../models/CargaSubmarcas.php';

    $pdo = Conexion::getPDO('admin'); // perfil con escritura
    $svc = new CargaSubmarcas($pdo);

    $inserted = 0;
    $updated  = 0;
    $errors   = [];

    // (Opcional) precarga de catálogos: crea marcas/unidades del lote antes del upsert fila a fila
    $marcas  = [];
    $unidades= [];
    foreach ($data['rows'] as $r) {
        $marcas[]   = $r['marca']  ?? '';
        $unidades[] = $r['unidad'] ?? '';
    }
    $svc->ensureMarcas($marcas);
    $svc->ensureUnidades($unidades);

    foreach ($data['rows'] as $i => $row) {
        try {
            $nombre = Helpers::normalize($row['nombre'] ?? '');
            $marca  = Helpers::normalize($row['marca'] ?? '');
            $unidad = Helpers::normalize($row['unidad'] ?? '');

            if ($nombre === '' || $marca === '' || $unidad === '') {
                throw new InvalidArgumentException('Fila incompleta: nombre/marca/unidad requeridos.');
            }

            $status = $svc->upsert($nombre, $marca, $unidad);
            if ($status === 'inserted') $inserted++;
            else $updated++;

        } catch (Throwable $e) {
            $errors[] = [
                'row' => $i + 2, // +1 header, +1 base-cero
                'error' => $e->getMessage(),
            ];
        }
    }

    echo json_encode([
        'success'  => count($errors) === 0,
        'imported' => $inserted + $updated,
        'inserted' => $inserted,
        'updated'  => $updated,
        'errors'   => $errors,
    ]);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
