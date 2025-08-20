<?php
// app/controller/AuthController.php
require_once __DIR__ . '/../../config/Conexion.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/LoginLog.php';

class AuthController
{
    private PDO    $pdo;
    private string $basePath;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Conexión como ejecutivo (tu entorno actual)
        $this->pdo = Conexion::getPDO('ejecutivo');

        // Calcula ruta relativa a public/
        $this->basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['login'])) {
            $this->redirect('index.php');
        }

        $log = new LoginLog($this->pdo);

        try {
            $u = trim($_POST['usuario'] ?? '');
            $p = $_POST['password']     ?? '';

            if ($u === '' || $p === '') {
                // No registramos aquí para no ensuciar log con submits en blanco
                throw new Exception('Usuario y contraseña requeridos.');
            }

            $userModel = new Usuario($this->pdo);
            $data = $userModel->findByUsername($u);

            if (!$data) {
                // Usuario no existe
                $log->logLoginFail($u, 'usuario_no_encontrado');
                throw new Exception('Usuario no encontrado.');
            }

            $userModel->load($data);

            if (!$userModel->verifyPassword($p)) {
                // Contraseña incorrecta
                $log->logLoginFail($u, 'contrasena_incorrecta');
                throw new Exception('Contraseña incorrecta.');
            }

            // Login correcto → session + log
            $_SESSION['id_user'] = (int)$userModel->id_user;
            $_SESSION['user']    = $userModel->user;
            $_SESSION['rol']     = (int)$userModel->rol;

            // registra login ok
            $log->logLoginOk((int)$userModel->id_user, $userModel->user);

            // Mapea rol → dashboard
            $routes = [
                1 => 'dashboardAdmin.php',
                2 => 'dashboardCartera.php',
                3 => 'dashboardVentas.php',
                4 => 'dashboardIngreso.php',
                5 => 'dashboardBoletas.php',
            ];

            if (!isset($routes[$userModel->rol])) {
                throw new Exception('Rol no válido.');
            }

            $this->redirect($routes[$userModel->rol]);

        } catch (Exception $e) {
            error_log('[AuthController] ' . $e->getMessage());
            $_SESSION['auth_error'] = APP_DEBUG
                ? $e->getMessage()
                : 'Error de autenticación.';
            $this->redirect('index.php');
        }
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        try {
            // Log de cierre si hay usuario en sesión
            if (!empty($_SESSION['id_user']) && !empty($_SESSION['user'])) {
                $log = new LoginLog($this->pdo);
                $log->logLogout((int)$_SESSION['id_user'], (string)$_SESSION['user']);
            }
        } catch (Throwable $t) {
            // No interrumpir el logout por fallo de log
            error_log('[AuthController][logout][log] ' . $t->getMessage());
        }

        session_unset();
        session_destroy();
        $this->redirect('index.php');
    }

    private function redirect(string $file): void
    {
        $url = $this->basePath . '/' . $file;
        if (!headers_sent()) {
            header("Location: $url");
        } else {
            echo "<script>window.location.href='$url';</script>";
        }
        exit;
    }

    /** Muestra formulario login */
    public function showLoginForm(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        require __DIR__ . '/../views/login.php';
    }
}
