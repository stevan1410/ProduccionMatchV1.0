<?php
// app/models/Ingresos.php

class Ingresos
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

     /** 1) Total de asistencias registradas */
    public function getTotalAsistentes(): int
    {
        $stmt = $this->pdo->query("
            SELECT COUNT(*) 
            FROM registro_asistencia
            WHERE asistencia = 1
        ");
        return (int)$stmt->fetchColumn();
    }
/** 2) Visitantes nuevos que efectivamente asistieron (origen = 'nuevo') */
    public function getVisitantesNuevos(): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM registro_asistencia ra
            JOIN detalle_visitante dv ON ra.id_detalle = dv.id_detalle
            WHERE ra.asistencia = 1
              AND dv.origen = :orig
        ");
        $stmt->execute([':orig' => 'nuevo']);
        return (int)$stmt->fetchColumn();
    }
/** 3) Visitantes antiguos que efectivamente asistieron (origen <> 'nuevo') */
    public function getVisitantesAntiguos(): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM registro_asistencia ra
            JOIN detalle_visitante dv ON ra.id_detalle = dv.id_detalle
            WHERE ra.asistencia = 1
              AND dv.origen <> :orig
        ");
        $stmt->execute([':orig' => 'nuevo']);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Asistentes agrupados por hora
     * Ahora usamos registro_asistencia.fecha_asistencia
     */
    public function getAsistentesPorHora(): array
    {
        $sql = "
            SELECT 
               LPAD(HOUR(r.fecha_asistencia), 2, '0') AS hora,
               COUNT(*) AS total
            FROM registro_asistencia r
            -- opcional: filtrar sólo asistencias = true
            -- WHERE r.asistencia = 1
            GROUP BY hora
            ORDER BY hora
        ";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Normalizar a formato "HH:00"
        $out = [];
        foreach ($rows as $r) {
            $out[ $r['hora'] . ':00' ] = (int)$r['total'];
        }
        return $out;
    }
}
