<?php
// app/controller/ObservacionOCController.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/ObservacionOC.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    $pdo   = Conexion::getPDO('ejecutivo');
    $model = new ObservacionOC($pdo);

    // Resolver nombre del ejecutivo (dueño de la OC)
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

    // ---- GET: listar observaciones por OC ----
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $idOc = isset($_GET['id_oc']) ? (int)$_GET['id_oc'] : 0;
        if ($idOc <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID de orden inválido.']);
            exit;
        }

        // Verificar propiedad de la OC
        $chk = $pdo->prepare("SELECT 1 FROM orden_compra WHERE id_oc = :id AND ejecutivo = :ej LIMIT 1");
        $chk->execute([':id' => $idOc, ':ej' => $ejecutivo]);
        if (!$chk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            exit;
        }

        $data = $model->listarPorOC($idOc);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // ---- POST: crear observación ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $idOc       = isset($_POST['id_oc']) ? (int)$_POST['id_oc'] : 0;
        $comentario = trim((string)($_POST['comentario'] ?? ''));
        $origen     = ($_POST['origen'] ?? 'ventas') === 'cartera' ? 'cartera' : 'ventas';

        if ($idOc <= 0 || $comentario === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
            exit;
        }

        // Verificar propiedad de la OC
        $chk = $pdo->prepare("SELECT 1 FROM orden_compra WHERE id_oc = :id AND ejecutivo = :ej LIMIT 1");
        $chk->execute([':id' => $idOc, ':ej' => $ejecutivo]);
        if (!$chk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            exit;
        }

        // Firmar con el nombre del usuario (sin tocar aprobaciones)
        $usuarioFirma =
            $_SESSION['nombreperfil'] ??
            $_SESSION['ejecutivo'] ??
            ($_SESSION['usuario']['nombreperfil'] ?? ($_SESSION['user'] ?? 'Ejecutivo'));

        $idObs = $model->crearParaOC($idOc, (string)$usuarioFirma, $comentario, $origen);

        echo json_encode(['success' => true, 'id_observacion' => $idObs]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
