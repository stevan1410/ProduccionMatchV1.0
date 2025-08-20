<?php
// app/models/Cliente.php
declare(strict_types=1);

class Cliente
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Devuelve algunos clientes [{ nit, nombre_empresa }] */
    public function getAll(): array
    {
        $st = $this->pdo->query("
            SELECT nit, nombre_empresa
            FROM clientes
            ORDER BY nit
            LIMIT 100
        ");
        return $st->fetchAll();
    }

    /** Busca por prefijo de NIT */
    public function searchByNit(string $prefix): array
    {
        $st = $this->pdo->prepare("
            SELECT nit, nombre_empresa
            FROM clientes
            WHERE nit LIKE :pref
            ORDER BY nit
            LIMIT 10
        ");
        $st->execute([':pref' => $prefix . '%']);
        return $st->fetchAll();
    }

    /** Comprueba existencia por NIT */
    public function existsByNit(string $nit): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM clientes WHERE nit = :nit LIMIT 1");
        $st->execute([':nit' => $nit]);
        return (bool)$st->fetchColumn();
    }

    /**
     * Crea un cliente.
     * $data debe contener: nit, nombre_empresa
     * Opcionales: departamento, ciudad, direccion, metodo_pago, tipo_cliente (por nombre del catálogo)
     */
    public function create(array $data): bool
    {
        $sql = "
          INSERT INTO clientes
            (nit, nombre_empresa, departamento, ciudad, direccion, metodo_pago, tipo_cliente)
          VALUES
            (:nit, :nombre_empresa, :departamento, :ciudad, :direccion, :metodo_pago, :tipo_cliente)
        ";
        $st = $this->pdo->prepare($sql);
        return $st->execute([
            ':nit'            => $data['nit'],
            ':nombre_empresa' => $data['nombre_empresa'],
            ':departamento'   => $data['departamento'] ?? null,
            ':ciudad'         => $data['ciudad'] ?? null,
            ':direccion'      => $data['direccion'] ?? null,
            ':metodo_pago'    => $data['metodo_pago'] ?? null,
            ':tipo_cliente'   => $data['tipo_cliente'] ?? null, // nombre del catálogo
        ]);
    }
}
