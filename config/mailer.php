<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

define('SMTP_USUARIO', getenv('SMTP_USER') ?: '');
define('SMTP_CLAVE', getenv('SMTP_PASS') ?: '');

function crearMailer(): PHPMailer
{
    if (SMTP_USUARIO === '' || SMTP_CLAVE === '') {
        throw new RuntimeException('Configura las variables SMTP_USER y SMTP_PASS para enviar correos.');
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USUARIO;
    $mail->Password   = SMTP_CLAVE;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) (getenv('SMTP_PORT') ?: 587);
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = 20;
    $mail->setFrom(SMTP_USUARIO, 'Sistema de Préstamo de Equipos');

    return $mail;
}

function construirCuerpoNotificacion(string $nombre, string $decision, array $prestamo): string
{
    $aprobado = $decision === 'aprobado';
    $equipo = trim((string) ($prestamo['marca_pc'] ?? '') . ' ' . (string) ($prestamo['model_pc'] ?? ''));
    $serial = (string) ($prestamo['serial_pc'] ?? '');
    $documento = (string) ($prestamo['documento'] ?? '');
    $horas = (string) ($prestamo['horas_soli'] ?? '');
    $fechaPrestamo = !empty($prestamo['fecha_prestamo'])
        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_prestamo']))
        : 'No registrada';
    $fechaLimite = !empty($prestamo['fecha_limite'])
        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_limite']))
        : 'No registrada';

    $lineas = [
        "Hola {$nombre}:",
        '',
        'Tu solicitud de préstamo fue ' . ($aprobado ? 'APROBADA' : 'RECHAZADA') . '.',
        '',
        'Datos de la solicitud:',
        "- Documento: {$documento}",
        "- Equipo: {$serial}" . ($equipo !== '' ? " ({$equipo})" : ''),
        "- Horas solicitadas: {$horas}",
        "- Fecha de solicitud: {$fechaPrestamo}",
        "- Fecha límite: {$fechaLimite}",
        '- Decisión: ' . ($aprobado ? 'APROBADA' : 'RECHAZADA'),
        '',
        $aprobado
            ? 'El equipo queda asignado a tu préstamo. Recuerda devolverlo antes de la fecha límite.'
            : 'El equipo no fue asignado. Puedes realizar una nueva solicitud cuando lo necesites.',
    ];

    return implode("\n", $lineas);
}

function notificarDecision(string $correo, string $nombre, string $decision, array $prestamo = []): void
{
    $aprobado = $decision === 'aprobado';

    $mail = crearMailer();
    $mail->addAddress($correo, $nombre);
    $mail->Subject = $aprobado ? 'Préstamo aprobado' : 'Préstamo rechazado';
    $mail->Body    = construirCuerpoNotificacion($nombre, $decision, $prestamo);
    $mail->send();
}
