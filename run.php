#!/usr/bin/env php
<?php

/**
 * Sticky CRM Daily Report Generator
 *
 * Usage:
 *   php run.php                    # Generate report for today
 *   php run.php --date=2026-05-15  # Generate report for specific date
 *   php run.php --debug            # Run with debug logging
 *   php run.php --help             # Show help
 */

$baseDir = __DIR__;

// Load configuration
require_once $baseDir . '/config/sticky-reports-config.php';

// Load classes
require_once $baseDir . '/src/Logging/Logger.php';
require_once $baseDir . '/src/Logging/FileLogger.php';
require_once $baseDir . '/src/StickyAPIClient.php';
require_once $baseDir . '/src/KlaviyoAPIClient.php';
require_once $baseDir . '/src/ReportFormatter.php';
require_once $baseDir . '/src/EmailService.php';
require_once $baseDir . '/src/StickyReportGenerator.php';

// Parse arguments
$date = null;
$showHelp = false;
$debugMode = DEBUG_MODE;

foreach ($argv as $arg) {
    if ($arg === '--help' || $arg === '-h') {
        $showHelp = true;
    } elseif ($arg === '--debug' || $arg === '-d') {
        $debugMode = true;
    } elseif (strpos($arg, '--date=') === 0) {
        $date = substr($arg, 7);
    }
}

if ($showHelp) {
    echo <<<HELP
========================================
Sticky CRM Daily Report Generator
========================================

Usage:
  php run.php [options]

Options:
  --date=YYYY-MM-DD    Generate report for specific date (default: today)
  --debug, -d          Enable debug mode logging
  --help, -h           Show this help message

Description:
  Generates daily reports from Sticky CRM API showing:
  - Total prospects created
  - Total customers created
  - Total orders created
  - Total declines
  - Total subscriptions
  - Total cancels
  - Total refunds

Configuration:
  Update config/sticky-reports-config.php with your API credentials
  List campaign IDs in config/campaigns.txt (one per line)

Logs:
  Check logs/sticky-daily-reports.log for detailed operation logs

========================================

HELP;
    exit(0);
}

try {
    // Initialize logger
    $logger = new FileLogger(LOG_FILE);
    if ($debugMode) {
        $logger->setLogLevel('DEBUG');
        echo "Debug mode enabled\n";
    }

    $logger->info("=== Sticky CRM Daily Report Generation ===");
    $logger->info("Report Date: " . ($date ?: date('Y-m-d')));

    // Validate configuration
    if (empty(STICKY_API_USER) || empty(STICKY_API_PASS)) {
        throw new Exception("Sticky CRM API credentials not configured. Please set STICKY_API_USER and STICKY_API_PASS in config/sticky-reports-config.php");
    }

    if (empty(SMTP_USER) || empty(SMTP_HOST)) {
        throw new Exception("SMTP configuration incomplete. Please configure SMTP settings in config/sticky-reports-config.php or .env");
    }

    if (empty(TO_EMAIL)) {
        throw new Exception("Recipient email (TO_EMAIL) not configured in config/sticky-reports-config.php or .env");
    }

    // Initialize components
    $apiClient = new StickyAPIClient(
        STICKY_APP_KEY,
        STICKY_DOMAIN,
        STICKY_API_EXT,
        STICKY_API_USER,
        STICKY_API_PASS,
        $logger,
        $debugMode
    );

    $klaviyoClient = null;
    if (!empty(KLAVIYO_API_KEY)) {
        $logger->info("Initializing Klaviyo API client");
        $klaviyoClient = new KlaviyoAPIClient(KLAVIYO_API_KEY, $logger, $debugMode);
    } else {
        $logger->warning("Klaviyo API key not configured, skipping Klaviyo data");
    }

    $formatter = new ReportFormatter();
    $emailService = new EmailService([
        'smtp_host' => SMTP_HOST,
        'smtp_port' => SMTP_PORT,
        'smtp_user' => SMTP_USER,
        'smtp_pass' => SMTP_PASS,
        'from_email' => FROM_EMAIL
    ], $logger);

    // Generate report
    $generator = new StickyReportGenerator(
        $apiClient,
        $formatter,
        $logger,
        CAMPAIGNS_FILE,
        $klaviyoClient
    );

    $result = $generator->generateDailyReport($date);

    // Send email
    $subject = $formatter->getSubjectLine($date ?: date('Y-m-d'));
    $emailService->sendReport(TO_EMAIL, $subject, $result['html']);

    $logger->info("Report generated and sent successfully");
    echo "✓ Report generated and sent to " . TO_EMAIL . "\n";
    echo "✓ Check logs/sticky-daily-reports.log for details.\n";
    exit(0);

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    if (isset($logger)) {
        $logger->error("Report generation failed: " . $e->getMessage());
        echo "Check logs/sticky-daily-reports.log for more details.\n";
    }
    exit(1);
}
?>
