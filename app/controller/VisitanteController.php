<?php
// app/controller/VisitanteController.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

header('Content-Type: application/json; charset=utf-8');

class VisitanteController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::getPDO();
        // Forzamos modo excepciones
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** POST → { success, message } */
    public function store(): void
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?? [];

            // ⚠️ Campos obligatorios (incluye id_tipo_documento)
            $required = [
                'id_tipo_documento', 'nombre_completo', 'cedula', 'cargo',
                'ciudad', 'nit', 'deporte', 'como_llegara',
                'tipo_usuario', 'canal_autorizado', 'origen',
                // en tu schema correo y celular son NOT NULL
                'correo', 'celular'
            ];

            foreach ($required as $f) {
                if (!isset($input[$f]) || trim((string)$input[$f]) === '') {
                    throw new Exception("El campo {$f} es obligatorio.");
                }
            }

            // id_tipo_documento debe ser entero > 0
            $input['id_tipo_documento'] = (int)$input['id_tipo_documento'];
            if ($input['id_tipo_documento'] <= 0) {
                throw new Exception('Tipo de documento inválido.');
            }

            // Normalizamos booleano de canal_autorizado (acepta "1"/"0", true/false)
            $input['canal_autorizado'] = filter_var($input['canal_autorizado'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($input['canal_autorizado'] === null) {
                // Si vino algo raro, lo interpretamos por igualdad estricta
                $input['canal_autorizado'] = in_array($input['canal_autorizado'], [1, '1', true], true);
            }

            // Talla solo obligatoria si deporte = Atletismo
            if (mb_strtolower(trim($input['deporte'])) === 'atletismo') {
                if (empty($input['talla_camiseta'])) {
                    throw new Exception('La talla de camiseta es obligatoria para Atletismo.');
                }
            } else {
                $input['talla_camiseta'] = $input['talla_camiseta'] ?? null;
            }

            // (Opcional) Validación rápida de FK id_tipo_documento
            // Evita error de FK con un mensaje más claro.
            $stmt = $this->pdo->prepare('SELECT 1 FROM tipo_documento WHERE id_tipo_documento = :id LIMIT 1');
            $stmt->execute([':id' => $input['id_tipo_documento']]);
            if (!$stmt->fetchColumn()) {
                throw new Exception('El tipo de documento no existe.');
            }

            // Crear visitante
            $model = new DetalleVisitante($this->pdo);
            $ok    = $model->create($input);

            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'Visitante registrado correctamente.' : 'Error al registrar visitante.'
            ]);

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}

// Dispatcher
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new VisitanteController())->store();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
