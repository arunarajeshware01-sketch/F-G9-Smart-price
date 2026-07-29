<?php
/**
 * PriceSmart - Minimal SMTP mailer (no external libraries / composer needed).
 *
 * Speaks just enough SMTP to authenticate and send a single HTML email via a
 * real mail provider (Gmail SMTP by default — see mail_config.php). Kept
 * intentionally small for a student project instead of pulling in PHPMailer.
 *
 * Usage:
 *   require_once 'mailer.php';
 *   send_email('someone@example.com', 'Someone', 'Subject', '<p>HTML body</p>');
 *
 * Returns true on success, false on failure. Never throws — callers (register.php,
 * alert.php, send_price_alerts.php) should treat email as best-effort and continue
 * even if this returns false, so a broken mail config never blocks registration
 * or wishlist/alert functionality.
 */

function pricesmart_smtp_read($socket) {
    $data = "";
    while ($line = fgets($socket, 515)) {
        $data .= $line;
        // A multi-line SMTP response ends on a line where the 4th character is a space
        // (e.g. "250 OK" vs "250-CONTINUES").
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $data;
}

function pricesmart_smtp_command($socket, $command, $expectedCode = null) {
    fwrite($socket, $command . "\r\n");
    $response = pricesmart_smtp_read($socket);
    if ($expectedCode !== null && substr($response, 0, 3) !== (string)$expectedCode) {
        throw new Exception("SMTP command failed: $command => $response");
    }
    return $response;
}

function send_email($toEmail, $toName, $subject, $htmlBody) {
    $config = require __DIR__ . '/mail_config.php';

    if (!$config['enabled']) {
        error_log("PriceSmart mail: skipped (mail_config.php has 'enabled' => false). Would have sent \"$subject\" to $toEmail.");
        return false;
    }

    try {
        $host = $config['smtp_host'];
        $port = $config['smtp_port'];
        $useImplicitSsl = ($config['encryption'] === 'ssl');
        $transport = $useImplicitSsl ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";

        $socket = stream_socket_client($transport, $errno, $errstr, 15);
        if (!$socket) {
            throw new Exception("Could not connect to SMTP server: $errstr ($errno)");
        }

        pricesmart_smtp_read($socket); // 220 greeting
        pricesmart_smtp_command($socket, "EHLO localhost", 250);

        if (!$useImplicitSsl) {
            pricesmart_smtp_command($socket, "STARTTLS", 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("STARTTLS negotiation failed");
            }
            pricesmart_smtp_command($socket, "EHLO localhost", 250);
        }

        pricesmart_smtp_command($socket, "AUTH LOGIN", 334);
        pricesmart_smtp_command($socket, base64_encode($config['username']), 334);
        pricesmart_smtp_command($socket, base64_encode(str_replace(' ', '', $config['app_password'])), 235);

        pricesmart_smtp_command($socket, "MAIL FROM:<{$config['from_email']}>", 250);
        pricesmart_smtp_command($socket, "RCPT TO:<{$toEmail}>", 250);
        pricesmart_smtp_command($socket, "DATA", 354);

        $fromHeader = "{$config['from_name']} <{$config['from_email']}>";
        $toHeader = $toName ? "{$toName} <{$toEmail}>" : $toEmail;

        $headers = [];
        $headers[] = "From: {$fromHeader}";
        $headers[] = "To: {$toHeader}";
        $headers[] = "Subject: {$subject}";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: text/html; charset=UTF-8";
        $headers[] = "Date: " . date("r");

        // Dot-stuff any line that starts with a lone '.' per SMTP spec
        $escapedBody = preg_replace('/^\./m', '..', $htmlBody);

        $message = implode("\r\n", $headers) . "\r\n\r\n" . $escapedBody . "\r\n.";
        pricesmart_smtp_command($socket, $message, 250);

        pricesmart_smtp_command($socket, "QUIT");
        fclose($socket);

        return true;
    } catch (Exception $e) {
        error_log("PriceSmart mail error: " . $e->getMessage());
        return false;
    }
}
