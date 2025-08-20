<?php
// app/models/Deporte.php
// app/models/Deporte.php
class Deporte
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    /** @return array Lista de deportes con id_deporte y nom_deporte */
    public function getAll(): array
    {
        $stmt = $this->pdo->query("SELECT id_deporte, nom_deporte FROM Deporte ORDER BY nom_deporte");
        return $stmt->fetchAll(PDO::FETCH_ASSOC); // Obtiene un array de objetos con id_deporte y nom_deporte
    }
     /**
     * Devuelve únicamente un array de strings con los nombres de los deportes.
     * @return string[]
     */
    public function getAllNames(): array
    {
        $stmt = $this->pdo->query("SELECT nom_deporte FROM Deporte ORDER BY nom_deporte");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
