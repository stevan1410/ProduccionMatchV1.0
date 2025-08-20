<?php
require_once __DIR__ . '/../../config/Conexion.php';

class VisitaStandMarca {
    private PDO $pdo;

    public function __construct(string $perfil = 'ejecutivo') {
        $this->pdo = Conexion::getPDO($perfil);
    }

    public function getByRegistro(int $idRegistro): array {
        $stmt = $this->pdo->prepare("SELECT * FROM visita_stand_marca WHERE id_registro = ?");
        $stmt->execute([$idRegistro]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(int $idRegistro, int $idMarca): bool {
        $stmt = $this->pdo->prepare("INSERT INTO visita_stand_marca (id_registro, id_marca) VALUES (?, ?)");
        return $stmt->execute([$idRegistro, $idMarca]);
    }

    public function remove(int $idVisita): bool {
        $stmt = $this->pdo->prepare("DELETE FROM visita_stand_marca WHERE id_visita = ?");
        return $stmt->execute([$idVisita]);
    }
}
