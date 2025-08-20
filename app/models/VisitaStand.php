<?php
// app/models/VisitaStand.php
declare(strict_types=1);

final class VisitaStand
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /**
     * Busca visitate por cédula en detalle_visitante y resuelve su id_registro (registro_asistencia).
     * Retorna null si no encuentra el detalle o si no tiene registro_asistencia.
     */
    public function buscarPorCedula(string $cedula): ?array
    {
        $sql = "SELECT 
                    dv.id_detalle,
                    dv.nombre_completo AS nombre,
                    dv.cedula,
                    dv.correo,
                    dv.celular,
                    dv.nit
                FROM detalle_visitante dv
                WHERE dv.cedula = :cedula
                LIMIT 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([':cedula' => $cedula]);
        $dv = $st->fetch();
        if (!$dv) return null;

        // buscar el id_registro más reciente asociado a ese id_detalle
        $st2 = $this->pdo->prepare("
            SELECT id_registro
            FROM registro_asistencia
            WHERE id_detalle = :id_detalle
            ORDER BY fecha_asistencia DESC, id_registro DESC
            LIMIT 1
        ");
        $st2->execute([':id_detalle' => (int)$dv['id_detalle']]);
        $idReg = $st2->fetchColumn();
        if (!$idReg) {
            // no tiene registro_asistencia todavía
            return null;
        }

        return [
            'id_detalle'  => (int)$dv['id_detalle'],
            'id_registro' => (int)$idReg,
            'nombre'      => (string)$dv['nombre'],
            'cedula'      => (string)$dv['cedula'],
            'correo'      => (string)$dv['correo'],
            'celular'     => (string)$dv['celular'],
            'nit'         => (string)$dv['nit'],
        ];
    }

    /**
     * Devuelve las MARCAS principales (distinct) habilitadas para el usuario
     * a partir de sus submarcas activas en user_marca.
     */
    public function marcasPorUsuario(int $idUser): array
    {
        $sql = "SELECT DISTINCT s.marca
                FROM user_marca um
                JOIN submarca s ON s.nombre = um.submarca
                WHERE um.id_user = :u AND um.activo = 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([':u' => $idUser]);
        $rows = $st->fetchAll();
        return array_values(array_map(fn($r) => (string)$r['marca'], $rows ?: []));
    }

    /**
     * Inserta visitas del mismo id_registro para múltiples marcas.
     * Evita duplicados (misma marca ya registrada hoy para ese id_registro).
     */
    public function registrarVisita(int $idRegistro, array $marcas): array
    {
        if ($idRegistro <= 0 || empty($marcas)) {
            return ['insertados' => 0, 'omitidos' => 0, 'detalles' => []];
        }

        // Verificación de existencia de id_registro
        $chk = $this->pdo->prepare("SELECT 1 FROM registro_asistencia WHERE id_registro = :r LIMIT 1");
        $chk->execute([':r' => $idRegistro]);
        if (!$chk->fetchColumn()) {
            throw new RuntimeException('id_registro no existe.');
        }

        $ins = $this->pdo->prepare("
            INSERT INTO visita_stand_marca (id_registro, marca)
            VALUES (:r, :m)
        ");
        $exist = $this->pdo->prepare("
            SELECT 1
            FROM visita_stand_marca
            WHERE id_registro = :r AND marca = :m
            LIMIT 1
        ");

        $insertados = 0; $omitidos = 0; $det = [];
        foreach ($marcas as $m) {
            $marca = trim((string)$m);
            if ($marca === '') { $omitidos++; continue; }

            $exist->execute([':r' => $idRegistro, ':m' => $marca]);
            if ($exist->fetchColumn()) {
                $omitidos++;
                $det[] = "Omitida (ya existe): {$marca}";
                continue;
            }

            try {
                $ins->execute([':r' => $idRegistro, ':m' => $marca]);
                $insertados++;
                $det[] = "Insertada: {$marca}";
            } catch (\Throwable $e) {
                $omitidos++;
                $det[] = "Error {$marca}: ".$e->getMessage();
            }
        }

        return ['insertados' => $insertados, 'omitidos' => $omitidos, 'detalles' => $det];
    }
}
