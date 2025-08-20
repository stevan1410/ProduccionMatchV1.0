<?php
require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/listaroc.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    $pdo = Conexion::getPDO('ejecutivo');

    // 1) Intentar obtener el NOMBRE del ejecutivo desde la sesión
    $ejecutivo =
        $_SESSION['ejecutivo'] ??
        $_SESSION['nombreperfil'] ??
        ($_SESSION['usuario']['nombreperfil'] ?? null);

    // 2) Si solo tienes el login (user), buscar su nombre en Usuarios.nombreperfil
    if (!$ejecutivo) {
        $login = $_SESSION['user'] ?? $_SESSION['username'] ?? ($_SESSION['usuario']['user'] ?? null);
        if ($login) {
            $st = $pdo->prepare("SELECT nombreperfil FROM Usuarios WHERE user = :u LIMIT 1");
            $st->execute([':u' => $login]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['nombreperfil'])) {
                $ejecutivo = $row['nombreperfil'];
            } else {
                // como último recurso, usar el login tal cual (por si coincide con Orden_compra.ejecutivo)
                $ejecutivo = $login;
            }
        }
    }

    if (!$ejecutivo) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No autenticado.']);
        exit;
    }

    $model = new ListarOC($pdo);

    // combo de estados
    if (isset($_GET['estados'])) {
        $estados = $model->listarEstadosUsuario($ejecutivo);
        echo json_encode(['success' => true, 'data' => $estados]);
        exit;
    }

    // observaciones para modal
    if (isset($_GET['observaciones'])) {
        $idOc = (int)$_GET['observaciones'];
        // verificación de propiedad
        $chk = $pdo->prepare("SELECT 1 FROM Orden_compra WHERE id_oc = :id AND ejecutivo = :ej LIMIT 1");
        $chk->execute([':id' => $idOc, ':ej' => $ejecutivo]);
        if (!$chk->fetchColumn()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            exit;
        }
        $data = $model->obtenerObservacionesPorOC($idOc);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    // listado
    $page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : (isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1);
    $pageSize = isset($_GET['pageSize']) ? max(1, (int)$_GET['pageSize']) : 10;
    $filters  = [
        'estado' => isset($_GET['estado']) ? trim((string)$_GET['estado']) : '',
        'orden'  => isset($_GET['orden'])  ? trim((string)$_GET['orden'])  : '',
    ];

    $res = $model->listarPorUsuario($ejecutivo, $filters, $page, $pageSize);

    echo json_encode([
        'success'       => true,
        'items'         => $res['items'],
        'total_paginas' => $res['total_paginas'],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
