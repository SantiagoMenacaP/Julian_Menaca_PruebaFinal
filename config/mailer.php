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
    $mail->setFrom(SMTP_USUARIO, 'Sistema de Préstamo de Equipos');

    return $mail;
}

function notificarDecision(string $correo, string $nombre, string $decision, ?string $equipo = null): void
{
    $aprobado = $decision === 'aprobado';

    $asunto = $aprobado ? 'Préstamo aprobado' : 'Préstamo rechazado';
    $cuerpo = $aprobado
        ? "Hola {$nombre}:\n\nTu préstamo" . ($equipo !== null ? " del equipo {$equipo}" : '') . " fue aprobado."
        : "Hola {$nombre}:\n\nTu préstamo" . ($equipo !== null ? " del equipo {$equipo}" : '') . " fue rechazado.";

    $mail = crearMailer();
    $mail->addAddress($correo, $nombre);
    $mail->Subject = $asunto;
    $mail->Body    = $cuerpo;
    $mail->send();
}
