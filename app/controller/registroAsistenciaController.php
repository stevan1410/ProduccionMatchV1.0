<?php
// app/controller/RegistroAsistenciaController.php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

class RegistroAsistenciaController
{
    private PDO $pdo;
    private bool $debug;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO();
        $this->debug = defined('APP_DEBUG') && APP_DEBUG;
    }

    public function store(): void
    {
        try {
            // Sólo POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                throw new Exception('Método no permitido');
            }

            // Leer JSON
            $raw   = file_get_contents('php://input');
            $input = json_decode($raw, true) ?: [];
            if (empty($input['cedula'])) {
                http_response_code(400);
                throw new Exception('Cédula faltante en payload');
            }
            $cedula = trim($input['cedula']);

            // 1) Buscar el detalle del visitante
            $visitorModel = new DetalleVisitante($this->pdo);
            $row = $visitorModel->findByCedula($cedula);
            if (!$row) {
                http_response_code(404);
                throw new Exception("No se encontró visitante con cédula {$cedula}");
            }
            $idDetalle = (int)($row['id_detalle'] ?? 0);

            // 1.5) Verificar si ya tiene asistencia
            $checkSql  = "SELECT COUNT(*) FROM registro_asistencia WHERE id_detalle = :id_detalle";
            $checkStmt = $this->pdo->prepare($checkSql);
            $checkStmt->execute([':id_detalle' => $idDetalle]);
            $count = (int)$checkStmt->fetchColumn();

            if ($count > 0) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => 'Asistencia ya registrada para esta persona.'
                ]);
                return;
            }

            // 2) Insertar en registro_asistencia
            $sql  = "INSERT INTO registro_asistencia (id_detalle, asistencia) VALUES (:id_detalle, 1)";
            $stmt = $this->pdo->prepare($sql);
            $ok   = $stmt->execute([':id_detalle' => $idDetalle]);

            if (!$ok) {
                $err = $stmt->errorInfo();
                http_response_code(500);
                throw new Exception("Error al insertar asistencia: [{$err[0]}] {$err[2]}");
            }

            // 3) Éxito
            echo json_encode([
                'success' => true,
                'message' => 'Asistencia registrada correctamente.'
            ]);

        } catch (Exception $e) {
            if (!headers_sent()) {
                http_response_code(http_response_code() ?: 500);
            }
            if ($this->debug) {
                error_log("[RegistroAsisCtrl][ERROR] " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al registrar asistencia.'
                ]);
            }
        }
    }
}

$ctrl = new RegistroAsistenciaController();
$ctrl->store();
