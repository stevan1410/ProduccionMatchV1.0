<?php
// app/models/Helpers.php
declare(strict_types=1);

final class Helpers
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /* ------------ helpers ------------ */
    /** Devuelve una clave "normalizada" para comparar textos (sin tildes, minúsculas, sin espacios/puntuación). */

public static function normalize(?string $s, bool $forEmail = false): string
{
    $s = trim((string)$s);
    if ($s === '') return $s;

    // Reemplaza NBSP y quita controles
    $s = preg_replace('/\x{00A0}/u', ' ', $s);
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s);

    // Quita el caracter de reemplazo U+FFFD (�) si vino por mala decodificación
    $s = preg_replace('/\x{FFFD}/u', '', $s);

    // Quita tildes
    if (class_exists('Transliterator')) {
        $s = Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC')->transliterate($s);
    } else {
        $tmp = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($tmp !== false) $s = $tmp;
        $s = strtr($s, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U',
            'ñ'=>'n','Ñ'=>'N','ü'=>'u','Ü'=>'U'
        ]);
    }

    // Colapsa espacios
    $s = preg_replace('/\s+/u', ' ', $s);

    if ($forEmail) {
        $s = preg_replace('/[^A-Za-z0-9@\.\_\-\+\s]/', '', $s);
        $s = trim($s);
        return strtolower($s);
    }

    $s = preg_replace('/[^\p{L}\p{N}\s\@\.\,\-\_\(\)\/\+\#\:]/u', '', $s);
    return trim($s);
}

/** Devuelve una clave "doblada": sin tildes/espacios/puntuación y en minúscula */
public static function foldKey(string $s): string
{
    $s = self::normalize($s);
    $s = strtolower($s);
    return preg_replace('/[^a-z0-9]/', '', $s) ?? '';
}

/**
 * Resuelve el NOMBRE canónico en `tipo_documento(nombre_documento)` a partir de lo que venga en CSV.
 * Acepta abreviaturas (cc, ce, ti), nombres sin tildes o con pequeños errores.
 * Devuelve `null` si no se puede mapear razonablemente.
 */
public function resolveTipoDocumento(?string $raw): ?string
{
    $val = self::normalize($raw ?? '');
    if ($val === '') return null;

    // 1) coincidencia exacta
    $st = $this->pdo->prepare("SELECT nombre_documento FROM tipo_documento WHERE nombre_documento = :n LIMIT 1");
    $st->execute([':n' => $val]);
    $ok = $st->fetchColumn();
    if ($ok) return (string)$ok;

    // 2) por clave "doblada"
    $fold = self::foldKey($val);
    $all  = $this->pdo->query("SELECT nombre_documento FROM tipo_documento");
    $candidatos = [];
    while ($row = $all->fetchColumn()) {
        $candidatos[] = (string)$row;
        if (self::foldKey((string)$row) === $fold) return (string)$row;
    }

    // 3) sinónimos comunes
    $map = [
        'cc' => 'Cédula de ciudadanía',
        'cedula' => 'Cédula de ciudadanía',
        'ceduladeciudadania' => 'Cédula de ciudadanía',

        'ce' => 'Cédula de extranjería',
        'ceduladeextranjeria' => 'Cédula de extranjería',

        'ti' => 'Tarjeta de identidad',
        'tarjetadeidentidad' => 'Tarjeta de identidad',

        'pasaporte' => 'Pasaporte',
    ];
    $k = self::foldKey($val);
    if (isset($map[$k])) return $map[$k];

    // 4) última oportunidad: Levenshtein sobre la clave doblada (tolerante a 2-4 errores)
    $best = null; $bestDist = PHP_INT_MAX;
    foreach ($candidatos as $cand) {
        $dist = levenshtein(self::foldKey($cand), $fold);
        if ($dist < $bestDist) { $bestDist = $dist; $best = $cand; }
    }
    // umbral: para strings ~18-22, tolera hasta 4 cambios
    if ($best !== null && $bestDist <= 4) return $best;

    return null;
}


    public static function moneyToFloat(string $v): float
    {
        $v = trim($v);
        $v = str_replace([' ', '$'], '', $v);
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $v)) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } else {
            $v = str_replace(',', '', $v);
        }
        return (float)$v;
    }

    private function findIdByName(string $table, string $nameCol, string $nameVal, string $idCol): ?int
    {
        $st = $this->pdo->prepare("SELECT {$idCol} FROM {$table} WHERE {$nameCol} = :n LIMIT 1");
        $st->execute([':n' => $nameVal]);
        $id = $st->fetchColumn();
        return $id ? (int)$id : null;
    }

    public function getRolId($rol): ?int
    {
        if ($rol === '' || $rol === null) return null;
        if (is_numeric($rol)) return (int)$rol;
        return $this->findIdByName('roles', 'rol', (string)$rol, 'id_rol');
    }

    public function getTipoClienteId($tipo): ?int
    {
        if ($tipo === '' || $tipo === null) return null;
        if (is_numeric($tipo)) return (int)$tipo;
        $tipo = self::normalize((string)$tipo);
        return $this->findIdByName('tipo_cliente', 'nombre_cliente', $tipo, 'id_tipo_cliente');
    }

    public function getTipoDocumentoId($tipoDoc): ?int
    {
        if ($tipoDoc === '' || $tipoDoc === null) return null;
        if (is_numeric($tipoDoc)) return (int)$tipoDoc;
        $tipoDoc = self::normalize((string)$tipoDoc);
        return $this->findIdByName('tipo_documento', 'nombre_documento', $tipoDoc, 'id_tipo_documento');
    }

    public static function boolish($v): int
    {
        $v = strtolower(trim((string)$v));
        if ($v === '' || $v === '0' || $v === 'no' || $v === 'false' || $v === 'f' || $v === 'n') return 0;
        return 1;
    }

    private static function maybeHashPassword(?string $pws): ?string
    {
        if ($pws === null || $pws === '') return null;
        if (preg_match('/^\$2y\$/', $pws)) return $pws;
        return password_hash($pws, PASSWORD_BCRYPT);
    }

    /* ------------ exists & ensure helpers ------------ */

    private function existsBy(string $table, string $col, $val): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM {$table} WHERE {$col} = :v LIMIT 1");
        $st->execute([':v' => $val]);
        return (bool)$st->fetchColumn();
    }

    public function existsSubmarcaByNombre(string $nombre): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n'=>$nombre]);
        return (bool)$st->fetchColumn();
    }

    public function ensureMarca(string $marca): void
    {
        if ($marca === '') return;
        $this->pdo->prepare("INSERT IGNORE INTO marcas (marca) VALUES (:m)")
                  ->execute([':m'=>$marca]);
    }

    public function ensureUnidad(string $unidad): void
    {
        if ($unidad === '') return;
        $this->pdo->prepare("INSERT IGNORE INTO unidad (nombre) VALUES (:n)")
                  ->execute([':n'=>$unidad]);
    }

    public function resolveSubmarca(?string $nombre): ?string
    {
        $nombre = self::normalize($nombre ?? '');
        if ($nombre === '') return null;
        $st = $this->pdo->prepare("SELECT nombre FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n'=>$nombre]);
        $ok = $st->fetchColumn();
        return $ok ? $nombre : null;
    }
}
