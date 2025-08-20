<?php
// app/models/Aprobaciones.php
declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';

final class Aprobaciones
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::getPDO();
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Estados válidos (normalizados a minúsculas).
     * @return string[]
     */
    public function estadosPosibles(): array
    {
        return ['aprobado','pendiente','en estudio','rechazado'];
    }

    /**
     * Lista paginada de OCs con su último estado y última observación.
     * Filtros soportados:
     *  - filtro_orden (id_oc u OC-####)
     *  - nit (LIKE)
     *  - estado (último estado)
     *  - estado_in (array de estados para filtrar)
     *  - orden (asc|desc sobre monto en COP)
     *
     * Regla de negocio por defecto: si no se pasa filtro de estado,
     * mostrar SOLO 'pendiente' y 'en estudio'.
     *
     * @param int   $page
     * @param int   $perPage
     * @param array $filtros
     * @return array{items:array, total:int, page:int, per_page:int, estados_posibles:array}
     */
    public function listar(int $page, int $perPage, array $filtros): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where  = [];
        $params = [];

        // Si no viene estado/estado_in -> forzar pendiente + en estudio
        if (empty($filtros['estado']) && empty($filtros['estado_in'])) {
            $filtros['estado_in'] = ['pendiente', 'en estudio'];
        }

        // Expresión de estado con fallback: NULL => 'pendiente'
        $estadoExpr = "COALESCE(LOWER(a.estado),'pendiente')";

        // # orden
        if (!empty($filtros['filtro_orden'])) {
            if (preg_match('/\d+/', (string)$filtros['filtro_orden'], $m)) {
                $where[]         = 'oc.id_oc = :idoc';
                $params[':idoc'] = (int)$m[0];
            }
        }
        // NIT
        if (!empty($filtros['nit'])) {
            $where[]        = 'oc.nit LIKE :nit';
            $params[':nit'] = '%'.$filtros['nit'].'%';
        }
        // estado único
        if (!empty($filtros['estado'])) {
            $where[]           = "$estadoExpr = :estado";
            $params[':estado'] = mb_strtolower(trim((string)$filtros['estado']));
        }
        // estado_in (array)
        if (!empty($filtros['estado_in']) && is_array($filtros['estado_in'])) {
            $ins = [];
            foreach (array_values($filtros['estado_in']) as $i => $st) {
                $k = ":estado_in_$i";
                $ins[] = $k;
                $params[$k] = mb_strtolower(trim((string)$st));
            }
            if ($ins) $where[] = "$estadoExpr IN (".implode(',', $ins).')';
        }

        $whereSql = $where ? ('WHERE '.implode(' AND ', $where)) : '';

        // último estado por OC
        $latestAprob = "
            SELECT a.*
            FROM aprobacion_orden_compra a
            JOIN (
                SELECT id_oc, MAX(id_aprobacion) AS maxid
                FROM aprobacion_orden_compra
                GROUP BY id_oc
            ) t ON t.id_oc = a.id_oc AND t.maxid = a.id_aprobacion
        ";

        // última observación
        $latestObs = "
            SELECT x.id_oc,
                   SUBSTRING_INDEX(
                     GROUP_CONCAT(x.comentario ORDER BY x.fecha_observacion DESC SEPARATOR '||'),
                     '||', 1
                   ) AS comentario
            FROM observacion_aprobacion_oc x
            GROUP BY x.id_oc
        ";

        // total filas
        $sqlCount = "
            SELECT COUNT(*)
            FROM orden_compra oc
            LEFT JOIN ($latestAprob) a ON a.id_oc = oc.id_oc
            $whereSql
        ";
        $stCount = $this->pdo->prepare($sqlCount);
        $stCount->execute($params);
        $total = (int)$stCount->fetchColumn();

        $ordenDir = (isset($filtros['orden']) && strtolower((string)$filtros['orden']) === 'asc') ? 'ASC' : 'DESC';

        // datos página
        $sql = "
            SELECT
                oc.id_oc,
                oc.nit,
                c.nombre_empresa AS cliente,
                oc.Moneda,
                oc.TRM,
                oc.Valor_total_oc,
                -- monto en COP para ordenar/mostrar
                CASE WHEN oc.Moneda = 'USD' AND oc.TRM IS NOT NULL AND oc.TRM > 0
                     THEN oc.Valor_total_oc * oc.TRM
                     ELSE oc.Valor_total_oc
                END AS monto_cop,

                -- método de pago derivado desde pagos
                (
                  SELECT CASE
                           WHEN SUM(p.tipo_pago='contado') > 0 AND SUM(p.tipo_pago='credito') > 0 THEN 'mixto'
                           WHEN SUM(p.tipo_pago='contado') > 0 THEN 'contado'
                           WHEN SUM(p.tipo_pago='credito') > 0 THEN 'credito'
                           ELSE 'no definido'
                         END
                  FROM pago_orden_compra p
                  WHERE p.id_oc = oc.id_oc
                ) AS metodo_pago,

                -- estado con fallback ya normalizado
                $estadoExpr AS estado_norm,
                a.aprobado_por,
                a.fecha_aprobacion,
                o.comentario AS observaciones
            FROM orden_compra oc
            LEFT JOIN clientes      c ON c.nit   = oc.nit
            LEFT JOIN ($latestAprob) a ON a.id_oc = oc.id_oc
            LEFT JOIN ($latestObs)   o ON o.id_oc = oc.id_oc
            $whereSql
            ORDER BY monto_cop $ordenDir, oc.id_oc DESC
            LIMIT :off, :pp
        ";

        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->bindValue(':pp',  $perPage, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();

        $items = array_map(function(array $r): array {
            return [
                'id_oc'        => (int)$r['id_oc'],
                'orden'        => 'OC-'.str_pad((string)$r['id_oc'], 5, '0', STR_PAD_LEFT),
                'nit'          => (string)$r['nit'],
                'cliente'      => (string)($r['cliente'] ?? ''),
                'monto'        => (float)$r['monto_cop'],              // en COP
                'moneda'       => 'COP',
                'forma_pago'   => (string)($r['metodo_pago'] ?? 'no definido'),
                'estado'       => (string)($r['estado_norm'] ?? 'pendiente'),
                'observaciones'=> (string)($r['observaciones'] ?? ''),
                'aprobado_por' => (string)($r['aprobado_por'] ?? ''),
                'fecha'        => (string)($r['fecha_aprobacion'] ?? '')
            ];
        }, $rows);

        return [
            'items'            => $items,
            'total'            => $total,
            'page'             => $page,
            'per_page'         => $perPage,
            'estados_posibles' => $this->estadosPosibles(),
        ];
    }

    /**
     * Resuelve el nombre de perfil a partir del identificador de usuario.
     * Acepta: id_user (numérico), login (Usuarios.user) o correo (Usuarios.correo).
     * Si no encuentra, devuelve el mismo valor recibido.
     */
    private function resolverNombrePerfil(string $usuario): string
    {
        $usuario = trim($usuario);
        if ($usuario === '') return $usuario;

        if (ctype_digit($usuario)) {
            $st = $this->pdo->prepare("SELECT nombreperfil FROM Usuarios WHERE id_user = :id LIMIT 1");
            $st->execute([':id' => (int)$usuario]);
            $np = $st->fetchColumn();
            return $np ? (string)$np : $usuario;
        }

        $st = $this->pdo->prepare("
            SELECT nombreperfil
            FROM Usuarios
            WHERE user = :u OR correo = :u
            LIMIT 1
        ");
        $st->execute([':u' => $usuario]);
        $np = $st->fetchColumn();
        return $np ? (string)$np : $usuario;
    }

    /**
     * Cambia el estado de una OC guardando en `aprobado_por` el nombre de perfil.
     * @throws RuntimeException si el estado es inválido
     */
    public function cambiarEstado(int $idOc, string $nuevoEstado, string $usuario): void
    {
        $nuevo = mb_strtolower(trim($nuevoEstado));
        if (!in_array($nuevo, $this->estadosPosibles(), true)) {
            throw new RuntimeException('Estado inválido.');
        }

        $aprobador = $this->resolverNombrePerfil($usuario);

        $this->pdo->beginTransaction();
        try {
            // último registro de aprobación de esta OC
            $sqlLast = "SELECT id_aprobacion FROM aprobacion_orden_compra
                        WHERE id_oc = :id
                        ORDER BY id_aprobacion DESC
                        LIMIT 1";
            $st = $this->pdo->prepare($sqlLast);
            $st->execute([':id' => $idOc]);
            $lastId = $st->fetchColumn();

            if ($lastId) {
                $sqlUp = "UPDATE aprobacion_orden_compra
                          SET estado = :est,
                              aprobado_por = :usr,
                              fecha_aprobacion = NOW()
                          WHERE id_aprobacion = :ida";
                $this->pdo->prepare($sqlUp)->execute([
                    ':est' => $nuevo,
                    ':usr' => $aprobador,
                    ':ida' => (int)$lastId
                ]);
            } else {
                $sqlIns = "INSERT INTO aprobacion_orden_compra (id_oc, estado, aprobado_por)
                           VALUES (:id, :est, :usr)";
                $this->pdo->prepare($sqlIns)->execute([
                    ':id'  => $idOc,
                    ':est' => $nuevo,
                    ':usr' => $aprobador
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
