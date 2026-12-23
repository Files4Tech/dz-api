<?php

use App\Kernel;

// Maintenance mode (App\Service\Maintenance\MaintenanceMode, bin/console app:maintenance).
// The flag is read before the kernel boots, so the page works even when the database or
// the cache is broken.
$maintenanceFlag = dirname(__DIR__).'/var/maintenance.flag';
if (is_file($maintenanceFlag)) {
    $maintenance = json_decode((string) file_get_contents($maintenanceFlag), true);
    $reason = is_array($maintenance) && is_string($maintenance['reason'] ?? null) ? $maintenance['reason'] : null;

    // The name of the site comes from MARQUE. Dotenv reads the .env files, without the kernel.
    require_once dirname(__DIR__).'/vendor/autoload.php';
    (new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__).'/.env');
    $brand = (string) ($_SERVER['MARQUE'] ?? '');
    $brandHtml = htmlspecialchars($brand, ENT_QUOTES, 'UTF-8');

    http_response_code(503);
    header('Retry-After: 3600');
    header('Cache-Control: no-store');

    // The API clients read JSON (RFC 9457), like the other errors of the API (App\Service\Api\ApiProblem).
    if (str_starts_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/api/')) {
        header('Content-Type: application/problem+json');
        echo json_encode([
            'title' => 'Service Unavailable',
            'status' => 503,
            'detail' => $reason ?? $brand.' is under maintenance. Try again later.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return;
    }

    header('Content-Type: text/html; charset=UTF-8');
    $text = null !== $reason ? '<p>'.htmlspecialchars($reason, ENT_QUOTES, 'UTF-8').'</p>' : '
        <p>Le site est en maintenance. Revenez dans quelques minutes.</p>
        <p lang="en">The site is under maintenance. Come back in a few minutes.</p>
        <p lang="ar" dir="rtl">الموقع قيد الصيانة. عد بعد بضع دقائق.</p>';
    echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>'.$brandHtml.' : maintenance</title>
    <link rel="icon" href="/images/logo.svg">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0b1220; font-family: system-ui, sans-serif; }
        main { max-width: 520px; margin: 24px; padding: 40px 32px; border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; text-align: center; }
        img { width: 56px; height: 56px; }
        h1 { margin: 16px 0; font-size: 24px; }
        p { margin: 8px 0; color: #475569; line-height: 1.6; }
        small { display: block; margin-top: 24px; color: #94a3b8; font-family: monospace; }
    </style>
</head>
<body>
<main>
    <img src="/images/logo.svg" alt="'.$brandHtml.'">
    <h1>Maintenance</h1>'.$text.'
    <small>HTTP 503 Service Unavailable</small>
</main>
</body>
</html>';

    return;
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
