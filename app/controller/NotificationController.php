<?php
// app/controller/NotificationController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Notification.php';

final class NotificationController
{
    private PDO $pdo;
    private Notification $model;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO();
        $this->model = new Notification($this->pdo);
    }

    /** Obtiene el id_user desde la sesión, tratando varios nombres comunes */
    private function resolveUserId(): ?int
    {
        $uid = $_SESSION['id_user'] ?? ($_SESSION['user_id'] ?? null);
        if ($uid) return (int)$uid;

        // Intento por username
        $username = $_SESSION['user'] ?? null;
        if ($username) {
            $st = $this->pdo->prepare("SELECT id_user FROM Usuarios WHERE user = :u LIMIT 1");
            $st->execute([':u' => $username]);
            $id = $st->fetchColumn();
            if ($id) return (int)$id;
        }

        // Intento por nombreperfil
        $np = $_SESSION['nombreperfil'] ?? null;
        if ($np) {
            $st = $this->pdo->prepare("SELECT id_user FROM Usuarios WHERE nombreperfil = :n LIMIT 1");
            $st->execute([':n' => $np]);
            $id = $st->fetchColumn();
            if ($id) return (int)$id;
        }

        return null;
    }

    /* ============ GET endpoints ============ */
    public function index(): void
    {
        $uid = $this->resolveUserId();
        if (!$uid) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'No autenticado.']);
            return;
        }

        $action = strtolower(trim($_GET['action'] ?? 'recent'));
        $limit  = (int)($_GET['limit'] ?? 15);
        $onlyUnread = isset($_GET['unread']) && (int)$_GET['unread'] === 1;

        try {
            switch ($action) {
                case 'count':
                    $unread = $this->model->countUnread($uid);
                    echo json_encode(['success' => true, 'unread' => $unread]);
                    break;

                case 'recent':    // default
                default:
                    $items  = $this->model->getRecentByUser($uid, $limit, $onlyUnread);
                    $unread = $this->model->countUnread($uid);
                    echo json_encode([
                        'success' => true,
                        'items'   => $items,
                        'unread'  => $unread
                    ]);
                    break;
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /* ============ POST endpoints ============ */
    public function update(): void
    {
        $uid = $this->resolveUserId();
        if (!$uid) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'No autenticado.']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) $input = $_POST; // soporte form-data/simple

        try {
            if (!empty($input['all'])) {
                $affected = $this->model->markAllRead($uid);
                $unread   = $this->model->countUnread($uid);
                echo json_encode([
                    'success'  => true,
                    'message'  => 'Todas marcadas como leídas.',
                    'affected' => $affected,
                    'unread'   => $unread
                ]);
                return;
            }

            $ids = $input['ids'] ?? [];
            if (!is_array($ids) || empty($ids)) {
                throw new InvalidArgumentException('Debe enviar ids o all=true.');
            }

            $affected = $this->model->markRead($uid, $ids);
            $unread   = $this->model->countUnread($uid);
            echo json_encode([
                'success'  => true,
                'message'  => 'Notificaciones marcadas como leídas.',
                'affected' => $affected,
                'unread'   => $unread
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

/* Router simplito */
$ctrl = new NotificationController();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $ctrl->update();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
