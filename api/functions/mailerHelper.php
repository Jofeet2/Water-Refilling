<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

if (!function_exists('normalizeMailerEncryption')) {
    function normalizeMailerEncryption($value): string
    {
        if (is_string($value)) {
            $value = strtolower(trim($value));
            if (in_array($value, ['ssl', 'smtps'], true)) {
                return PHPMailer::ENCRYPTION_SMTPS;
            }
        }

        return PHPMailer::ENCRYPTION_STARTTLS;
    }
}

if (!function_exists('isValidSmtpHost')) {
    function isValidSmtpHost(?string $host): bool
    {
        if (!$host) {
            return false;
        }

        return (bool) filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }
}

if (!function_exists('getMailerConfig')) {
    function getMailerConfig(): array
    {
        static $config = null;

        if ($config !== null) {
            return $config;
        }

        $baseConfig = [
            'host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
            'username' => getenv('SMTP_USERNAME') ?: 'harrybaldonasa30@gmail.com',
            'password' => getenv('SMTP_PASSWORD') ?: 'lolislife123',
            'port' => (int)(getenv('SMTP_PORT') ?: 587),
            'encryption' => getenv('SMTP_ENCRYPTION') ?: PHPMailer::ENCRYPTION_STARTTLS,
            'from_email' => getenv('SMTP_FROM_EMAIL') ?: (getenv('SMTP_USERNAME') ?: 'aquaflow024@gmail.com'),
            'from_name' => getenv('SMTP_FROM_NAME') ?: 'Aquaflow',
        ];

        $configFile = __DIR__ . '/../config/mail.php';
        if (file_exists($configFile)) {
            $fileConfig = include $configFile;
            if (is_array($fileConfig)) {
                foreach ($fileConfig as $key => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $baseConfig[$key] = $value;
                }
            }
        }

        if (!isValidSmtpHost($baseConfig['host'])) {
            error_log('[mailer] Invalid SMTP host "' . $baseConfig['host'] . '". Falling back to smtp.gmail.com');
            $baseConfig['host'] = 'smtp.gmail.com';
        }

        $baseConfig['encryption'] = normalizeMailerEncryption($baseConfig['encryption']);
        $baseConfig['port'] = (int)($baseConfig['port'] ?? 587);

        $config = $baseConfig;
        return $config;
    }
}

if (!function_exists('configureDefaultMailer')) {
    function configureDefaultMailer(PHPMailer $mail): void
    {
        $config = getMailerConfig();

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];
    }
}

if (!function_exists('getDefaultMailerIdentity')) {
    function getDefaultMailerIdentity(): array
    {
        $config = getMailerConfig();

        return [
            'email' => $config['from_email'] ?? $config['username'],
            'name' => $config['from_name'] ?? 'Aquaflow',
        ];
    }
}
