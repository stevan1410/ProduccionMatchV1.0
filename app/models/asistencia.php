<?php
class Asistencia {
  private PDO $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function registrar(array $data): bool {
    $stmt = $this->pdo->prepare("INSERT INTO asistencia (id_detalle, fecha) VALUES (:id_detalle, NOW())");
    return $stmt->execute([
      ':id_detalle' => $data['id_detalle']
    ]);
  }
}
