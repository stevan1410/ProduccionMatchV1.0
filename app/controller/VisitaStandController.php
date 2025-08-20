<?php
// app/controller/VisitaStandController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/VisitaStand.php';

try {
    $pdo = Conexion::getPDO();
    $model = new VisitaStand($pdo);

    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    $idUser = isset($_SESSION['id_user']) ? (int)$_SESSION['id_user'] : 0;
    if ($idUser <= 0) {
        throw new Exception('Sesión inválida. Inicia sesión nuevamente.');
    }

    // GET -> buscar por cédula
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $cedula = trim((string)($_GET['cedula'] ?? ''));
        if ($cedula === '') throw new Exception('Parámetro cedula requerido.');
        $visitante = $model->buscarPorCedula($cedula);
        if (!$visitante) {
            // decidimos mensaje claro: no existe detalle o no tiene registro_asistencia
            throw new Exception('No se encontró registro_asistencia para esa cédula (o no existe el visitante).');
        }
        $marcas = $model->marcasPorUsuario($idUser);

        echo json_encode([
            'success' => true,
            'visitante' => $visitante,          // incluye id_registro
            'marcas_usuario' => $marcas
        ]);
        exit;
    }

    // POST -> registrar visita (por cédula)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cedula = trim((string)($_POST['cedula'] ?? ''));
        if ($cedula === '') throw new Exception('cedula requerida');

        $visitante = $model->buscarPorCedula($cedula);
        if (!$visitante) {
            throw new Exception('No se encontró registro_asistencia para esa cédula (o no existe el visitante).');
        }

        $marcas = $model->marcasPorUsuario($idUser);
        if (empty($marcas)) {
            throw new Exception('Tu usuario no tiene submarcas activas, no se puede registrar visita.');
        }

        $resultado = $model->registrarVisita((int)$visitante['id_registro'], $marcas);

        echo json_encode([
            'success' => true,
            'resultado' => $resultado
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
