<?php

// Load environment variables from .env file if it exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, ' "\'');
            putenv("{$key}={$value}");
        }
    }
}

// Sticky CRM API Configuration
define('STICKY_APP_KEY', getenv('STICKY_APP_KEY') ?: 'your_app_key');
define('STICKY_DOMAIN', getenv('STICKY_DOMAIN') ?: 'sticky.io');
define('STICKY_API_EXT', getenv('STICKY_API_EXT') ?: '/api/2.0/');
define('STICKY_API_USER', getenv('STICKY_API_USER') ?: '');
define('STICKY_API_PASS', getenv('STICKY_API_PASS') ?: '');

// Klaviyo API Configuration
define('KLAVIYO_API_KEY', getenv('KLAVIYO_API_KEY') ?: '');

// SMTP Configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('FROM_EMAIL', getenv('FROM_EMAIL') ?: 'reports@example.com');
define('TO_EMAIL', getenv('NOTIFY_EMAIL') ?: '');

// Logging
define('DEBUG_MODE', getenv('DEBUG_MODE') === 'true' ? true : false);
define('LOG_FILE', __DIR__ . '/../logs/daily-crm-marketing-report.log');

// Campaign ID file
define('CAMPAIGNS_FILE', __DIR__ . '/campaigns.txt');

// Ensure logs directory exists
$logsDir = dirname(LOG_FILE);
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0755, true);
}

// Ensure data directory exists
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}
