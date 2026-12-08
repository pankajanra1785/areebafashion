<?php
declare(strict_types=1);

/**
 * Lightweight mailer: SMTP (TLS/SSL) with mail() fallback.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $html, ?string $text = null): bool
    {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $from = setting('smtp_from', setting('store_email', 'noreply@localhost'));
        $fromName = setting('smtp_from_name', setting('store_name', 'Areeba Fashion'));
        $host = trim((string) setting('smtp_host', ''));

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . self::formatAddress($from, $fromName),
            'Reply-To: ' . $from,
            'X-Mailer: AreebaFashion',
        ];

        if ($host !== '') {
            $ok = self::sendSmtp($to, $subject, $html, $from, $fromName);
            if ($ok) {
                return true;
            }
        }

        // Fallback — works on some hosts; often fails on local MAMP
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        return @mail($to, $encodedSubject, $html, implode("\r\n", $headers));
    }

    public static function render(string $template, array $data = []): string
    {
        $file = APP_PATH . '/Mail/' . $template . '.php';
        if (!is_file($file)) {
            return '';
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    private static function formatAddress(string $email, string $name = ''): string
    {
        $name = trim($name);
        if ($name === '') {
            return $email;
        }
        $safe = str_replace(['"', "\r", "\n"], '', $name);
        return '"' . $safe . '" <' . $email . '>';
    }

    private static function sendSmtp(string $to, string $subject, string $html, string $from, string $fromName): bool
    {
        $host = trim((string) setting('smtp_host'));
        $port = (int) setting('smtp_port', 587);
        $user = trim((string) setting('smtp_user', ''));
        $pass = (string) setting('smtp_pass', '');
        $enc = strtolower(trim((string) setting('smtp_encryption', 'tls')));

        $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host;
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            $remote . ':' . $port,
            $errno,
            $errstr,
            20,
            STREAM_CLIENT_CONNECT
        );
        if (!$fp) {
            error_log("Mailer SMTP connect failed: $errstr ($errno)");
            return false;
        }
        stream_set_timeout($fp, 20);

        try {
            self::expect($fp, [220]);
            self::cmd($fp, 'EHLO localhost', [250]);

            if ($enc === 'tls') {
                self::cmd($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS failed');
                }
                self::cmd($fp, 'EHLO localhost', [250]);
            }

            if ($user !== '') {
                self::cmd($fp, 'AUTH LOGIN', [334]);
                self::cmd($fp, base64_encode($user), [334]);
                self::cmd($fp, base64_encode($pass), [235]);
            }

            self::cmd($fp, 'MAIL FROM:<' . $from . '>', [250]);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::cmd($fp, 'DATA', [354]);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $body = [
                'Date: ' . date('r'),
                'From: ' . self::formatAddress($from, $fromName),
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($html)),
                '.',
            ];
            fwrite($fp, implode("\r\n", $body) . "\r\n");
            self::expect($fp, [250]);
            self::cmd($fp, 'QUIT', [221, 250]);
            fclose($fp);
            return true;
        } catch (Throwable $e) {
            error_log('Mailer SMTP error: ' . $e->getMessage());
            fclose($fp);
            return false;
        }
    }

    private static function cmd($fp, string $line, array $okCodes): void
    {
        fwrite($fp, $line . "\r\n");
        self::expect($fp, $okCodes);
    }

    private static function expect($fp, array $okCodes): void
    {
        $response = '';
        while (($line = fgets($fp, 512)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $okCodes, true)) {
            throw new RuntimeException('SMTP unexpected: ' . trim($response));
        }
    }
}
