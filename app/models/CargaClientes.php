<?php
// app/models/CargaClientes.php
declare(strict_types=1);

require_once __DIR__ . '/Helpers.php';

final class CargaClientes
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Crea (si no existen) tipos de cliente por nombre */
    public function ensureTipos(array $tipos): void
    {
        $vals = array_unique(array_filter(array_map(
            fn($v) => Helpers::normalize((string)$v),
            $tipos
        )));
        if (!$vals) return;

        $ins = $this->pdo->prepare("INSERT IGNORE INTO tipo_cliente (nombre_cliente) VALUES (:n)");
        foreach ($vals as $n) {
            if ($n !== '') $ins->execute([':n' => $n]);
        }
    }

    /** upsert fila -> 'inserted' | 'updated' */
    public function upsertFromRow(array $r): string
    {
        $nit = trim((string)($r['nit'] ?? ''));
        if ($nit === '') {
            throw new InvalidArgumentException('Fila sin NIT.');
        }

        // Normalizaciones
        $nombre = Helpers::normalize($r['nombre_empresa'] ?? '');
        if ($nombre === '') throw new InvalidArgumentException('nombre_empresa requerido.');

        $dep    = Helpers::normalize($r['departamento'] ?? '');
        $ciu    = Helpers::normalize($r['ciudad'] ?? '');
        $dir    = Helpers::normalize($r['direccion'] ?? '');
        $met    = Helpers::normalize($r['metodo_pago'] ?? '');

        // FK por nombre (nullable)
        $tipo   = Helpers::normalize($r['tipo_cliente'] ?? '');
        $tipo   = ($tipo === '') ? null : $tipo;

        // Montos (opcionales)
        $mCont  = isset($r['monto_decontado_acumulado'])
                    ? Helpers::moneyToFloat((string)$r['monto_decontado_acumulado']) : null;
        $mCred  = isset($r['monto_credito_acumulado'])
                    ? Helpers::moneyToFloat((string)$r['monto_credito_acumulado'])   : null;

        // ¿ya existe?
        $exists = $this->existsCliente($nit);

        // Si vino tipo_cliente, asegurarlo para no violar FK
        if ($tipo !== null && $tipo !== '') {
            $this->ensureTipos([$tipo]);
        }

        // Upsert
        $sql = "
            INSERT INTO clientes
              (nit, nombre_empresa, departamento, ciudad, direccion, metodo_pago,
               monto_decontado_acumulado, monto_credito_acumulado, tipo_cliente)
            VALUES
              (:nit, :nom, :dep, :ciu, :dir, :met, :mcont, :mcred, :tipo)
            ON DUPLICATE KEY UPDATE
              nombre_empresa = VALUES(nombre_empresa),
              departamento   = VALUES(departamento),
              ciudad         = VALUES(ciudad),
              direccion      = VALUES(direccion),
              metodo_pago    = VALUES(metodo_pago),
              monto_decontado_acumulado = COALESCE(VALUES(monto_decontado_acumulado), monto_decontado_acumulado),
              monto_credito_acumulado   = COALESCE(VALUES(monto_credito_acumulado),   monto_credito_acumulado),
              tipo_cliente    = VALUES(tipo_cliente)
        ";
        $this->pdo->prepare($sql)->execute([
            ':nit'   => $nit,
            ':nom'   => $nombre,
            ':dep'   => ($dep   !== '' ? $dep   : null),
            ':ciu'   => ($ciu   !== '' ? $ciu   : null),
            ':dir'   => ($dir   !== '' ? $dir   : null),
            ':met'   => ($met   !== '' ? $met   : null),
            ':mcont' => $mCont,
            ':mcred' => $mCred,
            ':tipo'  => $tipo
        ]);

        return $exists ? 'updated' : 'inserted';
    }

    private function existsCliente(string $nit): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM clientes WHERE nit = :nit LIMIT 1");
        $st->execute([':nit' => $nit]);
        return (bool)$st->fetchColumn();
    }
}
