<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/Conexion.php';

try {
  $pdo = Conexion::getPDO();
  $sql = "SELECT nombre_documento FROM tipo_documento ORDER BY nombre_documento";
  $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
  echo json_encode($rows);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
}
