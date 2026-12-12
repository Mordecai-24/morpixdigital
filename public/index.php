<?php
declare(strict_types=1);

/**
 * TEMPORARY environment test. Replaced in Stage 3.
 */

$root = dirname(__DIR__);
$checks = [];

// 1. PHP version and extensions we will need
$checks['PHP version (8.1 or newer needed)'] = PHP_VERSION;

foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'gd', 'curl', 'openssl'] as $extension) {
    $checks['Extension: ' . $extension] = extension_loaded($extension) ? 'OK' : 'MISSING';
}

// 2. Composer and PHPMailer
$autoload = $root . '/vendor/autoload.php';

if (is_file($autoload)) {
    require $autoload;
    $checks['Composer autoload'] = 'OK';
    $checks['PHPMailer class'] = class_exists(\PHPMailer\PHPMailer\PHPMailer::class) ? 'OK' : 'MISSING';
} else {
    $checks['Composer autoload'] = 'MISSING (run composer require phpmailer/phpmailer)';
}

// 3. Read the .env file (simple KEY=value lines)
$env = [];
$envFile = $root . '/.env';

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
    $checks['.env file'] = 'OK (' . count($env) . ' values read)';
} else {
    $checks['.env file'] = 'MISSING';
}

// 4. Database connection
try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env['DB_HOST'] ?? '',
        $env['DB_PORT'] ?? '3306',
        $env['DB_NAME'] ?? ''
    );

    $pdo = new PDO($dsn, $env['DB_USER'] ?? '', $env['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $checks['Database connection'] = 'OK (MySQL ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . ')';
} catch (PDOException $exception) {
    $checks['Database connection'] = 'FAILED: ' . $exception->getMessage();
}

// 5. Routing: show the URL that Apache handed us
$requestedPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$checks['Requested URL path'] = $requestedPath;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Environment Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 760px; margin: 2rem auto; padding: 0 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 0.5rem; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>Morpix Digital: Environment Test</h1>
    <table>
        <?php foreach ($checks as $label => $result): ?>
            <tr>
                <th><?= e($label) ?></th>
                <td><?= e((string) $result) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>