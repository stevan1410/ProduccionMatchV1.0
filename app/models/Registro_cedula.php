<?php
// app/models/RegistroAsistencia.php

class RegistroAsistencia
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Devuelve el id_registro más reciente asociado a una cédula.
     * @param string $cedula
     * @return int|null
     */
    public function getIdByCedula(string $cedula): ?int
    {
        $sql = <<<SQL
SELECT ra.id_registro
  FROM registro_asistencia ra
  JOIN detalle_visitante dv ON ra.id_detalle = dv.id_detalle
 WHERE dv.cedula = :cedula
 ORDER BY ra.fecha_asistencia DESC
 LIMIT 1
SQL;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':cedula' => $cedula]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : null;
    }
}
