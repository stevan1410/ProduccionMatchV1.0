<?php
// app/controller/CargarVisitantesController.php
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
    require_once __DIR__ . '/../models/CargaVisitantes.php';

    $pdo     = Conexion::getPDO('admin');
    $helpers = new Helpers($pdo);
    $svc     = new CargaVisitantes($pdo);

    $inserted = 0;
    $updated  = 0;
    $errors   = [];

    foreach ($data['rows'] as $i => $row) {
        try {
            // Resolver tipo_documento a nombre canónico del catálogo
            $docName = $helpers->resolveTipoDocumento($row['tipo_documento'] ?? '');
            if (!$docName) {
                throw new InvalidArgumentException('Tipo de documento inválido: ' . (string)($row['tipo_documento'] ?? ''));
            }
            $row['tipo_documento'] = $docName;

            // Deja que el modelo haga el resto (normalizaciones + upsert)
            $status = $svc->upsert($row);
            if ($status === 'inserted') $inserted++; else $updated++;

        } catch (Throwable $e) {
            $errors[] = [
                'row'   => $i + 2, // header + base 0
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
