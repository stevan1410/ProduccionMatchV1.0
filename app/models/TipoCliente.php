<?php
// app/models/TipoCliente.php
class TipoCliente
{
    private PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    /** @return array [{id_tipo_cliente,nombre_cliente}, …] */
    public function getAll(): array
    {
        $stmt = $this->pdo->query(
          "SELECT id_tipo_cliente, nombre_cliente FROM tipo_cliente ORDER BY nombre_cliente"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
