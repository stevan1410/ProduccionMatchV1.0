<?php
// app/models/TipoDocumento.php

/**
 * Modelo TipoDocumento.
 * Lee la tabla maestro `tipo_documento`.
 */
class TipoDocumento
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Devuelve todos los tipos de documento ordenados por nombre.
     *
     * @return array<int, array{ id_tipo_documento:int, nombre_documento:string }>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query("
            SELECT id_tipo_documento, nombre_documento
              FROM tipo_documento
             ORDER BY nombre_documento
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
