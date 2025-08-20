<?php
require_once __DIR__ . '/../../config/Conexion.php';

class Role {
    private PDO $pdo;

    public function __construct(string $perfil = 'ejecutivo') {
        $this->pdo = Conexion::getPDO($perfil);
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM roles");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id_rol = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(string $rol): bool {
        $stmt = $this->pdo->prepare("INSERT INTO roles (rol) VALUES (?)");
        return $stmt->execute([$rol]);
    }

    public function update(int $id, string $rol): bool {
        $stmt = $this->pdo->prepare("UPDATE roles SET rol = ? WHERE id_rol = ?");
        return $stmt->execute([$rol, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM roles WHERE id_rol = ?");
        return $stmt->execute([$id]);
    }
}
