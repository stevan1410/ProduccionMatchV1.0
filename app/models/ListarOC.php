<?php 
// app/models/listaroc.php
declare(strict_types=1);

/**
 * ListarOC
 * Lista OCs del ejecutivo (orden_compra.ejecutivo) con:
 * - último estado desde aprobacion_orden_compra
 * - contador de observaciones desde observacion_aprobacion_oc (por id_oc)
 */
final class ListarOC
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * @param string $ejecutivo Nombre EXACTO almacenado en orden_compra.ejecutivo
     * @param array{estado?:string, orden?:string} $filters
     * @param int $page
     * @param int $pageSize
     * @return array{items: array<int, array<string,mixed>>, total_paginas:int}
     */
    public function listarPorUsuario(string $ejecutivo, array $filters = [], int $page = 1, int $pageSize = 20): array
    {
        if ($ejecutivo === '') throw new RuntimeException('Ejecutivo requerido.');

        $page     = max(1, (int)$page);
        $pageSize = max(1, min(100, (int)$pageSize));
        $offset   = ($page - 1) * $pageSize;

        $estadoDb = null;
        if (!empty($filters['estado'])) $estadoDb = $this->mapEstadoUItoDB($filters['estado']);

        $params = [':ejecutivo' => $ejecutivo];
        $where  = ['oc.ejecutivo = :ejecutivo'];

        // ⬇️ Ajuste: si el filtro es "pendiente", incluimos también OCs sin aprobaciones (ult IS NULL)
        if ($estadoDb !== null) {
            if ($estadoDb === 'pendiente') {
                $where[] = '(ult.estado = :estado OR ult.estado IS NULL)';
            } else {
                $where[] = 'ult.estado = :estado';
            }
            $params[':estado'] = $estadoDb;
        }

        if (!empty($filters['orden'])) {
            $where[] = 'oc.id_oc LIKE :q';
            $params[':q'] = $filters['orden'].'%';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        // Último estado por OC
        $subUltimo = "
            SELECT a1.id_oc, a1.estado, a1.aprobado_por, a1.fecha_aprobacion
            FROM aprobacion_orden_compra a1
            JOIN (
                SELECT id_oc, MAX(fecha_aprobacion) AS max_f
                FROM aprobacion_orden_compra
                GROUP BY id_oc
            ) t ON t.id_oc = a1.id_oc AND t.max_f = a1.fecha_aprobacion
        ";

        // TOTAL de observaciones por OC (nuevo esquema: observacion_aprobacion_oc.id_oc)
        $subObs = "
            SELECT o.id_oc, COUNT(o.id_observacion) AS obs_total
            FROM observacion_aprobacion_oc o
            GROUP BY o.id_oc
        ";

        // Conteo
        $sqlCount = "
            SELECT COUNT(*)
            FROM orden_compra oc
            LEFT JOIN ($subUltimo) ult ON ult.id_oc = oc.id_oc
            $whereSql
        ";
        $stCount = $this->pdo->prepare($sqlCount);
        $stCount->execute($params);
        $total      = (int)($stCount->fetchColumn() ?: 0);
        $totalPages = max(1, (int)ceil($total / $pageSize));

        // Data
        $sql = "
            SELECT
              oc.id_oc AS orden,
              oc.nit,
              COALESCE(c.nombre_empresa,'') AS cliente,
              (oc.Valor_total_oc + oc.Valor_total_iva) AS monto,
              oc.metodo_pago AS metodo_pago_db,
              ult.estado AS estado_db,
              COALESCE(ult.aprobado_por,'') AS aprobado_por,
              DATE_FORMAT(COALESCE(ult.fecha_aprobacion, oc.fecha), '%Y-%m-%d %H:%i') AS fecha,
              COALESCE(obs.obs_total,0) AS observaciones_total
            FROM orden_compra oc
            LEFT JOIN clientes c   ON c.nit = oc.nit
            LEFT JOIN ($subUltimo) ult ON ult.id_oc = oc.id_oc
            LEFT JOIN ($subObs)    obs ON obs.id_oc = oc.id_oc
            $whereSql
            ORDER BY COALESCE(ult.fecha_aprobacion, oc.fecha) DESC, oc.id_oc DESC
            LIMIT :limit OFFSET :offset
        ";
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k=>$v) $st->bindValue($k, $v);
        $st->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $st->bindValue(':offset', $offset, PDO::PARAM_INT);
        $st->execute();

        $rows = $st->fetchAll();

        $items = array_map(function(array $r): array {
            return [
                'orden'               => (int)$r['orden'],
                'nit'                 => (string)$r['nit'],
                'cliente'             => (string)$r['cliente'],
                'monto'               => (float)$r['monto'],
                'forma_pago'          => $this->bonitoPago($r['metodo_pago_db'] ?? ''),
                'estado'              => $this->bonitoEstado($r['estado_db'] ?? null),
                'observaciones_total' => (int)$r['observaciones_total'],
                'fecha'               => (string)$r['fecha'],
                'aprobado_por'        => (string)$r['aprobado_por'],
            ];
        }, $rows);

        return ['items'=>$items,'total_paginas'=>$totalPages];
    }

    /**
     * (OPCIONAL) Observaciones por OC con el nuevo esquema (sin estados).
     * Si ya usas app/models/ObservacionOC.php puedes omitir este método.
     */
    public function obtenerObservacionesPorOC(int $idOc): array
    {
        $sql = "
            SELECT
              o.id_observacion,
              o.origen,
              o.usuario,
              o.comentario,
              DATE_FORMAT(o.fecha_observacion, '%Y-%m-%d %H:%i') AS fecha
            FROM observacion_aprobacion_oc o
            WHERE o.id_oc = :id
            ORDER BY o.fecha_observacion DESC, o.id_observacion DESC
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':id'=>$idOc]);

        $out=[];
        while($row=$st->fetch()){
            $out[] = [
                'id_observacion'=>(int)$row['id_observacion'],
                'origen'=>(string)$row['origen'],
                'usuario'=>(string)$row['usuario'],
                'comentario'=>(string)$row['comentario'],
                'fecha'=>(string)$row['fecha'],
            ];
        }
        return $out;
    }

    public function listarEstadosUsuario(string $ejecutivo): array
    {
        if ($ejecutivo==='') return ['Aprobado','Pendiente','Rechazado','En Revisión'];
        $sql = "
            SELECT DISTINCT a.estado AS estado_db
            FROM aprobacion_orden_compra a
            JOIN orden_compra oc ON oc.id_oc = a.id_oc
            WHERE oc.ejecutivo = :ej
            ORDER BY a.estado
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':ej'=>$ejecutivo]);

        $est=[];
        while($r=$st->fetch()){
            $b=$this->bonitoEstado($r['estado_db']??null);
            if($b) $est[$b]=true;
        }
        return $est?array_keys($est):['Aprobado','Pendiente','Rechazado','En Revisión'];
    }

    // ----------------- Helpers -----------------
    private function mapEstadoUItoDB(string $ui): ?string {
        $n=mb_strtolower(trim($ui),'UTF-8');
        return match($n){
            'aprobado'=>'aprobado',
            'pendiente'=>'pendiente',
            'rechazado'=>'rechazado',
            'en revisión','en revision','revision','revisión'=>'en estudio',
            default=>null
        };
    }
    private function bonitoEstado(?string $db): string {
        $db=$db?mb_strtolower($db,'UTF-8'):'';
        return match($db){
            'aprobado'=>'Aprobado',
            'pendiente'=>'Pendiente',
            'rechazado'=>'Rechazado',
            'en estudio'=>'En Revisión',
            default=>'Pendiente'
        };
    }
    private function bonitoPago(string $db): string {
        $db=mb_strtolower(trim($db),'UTF-8');
        return match($db){
            'contado'=>'Contado','credito'=>'Crédito','mixto'=>'Mixto',default=>ucfirst($db)
        };
    }
}
