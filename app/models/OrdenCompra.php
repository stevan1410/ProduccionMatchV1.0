<?php
// app/models/OrdenCompra.php

class OrdenCompra
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Crea una Orden de Compra y retorna su id.
     * Nota: la tabla actual no tiene columna metodo_pago.
     */
    public function create(
        string $nit,
        string $ejecutivo,
        string $comprador,
        float  $valor_total_oc,
        float  $valor_total_iva,
        string $moneda = 'COP',   // 'COP' | 'USD'
        ?float $trm = null
    ): int {
        if (!in_array($moneda, ['COP','USD'], true)) {
            throw new InvalidArgumentException('Moneda inválida.');
        }
        if ($moneda === 'USD' && ($trm === null || $trm <= 0)) {
            throw new InvalidArgumentException('Para USD debe especificar TRM > 0.');
        }

        $sql = "
            INSERT INTO Orden_compra
              (nit, ejecutivo, Valor_total_oc, Valor_total_iva, comprador, Moneda, TRM)
            VALUES
              (:nit, :ejecutivo, :vto, :vti, :comprador, :moneda, :trm)
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nit'       => $nit,
            ':ejecutivo' => $ejecutivo,
            ':vto'       => $valor_total_oc,
            ':vti'       => $valor_total_iva,
            ':comprador' => $comprador,
            ':moneda'    => $moneda,
            ':trm'       => $trm
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Datos para dashboard filtrados por las submarcas asignadas al usuario.
     * TODO: si quieres “marca” real en inventario, usamos sm.marca (no el nombre de la submarca).
     */
    public function getDashboardData(string $usuario): array
    {
        // 1) Submarcas asignadas al usuario (por NOMBRE)
        $sqlSubmarcas = "
            SELECT um.submarca
            FROM user_marca um
            JOIN Usuarios u ON u.id_user = um.id_user
            WHERE u.user = :usuario AND um.activo = 1
            ORDER BY um.submarca
        ";
        $stmt = $this->pdo->prepare($sqlSubmarcas);
        $stmt->execute([':usuario' => $usuario]);
        $submarcas = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($submarcas)) {
            return [
                'ventas'     => [],
                'marcas'     => [],      // etiquetas (submarcas)
                'inventario' => []
            ];
        }

        // Placeholders para el IN (...)
        $ph = implode(',', array_fill(0, count($submarcas), '?'));

        // 2) Ventas agrupadas por SUBMARCA y estado
        $sqlVentas = "
            SELECT 
                p.submarca                     AS submarca,
                aoc.estado,
                COUNT(DISTINCT oc.id_oc)       AS cantidad,
                SUM(doc.Total_producto)        AS monto
            FROM Orden_compra oc
            JOIN detalle_oc doc        ON doc.id_oc = oc.id_oc
            JOIN producto p            ON p.sku = doc.sku
            LEFT JOIN aprobacion_orden_compra aoc ON aoc.id_oc = oc.id_oc
            WHERE p.submarca IN ($ph)
            GROUP BY p.submarca, aoc.estado
            ORDER BY p.submarca, aoc.estado
        ";
        $stV = $this->pdo->prepare($sqlVentas);
        $stV->execute($submarcas);
        $ventas = $stV->fetchAll(PDO::FETCH_ASSOC);

        // 3) Inventario por submarcas asignadas
        $sqlInventario = "
            SELECT 
                p.sku,
                p.nombre            AS descripcion,
                sm.marca            AS marca,       -- marca padre
                p.submarca          AS submarca,    -- nombre de la submarca
                p.valor_unitario    AS valor
            FROM producto p
            LEFT JOIN submarca sm ON sm.nombre = p.submarca
            WHERE p.submarca IN ($ph)
            ORDER BY sm.marca, p.sku
        ";
        $stI = $this->pdo->prepare($sqlInventario);
        $stI->execute($submarcas);
        $inventario = $stI->fetchAll(PDO::FETCH_ASSOC);

        return [
            'ventas'     => $ventas,
            'marcas'     => $submarcas,  // etiquetas para gráficos (son las submarcas)
            'inventario' => $inventario
        ];
    }
}
