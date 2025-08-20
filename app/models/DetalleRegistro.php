<?php
// app/models/DetalleRegistro.php
// app/models/DetalleRegistro.php

class DetalleRegistro
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Inserta un nuevo registro en la tabla detalle_registro.
     * 
     * @param int    $id_deporte  ID del deporte
     * @param int    $id_registro ID del registro de asistencia
     * @param string $novedad     Observación opcional
     * @return bool
     */
    public function create(int $id_deporte, int $id_registro, string $novedad): bool
    {
        $sql = "
            INSERT INTO detalle_registro (id_deporte, id_registro, novedad)
            VALUES (:id_deporte, :id_registro, :novedad)
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id_deporte'   => $id_deporte,
            ':id_registro'  => $id_registro,
            ':novedad'      => $novedad
        ]);
    }

    /**
     * Obtiene el detalle del registro de un participante por su ID de registro.
     * 
     * @param int $id_registro
     * @return array|false
     */
    public function findByIdRegistro(int $id_registro): array|false
    {
        $sql = "
            SELECT * 
            FROM detalle_registro
            WHERE id_registro = :id_registro
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_registro' => $id_registro]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
