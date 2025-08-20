<?php
// app/models/CarteraHome.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';

final class CarteraHome
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::getPDO();
    }

    // KPIs por estado (usando el ÚLTIMO estado de cada OC)
    public function getKpis(): array
{
    $sql = "
    WITH ult AS (
      SELECT a1.id_oc, a1.estado, a1.fecha_aprobacion
      FROM aprobacion_orden_compra a1
      JOIN (
        SELECT id_oc, MAX(fecha_aprobacion) AS fmax
        FROM aprobacion_orden_compra
        GROUP BY id_oc
      ) x ON x.id_oc = a1.id_oc AND x.fmax = a1.fecha_aprobacion
    ),
    base AS (
      SELECT
        oc.id_oc,
        COALESCE(ult.estado, 'pendiente') AS estado,
        CASE WHEN oc.Moneda='USD' AND oc.TRM IS NOT NULL AND oc.TRM>0
             THEN oc.Valor_total_oc * oc.TRM
             ELSE oc.Valor_total_oc
        END AS valor_cop
      FROM orden_compra oc
      LEFT JOIN ult ON ult.id_oc = oc.id_oc
    )
    SELECT
      SUM(estado='aprobado')          AS total_aprobadas,
      SUM(estado='pendiente')         AS total_pendientes,
      SUM(estado='en estudio')        AS total_en_estudio,
      SUM(estado='rechazado')         AS total_rechazadas,

      COALESCE(SUM(CASE WHEN estado='aprobado'   THEN valor_cop END),0) AS monto_aprobado,
      COALESCE(SUM(CASE WHEN estado='pendiente'  THEN valor_cop END),0) AS monto_pendiente,
      COALESCE(SUM(CASE WHEN estado='en estudio' THEN valor_cop END),0) AS monto_en_estudio,
      COALESCE(SUM(CASE WHEN estado='rechazado'  THEN valor_cop END),0) AS monto_rechazado
    FROM base;
    ";

    $row = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'aprobadas'  => [
            'count' => (int)($row['total_aprobadas']   ?? 0),
            'monto' => (float)($row['monto_aprobado']  ?? 0),
        ],
        'pendientes' => [
            'count' => (int)($row['total_pendientes']  ?? 0),
            'monto' => (float)($row['monto_pendiente'] ?? 0),
        ],
        'en_estudio' => [
            'count' => (int)($row['total_en_estudio']  ?? 0),
            'monto' => (float)($row['monto_en_estudio']?? 0),
        ],
        'rechazadas' => [
            'count' => (int)($row['total_rechazadas']  ?? 0),
            'monto' => (float)($row['monto_rechazado'] ?? 0),
        ],
    ];
}


    // Serie: monto aprobado HOY agrupado por hora (COP), entre [desde..hasta]
    public function getSerieAprobadoPorHora(int $desde = 7, int $hasta = 23): array
    {
        $desde = max(0, min(23, $desde));
        $hasta = max($desde, min(23, $hasta));

        $sql = "
          SELECT
            HOUR(a.fecha_aprobacion) AS hr,
            SUM(
              CASE WHEN oc.Moneda='USD' AND oc.TRM IS NOT NULL AND oc.TRM>0
                   THEN oc.Valor_total_oc * oc.TRM
                   ELSE oc.Valor_total_oc
              END
            ) AS monto
          FROM aprobacion_orden_compra a
          JOIN orden_compra oc ON oc.id_oc = a.id_oc
          WHERE a.estado = 'aprobado'
            AND DATE(a.fecha_aprobacion) = CURDATE()
            AND HOUR(a.fecha_aprobacion) BETWEEN :d AND :h
          GROUP BY HOUR(a.fecha_aprobacion)
          ORDER BY hr;
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':d'=>$desde, ':h'=>$hasta]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $labels = [];
        $data   = [];
        $map    = [];
        foreach ($rows as $r) {
            $map[(int)$r['hr']] = (float)$r['monto'];
        }

        for ($h = $desde; $h <= $hasta; $h++) {
            $labels[] = str_pad((string)$h, 2, '0', STR_PAD_LEFT).':00';
            $data[]   = isset($map[$h]) ? (float)$map[$h] : 0.0;
        }

        return ['labels'=>$labels, 'data'=>$data];
    }
}
