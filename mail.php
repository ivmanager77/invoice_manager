<?php
declare(strict_types=1);

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'amjad4send@gmail.com');
define('MAIL_PASS', 'pnxe zqje syrs upth');
define('MAIL_FROM_NAME', 'Invoice Mananger');

/**
 * Send a plain-text or HTML email via Gmail SMTP (STARTTLS).
 */
function send_app_email(string $to, string $subject, string $body): bool
{
    $socket = @stream_socket_client(
        'tcp://' . MAIL_HOST . ':' . MAIL_PORT,
        $errno,
        $errstr,
        15
    );

    if (!$socket) {
        return false;
    }

    $read = static function () use ($socket): string {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $data;
    };

    $write = static function (string $cmd) use ($socket, $read): string {
        fwrite($socket, $cmd . "\r\n");
        return $read();
    };

    $read(); // greeting
    $write('EHLO localhost');
    $write('STARTTLS');

    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        return false;
    }

    $write('EHLO localhost');
    $write('AUTH LOGIN');
    $write(base64_encode(MAIL_USER));
    $authResp = $write(base64_encode(MAIL_PASS));

    if (strpos($authResp, '235') !== 0) {
        fclose($socket);
        return false;
    }

    $write('MAIL FROM:<' . MAIL_USER . '>');
    $write('RCPT TO:<' . $to . '>');
    $write('DATA');

    $headers = [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_USER . '>',
        'To: <' . $to . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
    $dataResp = $write($message);
    $write('QUIT');
    fclose($socket);

    return strpos($dataResp, '250') === 0;
}

/**
 * Check for warranties expiring within 10 days and email the user once per session/day.
 */
function check_and_send_warranty_alerts(PDO $pdo, int $userId, string $userEmail): void
{
    if ($userEmail === '') {
        return;
    }

    if (!isset($_SESSION['warranty_alerted']) || !is_array($_SESSION['warranty_alerted'])) {
        $_SESSION['warranty_alerted'] = [];
    }

    $today = date('Y-m-d');
    $limitDate = date('Y-m-d', strtotime('+10 days'));

    $stmt = $pdo->prepare(
        'SELECT w.id, w.product_name, w.end_date, s.name AS store_name,
                i.id AS invoice_id, i.invoice_date
         FROM warranties w
         INNER JOIN stores s ON s.id = w.store_id
         LEFT JOIN invoices i ON i.id = w.invoice_id
         WHERE w.user_id = :uid
           AND w.end_date >= :today
           AND w.end_date <= :limit_date'
    );
    $stmt->execute([
        ':uid'        => $userId,
        ':today'      => $today,
        ':limit_date' => $limitDate,
    ]);

    $expiring = $stmt->fetchAll();
    foreach ($expiring as $w) {
        $wid = (int)$w['id'];
        if (($_SESSION['warranty_alerted'][$wid] ?? '') === $today) {
            continue;
        }

        $daysLeft = (int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($w['end_date']))->days;
        $invoiceInfo = !empty($w['invoice_id'])
            ? "Invoice #{$w['invoice_id']} ({$w['invoice_date']})"
            : 'No linked invoice';

        $subject = "Warranty Expiring Soon: {$w['product_name']}";
        $body = "Hello,\n\n"
            . "This is a reminder from " . MAIL_FROM_NAME . " that your warranty is expiring soon:\n\n"
            . "Product: {$w['product_name']}\n"
            . "Store: {$w['store_name']}\n"
            . "Invoice: {$invoiceInfo}\n"
            . "Expiration Date: {$w['end_date']} ({$daysLeft} day(s) remaining)\n\n"
            . "Best regards,\n" . MAIL_FROM_NAME;

        if (send_app_email($userEmail, $subject, $body)) {
            $_SESSION['warranty_alerted'][$wid] = $today;
        }
    }
}
