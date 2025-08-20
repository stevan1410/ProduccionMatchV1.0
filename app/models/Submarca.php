<?php
// app/models/Submarca.php
declare(strict_types=1);

final class Submarca
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    public function getAll(): array
    {
        $sql = "SELECT nombre, marca, unidad FROM submarca ORDER BY nombre";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchByName(string $term): array
    {
        $st = $this->pdo->prepare("
            SELECT nombre, marca, unidad
              FROM submarca
             WHERE nombre LIKE :t
             ORDER BY nombre
             LIMIT 20
        ");
        $st->execute([':t' => "%{$term}%"]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Valida existencia por nombre */
    public function exists(string $nombre): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n' => $nombre]);
        return (bool)$st->fetchColumn();
    }
}
