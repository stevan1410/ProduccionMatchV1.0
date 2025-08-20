<?php
class AprobacionOrdenCompra {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function findByOrden(int $idOC): array|false {
        $stmt = $this->pdo->prepare("SELECT * FROM aprobacion_orden_compra WHERE id_oc = ?");
        $stmt->execute([$idOC]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function aprobar(int $idOC, string $usuario): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE aprobacion_orden_compra 
             SET estado = 'aprobado', aprobado_por = ?, fecha_aprobacion = CURRENT_TIMESTAMP 
             WHERE id_oc = ?"
        );
        return $stmt->execute([$usuario, $idOC]);
    }
}
