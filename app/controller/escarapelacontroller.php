<?php
// app/controller/EscarapelaController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

class EscarapelaController
{
    private PDO $pdo;
    public function __construct() {
        $this->pdo = Conexion::getPDO();
    }

    public function show(): void
    {
        $ced = trim($_GET['cedula'] ?? '');
        if ($ced === '') {
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>'Cédula requerida']);
            return;
        }

        $sql = "
          SELECT
            dv.nombre_completo  AS nombre,
            dv.cedula,
            dv.nit,
            c.nombre_empresa    AS empresa,
            d.id_deporte        AS id_deporte
          FROM detalle_visitante dv
          -- traemos empresa
          JOIN clientes c
            ON dv.nit = c.nit
          -- convertimos el nombre de deporte en su id
          JOIN Deporte d
            ON d.nom_deporte = dv.deporte
          WHERE dv.cedula = :ced
          LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':ced' => $ced]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success'=>false,'message'=>"No existe cédula {$ced}"]);
            return;
        }

        echo json_encode([
            'success' => true,
            'data'    => [
              'nombre'     => $row['nombre'],
              'cedula'     => $row['cedula'],
              'nit'        => $row['nit'],
              'empresa'    => $row['empresa'],
              'id_deporte' => (int)$row['id_deporte'],
            ]
        ]);
    }
}

(new EscarapelaController())->show();
