<?php
// app/controller/OCListadoController.php
declare(strict_types=1);

require_once __DIR__ . '/../models/OCListado.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_REQUEST['action'] ?? 'list';

    if ($method === 'GET' && $action === 'list') {
        $page   = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $pp     = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 15;

        // Aquí NO forzamos filtro de estado: por defecto muestra TODOS
        $filtros = [
            'filtro_orden' => $_GET['filtro_orden'] ?? '',
            'nit'          => $_GET['nit'] ?? '',
            'estado'       => $_GET['estado'] ?? '',
            'orden'        => $_GET['orden'] ?? 'desc',
        ];

        $model = new OCListado();
        $data  = $model->listar($page, $pp, $filtros);

        echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Acción no soportada.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
