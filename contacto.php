<?php
declare(strict_types=1);

/* ============================================================
   GESFINCO — Formulario de contacto
   XAMPP local + Mailtrap para pruebas
   Producción: cambiar credenciales SMTP por las de cPanel
   ============================================================ */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

header('Content-Type: application/json; charset=utf-8');

// ── Autoload PHPMailer ──────────────────────────────────────
require_once __DIR__ . '/vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ── Configuración ──────────────────────────────────────────
define('MODO', 'desarrollo');   // 'desarrollo' | 'produccion'

$config = [
    'desarrollo' => [
        'host'       => 'sandbox.smtp.mailtrap.io',
        'puerto'     => 2525,
        'usuario'    => 'f9999d8fceae1e',
        'clave'      => 'fac1a0fea1241b',
        'from_email' => 'noreply@gesfinco.cl',
        'from_name'  => 'Gesfinco.cl',
        'destino'    => 'gestioncontable.LG@gmail.com',
    ],
    'produccion' => [
        'host'       => 'mail.gesfinco.cl',
        'puerto'     => 465,
        'usuario'    => 'noreply@gesfinco.cl',
        'clave'      => 'TU_CLAVE_CPANEL',
        'from_email' => 'noreply@gesfinco.cl',
        'from_name'  => 'Gesfinco.cl',
        'destino'    => 'gestioncontable.LG@gmail.com',
    ],
];

$cfg = $config[MODO];

// ── Anti-spam por sesión ────────────────────────────────────
session_start();
$ahora = time();
if (isset($_SESSION['ultimo_envio']) && ($ahora - $_SESSION['ultimo_envio']) < 120) {
    $espera = 120 - ($ahora - $_SESSION['ultimo_envio']);
    salir(false, "Espera {$espera} segundos antes de enviar otro mensaje.");
}

// ── Helpers ────────────────────────────────────────────────
function salir(bool $ok, string $msg): never {
    echo json_encode(['success' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function limpiar(string $v): string {
    return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8');
}

// ── Leer campos ────────────────────────────────────────────
$nombre     = limpiar($_POST['nombre']    ?? '');
$empresa    = limpiar($_POST['empresa']   ?? '');
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$telefono   = limpiar($_POST['telefono']  ?? '');
$servicio   = limpiar($_POST['servicio']  ?? '');
$mensaje    = limpiar($_POST['mensaje']   ?? '');
$privacidad = !empty($_POST['privacidad']);

// ── Validar ────────────────────────────────────────────────
if (strlen($nombre) < 3)
    salir(false, 'El nombre debe tener al menos 3 caracteres.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    salir(false, 'El correo electrónico no es válido.');
if (strlen($telefono) < 6)
    salir(false, 'Ingresa un número de teléfono válido.');
if (empty($servicio))
    salir(false, 'Selecciona un área de interés.');
if (strlen($mensaje) < 10)
    salir(false, 'El mensaje debe tener al menos 10 caracteres.');
if (!$privacidad)
    salir(false, 'Debes aceptar el uso de tus datos para continuar.');
if (!empty($_POST['website'] ?? ''))
    salir(false, 'Error de validación.');

// ── Mapeo servicios ────────────────────────────────────────
$servicios = [
    'contabilidad'   => 'Contabilidad General',
    'tributaria'     => 'Área Tributaria',
    'auditoria'      => 'Auditoría',
    'laboral'        => 'Servicios Laborales y Previsionales',
    'finanzas'       => 'Área Finanzas',
    'consultoria'    => 'Consultoría',
    'capacitacion'   => 'Capacitación',
    'administrativo' => 'Soluciones Administrativas',
    'otro'           => 'Otro / No está seguro',
];
$servicio_texto = $servicios[$servicio] ?? $servicio;

// ── Fecha/hora Chile ───────────────────────────────────────
date_default_timezone_set('America/Santiago');
$fecha_hora = date('d/m/Y H:i:s');
$ip         = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
$empresa_fila = $empresa
    ? "<tr><td>Empresa</td><td><strong>{$empresa}</strong></td></tr>"
    : '';

// ── HTML del correo ────────────────────────────────────────
$html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8">
<style>
  body{font-family:Arial,sans-serif;background:#f3f6fb;margin:0;padding:0;}
  .wrap{max-width:620px;margin:30px auto;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.09);}
  .top{background:#173b63;padding:28px 32px;}
  .top h1{color:#fff;font-size:19px;margin:0 0 4px;}
  .top p{color:rgba(255,255,255,0.6);font-size:13px;margin:0;}
  .body{padding:28px 32px;}
  table{width:100%;border-collapse:collapse;}
  td{padding:10px 8px;border-bottom:1px solid #eef2f7;font-size:14px;vertical-align:top;}
  td:first-child{width:36%;color:#5d697b;font-size:13px;}
  .badge{background:#eef2f7;color:#173b63;border-radius:6px;padding:3px 10px;font-size:12px;font-weight:700;}
  .msg{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-top:18px;white-space:pre-wrap;font-size:14px;line-height:1.65;color:#152235;}
  .foot{background:#f8fafc;padding:14px 32px;border-top:1px solid #eef2f7;font-size:12px;color:#8a9ab0;}
  a{color:#173b63;}
</style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <h1>📩 Nueva consulta — Gesfinco.cl</h1>
    <p>Recibida el {$fecha_hora} hrs (Chile)</p>
  </div>
  <div class="body">
    <table>
      <tr><td>Nombre</td><td><strong>{$nombre}</strong></td></tr>
      {$empresa_fila}
      <tr><td>Correo</td><td><a href="mailto:{$email}">{$email}</a></td></tr>
      <tr><td>Teléfono</td><td><a href="tel:{$telefono}">{$telefono}</a></td></tr>
      <tr><td>Área de interés</td><td><span class="badge">{$servicio_texto}</span></td></tr>
      <tr><td>IP origen</td><td style="color:#aab6c8;">{$ip}</td></tr>
    </table>
    <div class="msg">{$mensaje}</div>
  </div>
  <div class="foot">
    Enviado desde <strong>gesfinco.cl</strong> · Responde directamente a <strong>{$email}</strong>
  </div>
</div>
</body></html>
HTML;

$txt = "Nueva consulta — Gesfinco.cl\n"
     . "Fecha: {$fecha_hora}\n\n"
     . "Nombre:   {$nombre}\n"
     . ($empresa ? "Empresa:  {$empresa}\n" : '')
     . "Correo:   {$email}\n"
     . "Teléfono: {$telefono}\n"
     . "Servicio: {$servicio_texto}\n\n"
     . "Mensaje:\n{$mensaje}\n\nIP: {$ip}";

// ── Enviar con PHPMailer ───────────────────────────────────
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $cfg['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $cfg['usuario'];
    $mail->Password   = $cfg['clave'];
    $mail->Port       = $cfg['puerto'];
    $mail->SMTPSecure = (MODO === 'produccion')
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = 'UTF-8';
    $mail->Encoding   = 'base64';
    $mail->setFrom($cfg['from_email'], $cfg['from_name']);
    $mail->addReplyTo($email, $nombre);
    $mail->addAddress($cfg['destino'], 'Gesfinco');
    $mail->Subject    = "[Gesfinco] Nueva consulta: {$servicio_texto} — {$nombre}";
    $mail->isHTML(true);
    $mail->Body       = $html;
    $mail->AltBody    = $txt;
    $mail->send();

    $_SESSION['ultimo_envio'] = $ahora;
    salir(true, '¡Mensaje enviado! Te contactaremos a la brevedad. También puedes escribirnos por WhatsApp al +56 9 9864 3970.');

} catch (Exception $e) {
    error_log('[Gesfinco] PHPMailer error: ' . $mail->ErrorInfo);
    salir(false, 'No fue posible enviar el mensaje en este momento. Contáctanos al +56 9 9864 3970 o por WhatsApp.');
}
