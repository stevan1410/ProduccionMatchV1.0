<?php
// app/models/Producto.php
declare(strict_types=1);

class Producto
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Retorna { sku, marca, nombre, valor_unitario, cantidad, submarca } o null */
    public function findBySku(string $sku): ?array
    {
        $sql = "
            SELECT
                p.sku,
                COALESCE(s.marca,'') AS marca,    -- PK de marca es VARCHAR(marca)
                p.nombre,
                p.valor_unitario,
                p.cantidad,
                p.submarca
            FROM producto p
            LEFT JOIN submarca s ON s.nombre = p.submarca
            WHERE p.sku = :sku
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':sku' => $sku]);
        $row = $stmt->fetch();

        if (!$row) return null;

        $row['valor_unitario'] = $row['valor_unitario'] !== null ? (float)$row['valor_unitario'] : 0.0;
        $row['cantidad']       = (int)$row['cantidad'];
        return $row;
    }

    public function find(string $sku): ?array { return $this->findBySku($sku); }

    /**
     * Inserta un producto.
     * $submarca: nombre de la submarca o null.
     */
    public function create(
        string $sku,
        string $nombre,
        ?float $valor,
        int $cantidad = 0,
        ?string $submarca = null
    ): bool {
        $sql = "INSERT INTO producto (sku, nombre, valor_unitario, cantidad, submarca)
                VALUES (:sku, :nombre, :valor, :cantidad, :submarca)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':sku'      => $sku,
            ':nombre'   => $nombre,
            ':valor'    => $valor,
            ':cantidad' => $cantidad,
            ':submarca' => $submarca,
        ]);
    }

    /** Fija (setea) el stock exacto */
    public function setCantidad(string $sku, int $cantidad): bool
    {
        $stmt = $this->pdo->prepare("UPDATE producto SET cantidad = :c WHERE sku = :sku");
        $stmt->execute([':c' => $cantidad, ':sku' => $sku]);
        return $stmt->rowCount() > 0;
    }

    /** Incrementa stock */
    public function incCantidad(string $sku, int $n): bool
    {
        $stmt = $this->pdo->prepare("UPDATE producto SET cantidad = cantidad + :n WHERE sku = :sku");
        $stmt->execute([':n' => $n, ':sku' => $sku]);
        return $stmt->rowCount() > 0;
    }

    /** Decrementa stock (sin bajar de 0) */
    public function decCantidad(string $sku, int $n): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE producto
               SET cantidad = GREATEST(cantidad - :n, 0)
             WHERE sku = :sku
        ");
        $stmt->execute([':n' => $n, ':sku' => $sku]);
        return $stmt->rowCount() > 0;
    }

    /** Listar bajos de stock (umbral configurable) */
    public function lowStock(int $threshold = 5): array
    {
        $stmt = $this->pdo->prepare("
            SELECT sku, nombre, cantidad, valor_unitario, submarca
            FROM producto
            WHERE cantidad <= :t
            ORDER BY cantidad ASC, nombre
        ");
        $stmt->execute([':t' => $threshold]);
        return $stmt->fetchAll();
    }
}
