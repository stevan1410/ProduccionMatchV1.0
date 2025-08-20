<?php
// app/controller/CargarClientesController.php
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
    require_once __DIR__ . '/../models/CargaClientes.php';

    $pdo = Conexion::getPDO('admin'); // perfil con permisos de escritura
    $svc = new CargaClientes($pdo);

    // Precargar catálogo tipo_cliente desde el lote (evita FK)
    $tipos = array_map(fn($r) => $r['tipo_cliente'] ?? '', $data['rows']);
    $svc->ensureTipos($tipos);

    $inserted = 0;
    $updated  = 0;
    $errors   = [];

    foreach ($data['rows'] as $i => $row) {
        try {
            $status = $svc->upsertFromRow($row);
            if ($status === 'inserted') $inserted++;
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
        'errors'   => $errors,
    ]);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
