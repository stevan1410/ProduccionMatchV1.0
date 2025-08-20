<?php
// app/models/PagoOrdenCompra.php
declare(strict_types=1);

/**
 * Manejo de pagos de una Orden de Compra (tabla pago_orden_compra).
 */
final class PagoOrdenCompra
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Verifica que la OC exista.
     */
    public function existeOC(int $idOc): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM orden_compra WHERE id_oc = :id LIMIT 1");
        $st->execute([':id' => $idOc]);
        return (bool)$st->fetchColumn();
    }

    /**
     * Verifica que la OC pertenezca al ejecutivo dado.
     */
    public function ocEsDelEjecutivo(int $idOc, string $ejecutivo): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM orden_compra WHERE id_oc = :id AND ejecutivo = :ej LIMIT 1");
        $st->execute([':id' => $idOc, ':ej' => $ejecutivo]);
        return (bool)$st->fetchColumn();
    }

    /**
     * Lista pagos registrados para una OC.
     * @return array<int, array{id_pago:int,tipo_pago:string,monto:float,fecha_pago:string}>
     */
    public function listarPorOC(int $idOc): array
    {
        $st = $this->pdo->prepare("
            SELECT id_pago, tipo_pago, monto, DATE_FORMAT(fecha_pago, '%Y-%m-%d %H:%i') AS fecha_pago
            FROM pago_orden_compra
            WHERE id_oc = :id
            ORDER BY id_pago ASC
        ");
        $st->execute([':id' => $idOc]);
        $out = [];
        while ($r = $st->fetch()) {
            $out[] = [
                'id_pago'    => (int)$r['id_pago'],
                'tipo_pago'  => (string)$r['tipo_pago'],
                'monto'      => (float)$r['monto'],
                'fecha_pago' => (string)$r['fecha_pago'],
            ];
        }
        return $out;
    }

    /**
     * Reemplaza los pagos de una OC por los dados (transacción).
     * Cada item de $pagos puede venir con:
     *  - tipo_pago: 'contado' | 'credito' (obligatorio)
     *  - monto_cop: number (preferido). Alternativamente:
     *      monto + moneda('COP'|'USD') + trm>0  => se convierte a COP.
     */
   public function guardarParaOC(int $idOc, array $pagos): bool
{
    if ($idOc <= 0) throw new InvalidArgumentException('OC inválida.');
    if (!is_array($pagos) || !$pagos) throw new InvalidArgumentException('No hay pagos para guardar.');

    $this->pdo->beginTransaction();
    try {
        // SOLO INSERTA: cada item = un registro nuevo (no borra, no actualiza)
        $ins = $this->pdo->prepare("
            INSERT INTO pago_orden_compra (id_oc, tipo_pago, monto)
            VALUES (:id, :tipo, :monto)
        ");

        foreach ($pagos as $p) {
            $tipo = strtolower(trim((string)($p['tipo_pago'] ?? '')));
            if ($tipo !== 'contado' && $tipo !== 'credito') {
                throw new InvalidArgumentException('Tipo de pago inválido.');
            }

            // Monto en COP
            if (isset($p['monto_cop'])) {
                $montoCop = (float)$p['monto_cop'];
            } else {
                $monto  = (float)($p['monto'] ?? 0);
                $moneda = strtoupper((string)($p['moneda'] ?? 'COP'));
                $trm    = (float)($p['trm'] ?? 0);
                if ($moneda === 'USD') {
                    if ($trm <= 0) throw new InvalidArgumentException('TRM requerida para USD.');
                    $montoCop = $monto * $trm;
                } else {
                    $montoCop = $monto;
                }
            }

            if ($montoCop <= 0) throw new InvalidArgumentException('Monto de pago inválido.');

            $ins->execute([
                ':id'    => $idOc,
                ':tipo'  => $tipo,
                ':monto' => number_format($montoCop, 2, '.', ''),
            ]);
        }

        $this->pdo->commit();
        return true;
    } catch (\Throwable $e) {
        $this->pdo->rollBack();
        throw $e;
    }
}

}
