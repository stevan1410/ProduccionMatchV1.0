<?php
// app/models/CargaProductos.php
declare(strict_types=1);

require_once __DIR__ . '/Helpers.php';

final class CargaProductos
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** true si existe el SKU */
    private function existsSku(string $sku): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM producto WHERE sku=:s LIMIT 1");
        $st->execute([':s' => $sku]);
        return (bool)$st->fetchColumn();
    }

    /** valida que exista la submarca por NOMBRE; si viene vacía -> null; si no existe -> error */
    private function resolveSubmarca(?string $nombre): ?string
    {
        $nombre = Helpers::normalize($nombre ?? '');
        if ($nombre === '') return null;

        $st = $this->pdo->prepare("SELECT 1 FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n' => $nombre]);
        if (!$st->fetchColumn()) {
            throw new InvalidArgumentException("Submarca inexistente: '{$nombre}'. Cárgala primero.");
        }
        return $nombre;
    }

    /**
     * Upsert de producto desde una fila CSV.
     * - Si 'cantidad' no viene, NO la toca en UPDATE (pero inserta 0 por restricción NOT NULL).
     */
    public function upsertFromRow(array $r): string
    {
        $sku = trim((string)($r['sku'] ?? ''));
        if ($sku === '') throw new InvalidArgumentException('Fila sin SKU.');

        $nombre = Helpers::normalize($r['nombre'] ?? '');
        if ($nombre === '') throw new InvalidArgumentException('nombre requerido.');

        $valor = isset($r['valor_unitario']) && $r['valor_unitario'] !== ''
            ? Helpers::moneyToFloat((string)$r['valor_unitario'])
            : null; // NULL permitido en la tabla

        // cantidad: si no viene -> en INSERT usamos 0; en UPDATE no tocar.
        $cantStr = trim((string)($r['cantidad'] ?? ''));
        if ($cantStr === '') {
            $cantIns = 0;          // para INSERT
            $cantUpd = null;       // para UPDATE (no cambiar)
        } else {
            $cant    = max(0, (int)$cantStr);
            $cantIns = $cant;
            $cantUpd = $cant;
        }

        // Submarca por nombre (puede ser NULL)
        $subm = $this->resolveSubmarca($r['submarca'] ?? null);

        $exists = $this->existsSku($sku);

        $sql = "
            INSERT INTO producto (sku, nombre, valor_unitario, cantidad, submarca)
            VALUES (:sku, :nom, :val, :cant_ins, :subm)
            ON DUPLICATE KEY UPDATE
              nombre        = VALUES(nombre),
              valor_unitario= VALUES(valor_unitario),
              submarca      = VALUES(submarca),
              cantidad      = COALESCE(:cant_up, cantidad)
        ";
        $this->pdo->prepare($sql)->execute([
            ':sku'      => $sku,
            ':nom'      => $nombre,
            ':val'      => $valor,
            ':cant_ins' => $cantIns,
            ':subm'     => $subm,
            ':cant_up'  => $cantUpd
        ]);

        return $exists ? 'updated' : 'inserted';
    }
}
