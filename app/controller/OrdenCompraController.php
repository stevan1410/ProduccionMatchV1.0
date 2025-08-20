<?php
// app/controller/OrdenCompraController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../helpers/realtime.php';
require_once __DIR__ . '/../../config/conexion.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Controlador para creación de Orden de Compra.
 * - Inserta encabezado/detalle y descuenta stock (transacción).
 * - Envía correo con el detalle.
 * - Notifica a Cartera:
 *      (A) Tiempo real: evento WS "notify:oc_created"
 *      (B) Registro en tabla "notifications" (una fila por usuario Cartera)
 */
final class OrdenCompraController
{
    private PDO $pdo;
    private array $mailConfig;

    public function __construct()
    {
        $this->pdo = Conexion::getPDO(); // usa tu DSN por defecto

        $mailCfgPath = __DIR__ . '/../../config/mail.php';
        $this->mailConfig = is_file($mailCfgPath) ? require $mailCfgPath : [
            'host' => '', 'username' => '', 'password' => '',
            'encryption' => PHPMailer::ENCRYPTION_STARTTLS, 'port' => 587,
            'from_email' => 'noreply@example.com', 'from_name' => 'OC Bot',
            'support_email' => '', 'to' => []
        ];

        // PDO robusto
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    /** Punto de entrada */
    public function store(): void
    {
        try {
            // -------- (1) Entrada --------
            $nit        = trim((string)($_POST['nit']        ?? ''));
            $ejecutivo  = trim((string)($_POST['ejecutivo']  ?? ''));

            $comprador       = trim((string)($_POST['comprador']        ?? ''));
            $compradorNombre = trim((string)($_POST['comprador_nombre'] ?? ''));

            $metodo = strtolower(trim((string)($_POST['metodo_pago'] ?? '')));

            $moneda = strtoupper(trim((string)($_POST['moneda'] ?? ($_POST['Moneda'] ?? 'COP'))));
            if (!in_array($moneda, ['COP', 'USD'], true)) $moneda = 'COP';

            $trmRaw = $_POST['trm'] ?? ($_POST['TRM'] ?? null);
            $trm    = ($trmRaw === '' || $trmRaw === null) ? null : (float)$trmRaw;
            if ($moneda === 'USD' && (!$trm || $trm <= 0)) {
                throw new Exception('TRM requerida para órdenes en USD.');
            }

            $observaciones = trim((string)($_POST['observaciones'] ?? ($_POST['observacion'] ?? '')));
            if (mb_strlen($observaciones) > 500) $observaciones = mb_substr($observaciones, 0, 500);

            // Detalle
            $skus       = $_POST['sku']            ?? [];
            $cantidades = $_POST['cantidad']       ?? [];
            $ivas       = $_POST['iva']            ?? [];
            $valores    = $_POST['valor_unitario'] ?? [];

            if ($nit === '' || $ejecutivo === '' || $comprador === '') {
                throw new Exception('Faltan datos obligatorios (nit, ejecutivo, comprador).');
            }
            if (!is_array($skus) || count($skus) === 0) {
                throw new Exception('Debe agregar al menos un producto a la orden.');
            }

            // -------- (2) Recalcular totales en servidor --------
            [$totalOc, $totalIva] = $this->recalcularTotales($skus, $cantidades, $ivas, $valores);

            // -------- (3) Transacción: encabezado + detalle + stock --------
            $this->pdo->beginTransaction();

            // Encabezado
            $stmtOc = $this->pdo->prepare("
                INSERT INTO Orden_compra
                  (nit, ejecutivo, Valor_total_oc, Valor_total_iva, comprador, observacion, Moneda, TRM)
                VALUES
                  (:nit, :ejecutivo, :tot_oc, :tot_iva, :comprador, :obs, :moneda, :trm)
            ");
            $stmtOc->execute([
                ':nit'       => $nit,
                ':ejecutivo' => $ejecutivo,
                ':tot_oc'    => $totalOc,
                ':tot_iva'   => $totalIva,
                ':comprador' => $comprador,
                ':obs'       => ($observaciones !== '' ? $observaciones : null),
                ':moneda'    => $moneda,
                ':trm'       => $trm,
            ]);
            $idOc = (int)$this->pdo->lastInsertId();

            // Detalle + reserva inventario
            $this->insertarDetalleYDescontarStock($idOc, $skus, $cantidades, $ivas, $valores);

            $this->pdo->commit();

            // -------- (4) Notificaciones a Cartera --------
            $carteraUsers = $this->obtenerUsuariosCartera();           // array[['id_user'=>..,'user'=>..],..]
            $urlDetalle   = "/eventmatch/public/dashboardCartera.php?mod=ordenes&oc={$idOc}";
            $titulo       = "Nueva OC #{$idOc}";
            $cuerpo       = "NIT: {$nit} • Total: " . number_format($totalOc, 2) . " {$moneda}";

            // (A) Tiempo real (WS)
            $destinosWS = $this->mapearDestinosWS($carteraUsers);      // array de ids o usernames
            $payloadWS  = [
                'ocId'       => $idOc,
                'creatorId'  => $this->obtenerIdUsuarioActual(),       // si lo tienes en sesión
                'title'      => $titulo,
                'body'       => $cuerpo,
                'url'        => $urlDetalle,
                'ts'         => time(),
            ];
            // Importante: el cliente escucha 'notify:oc_created'
            try {
                Realtime::emit('notify:oc_created', $payloadWS, $destinosWS);
            } catch (\Throwable $e) {
                // No rompemos el flujo si el WS falla
                error_log('[Realtime emit error] ' . $e->getMessage());
            }

            // (B) Registrar en BD (una por usuario de Cartera)
            try {
                $this->registrarNotificacionesCarteraBD($carteraUsers, $titulo, $cuerpo, $urlDetalle, $idOc);
            } catch (\Throwable $e) {
                error_log('[Notifications DB error] ' . $e->getMessage());
            }

            // -------- (5) Correo --------
            $this->sendEmail(
                $idOc, $ejecutivo, $nit,
                $comprador, $compradorNombre,
                $metodo, $moneda, $trm, $observaciones,
                $skus, $cantidades, $ivas, $valores
            );

            echo json_encode([
                'success' => true,
                'message' => 'Orden de compra registrada correctamente.',
                'id_oc'   => $idOc,
                'totales' => ['oc' => $totalOc, 'iva' => $totalIva],
            ]);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // ===================== Helpers de negocio =====================

    /** Recalcula totales y valida líneas. */
    private function recalcularTotales(array $skus, array $cantidades, array $ivas, array $valores): array
    {
        $totalOc = 0.0; $totalIva = 0.0;
        foreach ($skus as $i => $sku) {
            $qty    = (float)($cantidades[$i]   ?? 0);
            $unit   = (float)($valores[$i]      ?? 0);
            $ivaPct = (float)($ivas[$i]         ?? 0);

            if ($qty <= 0 || $unit < 0) {
                throw new Exception("Cantidad/valor inválidos en la línea " . ($i + 1));
            }
            $base   = $qty * $unit;
            $ivaAmt = $base * ($ivaPct / 100.0);

            $totalOc  += $base + $ivaAmt;
            $totalIva += $ivaAmt;
        }
        return [$totalOc, $totalIva];
    }

    /** Inserta detalle y descuenta stock con locks. */
    private function insertarDetalleYDescontarStock(
        int $idOc, array $skus, array $cantidades, array $ivas, array $valores
    ): void {
        $sqlLock = $this->pdo->prepare("SELECT cantidad FROM producto WHERE sku=:sku FOR UPDATE");
        $sqlUpd  = $this->pdo->prepare("UPDATE producto SET cantidad = cantidad - :q WHERE sku=:sku");
        $sqlDet  = $this->pdo->prepare("
            INSERT INTO detalle_oc (id_oc, sku, cantidad, Total_producto, iva)
            VALUES (:id_oc, :sku, :qty, :total, :iva)
        ");

        foreach ($skus as $i => $skuRaw) {
            $sku    = trim((string)$skuRaw);
            $qty    = (float)($cantidades[$i]   ?? 0);
            $unit   = (float)($valores[$i]      ?? 0);
            $ivaPct = (float)($ivas[$i]         ?? 0);

            if ($sku === '') throw new Exception("SKU vacío en la línea " . ($i + 1));

            $sqlLock->execute([':sku' => $sku]);
            $stock = $sqlLock->fetchColumn();
            if ($stock === false) {
                throw new Exception("SKU no existe: {$sku}");
            }
            if ((int)$stock < $qty) {
                throw new Exception("Stock insuficiente para {$sku} (disp: {$stock}, solicitado: {$qty}).");
            }

            $sqlUpd->execute([':q' => $qty, ':sku' => $sku]);

            $base = $qty * $unit; // sin IVA
            $sqlDet->execute([
                ':id_oc' => $idOc,
                ':sku'   => $sku,
                ':qty'   => $qty,
                ':total' => $base,
                ':iva'   => $ivaPct,
            ]);
        }
    }

    /** Retorna usuarios con rol Cartera (id_user y user). */
    private function obtenerUsuariosCartera(): array
    {
        $stmt = $this->pdo->query("
            SELECT u.id_user, u.user
            FROM Usuarios u
            JOIN roles r ON r.id_rol = u.rol
            WHERE r.rol = 'Cartera'
        ");
        return $stmt->fetchAll() ?: [];
    }

    /** Mapea destinos para Realtime::emit (ids o usernames). */
    private function mapearDestinosWS(array $rows): array
    {
        $to = [];
        foreach ($rows as $r) {
            if (!empty($r['id_user'])) $to[] = (string)$r['id_user']; // ej: "3"
            if (!empty($r['user']))    $to[] = $r['user'];            // ej: "cartera"
        }
        return array_values(array_unique($to));
    }

    /** Inserta notificaciones de OC nueva en la tabla notifications (una por usuario Cartera). */
    private function registrarNotificacionesCarteraBD(
        array $carteraUsers, string $title, string $body, string $url, int $idOc
    ): void {
        if (empty($carteraUsers)) return;

        // Ajusta el nombre de la tabla/columnas si las tuyas son distintas.
        $sql = $this->pdo->prepare("
            INSERT INTO notifications (user_id, title, body, url, type, id_oc, is_read, created_at)
            VALUES (:user_id, :title, :body, :url, :type, :id_oc, 0, NOW())
        ");

        foreach ($carteraUsers as $u) {
            $uid = (int)($u['id_user'] ?? 0);
            if ($uid <= 0) continue;
            $sql->execute([
                ':user_id' => $uid,
                ':title'   => $title,
                ':body'    => $body,
                ':url'     => $url,
                ':type'    => 'oc_created',
                ':id_oc'   => $idOc,
            ]);
        }
    }

    /** Intenta obtener el id_user actual desde la sesión. */
    private function obtenerIdUsuarioActual(): ?int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        $id = $_SESSION['id_user'] ?? null;
        return $id !== null ? (int)$id : null;
    }

    // ===================== Correo =====================

    private function sendEmail(
        int $idOc,
        string $ejecutivo,
        string $nit,
        string $compradorId,
        string $compradorNombre,
        string $metodo,
        string $moneda,
        ?float $trm,
        string $observaciones,
        array $skus, array $cant, array $ivas, array $vals
    ): void {
        $autoload = __DIR__ . '/../../vendor/autoload.php';
        if (!is_file($autoload)) return;
        require_once $autoload;

        $sim        = ($moneda === 'USD') ? 'US$' : '$';
        $monedaNice = ($moneda === 'USD') ? 'USD (Dólar)' : 'COP (Pesos Colombianos)';

        $html  = "<h2>Orden de Compra #{$idOc}</h2>";
        $html .= "<p><strong>Ejecutivo:</strong> ".htmlspecialchars($ejecutivo)."</p>";
        $html .= "<p><strong>NIT:</strong> ".htmlspecialchars($nit)."</p>";
        $html .= "<p><strong>Comprador (ID):</strong> ".htmlspecialchars($compradorId)."</p>";
        if ($compradorNombre !== '') $html .= "<p><strong>Nombre comprador:</strong> ".htmlspecialchars($compradorNombre)."</p>";
        if ($metodo !== '') $html .= "<p><strong>Método de pago (cliente):</strong> ".htmlspecialchars($metodo)."</p>";
        $html .= "<p><strong>Moneda:</strong> {$monedaNice}";
        if ($moneda === 'USD' && $trm) $html .= " &nbsp; <strong>TRM:</strong> ".number_format($trm, 2);
        $html .= "</p>";
        if ($observaciones !== '') $html .= "<p><strong>Observaciones:</strong><br>".nl2br(htmlspecialchars($observaciones))."</p>";

        $html .= "<table border='1' cellpadding='4' cellspacing='0'>
                    <thead><tr>
                      <th>SKU</th><th>Cantidad</th><th>Valor Unit. ({$sim})</th><th>IVA %</th><th>Subtotal ({$sim})</th>
                    </tr></thead><tbody>";

        $totalTabla = 0.0;
        for ($i = 0; $i < count($skus); $i++) {
            $qty    = (float)($cant[$i]  ?? 0);
            $unit   = (float)($vals[$i]  ?? 0);
            $ivaPct = (float)($ivas[$i]  ?? 0);

            $base   = $qty * $unit;
            $ivaAmt = $base * ($ivaPct / 100.0);
            $linea  = $base + $ivaAmt;
            $totalTabla += $linea;

            $html .= "<tr>
                        <td>".htmlspecialchars((string)$skus[$i])."</td>
                        <td align='right'>".number_format($qty, 2)."</td>
                        <td align='right'>{$sim} ".number_format($unit, 2)."</td>
                        <td align='right'>".number_format($ivaPct, 2)."</td>
                        <td align='right'>{$sim} ".number_format($linea, 2)."</td>
                      </tr>";
        }

        $html .= "<tr>
                    <td colspan='4' align='right'><strong>Total</strong></td>
                    <td align='right'><strong>{$sim} ".number_format($totalTabla, 2)."</strong></td>
                  </tr></tbody></table>";

        $cfg = $this->mailConfig;
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['host'] ?? '';
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['username'] ?? '';
            $mail->Password   = $cfg['password'] ?? '';
            $mail->SMTPSecure = $cfg['encryption'] ?? PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($cfg['port'] ?? 587);

            $mail->setFrom($cfg['from_email'] ?? 'noreply@example.com', $cfg['from_name'] ?? 'OC Bot');
            if (!empty($cfg['to'])) {
                foreach ((array)$cfg['to'] as $addr) $mail->addAddress($addr);
            } else {
                // fallback
                $mail->addAddress('aprendizti2@mps.com.co');
                $mail->addAddress('jmarroquin@mps.com.co');
            }
            if (!empty($cfg['support_email'])) $mail->addCC($cfg['support_email']);

            $mail->isHTML(true);
            $mail->Subject = "Orden de compra ({$moneda}) generada por {$ejecutivo} OC#{$idOc}";
            $mail->Body    = $html;
            $mail->send();
        } catch (Exception $e) {
            error_log("[Mail error] {$mail->ErrorInfo}");
        }
    }
}

// ---------------- Dispatcher ----------------
$ctrl = new OrdenCompraController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl->store();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
