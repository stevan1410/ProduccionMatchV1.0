<?php
// app/controller/DetalleVisitanteController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/DetalleVisitante.php';

final class DetalleVisitanteController
{
    private PDO $pdo;
    public function __construct(){ $this->pdo = Conexion::getPDO(); }

    // GET ?cedula=...
    public function show(): void
    {
        $cedula = trim($_GET['cedula'] ?? '');
        if ($cedula === '') {
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>'Debe especificar una cédula.']);
            return;
        }
        $model = new DetalleVisitante($this->pdo);
        $row   = $model->findByCedula($cedula);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success'=>false,'message'=>"No se encontró visitante con cédula {$cedula}."]);
            return;
        }

        echo json_encode([
            'success' => true,
            'data'    => [
                'cedula'           => $row['cedula'],
                'nombre'           => $row['nombre_completo'],
                'cargo'            => $row['cargo'],
                'ciudad'           => $row['ciudad'],
                'nit'              => $row['nit'],
                'empresa'          => $row['empresa'],
                'deporte'          => $row['deporte'],
                'tipo_documento'   => $row['tipo_documento'],
                'como_llegara'     => $row['como_llegara'],
                'tipo_usuario'     => $row['tipo_usuario'],
                'canal_autorizado' => $row['canal_autorizado'],
                'talla_camiseta'   => $row['talla_camiseta'],
                'correo'           => $row['correo'],
                'celular'          => $row['celular'],
                'origen'           => $row['origen'],
            ]
        ]);
    }

    // POST
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success'=>false,'message'=>'Método no permitido.']);
            return;
        }

        try {
            $in = json_decode(file_get_contents('php://input'), true) ?: [];

            // >>>> IMPORTANTE: usamos nombre_completo y tipo_documento (nombre)
            $required = [
                'nombre_completo','cargo','cedula','ciudad','nit',
                'deporte','tipo_documento','correo','celular','origen'
            ];
            foreach ($required as $f) {
                if (!isset($in[$f]) || trim((string)$in[$f])==='') {
                    throw new RuntimeException("El campo {$f} es obligatorio.");
                }
            }

            if (strtolower((string)$in['deporte']) === 'atletismo' && empty($in['talla_camiseta'])) {
                throw new RuntimeException('La talla es obligatoria para Atletismo.');
            }

            $ok = (new DetalleVisitante($this->pdo))->create([
                'tipo_documento'   => $in['tipo_documento'],
                'nombre_completo'  => $in['nombre_completo'],
                'cargo'            => $in['cargo'],
                'cedula'           => $in['cedula'],
                'ciudad'           => $in['ciudad'],
                'nit'              => $in['nit'],
                'deporte'          => $in['deporte'],
                'como_llegara'     => $in['como_llegara']     ?? null,
                'tipo_usuario'     => $in['tipo_usuario']     ?? null,
                'canal_autorizado' => $in['canal_autorizado'] ?? null,
                'talla_camiseta'   => $in['talla_camiseta']   ?? null,
                'correo'           => $in['correo'],
                'celular'          => $in['celular'],
                'origen'           => $in['origen'],
            ]);

            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'Visitante registrado correctamente.' : 'Error al registrar visitante.'
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
}

// Dispatcher
$ctrl = new DetalleVisitanteController();
if ($_SERVER['REQUEST_METHOD']==='GET')  $ctrl->show();
elseif ($_SERVER['REQUEST_METHOD']==='POST') $ctrl->store();
else { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Método no permitido']); }
