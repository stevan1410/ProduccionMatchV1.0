<?php
// app/controller/RolesController.php
require_once __DIR__ . '/../../config/Conexion.php';

header('Content-Type: application/json');

try {
    $pdo = Conexion::getPDO('ejecutivo'); // conexión como ejecutivo

    $sql = "SELECT id_rol, rol FROM roles ORDER BY rol ASC";
    $stmt = $pdo->query($sql);
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'roles'   => $roles
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar roles.'
    ]);
}
