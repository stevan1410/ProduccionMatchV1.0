<?php
// app/controller/ClienteMetodoPagoController.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $nit = trim($_GET['nit'] ?? '');
    if ($nit === '') {
        throw new RuntimeException('Falta NIT.');
    }

    $pdo = Conexion::getPDO();
    $st  = $pdo->prepare("SELECT metodo_pago FROM clientes WHERE nit = :nit LIMIT 1");
    $st->execute([':nit' => $nit]);
    $metodo = $st->fetchColumn();

    echo json_encode([
        'success'      => true,
        // lo devolvemos en minúsculas para que coincida con la lógica del front
        'metodo_pago'  => $metodo !== false && $metodo !== null ? strtolower((string)$metodo) : null
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
