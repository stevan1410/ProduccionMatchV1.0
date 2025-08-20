<?php
// app/models/RegistroAsistencia.php
require_once __DIR__ . '/../../config/Conexion.php';

class RegistroAsistencia {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function registrar(int $idDetalle): bool {
        $sql = "INSERT INTO registro_asistencia (id_detalle, asistencia) VALUES (?, 1)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$idDetalle]);
    }

    public function yaRegistrado(int $idDetalle): bool {
        $sql = "SELECT COUNT(*) FROM registro_asistencia WHERE id_detalle = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idDetalle]);
        return $stmt->fetchColumn() > 0;
    }
    /**
     * Buscar el último registro_asistencia por id_detalle.
     */
    public function findByDetalle(int $id_detalle): array|false
    {
        $sql = "
          SELECT id_registro
          FROM registro_asistencia
          WHERE id_detalle = :id_detalle
          ORDER BY fecha_asistencia DESC
          LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_detalle' => $id_detalle]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
