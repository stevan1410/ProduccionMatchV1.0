<?php
// app/models/UserMarca.php
declare(strict_types=1);

final class UserMarca
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    /** Devuelve las submarcas (por NOMBRE) asignadas a un usuario.
     *  $onlyActive=true -> solo activas.
     */
    public function getByUser(string $username, bool $onlyActive = false): array
    {
        $sql = "SELECT um.submarca
                  FROM user_marca um
                  JOIN Usuarios u ON u.id_user = um.id_user
                 WHERE u.user = :u" . ($onlyActive ? " AND um.activo = 1" : "");
        $st = $this->pdo->prepare($sql);
        $st->execute([':u' => $username]);
        return $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /** Pone todas las asignaciones del usuario en inactivo=0 */
    public function deactivateAll(string $username): bool
    {
        $sql = "UPDATE user_marca um
                   JOIN Usuarios u ON u.id_user = um.id_user
                   SET um.activo = 0
                 WHERE u.user = :u";
        $st = $this->pdo->prepare($sql);
        $st->execute([':u' => $username]);
        return $st->rowCount() > 0;
    }

    /** Upsert por NOMBRE de submarca: si existe, la reactiva; si no, la crea */
    public function assign(string $username, string $submarcaNombre): bool
    {
        $sql = "INSERT INTO user_marca (id_user, submarca, activo)
                SELECT u.id_user, :sm, 1
                  FROM Usuarios u
                 WHERE u.user = :u
                ON DUPLICATE KEY UPDATE activo = VALUES(activo)";
        $st = $this->pdo->prepare($sql);
        $st->execute([':u' => $username, ':sm' => $submarcaNombre]);
        return $st->rowCount() > 0;
    }
}
