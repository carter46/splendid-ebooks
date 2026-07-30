<?php
declare(strict_types=1);

require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function mailer_create(array $config): PHPMailer
{
    $m = new PHPMailer(true);
    $m->CharSet = 'UTF-8';
    $m->isHTML(true);

    $email = $config['email'] ?? [];
    $fromEmail = (string)($email['from_email'] ?? '');
    $fromName = (string)($email['from_name'] ?? '');
    if ($fromEmail !== '') {
        $m->setFrom($fromEmail, $fromName);
    }

    $replyToEmail = (string)($email['reply_to_email'] ?? '');
    if ($replyToEmail !== '') {
        $m->addReplyTo($replyToEmail, (string)($email['reply_to_name'] ?? ''));
    }

    $host = (string)($email['smtp_host'] ?? '');
    if ($host !== '') {
        $m->isSMTP();
        $m->Host = $host;
        $m->Port = (int)($email['smtp_port'] ?? 587);
        $m->SMTPAuth = true;
        $m->Username = (string)($email['smtp_user'] ?? '');
        $m->Password = (string)($email['smtp_pass'] ?? '');
        $secure = (string)($email['smtp_secure'] ?? 'tls');
        if ($secure !== '') {
            $m->SMTPSecure = $secure;
        }
    }

    return $m;
}

function send_order_created_email(array $config, string $toEmail, string $toName, string $orderCode, string $orderToken): void
{
    $base = request_base_url($config);
    $url = $base . '/order/' . urlencode($orderToken);

    $m = mailer_create($config);
    $m->addAddress($toEmail, $toName);
    $m->Subject = 'Your order ' . $orderCode . ' has been created';
    $m->Body = '<p>Thanks for your order.</p>'
        . '<p><strong>Order code:</strong> ' . h($orderCode) . '</p>'
        . '<p>View your order here: <a href="' . h($url) . '">' . h($url) . '</a></p>'
        . '<p>After payment is confirmed, Dodo Payments will email your download links. You can also access downloads on your order page.</p>';
    $m->AltBody = "Order code: {$orderCode}\nView order: {$url}\n";
    $m->send();
}

function send_payment_confirmed_email(array $config, string $toEmail, string $toName, string $orderCode, string $orderToken): void
{
    $base = request_base_url($config);
    $url = $base . '/order/' . urlencode($orderToken);

    $m = mailer_create($config);
    $m->addAddress($toEmail, $toName);
    $m->Subject = 'Payment confirmed for order ' . $orderCode;
    $m->Body = '<p>Your payment has been confirmed.</p>'
        . '<p><strong>Order code:</strong> ' . h($orderCode) . '</p>'
        . '<p>Access your order and downloads here: <a href="' . h($url) . '">' . h($url) . '</a></p>'
        . '<p>Download links are also sent by Dodo Payments to your email.</p>';
    $m->AltBody = "Payment confirmed.\nOrder code: {$orderCode}\nDownloads: {$url}\n";
    $m->send();
}

function send_test_email(array $config, string $toEmail): void
{
    $base = request_base_url($config);
    $m = mailer_create($config);
    $m->addAddress($toEmail);
    $m->Subject = 'SMTP Test Email';
    $m->Body = '<p>If you received this email, your SMTP configuration is working.</p>'
        . '<p>Site: ' . h((string)($config['site']['name'] ?? '')) . '</p>'
        . '<p>URL: ' . h($base) . '</p>';
    $m->AltBody = "SMTP test email.\nSite: " . (string)($config['site']['name'] ?? '') . "\nURL: {$base}\n";
    $m->send();
}

