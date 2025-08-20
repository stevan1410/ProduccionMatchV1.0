<?php
// app/controller/ClienteController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Helpers.php';

final class ClienteController
{
    private PDO $pdo;
    private Cliente $model;

    public function __construct()
    {
        $this->pdo   = Conexion::getPDO('admin'); // perfil con escritura
        $this->model = new Cliente($this->pdo);
    }

    /** GET → lista o búsqueda por prefijo de NIT (?q=xxx, min 3) */
    public function index(): void
    {
        $q = trim($_GET['q'] ?? '');
        $items = ($q !== '' && mb_strlen($q) >= 3)
            ? $this->model->searchByNit($q)
            : $this->model->getAll();

        echo json_encode($items);
    }

    /** POST → crea cliente (FK por nombre: tipo_cliente) */
    public function store(): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            // Requeridos mínimos
            $nit   = trim((string)($input['nit'] ?? ''));
            $nom   = Helpers::normalize($input['nombre_empresa'] ?? '');
            if ($nit === '' || $nom === '') {
                throw new RuntimeException('Campos obligatorios: nit, nombre_empresa.');
            }
            if ($this->model->existsByNit($nit)) {
                throw new RuntimeException("El cliente con NIT {$nit} ya existe.");
            }

            // Opcionales normalizados
            $data = [
                'nit'            => $nit,
                'nombre_empresa' => $nom,
                'departamento'   => Helpers::normalize($input['departamento'] ?? '') ?: null,
                'ciudad'         => Helpers::normalize($input['ciudad'] ?? '') ?: null,
                'direccion'      => Helpers::normalize($input['direccion'] ?? '') ?: null,
                'metodo_pago'    => Helpers::normalize($input['metodo_pago'] ?? '') ?: null,
                'tipo_cliente'   => Helpers::normalize($input['tipo_cliente'] ?? '') ?: null, // ← nombre del catálogo
            ];

            $ok = $this->model->create($data);

            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'Cliente registrado correctamente.' : 'Error al registrar cliente.'
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

// Dispatcher
$ctrl = new ClienteController();
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $ctrl->index();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl->store();
} else {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Método no permitido']);
}
