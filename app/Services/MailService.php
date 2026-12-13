<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

/**
 * Sends email through SMTP with PHPMailer. Settings come from .env, never from code.
 * "Accepted" in the log means the SMTP server took the message; it does not prove delivery.
 */
final class MailService
{
    /**
     * Render the HTML and plain-text versions of a template from /emails and send them.
     *
     * @param array<string, mixed> $data
     * @param array{0: string, 1: string}|null $replyTo [email, name]
     */
    public function sendTemplate(string $to, string $subject, string $template, array $data, string $type, ?array $replyTo = null): bool
    {
        try {
            $html = $this->render($template . '.html.php', $data);
            $text = $this->render($template . '.text.php', $data);
        } catch (Throwable $exception) {
            error_log('Email template error: ' . $exception->getMessage());
            $this->log($type, $to, $subject, 'failed', 'Template error: ' . $exception->getMessage());

            return false;
        }

        return $this->send($to, $subject, $html, $text, $type, $replyTo);
    }

    /**
     * @param array{0: string, 1: string}|null $replyTo [email, name]
     */
    public function send(string $to, string $subject, string $html, string $text, string $type, ?array $replyTo = null): bool
    {
        try {
            $host = (string) Env::get('SMTP_HOST', '');
            $port = (int) Env::get('SMTP_PORT', '0');

            if ($host === '' || $port === 0) {
                throw new RuntimeException('SMTP is not configured (SMTP_HOST or SMTP_PORT is empty in .env).');
            }

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host    = $host;
            $mail->Port    = $port;
            $mail->Timeout = 15;
            $mail->CharSet = 'UTF-8';

            $username = (string) Env::get('SMTP_USERNAME', '');

            if ($username !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = (string) Env::get('SMTP_PASSWORD', '');
            }

            $mail->SMTPSecure = match (strtolower((string) Env::get('SMTP_ENCRYPTION', ''))) {
                'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
                'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
                default => '',
            };

            $mail->setFrom((string) Env::get('MAIL_FROM_ADDRESS', ''), (string) Env::get('MAIL_FROM_NAME', ''));
            $mail->addAddress($to);

            if ($replyTo !== null) {
                $mail->addReplyTo($replyTo[0], $replyTo[1]);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $mail->send();

            $this->log($type, $to, $subject, 'accepted', null);

            return true;
        } catch (Throwable $exception) {
            error_log('Email sending failed (' . $type . '): ' . $exception->getMessage());
            $this->log($type, $to, $subject, 'failed', $exception->getMessage());

            return false;
        }
    }

    /** @param array<string, mixed> $data */
    private function render(string $file, array $data): string
    {
        $path = ROOT_PATH . '/emails/' . $file;

        if (!is_file($path)) {
            throw new RuntimeException('Email template not found: ' . $file);
        }

        ob_start();
        require $path; // the template reads $data
        $output = ob_get_clean();

        return $output === false ? '' : $output;
    }

    private function log(string $type, string $to, string $subject, string $status, ?string $error): void
    {
        try {
            $statement = Database::connection()->prepare(
                'INSERT INTO email_logs (email_type, recipient, subject, status, error_message)
                 VALUES (:type, :recipient, :subject, :status, :error)'
            );
            $statement->execute([
                ':type'      => mb_substr($type, 0, 40),
                ':recipient' => mb_substr($to, 0, 255),
                ':subject'   => mb_substr($subject, 0, 255),
                ':status'    => $status,
                ':error'     => $error === null ? null : mb_substr($error, 0, 500),
            ]);
        } catch (Throwable $exception) {
            error_log('Could not write email log: ' . $exception->getMessage());
        }
    }
}