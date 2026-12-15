<?php
declare(strict_types=1);

/**
 * Creates an administrator account. Run from the project folder:
 *   C:\xampp\php\php.exe bin\create-admin.php
 * It refuses to run in a web browser.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ROOT_PATH', dirname(__DIR__));

require ROOT_PATH . '/vendor/autoload.php';

use App\Core\Env;
use App\Repositories\AdminRepository;

Env::load(ROOT_PATH . '/.env');

function ask(string $label): string
{
    echo $label;

    return trim((string) fgets(STDIN));
}

/** Reads a password without showing it, when the terminal allows it. */
function askHidden(string $label): string
{
    echo $label;

    if (PHP_OS_FAMILY === 'Windows') {
        $command = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
            . '[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
        $value = shell_exec($command);

        if (is_string($value) && trim($value) !== '') {
            return rtrim($value, "\r\n");
        }

        echo "(Hidden typing is not available here, so what you type will be visible.)\n" . $label;

        return rtrim((string) fgets(STDIN), "\r\n");
    }

    system('stty -echo');
    $value = rtrim((string) fgets(STDIN), "\r\n");
    system('stty echo');
    echo "\n";

    return $value;
}

function fail(string $message): never
{
    fwrite(STDERR, "\n" . $message . "\n");
    exit(1);
}

echo "Create a Morpix Digital administrator\n\n";

try {
    $repository = new AdminRepository();

    $email = strtolower(ask('Email address: '));

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
        fail('That is not a valid email address.');
    }

    if ($repository->findByEmail($email) !== null) {
        fail('An administrator with that email address already exists.');
    }

    $name = ask('Display name: ');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        fail('The display name must be between 2 and 100 characters.');
    }

    $password = askHidden('Password (at least 12 characters): ');
    $repeat   = askHidden("\nRepeat the password: ");

    if ($password !== $repeat) {
        fail('The passwords do not match.');
    }

    if (strlen($password) < 12 || strlen($password) > 200) {
        fail('The password must be between 12 and 200 characters.');
    }

    if (strtolower($password) === $email) {
        fail('The password must not be the same as the email address.');
    }

    $repository->create($email, $name, password_hash($password, PASSWORD_DEFAULT));

    echo "\nDone. You can now sign in at /admin/login with " . $email . "\n";
} catch (Throwable $exception) {
    fail('Could not create the administrator: ' . $exception->getMessage());
}