<?php
// app/controller/AsignarSubmarcaController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/Conexion.php';   // ojo a la mayúscula/minúscula
require_once __DIR__ . '/../models/Submarca.php';
require_once __DIR__ . '/../models/UserMarca.php';

final class AsignarSubmarcaController
{
    private PDO $pdo;
    private Submarca $submarcaModel;
    private UserMarca $userModel;

    public function __construct()
    {
        // Usa perfil con permisos de escritura si corresponde
        $this->pdo           = Conexion::getPDO('admin');
        $this->submarcaModel = new Submarca($this->pdo);
        $this->userModel     = new UserMarca($this->pdo);
    }

    /** GET: lista de todas las submarcas y las del usuario (por NOMBRE). */
    public function index(): void
    {
        try {
            $u = $_GET['usuario'] ?? null;
            if (!$u) throw new RuntimeException('Parámetro usuario requerido.');

            // Validar usuario
            $st = $this->pdo->prepare("SELECT id_user FROM Usuarios WHERE user=:u LIMIT 1");
            $st->execute([':u' => $u]);
            if (!$st->fetchColumn()) {
                echo json_encode(['success' => false, 'message' => "Usuario '{$u}' no existe."]);
                return;
            }

            $all       = $this->submarcaModel->getAll();          // [{nombre, marca, unidad}, ...]
            $asignadas = $this->userModel->getByUser($u, true);   // ["Submarca X", "Submarca Y"]

            echo json_encode([
                'success'   => true,
                'submarcas' => $all,
                'asignadas' => $asignadas
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /** POST: asignar submarcas al usuario (por NOMBRE). */
    public function store(): void
    {
        try {
            $u    = $_POST['usuario_submarcas'] ?? null;
            $list = $_POST['submarcas'] ?? [];

            if (!$u) throw new RuntimeException('Falta usuario_submarcas.');

            // Permite que 'submarcas' llegue como string "A,B,C" o como array
            if (!is_array($list)) {
                $list = array_filter(array_map('trim', preg_split('/[|,;]+/', (string)$list)));
            }

            $this->pdo->beginTransaction();

            // 1) Desactivar todas las actuales
            $this->userModel->deactivateAll($u);

            // 2) Activar/insertar solo las seleccionadas (por nombre)
            foreach ($list as $nombre) {
                $nombre = trim((string)$nombre);
                if ($nombre === '') { continue; }
                // (opcional) valida existencia
                // if (!$this->submarcaModel->exists($nombre)) {
                //     throw new RuntimeException("Submarca no existe: {$nombre}");
                // }
                $this->userModel->assign($u, $nombre);
            }

            $this->pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Submarcas asignadas correctamente.']);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

// Routercillo
$ctrl = new AsignarSubmarcaController();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl->store();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
