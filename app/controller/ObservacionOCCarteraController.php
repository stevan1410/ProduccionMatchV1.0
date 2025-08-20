<?php
// app/controller/ObservacionOCCarteraController.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/ObservacionOC.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    // Cartera usa el perfil "admin"
    $pdo   = Conexion::getPDO('admin');
    $model = new ObservacionOC($pdo);

    // Resuelve el nombre a firmar (similar a ventas)
    $usuarioFirma =
        $_SESSION['cartera'] ??
        $_SESSION['nombreperfil'] ??
        ($_SESSION['usuario']['nombreperfil'] ?? null);

    if (!$usuarioFirma) {
        $login = $_SESSION['user'] ?? $_SESSION['username'] ?? ($_SESSION['usuario']['user'] ?? null);
        if ($login) {
            $st = $pdo->prepare("SELECT nombreperfil FROM Usuarios WHERE user = :u LIMIT 1");
            $st->execute([':u' => $login]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            $usuarioFirma = $row['nombreperfil'] ?? $login;
        }
    }

    if (!$usuarioFirma) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No autenticado.']);
        exit;
    }

    // ---- GET: listar observaciones por OC (cartera ve cualquier OC) ----
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $idOc = isset($_GET['id_oc']) ? (int)$_GET['id_oc'] : 0;
        if ($idOc <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID de orden inválido.']);
            exit;
        }

        $data = $model->listarPorOC($idOc);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // ---- POST: crear observación firmada por cartera ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $idOc       = isset($_POST['id_oc']) ? (int)$_POST['id_oc'] : 0;
        $comentario = trim((string)($_POST['comentario'] ?? ''));

        if ($idOc <= 0 || $comentario === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
            exit;
        }

        $idObs = $model->crearParaOC($idOc, (string)$usuarioFirma, $comentario, 'cartera');

        echo json_encode(['success' => true, 'id_observacion' => $idObs]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
