<?php
// app/models/CargaVisitantes.php
declare(strict_types=1);

require_once __DIR__ . '/Helpers.php';

final class CargaVisitantes
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /* ---------- helpers ---------- */

    private function existsCliente(string $nit): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM clientes WHERE nit=:n LIMIT 1");
        $st->execute([':n' => $nit]);
        return (bool)$st->fetchColumn();
    }

    private function existsTipoDocumentoNombre(string $nombre): bool
    {
        $nombre = trim($nombre);
        if ($nombre === '') return false;
        $st = $this->pdo->prepare("SELECT 1 FROM tipo_documento WHERE nombre_documento=:n LIMIT 1");
        $st->execute([':n' => $nombre]);
        return (bool)$st->fetchColumn();
    }

    private function existsByCedula(string $cedula): bool
    {
        $st = $this->pdo->prepare("SELECT 1 FROM detalle_visitante WHERE cedula=:c LIMIT 1");
        $st->execute([':c' => $cedula]);
        return (bool)$st->fetchColumn();
    }

    /* ---------- upsert ---------- */

    public function upsert(array $r): string
    {
        $cedula = trim((string)($r['cedula'] ?? ''));
        $nit    = trim((string)($r['nit'] ?? ''));
        if ($cedula === '' || $nit === '') {
            throw new InvalidArgumentException('Visitante requiere cédula y NIT.');
        }
        if (!$this->existsCliente($nit)) {
            throw new InvalidArgumentException("NIT no existe: {$nit}");
        }

        // AHORA por nombre
        $tipoDoc = trim((string)($r['tipo_documento'] ?? ''));
        if ($tipoDoc === '' || !$this->existsTipoDocumentoNombre($tipoDoc)) {
            throw new InvalidArgumentException("Tipo de documento inválido: {$tipoDoc}");
        }

        $nombre  = Helpers::normalize($r['nombre_completo'] ?? '');
        $cargo   = Helpers::normalize($r['cargo'] ?? '');
        $ciudadV = Helpers::normalize($r['ciudad_visitante'] ?? ($r['ciudad_v'] ?? ($r['ciudad'] ?? '')));
        $deporte = Helpers::normalize($r['deporte'] ?? '');
        $llegara = Helpers::normalize($r['como_llegara'] ?? '');
        $tipoUsu = Helpers::normalize($r['tipo_usuario'] ?? '');
        $canal   = Helpers::boolish($r['canal_autorizado'] ?? '');
        $talla   = Helpers::normalize($r['talla_camiseta'] ?? '');
        $correo  = Helpers::normalize($r['correo'] ?? '', true);
        $celular = Helpers::normalize($r['celular'] ?? '');
        $origen  = strtolower(trim((string)($r['origen'] ?? 'precargado')));
        if (!in_array($origen, ['precargado', 'nuevo'], true)) $origen = 'precargado';

        $dup = $this->existsByCedula($cedula);

        if ($dup) {
            $sql = "UPDATE detalle_visitante
                       SET tipo_documento=:td,
                           nombre_completo=:nom,
                           cargo=:car,
                           ciudad=:ciu,
                           nit=:nit,
                           deporte=:dep,
                           como_llegara=:lleg,
                           tipo_usuario=:tipo,
                           canal_autorizado=:can,
                           talla_camiseta=:talla,
                           correo=:mail,
                           celular=:cel,
                           origen=:org
                     WHERE cedula=:ced";
        } else {
            $sql = "INSERT INTO detalle_visitante
                        (tipo_documento, nombre_completo, cargo, cedula, ciudad, nit, deporte,
                         como_llegara, tipo_usuario, canal_autorizado, talla_camiseta, correo, celular, origen)
                    VALUES
                        (:td, :nom, :car, :ced, :ciu, :nit, :dep,
                         :lleg, :tipo, :can, :talla, :mail, :cel, :org)";
        }

        $this->pdo->prepare($sql)->execute([
            ':td'   => $tipoDoc,
            ':nom'  => $nombre,
            ':car'  => $cargo,
            ':ced'  => $cedula,
            ':ciu'  => $ciudadV,
            ':nit'  => $nit,
            ':dep'  => $deporte,
            ':lleg' => $llegara,
            ':tipo' => $tipoUsu,
            ':can'  => $canal,
            ':talla'=> $talla ?: null,
            ':mail' => $correo,
            ':cel'  => $celular,
            ':org'  => $origen,
        ]);

        return $dup ? 'updated' : 'inserted';
    }
}
