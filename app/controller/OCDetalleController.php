<?php
// app/controller/OCDetalleController.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Conexion.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = Conexion::getPDO('admin'); // o el perfil que uses para consultas

    $idOc = isset($_GET['id_oc']) ? (int)$_GET['id_oc'] : 0;
    if ($idOc <= 0) {
        http_response_code(422);
        echo json_encode(['success'=>false, 'message'=>'ID de OC inválido.']);
        exit;
    }

    // Encabezado OC
    $st = $pdo->prepare("
        SELECT
          oc.id_oc, DATE_FORMAT(oc.fecha, '%Y-%m-%d %H:%i') AS fecha,
          oc.nit, oc.ejecutivo, oc.comprador,
          oc.Valor_total_oc, oc.Valor_total_iva,
          oc.Moneda, oc.metodo_pago, oc.TRM,
          c.nombre_empresa AS cliente
        FROM orden_compra oc
        LEFT JOIN clientes c ON c.nit = oc.nit
        WHERE oc.id_oc = :id
        LIMIT 1
    ");
    $st->execute([':id'=>$idOc]);
    $oc = $st->fetch(PDO::FETCH_ASSOC);

    if (!$oc) {
        http_response_code(404);
        echo json_encode(['success'=>false, 'message'=>'OC no encontrada.']);
        exit;
    }

    // Ítems
    $st2 = $pdo->prepare("
        SELECT d.detalle_oc_id, d.sku, p.nombre,
               d.Total_producto, d.iva
        FROM detalle_oc d
        LEFT JOIN producto p ON p.sku = d.sku
        WHERE d.id_oc = :id
        ORDER BY d.detalle_oc_id ASC
    ");
    $st2->execute([':id'=>$idOc]);

    $items = [];
    while ($row = $st2->fetch(PDO::FETCH_ASSOC)) {
        $items[] = [
            'detalle_oc_id' => (int)$row['detalle_oc_id'],
            'sku'           => (string)$row['sku'],
            'nombre'        => (string)($row['nombre'] ?? ''),
            'Total_producto'=> (float)$row['Total_producto'],
            'iva'           => $row['iva'] !== null ? (float)$row['iva'] : null,
        ];
    }

    echo json_encode([
        'success'=>true,
        'data'=>[
            'oc'    => $oc,
            'items' => $items
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
