<?php
// app/models/DetalleOc.php

class DetalleOc
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    /**
     * Inserta un detalle en la OC (valores ya calculados).
     */
    public function add(
        int    $idOc,
        string $sku,
        float  $totalProducto,   // subtotal sin IVA
        float  $ivaPct,          // p.ej. 19 ó 0
        int    $cantidad = 1
    ): bool {
        $sql = "
            INSERT INTO detalle_oc (id_oc, sku, cantidad, Total_producto, iva)
            VALUES (:oc, :sku, :cant, :tp, :iva)
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':oc'   => $idOc,
            ':sku'  => $sku,
            ':cant' => $cantidad,
            ':tp'   => $totalProducto,
            ':iva'  => $ivaPct,
        ]);
    }

    /**
     * Variante que calcula el subtotal desde el precio unitario del producto.
     * - Busca producto.valor_unitario
     * - subtotal = valor_unitario * cantidad
     */
    public function addAuto(
        int $idOc,
        string $sku,
        int $cantidad,
        float $ivaPct
    ): bool {
        $stmt = $this->pdo->prepare("SELECT valor_unitario FROM producto WHERE sku=:sku LIMIT 1");
        $stmt->execute([':sku' => $sku]);
        $valor = $stmt->fetchColumn();
        $valor = $valor !== false ? (float)$valor : 0.0;

        $subtotal = round($valor * $cantidad, 2);
        return $this->add($idOc, $sku, $subtotal, $ivaPct, $cantidad);
    }
}
