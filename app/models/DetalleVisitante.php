<?php
// app/models/DetalleVisitante.php

class DetalleVisitante
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    /**
     * Inserta un visitante. Campos requeridos:
     *  - tipo_documento (nombre), nombre_completo, cargo, cedula, ciudad,
     *    nit, deporte, correo, celular, origen
     * Campos opcionales (NULL): como_llegara, tipo_usuario, canal_autorizado, talla_camiseta
     */
    public function create(array $data): bool
    {
        $sql = <<<SQL
INSERT INTO detalle_visitante
  (tipo_documento, nombre_completo, cargo, cedula, ciudad, nit, deporte,
   como_llegara, tipo_usuario, canal_autorizado, talla_camiseta,
   correo, celular, origen)
VALUES
  (:tipo_documento, :nombre_completo, :cargo, :cedula, :ciudad, :nit, :deporte,
   :como_llegara, :tipo_usuario, :canal_autorizado, :talla_camiseta,
   :correo, :celular, :origen)
SQL;
        $st = $this->pdo->prepare($sql);
        return $st->execute([
            ':tipo_documento'  => $data['tipo_documento'],
            ':nombre_completo' => $data['nombre_completo'],
            ':cargo'           => $data['cargo'],
            ':cedula'          => $data['cedula'],
            ':ciudad'          => $data['ciudad'],
            ':nit'             => $data['nit'],
            ':deporte'         => $data['deporte'],
            ':como_llegara'    => $data['como_llegara']    ?? null,
            ':tipo_usuario'    => $data['tipo_usuario']    ?? null,
            // Acepta null; si llega no-null, normaliza a 0/1
            ':canal_autorizado'=> isset($data['canal_autorizado'])
                                   ? ( ($data['canal_autorizado']===null || $data['canal_autorizado']==='')
                                       ? null : (int)$data['canal_autorizado'])
                                   : null,
            ':talla_camiseta'  => $data['talla_camiseta']  ?? null,
            ':correo'          => $data['correo'],
            ':celular'         => $data['celular'],
            ':origen'          => $data['origen'],
        ]);
    }

    /** Busca por cédula (join por nombre de documento) */
    public function findByCedula(string $cedula): array|false
    {
        $sql = "
          SELECT
            v.id_detalle,
            v.tipo_documento,
            v.cedula,
            v.nombre_completo,
            v.cargo,
            v.ciudad,
            v.deporte,
            v.como_llegara,
            v.tipo_usuario,
            v.canal_autorizado,
            v.talla_camiseta,
            v.correo,
            v.celular,
            v.origen,
            c.nombre_empresa AS empresa,
            c.nit
          FROM detalle_visitante v
          JOIN clientes c ON v.nit = c.nit
          LEFT JOIN tipo_documento td ON td.nombre_documento = v.tipo_documento
          WHERE v.cedula = :cedula
          LIMIT 1
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':cedula'=>$cedula]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    public function getByNit(string $nit): array
    {
        $st = $this->pdo->prepare("
            SELECT cedula, nombre_completo
              FROM detalle_visitante
             WHERE nit = :nit
             ORDER BY nombre_completo
        ");
        $st->execute([':nit'=>$nit]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
