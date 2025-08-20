<?php
// app/models/Precarga.php
declare(strict_types=1);

final class Precarga
{
    private PDO $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /* ------------ helpers ------------ */

    public static function normalize(?string $s, bool $forEmail = false): string
    {
        $s = trim((string)$s);
        if ($s === '') return $s;

        $s = preg_replace('/\x{00A0}/u', ' ', $s);
        $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s);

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

        $s = preg_replace('/\s+/u', ' ', $s);

        if ($forEmail) {
            $s = preg_replace('/[^A-Za-z0-9@\.\_\-\+\s]/', '', $s);
            $s = trim($s);
            return strtolower($s);
        }

        $s = preg_replace('/[^\p{L}\p{N}\s\@\.\,\-\_\(\)\/\+\#\:]/u', '', $s);
        return trim($s);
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

    private function existsSubmarcaByNombre(string $nombre): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n'=>$nombre]);
        return (bool)$st->fetchColumn();
    }

    private function ensureMarca(string $marca): void
    {
        if ($marca === '') return;
        $this->pdo->prepare("INSERT IGNORE INTO marcas (marca) VALUES (:m)")
                  ->execute([':m'=>$marca]);
    }

    private function ensureUnidad(string $unidad): void
    {
        if ($unidad === '') return;
        $this->pdo->prepare("INSERT IGNORE INTO unidad (nombre) VALUES (:n)")
                  ->execute([':n'=>$unidad]);
    }

    private function resolveSubmarca(?string $nombre): ?string
    {
        $nombre = self::normalize($nombre ?? '');
        if ($nombre === '') return null;
        $st = $this->pdo->prepare("SELECT nombre FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n'=>$nombre]);
        $ok = $st->fetchColumn();
        return $ok ? $nombre : null;
    }

    /* ------------ upserts (devuelven 'inserted'|'updated' y bandera duplicate) ------------ */

    // PRODUCTO (sku PK) -> ahora con cantidad(INT) y submarca(VARCHAR nombre)
    public function upsertProducto(array $r): array
    {
        $sku = trim((string)($r['sku'] ?? ''));
        if ($sku === '') throw new InvalidArgumentException('Fila sin SKU.');

        $nombre   = self::normalize($r['nombre'] ?? '');
        $valor    = isset($r['valor_unitario']) ? self::moneyToFloat((string)$r['valor_unitario']) : 0.0;
        $cantidad = isset($r['cantidad']) && trim((string)$r['cantidad']) !== '' ? (int)$r['cantidad'] : 0;

        // aceptar 'submarca' por nombre (o vacío -> NULL)
        $submarca  = $this->resolveSubmarca($r['submarca'] ?? null);

        $duplicate = $this->existsBy('producto', 'sku', $sku);

        $sql = "INSERT INTO producto (sku,nombre,valor_unitario,cantidad,submarca)
                VALUES (:sku,:nom,:val,:cant,:sub)
                ON DUPLICATE KEY UPDATE
                    nombre=VALUES(nombre),
                    valor_unitario=VALUES(valor_unitario),
                    cantidad=VALUES(cantidad),
                    submarca=VALUES(submarca)";
        $this->pdo->prepare($sql)->execute([
            ':sku'=>$sku, ':nom'=>$nombre, ':val'=>$valor, ':cant'=>$cantidad,
            ':sub'=>$submarca
        ]);

        return ['status' => $duplicate ? 'updated' : 'inserted', 'duplicate' => $duplicate];
    }

    // CLIENTE (PK nit) -> incluye metodo_pago
    public function upsertClienteFromRow(array $r): array
    {
        $nit = trim((string)($r['nit'] ?? ''));
        if ($nit === '') throw new InvalidArgumentException('Fila sin NIT.');

        $duplicate = $this->existsBy('clientes', 'nit', $nit);

        $nombre = self::normalize($r['nombre_empresa'] ?? '');
        $dep    = self::normalize($r['departamento'] ?? '');
        $ciu    = self::normalize($r['ciudad'] ?? '');
        $dir    = self::normalize($r['direccion'] ?? '');
        $mpago  = self::normalize($r['metodo_pago'] ?? '');

        $idTipo = $this->getTipoClienteId($r['id_tipo_cliente'] ?? ($r['tipo_cliente'] ?? null));
        $mCont  = isset($r['monto_decontado_acumulado']) ? self::moneyToFloat((string)$r['monto_decontado_acumulado']) : 0.0;
        $mCred  = isset($r['monto_credito_acumulado'])   ? self::moneyToFloat((string)$r['monto_credito_acumulado'])   : 0.0;

        $sql = "INSERT INTO clientes
                  (nit,nombre_empresa,departamento,ciudad,direccion,metodo_pago,
                   monto_decontado_acumulado,monto_credito_acumulado,id_tipo_cliente)
                VALUES (:nit,:nom,:dep,:ciu,:dir,:mp,:mcont,:mcred,:idtipo)
                ON DUPLICATE KEY UPDATE
                  nombre_empresa=VALUES(nombre_empresa),
                  departamento=VALUES(departamento),
                  ciudad=VALUES(ciudad),
                  direccion=VALUES(direccion),
                  metodo_pago=VALUES(metodo_pago),
                  monto_decontado_acumulado=VALUES(monto_decontado_acumulado),
                  monto_credito_acumulado=VALUES(monto_credito_acumulado),
                  id_tipo_cliente=VALUES(id_tipo_cliente)";
        $this->pdo->prepare($sql)->execute([
            ':nit'=>$nit, ':nom'=>$nombre, ':dep'=>$dep, ':ciu'=>$ciu, ':dir'=>$dir, ':mp'=>$mpago ?: null,
            ':mcont'=>$mCont, ':mcred'=>$mCred, ':idtipo'=>$idTipo
        ]);

        return ['status' => $duplicate ? 'updated' : 'inserted', 'duplicate' => $duplicate];
    }

    // DETALLE_VISITANTE (UK cedula) -> igual que antes
    public function upsertDetalleVisitanteFromRow(array $r): array
    {
        $cedula = trim((string)($r['cedula'] ?? ''));
        $nit    = trim((string)($r['nit'] ?? ''));
        if ($cedula === '' || $nit === '') {
            throw new InvalidArgumentException('Visitante requiere cédula y NIT.');
        }

        $duplicate = $this->existsBy('detalle_visitante', 'cedula', $cedula);

        $idTipoDoc = $this->getTipoDocumentoId($r['id_tipo_documento'] ?? ($r['tipo_documento'] ?? null));
        if (!$idTipoDoc) throw new InvalidArgumentException('Tipo de documento inválido.');

        $nombre  = self::normalize($r['nombre_completo'] ?? '');
        $cargo   = self::normalize($r['cargo'] ?? '');
        $ciudadV = self::normalize($r['ciudad_visitante'] ?? ($r['ciudad_v'] ?? ($r['ciudad'] ?? '')));
        $deporte = self::normalize($r['deporte'] ?? '');
        $llegara = self::normalize($r['como_llegara'] ?? '');
        $tipoUsu = self::normalize($r['tipo_usuario'] ?? '');
        $canal   = self::boolish($r['canal_autorizado'] ?? '');
        $talla   = self::normalize($r['talla_camiseta'] ?? '');
        $correo  = self::normalize($r['correo'] ?? '', true);
        $celular = self::normalize($r['celular'] ?? '');
        $origen  = strtolower(trim((string)($r['origen'] ?? 'precargado')));
        if (!in_array($origen, ['precargado','nuevo'], true)) $origen = 'precargado';

        $sql = "INSERT INTO detalle_visitante
                  (id_tipo_documento, nombre_completo, cargo, cedula, ciudad, nit, deporte,
                   como_llegara, tipo_usuario, canal_autorizado, talla_camiseta, correo, celular, origen)
                VALUES
                  (:td, :nom, :car, :ced, :ciu, :nit, :dep, :lleg, :tipo, :can, :talla, :mail, :cel, :org)
                ON DUPLICATE KEY UPDATE
                  id_tipo_documento=VALUES(id_tipo_documento),
                  nombre_completo=VALUES(nombre_completo),
                  cargo=VALUES(cargo),
                  ciudad=VALUES(ciudad),
                  nit=VALUES(nit),
                  deporte=VALUES(deporte),
                  como_llegara=VALUES(como_llegara),
                  tipo_usuario=VALUES(tipo_usuario),
                  canal_autorizado=VALUES(canal_autorizado),
                  talla_camiseta=VALUES(talla_camiseta),
                  correo=VALUES(correo),
                  celular=VALUES(celular),
                  origen=VALUES(origen)";
        $this->pdo->prepare($sql)->execute([
            ':td'=>$idTipoDoc, ':nom'=>$nombre, ':car'=>$cargo, ':ced'=>$cedula, ':ciu'=>$ciudadV,
            ':nit'=>$nit, ':dep'=>$deporte, ':lleg'=>$llegara, ':tipo'=>$tipoUsu, ':can'=>$canal,
            ':talla'=>$talla ?: null, ':mail'=>$correo, ':cel'=>$celular, ':org'=>$origen
        ]);

        return ['status' => $duplicate ? 'updated' : 'inserted', 'duplicate' => $duplicate];
    }

    // SUBMARCA -> nombre PK, y marca/unidad por texto. Crea marca/unidad si no existen.
    public function upsertSubmarca(array $r): array
    {
        $nombre = self::normalize($r['nombre'] ?? '');
        $marca  = self::normalize($r['marca'] ?? '');
        $unidad = self::normalize($r['unidad'] ?? '');

        if ($nombre === '' || $marca === '' || $unidad === '') {
            throw new InvalidArgumentException('Submarca incompleta (nombre, marca, unidad).');
        }

        // asegurar marcas/unidades base
        $this->ensureMarca($marca);
        $this->ensureUnidad($unidad);

        $duplicate = $this->existsSubmarcaByNombre($nombre);

        $sql = "INSERT INTO submarca (nombre, marca, unidad)
                VALUES (:n,:m,:u)
                ON DUPLICATE KEY UPDATE
                  marca=VALUES(marca),
                  unidad=VALUES(unidad)";
        $this->pdo->prepare($sql)->execute([':n'=>$nombre, ':m'=>$marca, ':u'=>$unidad]);

        return ['status' => $duplicate ? 'updated' : 'inserted', 'duplicate' => $duplicate];
    }

    // USUARIOS + asignación de SUBMARCAS (por nombre)
    public function upsertUsuarioYMarcas(array $r): array
    {
        $user   = trim((string)($r['user'] ?? ''));
        if ($user === '') throw new InvalidArgumentException('Fila de usuario sin "user".');

        $mail   = self::normalize($r['correo'] ?? '', true);
        $pws    = self::maybeHashPassword($r['pws'] ?? null);
        $rolId  = $this->getRolId($r['rol'] ?? null);
        $perfil = self::normalize($r['nombreperfil'] ?? '');

        $duplicate = $this->existsBy('Usuarios', 'user', $user);

        if ($duplicate) {
            $sql = "UPDATE Usuarios SET correo=:c, ".($pws ? "pws=:pws, " : "")." rol=:r, nombreperfil=:np WHERE user=:u";
            $params = [':c'=>$mail ?: null, ':r'=>$rolId, ':np'=>$perfil ?: null, ':u'=>$user];
            if ($pws) $params[':pws'] = $pws;
            $this->pdo->prepare($sql)->execute($params);

            $st = $this->pdo->prepare("SELECT id_user FROM Usuarios WHERE user=:u LIMIT 1");
            $st->execute([':u'=>$user]);
            $idUser = (int)$st->fetchColumn();
        } else {
            $sql = "INSERT INTO Usuarios (user, correo, pws, rol, nombreperfil) VALUES (:u,:c,:p,:r,:np)";
            $this->pdo->prepare($sql)->execute([
                ':u'=>$user, ':c'=>$mail ?: null, ':p'=>$pws, ':r'=>$rolId, ':np'=>$perfil ?: null
            ]);
            $idUser = (int)$this->pdo->lastInsertId();
        }

        // Asignación de submarcas (por nombre)
        if (isset($r['submarcas']) && trim((string)$r['submarcas']) !== '') {
            $nombres = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)$r['submarcas'])));
            // limpiamos asignaciones anteriores
            $this->pdo->prepare("DELETE FROM user_marca WHERE id_user=:id")->execute([':id'=>$idUser]);

            $ins = $this->pdo->prepare("INSERT IGNORE INTO user_marca (id_user, submarca, activo) VALUES (:u,:s,1)");
            foreach ($nombres as $sub) {
                $subNorm = self::normalize($sub);
                if ($subNorm === '') continue;
                // validar que la submarca exista
                if ($this->existsSubmarcaByNombre($subNorm)) {
                    $ins->execute([':u'=>$idUser, ':s'=>$subNorm]);
                }
            }
        }

        return ['status' => $duplicate ? 'updated' : 'inserted', 'duplicate' => $duplicate];
    }
}
