<?php
class Boleta {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function byOrden(int $idOC): array {
        $stmt = $this->pdo->prepare("SELECT * FROM boletas WHERE id_oc = ?");
        $stmt->execute([$idOC]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reimprimir(int $idBoleta): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE boletas 
             SET numero_reimpresiones = COALESCE(numero_reimpresiones, 0) + 1 
             WHERE id_boleta = ?"
        );
        return $stmt->execute([$idBoleta]);
    }
}
