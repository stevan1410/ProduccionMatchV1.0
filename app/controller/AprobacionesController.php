<?php
// app/controller/AprobacionesController.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../models/Aprobaciones.php';
require_once __DIR__ . '/../helpers/realtime.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (is_file($autoload)) require_once $autoload;

/* ========================= Helpers ========================= */

function isEmail(string $v): bool { return (bool)filter_var($v, FILTER_VALIDATE_EMAIL); }

function email_cfg(): array {
  static $cfg = null;
  if ($cfg === null) $cfg = require __DIR__ . '/../../config/mail.php';
  return $cfg;
}

/** Enviar correo de actualización de estado. */
function enviarCorreoEstado(
  string $to, string $toName, array $oc, string $nuevoEstado,
  string $mensajeCartera = '', string $actualizadoPor = ''
): bool {
  if (!class_exists(PHPMailer::class)) return false;

  $cfg = email_cfg();
  $subject = sprintf('[OC #%d] Estado actualizado a %s', (int)($oc['id_oc'] ?? 0), ucfirst($nuevoEstado));
  $cliente = (string)($oc['cliente'] ?? '');

  $html = '<div style="font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu;line-height:1.45">'
        . '<h2 style="margin:0 0 8px">Actualización de Orden de Compra</h2>'
        . '<p style="margin:8px 0">Hola '.htmlspecialchars($toName ?: 'usuario').',</p>'
        . '<p style="margin:8px 0">La orden <strong>#'.(int)$oc['id_oc'].'</strong> cambió su estado a '
        . '<strong>'.htmlspecialchars(ucfirst($nuevoEstado)).'</strong>.</p>'
        . '<h3 style="margin:16px 0 8px;font-size:16px">Detalles de la OC</h3>'
        . '<table style="border-collapse:collapse;width:100%;max-width:640px" cellpadding="6">'
        . '<tr><td style="border:1px solid #ddd">Cliente</td><td style="border:1px solid #ddd"><strong>'.htmlspecialchars($cliente).'</strong> (NIT '.htmlspecialchars((string)$oc['nit']).')</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Ejecutivo</td><td style="border:1px solid #ddd">'.htmlspecialchars((string)$oc['ejecutivo']).'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Comprador</td><td style="border:1px solid #ddd">'.htmlspecialchars((string)$oc['comprador']).'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Fecha OC</td><td style="border:1px solid #ddd">'.htmlspecialchars((string)$oc['fecha']).'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Método de pago</td><td style="border:1px solid #ddd">'.htmlspecialchars((string)$oc['metodo_pago']).'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Moneda</td><td style="border:1px solid #ddd">'.htmlspecialchars((string)$oc['Moneda']).'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">Valor total</td><td style="border:1px solid #ddd">$'.number_format((float)$oc['Valor_total_oc'], 2, ',', '.').'</td></tr>'
        . '<tr><td style="border:1px solid #ddd">IVA</td><td style="border:1px solid #ddd">$'.number_format((float)$oc['Valor_total_iva'], 2, ',', '.').'</td></tr>'
        . '</table>'
        . '<h3 style="margin:16px 0 8px;font-size:16px">Resumen de actualización</h3>'
        . '<ul style="margin:0 0 12px 18px">'
        . '<li><strong>Nuevo estado:</strong> '.htmlspecialchars(ucfirst($nuevoEstado)).'</li>'
        . '<li><strong>Actualizado por:</strong> '.htmlspecialchars($actualizadoPor ?: 'cartera').'</li>'
        . '</ul>';

  if ($mensajeCartera !== '') {
    $html .= '<p style="margin-top:12px"><strong>Mensaje de Cartera:</strong><br>'
          . nl2br(htmlspecialchars($mensajeCartera)).'</p>';
  }
  $html .= '<p style="margin-top:16px;color:#555">Este es un mensaje automático. No responder.</p></div>';

  try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $cfg['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $cfg['username'];
    $mail->Password   = $cfg['password'];
    $mail->Port       = (int)$cfg['port'];
    $mail->SMTPSecure = strtolower($cfg['encryption'] ?? 'tls') === 'ssl'
                        ? PHPMailer::ENCRYPTION_SMTPS
                        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->setFrom($cfg['from_email'], $cfg['from_name']);
    $mail->addAddress($to, $toName ?: '');
    if (!empty($cfg['support_email'])) $mail->addCC($cfg['support_email']);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $html;
    $mail->AltBody = strip_tags("OC #{$oc['id_oc']} • Estado: ".ucfirst($nuevoEstado)." • Cliente: {$cliente}");
    $mail->send();
    return true;
  } catch (Exception $e) {
    error_log('[SMTP] '.$e->getMessage());
    return false;
  }
}

/** Buscar id_user por nombreperfil (creador). */
function fetchUserIdByNombrePerfil(PDO $pdo, string $nombrePerfil): ?int {
  $st = $pdo->prepare("SELECT id_user FROM Usuarios WHERE nombreperfil = :n LIMIT 1");
  $st->execute([':n' => $nombrePerfil]);
  $id = $st->fetchColumn();
  return $id ? (int)$id : null;
}

/** Crea notification + notification_user. */
function pushNotification(
  PDO $pdo, string $type, string $title, string $body,
  string $url, string $entity, $entityId, ?int $idUser
): ?int {
  try {
    $pdo->beginTransaction();
    $pdo->prepare("
      INSERT INTO notification (type,title,body,url,entity,entity_id,created_by)
      VALUES (:t,:ti,:b,:u,:e,:eid,NULL)
    ")->execute([
      ':t'=>$type, ':ti'=>$title, ':b'=>$body, ':u'=>$url, ':e'=>$entity, ':eid'=>(string)$entityId
    ]);
    $notifId = (int)$pdo->lastInsertId();
    if ($idUser) {
      $pdo->prepare("INSERT INTO notification_user (id_notification,id_user) VALUES (:n,:u)")
          ->execute([':n'=>$notifId, ':u'=>$idUser]);
    }
    $pdo->commit();
    return $notifId;
  } catch (\Throwable $th) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[pushNotification] '.$th->getMessage());
    return null;
  }
}

/* ======================= Dispatcher ======================= */

try {
  $model  = new Aprobaciones();
  $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
  $action = $_REQUEST['action'] ?? 'list';

  /* -------- LIST -------- */
  if ($method === 'GET' && $action === 'list') {
    $page = (int)($_GET['page'] ?? 1);
    $pp   = (int)($_GET['per_page'] ?? 15);

    $filtros = [
      'filtro_orden' => trim((string)($_GET['filtro_orden'] ?? '')),
      'nit'          => trim((string)($_GET['nit'] ?? '')),
      'estado'       => trim((string)($_GET['estado'] ?? '')),
      'orden'        => trim((string)($_GET['orden'] ?? 'desc')),
    ];
    if ($filtros['estado'] === '') $filtros['estado_in'] = ['pendiente','en estudio'];

    $data = $model->listar($page, $pp, $filtros);
    echo json_encode(['success'=>true,'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
  }

  /* -------- UPDATE -------- */
  if ($method === 'POST' && $action === 'update') {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    $idOc   = (int)($_POST['id_oc'] ?? 0);
    $estado = mb_strtolower(trim((string)($_POST['estado'] ?? '')));
    $nota   = trim((string)($_POST['message'] ?? ''));

    if ($idOc <= 0 || $estado === '') {
      http_response_code(400);
      echo json_encode(['success'=>false,'message'=>'Datos incompletos.']);
      exit;
    }

    // normaliza variantes de estado
    $map = ['aprobada'=>'aprobado','rechazada'=>'rechazado','en_estudio'=>'en estudio'];
    if (isset($map[$estado])) $estado = $map[$estado];

    $usuarioSesion = (string)($_SESSION['username'] ?? $_SESSION['user'] ?? 'cartera');
    $nombrePerfil  = (string)($_SESSION['nombreperfil'] ?? $usuarioSesion);

    // 1) Cambia estado (upsert/validación: modelo)
    $model->cambiarEstado($idOc, $estado, $usuarioSesion);

    // 2) Datos de la OC (para correo/notifs)
    $pdo = Conexion::getPDO('admin');
    $st = $pdo->prepare("
      SELECT
        oc.id_oc, oc.nit, oc.ejecutivo, oc.comprador,
        oc.Valor_total_oc, oc.Valor_total_iva, oc.Moneda,
        DATE_FORMAT(oc.fecha, '%Y-%m-%d %H:%i') AS fecha,
        c.nombre_empresa AS cliente,
        (CASE
           WHEN EXISTS (SELECT 1 FROM pago_orden_compra p WHERE p.id_oc = oc.id_oc AND p.tipo_pago='contado')
            AND EXISTS (SELECT 1 FROM pago_orden_compra p WHERE p.id_oc = oc.id_oc AND p.tipo_pago='credito') THEN 'mixto'
           WHEN EXISTS (SELECT 1 FROM pago_orden_compra p WHERE p.id_oc = oc.id_oc AND p.tipo_pago='contado') THEN 'contado'
           WHEN EXISTS (SELECT 1 FROM pago_orden_compra p WHERE p.id_oc = oc.id_oc AND p.tipo_pago='credito') THEN 'credito'
           ELSE 'no definido'
         END) AS metodo_pago
      FROM Orden_compra oc
      LEFT JOIN clientes c ON c.nit = oc.nit
      WHERE oc.id_oc = :id
      LIMIT 1
    ");
    $st->execute([':id'=>$idOc]);
    $oc = $st->fetch(PDO::FETCH_ASSOC) ?: [];

    // 3) Ejecutivo (creador): correo e id_user
    $to = ''; $toName = (string)($oc['ejecutivo'] ?? '');
    $ejecutivoUserId = null;
    if ($toName !== '') {
      $st2 = $pdo->prepare("SELECT correo, user, nombreperfil, id_user FROM Usuarios WHERE nombreperfil = :n LIMIT 1");
      $st2->execute([':n'=>$toName]);
      $u = $st2->fetch(PDO::FETCH_ASSOC) ?: [];
      if (!empty($u['correo']))                  { $to = (string)$u['correo']; }
      elseif (isEmail((string)$u['user']))       { $to = (string)$u['user']; }
      $toName          = (string)($u['nombreperfil'] ?: $toName);
      $ejecutivoUserId = isset($u['id_user']) ? (int)$u['id_user'] : null;
    }

    // 4) Observación opcional (origen cartera)
    $obsId = null;
    if ($nota !== '') {
      $pdo->prepare("
        INSERT INTO observacion_aprobacion_oc (id_oc, origen, usuario, comentario)
        VALUES (:id, 'cartera', :usr, :cmt)
      ")->execute([':id'=>$idOc, ':usr'=>$nombrePerfil, ':cmt'=>$nota]);
      $obsId = (int)$pdo->lastInsertId();

      if ($ejecutivoUserId) {
        pushNotification(
          $pdo, 'observacion', 'Nueva observación en OC #'.$idOc,
          'Cartera dejó un comentario: "'.$nota.'"',
          '/ordenes?oc='.$idOc, 'orden_compra', $idOc, $ejecutivoUserId
        );
      }
    }

    // 5) Correo al ejecutivo (si hay email válido)
    $mailAttempted = false; $mailSent = false;
    if (!empty($to) && isEmail($to)) {
      $mailAttempted = true;
      $mailSent = enviarCorreoEstado($to, $toName, $oc, $estado, $nota, $nombrePerfil);
    }

    // 6) Notificación propia solo si queda PENDIENTE (triggers cubren lo demás)
    $notifId = null;
    if ($estado === 'pendiente' && $ejecutivoUserId) {
      $notifId = pushNotification(
        $pdo, 'oc_estado', 'OC #'.$idOc.' PENDIENTE',
        'Actualizado por: '.($nombrePerfil ?: 'cartera'),
        '/ordenes?oc='.$idOc, 'orden_compra', $idOc, $ejecutivoUserId
      );
    }

    // 7) Emitir WS
try {
    $payload = [
        'ocId'      => $idOc,
        'newStatus' => $estado,
        'nota'      => ($nota !== '' ? $nota : null),
        'ts'        => time(),
    ];

    $targets = [];
    if ($ejecutivoUserId)         $targets[] = $ejecutivoUserId;          // por id
    if (!empty($oc['ejecutivo'])) $targets[] = (string)$oc['ejecutivo'];  // por alias

    // broadcast a todo "ventas" sólo en aprobado/rechazado/en estudio
    if (in_array($estado, ['aprobado','rechazado','en estudio'], true)) {
        $targets[] = 'role:ventas';
    }

    // una sola emisión; el servidor dedupeará rooms
    if (!empty($targets)) {
        Realtime::emit('notify:oc_status', $payload, $targets);
    }
} catch (\Throwable $e) {
    error_log('[Realtime emit] '.$e->getMessage());
}

    // 8) Respuesta
    $msg = ['Registro guardado.'];
    $msg[] = $mailAttempted
      ? ($mailSent ? "Correo enviado a {$to}." : "Se intentó enviar correo pero falló.")
      : "No se envió correo (sin email del ejecutivo).";

    echo json_encode([
      'success'      => true,
      'message'      => implode(' ', $msg),
      'id_oc'        => $idOc,
      'new_status'   => $estado,
      'mail'         => ['attempted'=>$mailAttempted,'sent'=>$mailSent,'to'=>$mailAttempted ? $to : null],
      'observation'  => ['created'=>(bool)$obsId, 'id'=>$obsId],
      'notification' => ['pushed'=>(bool)$notifId, 'id'=>$notifId, 'covered_by_triggers'=>($estado !== 'pendiente')],
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }

  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Acción no soportada.']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
