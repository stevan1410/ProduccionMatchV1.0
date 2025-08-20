<?php
// app/models/OCListado.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Conexion.php';

final class OCListado
{
    private PDO $pdo;

    public function __construct()
    {
        // Perfil de lectura general (ajusta si usas otro)
        $this->pdo = Conexion::getPDO('admin');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Lista OCs con su último estado de aprobación.
     * Filtros disponibles: filtro_orden, nit, estado (último), orden asc|desc.
     */
    public function listar(int $page = 1, int $perPage = 15, array $f = []): array
    {
        $page     = max(1, $page);
        $perPage  = max(1, min(100, $perPage));
        $offset   = ($page - 1) * $perPage;

        $filtroOrden = trim((string)($f['filtro_orden'] ?? ''));
        $nit         = trim((string)($f['nit'] ?? ''));
        $estado      = trim((string)($f['estado'] ?? ''));
        $orden       = strtolower(trim((string)($f['orden'] ?? 'desc')));
        $orden       = $orden === 'asc' ? 'ASC' : 'DESC';

        // Última aprobación por OC
        $joinUltimaAprob = "
            LEFT JOIN (
                SELECT a1.*
                FROM aprobacion_orden_compra a1
                JOIN (
                    SELECT id_oc, MAX(id_aprobacion) AS last_id
                    FROM aprobacion_orden_compra
                    GROUP BY id_oc
                ) t ON t.id_oc = a1.id_oc AND t.last_id = a1.id_aprobacion
            ) apr ON apr.id_oc = oc.id_oc
        ";

        // Estado (si no hay registro aún, asumir 'pendiente')
        $estadoExpr = "COALESCE(LOWER(apr.estado), 'pendiente')";

        // WHERE dinámico
        $where  = ["1=1"];
        $params = [];

        // Permite 123 o "OC-123"
        if ($filtroOrden !== '' && preg_match('/\d+/', $filtroOrden, $m)) {
            $where[] = "oc.id_oc = :idoc";
            $params[':idoc'] = (int)$m[0];
        }

        if ($nit !== '') {
            $where[] = "oc.nit LIKE :nit";
            $params[':nit'] = "%{$nit}%";
        }

        if ($estado !== '') {
            $where[] = "$estadoExpr = :estado";
            $params[':estado'] = mb_strtolower($estado, 'UTF-8');
        }

        $whereSql = implode(' AND ', $where);

        // Conteo
        $sqlCount = "
            SELECT COUNT(*)
            FROM orden_compra oc
            $joinUltimaAprob
            WHERE $whereSql
        ";
        $stc = $this->pdo->prepare($sqlCount);
        $stc->execute($params);
        $total = (int)$stc->fetchColumn();

        // Datos paginados
        $sql = "
            SELECT
                oc.id_oc,
                oc.nit,
                c.nombre_empresa   AS cliente,
                oc.Valor_total_oc  AS total,

                -- Forma de pago derivada desde pagos
                (
                    SELECT CASE
                               WHEN SUM(p.tipo_pago='contado') > 0 AND SUM(p.tipo_pago='credito') > 0 THEN 'mixto'
                               WHEN SUM(p.tipo_pago='contado') > 0 THEN 'contado'
                               WHEN SUM(p.tipo_pago='credito') > 0 THEN 'credito'
                               ELSE 'no definido'
                           END
                    FROM pago_orden_compra p
                    WHERE p.id_oc = oc.id_oc
                ) AS forma_pago,

                $estadoExpr AS estado_last,

                /* === Cambio: mostrar nombre de perfil del aprobador si existe === */
                COALESCE(
                    (SELECT u.nombreperfil
                       FROM Usuarios u
                      WHERE u.nombreperfil = apr.aprobado_por
                         OR u.user         = apr.aprobado_por
                      LIMIT 1),
                    apr.aprobado_por
                ) AS aprobado_por,

                DATE_FORMAT(apr.fecha_aprobacion, '%Y-%m-%d %H:%i') AS fecha
            FROM orden_compra oc
            LEFT JOIN clientes c ON c.nit = oc.nit
            $joinUltimaAprob
            WHERE $whereSql
            ORDER BY oc.id_oc $orden
            LIMIT :lim OFFSET :off
        ";

        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();

        $items = [];
        while ($r = $st->fetch()) {
            $items[] = [
                'id_oc'        => (int)$r['id_oc'],
                'nit'          => (string)$r['nit'],
                'cliente'      => (string)($r['cliente'] ?? ''),
                'monto'        => (float)$r['total'],                         // El front lo muestra como COP
                'forma_pago'   => (string)($r['forma_pago'] ?? 'no definido'),
                'estado'       => (string)($r['estado_last'] ?? 'pendiente'),
                'aprobado_por' => (string)($r['aprobado_por'] ?? ''),
                'fecha'        => (string)($r['fecha'] ?? ''),
            ];
        }

        return [
            'page'             => $page,
            'per_page'         => $perPage,
            'total'            => $total,
            'items'            => $items,
            'estados_posibles' => ['aprobado','pendiente','en estudio','rechazado'],
        ];
    }
}
