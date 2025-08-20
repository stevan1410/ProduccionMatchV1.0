<?php
// app/controller/PagoOrdenCompraController.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/PagoOrdenCompra.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    $pdo   = Conexion::getPDO('ejecutivo');
    $model = new PagoOrdenCompra($pdo);

    // Resolver nombre del ejecutivo autenticado (mismo criterio usado en otros controladores)
    $ejecutivo =
        $_SESSION['ejecutivo'] ??
        $_SESSION['nombreperfil'] ??
        ($_SESSION['usuario']['nombreperfil'] ?? null);

    if (!$ejecutivo) {
        $login = $_SESSION['user'] ?? $_SESSION['username'] ?? ($_SESSION['usuario']['user'] ?? null);
        if ($login) {
            $st = $pdo->prepare("SELECT nombreperfil FROM Usuarios WHERE user = :u LIMIT 1");
            $st->execute([':u' => $login]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            $ejecutivo = $row['nombreperfil'] ?? $login;
        }
    }

    if (!$ejecutivo) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No autenticado.']);
        exit;
    }

    // -------- GET: listar pagos de una OC --------
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $idOc = isset($_GET['id_oc']) ? (int)$_GET['id_oc'] : 0;
        if ($idOc <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID de OC inválido.']);
            exit;
        }
        if (!$model->existeOC($idOc)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'OC no encontrada.']);
            exit;
        }
        if (!$model->ocEsDelEjecutivo($idOc, $ejecutivo)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            exit;
        }

        $data = $model->listarPorOC($idOc);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // -------- POST: guardar pagos (reemplaza existentes) --------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $idOc = isset($_POST['id_oc']) ? (int)$_POST['id_oc'] : 0;
        $json = trim((string)($_POST['pagos_json'] ?? ''));
        $pagos = $json ? json_decode($json, true) : null;

        if ($idOc <= 0 || !is_array($pagos)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
            exit;
        }
        if (!$model->existeOC($idOc)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'OC no encontrada.']);
            exit;
        }
        if (!$model->ocEsDelEjecutivo($idOc, $ejecutivo)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            exit;
        }

        $ok = $model->guardarParaOC($idOc, $pagos);
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Pagos guardados.' : 'No se guardaron pagos.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
