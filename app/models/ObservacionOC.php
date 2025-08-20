<?php
// app/models/ObservacionOC.php
declare(strict_types=1);

/**
 * ObservacionOC
 * Maneja observaciones ligadas DIRECTO a la OC (id_oc).
 * Tablas: orden_compra, observacion_aprobacion_oc
 */
final class ObservacionOC
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Lista observaciones por OC (sin estado/aprobador).
     * @param int $idOc
     * @return array<int, array{id_observacion:int, origen:string, usuario:string, comentario:string, fecha:string}>
     */
    public function listarPorOC(int $idOc): array
    {
        $sql = "
            SELECT
              o.id_observacion,
              o.origen,
              o.usuario,
              o.comentario,
              DATE_FORMAT(o.fecha_observacion, '%Y-%m-%d %H:%i') AS fecha
            FROM observacion_aprobacion_oc o
            WHERE o.id_oc = :id
            ORDER BY o.fecha_observacion ASC, o.id_observacion ASC
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $idOc]);

        $out = [];
        while ($row = $st->fetch()) {
            $out[] = [
                'id_observacion' => (int)$row['id_observacion'],
                'origen'         => (string)$row['origen'],
                'usuario'        => (string)$row['usuario'],
                'comentario'     => (string)$row['comentario'],
                'fecha'          => (string)$row['fecha'],
            ];
        }
        return $out;
    }

    /**
     * Crea una observación para la OC (sin tocar aprobaciones).
     * @param int $idOc
     * @param string $usuario
     * @param string $comentario
     * @param 'ventas'|'cartera' $origen
     * @return int ID de la observación creada
     */
    public function crearParaOC(int $idOc, string $usuario, string $comentario, string $origen = 'ventas'): int
    {
        if ($idOc <= 0 || $usuario === '' || trim($comentario) === '') {
            throw new InvalidArgumentException('Datos de observación inválidos.');
        }

        $st = $this->pdo->prepare("
            INSERT INTO observacion_aprobacion_oc (id_oc, origen, usuario, comentario)
            VALUES (:id, :origen, :user, :coment)
        ");
        $st->execute([
            ':id'     => $idOc,
            ':origen' => $origen === 'cartera' ? 'cartera' : 'ventas',
            ':user'   => $usuario,
            ':coment' => $comentario,
        ]);
        return (int)$this->pdo->lastInsertId();
    }
}
