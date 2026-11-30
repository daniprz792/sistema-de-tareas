<?php
namespace App\Services;

use App\Database;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envío de correos.
 *
 * despachar() envía el correo EN EL MOMENTO y deja registro en la tabla cola_correos.
 * Si el envío falla, queda en estado 'error' y tools/enviar_correos.php lo puede reintentar
 * (a mano o programado), así ningún aviso se pierde.
 *
 * La configuración SMTP viene del .env (MAIL_*), nunca del código.
 */
final class Correo
{
    /**
     * Registra el correo y lo envía de inmediato.
     * Lanza excepción solo si el destinatario no es válido; un fallo de envío queda en la tabla.
     */
    public static function despachar(string $para, string $asunto, string $contenidoHtml): void
    {
        $email = filter_var(trim($para), FILTER_VALIDATE_EMAIL);
        if (!$email) {
            throw new \InvalidArgumentException("Correo de destino inválido: {$para}");
        }

        $asunto = mb_substr($asunto, 0, 255);
        $html = self::plantilla($contenidoHtml);

        // 'enviando': el script de la cola solo toma 'pendiente' y 'error', así no lo envía dos veces
        $pdo = Database::pdo();
        $pdo->prepare("INSERT INTO cola_correos (destinatario, asunto, cuerpo, estado) VALUES (?, ?, ?, 'enviando')")
            ->execute([$email, $asunto, $html]);
        $id = (int) $pdo->lastInsertId();

        try {
            self::enviar($email, $asunto, $html);
            $pdo->prepare("UPDATE cola_correos SET estado = 'enviado', intentos = 1, enviado_at = NOW() WHERE id = ?")
                ->execute([$id]);
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 500);
            $pdo->prepare("UPDATE cola_correos SET estado = 'error', intentos = 1, ultimo_error = ? WHERE id = ?")
                ->execute([$error, $id]);
            error_log("No se pudo enviar el correo #{$id} a {$email}: {$error}");
        }
    }

    /** Envía un correo HTML ya armado. Lanza excepción si falla (lo usa el script de la cola). */
    public static function enviar(string $para, string $asunto, string $html): void
    {
        $config = (require dirname(__DIR__) . '/config.php')['mail'];

        if ($config['host'] === '' || !filter_var($config['from_address'], FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Configura MAIL_HOST y MAIL_FROM_ADDRESS en el .env.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = $config['port'];
        $mail->Timeout = 15;
        $mail->SMTPAuth = $config['username'] !== '';
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = match ($config['encryption']) {
            'ssl' => PHPMailer::ENCRYPTION_SMTPS,
            'tls' => PHPMailer::ENCRYPTION_STARTTLS,
            default => '',
        };
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        $mail->setFrom($config['from_address'], $config['from_name']);
        $mail->addAddress($para);
        if (filter_var($config['bcc'], FILTER_VALIDATE_EMAIL)) {
            $mail->addBCC($config['bcc']);
        }

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $html;
        $mail->AltBody = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
        $mail->send();
    }

    /** Envuelve el contenido en el diseño común de los correos (cabecera azul y pie). */
    public static function plantilla(string $contenido): string
    {
        return "
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin: 0; padding: 1rem; background-color: #f3f4f6; font-family: Arial, Helvetica, sans-serif; color: #111827;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden;'>
            <div style='background-color: #054a85; padding: 1rem 1.5rem; border-bottom: 4px solid #e93232;'>
                <span style='color: #ffffff; font-size: 18px; font-weight: bold;'>Plataforma de Tareas Liga</span>
            </div>
            <div style='padding: 1.5rem; font-size: 16px; line-height: 1.5;'>{$contenido}</div>
            <div style='background-color: #f9fafb; padding: .75rem 1.5rem; font-size: 12px; color: #6b7280; text-align: center;'>
                Mensaje automático. Por favor no respondas a este correo.
            </div>
        </div>
    </body>
    </html>";
    }
}
