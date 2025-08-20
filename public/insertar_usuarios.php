<?php
session_start();

//localhost/eventmatch/public/insertar_usuarios.php?key=CLAVESECRETA123

// === 1. Protección con clave secreta ===
$claveEsperada = 'CLAVESECRETA123'; // 👈 cámbiala por seguridad
if (!isset($_GET['key']) || $_GET['key'] !== $claveEsperada) {
    http_response_code(403);
    die('🔒 Acceso denegado');
}

// === 2. Conexión y configuración ===
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/Conexion.php';
require_once __DIR__ . '/../app/models/Usuario.php';

$pdo = Conexion::getPDO('admin'); // 👈 usa perfil con permisos de inserción
$usuarioModel = new Usuario($pdo);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insertar'])) {
    $username = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol      = isset($_POST['rol']) ? (int) $_POST['rol'] : 0;

    if ($username === '' || $password === '' || $rol <= 0) {
        $message = '❗ Por favor completa todos los campos.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $created = $usuarioModel->create($username, $hash, $rol);
            $message = $created
                ? "✅ Usuario <strong>{$username}</strong> creado correctamente con rol <strong>{$rol}</strong>."
                : '❌ Error al crear el usuario. Revisa la conexión o el modelo.';
        } catch (Exception $e) {
            $message = (defined('APP_DEBUG') && APP_DEBUG)
                ? '❌ Excepción: ' . $e->getMessage()
                : '❌ Error al crear el usuario.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Insertar Usuario</title>
  <!-- Tailwind CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white p-8 rounded shadow-md w-full max-w-md">
    <h1 class="text-2xl mb-6 text-center">Crear Usuario</h1>

    <?php if ($message): ?>
      <div class="mb-4 text-center text-sm <?php echo strpos($message, '✅') !== false ? 'text-green-600' : 'text-red-600'; ?>">
        <?= $message ?>
      </div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="mb-4">
        <label for="usuario" class="block mb-1">Usuario</label>
        <input type="text" name="usuario" id="usuario" class="w-full border rounded px-3 py-2" required>
      </div>

      <div class="mb-4">
        <label for="password" class="block mb-1">Contraseña</label>
        <input type="password" name="password" id="password" class="w-full border rounded px-3 py-2" required>
      </div>

      <div class="mb-6">
        <label for="rol" class="block mb-1">Rol</label>
        <select name="rol" id="rol" class="w-full border rounded px-3 py-2" required>
          <option value="">-- Selecciona un rol --</option>
          <option value="1">Admin</option>
          <option value="2">Cartera</option>
          <option value="3">Ejecutivos</option>
          <option value="4">Ingreso</option>
          <option value="5">Boletas</option>

        </select>
      </div>

      <button type="submit" name="insertar" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 transition">
        Insertar Usuario
      </button>
    </form>

    <p class="mt-4 text-center text-sm text-gray-600">
      Luego ve a <code>index.php</code> para probar el login y comprobar la redirección.
    </p>
  </div>
</body>
</html>
