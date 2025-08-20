<?php
// app/controller/CarteraHomeController.php
declare(strict_types=1);

require_once __DIR__ . '/../models/CarteraHome.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $action = $_GET['action'] ?? 'kpis';
    $model  = new CarteraHome();

    switch ($action) {
        case 'kpis': {
            $kpis = $model->getKpis();
            echo json_encode(['success'=>true, 'data'=>$kpis], JSON_UNESCAPED_UNICODE);
            break;
        }

        case 'serie': {
            $desde = (int)($_GET['desde'] ?? 7);
            $hasta = (int)($_GET['hasta'] ?? 23);
            $serie = $model->getSerieAprobadoPorHora($desde, $hasta);
            echo json_encode(['success'=>true, 'data'=>$serie], JSON_UNESCAPED_UNICODE);
            break;
        }

        default:
            http_response_code(400);
            echo json_encode(['success'=>false, 'message'=>'Acción no soportada.']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
