<?php
// app/models/CargaSubmarcas.php
declare(strict_types=1);

final class CargaSubmarcas
{
    private PDO $pdo;
    private Helpers $h;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->h = new Helpers($pdo);
    }

    /**
     * Inserta o actualiza una submarca por nombre (PK).
     * Asegura previamente que existan la marca y la unidad.
     * @return 'inserted'|'updated'
     */
    public function upsert(string $nombre, string $marca, string $unidad): string
    {
        $nombre = Helpers::normalize($nombre);
        $marca  = Helpers::normalize($marca);
        $unidad = Helpers::normalize($unidad);

        if ($nombre === '' || $marca === '' || $unidad === '') {
            throw new InvalidArgumentException('Submarca requiere nombre, marca y unidad.');
        }

        // Garantiza existencia de FK por nombre
        $this->h->ensureMarca($marca);
        $this->h->ensureUnidad($unidad);

        $exists = $this->h->existsSubmarcaByNombre($nombre);

        $sql = "INSERT INTO submarca (nombre, marca, unidad)
                VALUES (:n,:m,:u)
                ON DUPLICATE KEY UPDATE marca=VALUES(marca), unidad=VALUES(unidad)";
        $this->pdo->prepare($sql)->execute([':n'=>$nombre, ':m'=>$marca, ':u'=>$unidad]);

        return $exists ? 'updated' : 'inserted';
    }

    /** Crea (si no existen) varias marcas a la vez */
    public function ensureMarcas(array $nombres): int
    {
        $ins = $this->pdo->prepare("INSERT IGNORE INTO marcas (marca) VALUES (:m)");
        $c = 0;
        foreach ($nombres as $m) {
            $m = Helpers::normalize((string)$m);
            if ($m === '') continue;
            if ($ins->execute([':m'=>$m])) $c += $ins->rowCount();
        }
        return $c;
    }

    /** Crea (si no existen) varias unidades a la vez */
    public function ensureUnidades(array $nombres): int
    {
        $ins = $this->pdo->prepare("INSERT IGNORE INTO unidad (nombre) VALUES (:n)");
        $c = 0;
        foreach ($nombres as $u) {
            $u = Helpers::normalize((string)$u);
            if ($u === '') continue;
            if ($ins->execute([':n'=>$u])) $c += $ins->rowCount();
        }
        return $c;
    }

    /** Listado básico de submarcas */
    public function all(): array
    {
        $st = $this->pdo->query("SELECT nombre, marca, unidad FROM submarca ORDER BY nombre");
        return $st->fetchAll();
    }
}
