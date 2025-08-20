<?php
// app/models/Usuario.php

class Usuario {
    private PDO $pdo;
    public int $id_user;
    public string $user;
    private string $pws;
    public int $rol;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function findByUsername(string $username): array|false {
        $sql = "SELECT id_user, user, pws, rol FROM Usuarios WHERE user = :user LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user' => $username]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function load(array $data): void {
        $this->id_user = (int)$data['id_user'];
        $this->user    = $data['user'];
        $this->pws     = $data['pws'];
        $this->rol     = (int)$data['rol'];
    }

    public function verifyPassword(string $plain): bool {
        return password_verify($plain, $this->pws);
    }

    public function create(string $username, string $hash, int $rol): bool {
        $sql = "INSERT INTO Usuarios (user, pws, rol) VALUES (:user, :pws, :rol)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':user' => $username,
            ':pws'  => $hash,
            ':rol'  => $rol,
        ]);
    }

    public function updatePassword(string $username, string $newHash): bool {
        $sql = "UPDATE Usuarios SET pws = :pws WHERE user = :user";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':pws'  => $newHash,
            ':user' => $username
        ]);
    }
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id_user, user, nombreperfil
              FROM Usuarios
             WHERE id_user = :id
             LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
