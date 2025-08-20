<?php
// app/models/CargaUsuarios.php
declare(strict_types=1);

require_once __DIR__ . '/Helpers.php';

final class CargaUsuarios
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

    private function userId(string $username): ?int
    {
        $st = $this->pdo->prepare("SELECT id_user FROM Usuarios WHERE user=:u LIMIT 1");
        $st->execute([':u' => $username]);
        $id = $st->fetchColumn();
        return $id ? (int)$id : null;
    }

    private function existsSubmarca(string $nombre): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM submarca WHERE nombre=:n LIMIT 1");
        $st->execute([':n' => $nombre]);
        return (bool)$st->fetchColumn();
    }

    private function parseSubmarcaList($s): array
    {
        $s = (string)$s;
        if (trim($s) === '') return [];
        $parts = preg_split('/[|,;]+/u', $s);
        $out = [];
        foreach ($parts as $p) {
            $n = Helpers::normalize($p);
            if ($n !== '') $out[] = $n;
        }
        return array_values(array_unique($out));
    }

    public function upsert(array $r): array
    {
        $user = trim((string)($r['user'] ?? ''));
        if ($user === '') throw new InvalidArgumentException('Fila sin "user".');

        $correo = Helpers::normalize($r['correo'] ?? '', true);
        $pws    = (string)($r['pws'] ?? '');
        $pwsHash = $pws !== '' ? password_hash($pws, PASSWORD_BCRYPT) : null;

        // rol: puede venir como id o como nombre
        $rolId = null;
        if (isset($r['rol']) && $r['rol'] !== '') {
            $rolId = is_numeric($r['rol']) ? (int)$r['rol'] : $this->h->getRolId($r['rol']);
        }

        $perfil = Helpers::normalize($r['nombreperfil'] ?? '');

        $id = $this->userId($user);
        $duplicate = $id !== null;

        if ($duplicate) {
            $sql = "UPDATE Usuarios
                       SET correo=:c, " . ($pwsHash ? "pws=:p, " : "") . " rol=:r, nombreperfil=:np
                     WHERE user=:u";
            $params = [':c' => ($correo ?: null), ':r' => $rolId, ':np' => ($perfil ?: null), ':u' => $user];
            if ($pwsHash) $params[':p'] = $pwsHash;
            $this->pdo->prepare($sql)->execute($params);
        } else {
            if (!$pwsHash) {
                // contraseña por defecto si no llega (puedes cambiarla)
                $pwsHash = password_hash('123456', PASSWORD_BCRYPT);
            }
            $sql = "INSERT INTO Usuarios (user, correo, pws, rol, nombreperfil)
                    VALUES (:u,:c,:p,:r,:np)";
            $this->pdo->prepare($sql)->execute([
                ':u' => $user, ':c' => ($correo ?: null), ':p' => $pwsHash,
                ':r' => $rolId, ':np' => ($perfil ?: null)
            ]);
            $id = (int)$this->pdo->lastInsertId();
        }

        // Manejo de submarcas (por nombre)
        if (array_key_exists('submarcas', $r)) {
            $subs = $this->parseSubmarcaList($r['submarcas']);
            // Limpia todo y vuelve a insertar si hay lista
            $this->pdo->prepare("DELETE FROM user_marca WHERE id_user=:id")->execute([':id' => $id]);

            if (!empty($subs)) {
                $ins = $this->pdo->prepare(
                    "INSERT IGNORE INTO user_marca (id_user, submarca, activo) VALUES (:u, :s, 1)"
                );
                foreach ($subs as $name) {
                    if (!$this->existsSubmarca($name)) {
                        throw new InvalidArgumentException("Submarca no existe: {$name}");
                    }
                    $ins->execute([':u' => $id, ':s' => $name]);
                }
            }
        }

        return ['status' => $duplicate ? 'updated' : 'inserted'];
    }
}
