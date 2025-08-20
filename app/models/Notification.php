<?php
// app/models/Notification.php
declare(strict_types=1);

final class Notification
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Últimas N notificaciones del usuario (si $onlyUnread=true, solo no leídas) */
    public function getRecentByUser(int $userId, int $limit = 20, bool $onlyUnread = false): array
    {
        $sql = "
            SELECT 
                n.id_notification, n.type, n.title, n.body, n.url,
                n.entity, n.entity_id, n.created_by, n.created_at,
                nu.is_read, nu.read_at
            FROM notification_user nu
            JOIN notification n ON n.id_notification = nu.id_notification
            WHERE nu.id_user = :u " . ($onlyUnread ? " AND nu.is_read = 0 " : "") . "
            ORDER BY n.id_notification DESC
            LIMIT :lim
        ";
        $st = $this->pdo->prepare($sql);
        $st->bindValue(':u', $userId, PDO::PARAM_INT);
        $st->bindValue(':lim', max(1, (int)$limit), PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /** Cantidad de no leídas del usuario */
    public function countUnread(int $userId): int
    {
        $st = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM notification_user 
            WHERE id_user = :u AND is_read = 0
        ");
        $st->execute([':u' => $userId]);
        return (int)$st->fetchColumn();
    }

    /** Marca como leídas las notificaciones indicadas para el usuario */
    public function markRead(int $userId, array $notifIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $notifIds))));
        if (empty($ids)) return 0;

        $ph = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE notification_user 
                   SET is_read = 1, read_at = NOW()
                 WHERE id_user = ? AND id_notification IN ($ph)";
        $st  = $this->pdo->prepare($sql);
        $i   = 1;
        $st->bindValue($i++, $userId, PDO::PARAM_INT);
        foreach ($ids as $id) $st->bindValue($i++, $id, PDO::PARAM_INT);
        $st->execute();
        return $st->rowCount();
    }

    /** Marca TODAS como leídas para el usuario */
    public function markAllRead(int $userId): int
    {
        $st = $this->pdo->prepare("
            UPDATE notification_user 
               SET is_read = 1, read_at = NOW()
             WHERE id_user = :u AND is_read = 0
        ");
        $st->execute([':u' => $userId]);
        return $st->rowCount();
    }
}
