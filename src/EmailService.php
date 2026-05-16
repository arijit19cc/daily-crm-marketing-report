<?php

class EmailService
{
    private $smtpHost;
    private $smtpPort;
    private $smtpUser;
    private $smtpPass;
    private $fromEmail;
    private $logger;

    public function __construct($smtpConfig, $logger)
    {
        $this->smtpHost = $smtpConfig['smtp_host'] ?? 'localhost';
        $this->smtpPort = $smtpConfig['smtp_port'] ?? 25;
        $this->smtpUser = $smtpConfig['smtp_user'] ?? '';
        $this->smtpPass = $smtpConfig['smtp_pass'] ?? '';
        $this->fromEmail = $smtpConfig['from_email'] ?? 'noreply@example.com';
        $this->logger = $logger;
    }

    public function sendReport($toEmail, $subject, $htmlBody)
    {
        $this->logger->info("Sending report to: {$toEmail}");

        if (empty($toEmail)) {
            throw new Exception("Recipient email address is empty");
        }

        $headers = $this->buildEmailHeaders();

        if (!$this->sendViaStreamContext($toEmail, $subject, $htmlBody, $headers)) {
            throw new Exception("Failed to send email to {$toEmail}");
        }

        $this->logger->info("Report email sent successfully to {$toEmail}");
        return true;
    }

    private function buildEmailHeaders()
    {
        $headers = [];
        $headers[] = 'From: ' . $this->fromEmail;
        $headers[] = 'Reply-To: ' . $this->fromEmail;
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'X-Mailer: Sticky-Reports/1.0';
        $headers[] = 'X-Priority: 3';

        return implode("\r\n", $headers);
    }

    private function sendViaStreamContext($toEmail, $subject, $message, $headers)
    {
        $params = [
            'host' => $this->smtpHost,
            'port' => $this->smtpPort,
            'auth' => true,
            'username' => $this->smtpUser,
            'password' => $this->smtpPass,
        ];

        $transport = 'tcp';
        if ($this->smtpPort == 465) {
            $transport = 'ssl';
        } elseif ($this->smtpPort == 587) {
            $transport = 'tcp';
        }

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);

        $options = [
            $transport => $params
        ];

        $streamContext = stream_context_create($options, ['options' => $context]);

        $mailMessage = "Subject: " . $subject . "\r\n";
        $mailMessage .= $headers . "\r\n\r\n";
        $mailMessage .= $message;

        if (!empty($this->smtpUser) && !empty($this->smtpHost)) {
            return $this->sendViaSMTP($toEmail, $subject, $message, $headers);
        } else {
            return mail($toEmail, $subject, $message, $headers);
        }
    }

    private function sendViaSMTP($toEmail, $subject, $message, $headers)
    {
        $connection = fsockopen($this->smtpHost, $this->smtpPort, $errno, $errstr, 30);

        if (!$connection) {
            $this->logger->error("SMTP connection failed: {$errstr} ({$errno})");
            return false;
        }

        $out = "EHLO localhost\r\n";
        fwrite($connection, $out);
        $response = fgets($connection, 1024);

        if (!$this->smtpUser || !$this->smtpPass) {
            $out = "MAIL FROM: <{$this->fromEmail}>\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);

            $out = "RCPT TO: <{$toEmail}>\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);
        } else {
            $out = "AUTH LOGIN\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);

            $out = base64_encode($this->smtpUser) . "\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);

            $out = base64_encode($this->smtpPass) . "\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);

            $out = "MAIL FROM: <{$this->fromEmail}>\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);

            $out = "RCPT TO: <{$toEmail}>\r\n";
            fwrite($connection, $out);
            $response = fgets($connection, 1024);
        }

        $out = "DATA\r\n";
        fwrite($connection, $out);
        $response = fgets($connection, 1024);

        $emailData = "To: {$toEmail}\r\n";
        $emailData .= "From: {$this->fromEmail}\r\n";
        $emailData .= "Subject: {$subject}\r\n";
        $emailData .= $headers . "\r\n\r\n";
        $emailData .= $message . "\r\n.\r\n";

        fwrite($connection, $emailData);
        $response = fgets($connection, 1024);

        $out = "QUIT\r\n";
        fwrite($connection, $out);
        fclose($connection);

        return strpos($response, '250') !== false;
    }
}
