<?php

function smtpReadResponse($socket): array
{
    $lines = [];
    do {
        $line = fgets($socket, 515);
        if ($line === false) {
            return [0, implode("\n", $lines)];
        }
        $lines[] = rtrim($line, "\r\n");
    } while (isset($line[3]) && $line[3] === '-');

    return [(int)substr($line, 0, 3), implode("\n", $lines)];
}

function smtpCommand($socket, string $command, array $accepted): array
{
    if (fwrite($socket, $command . "\r\n") === false) {
        return [0, 'Could not write to SMTP server'];
    }
    [$code, $response] = smtpReadResponse($socket);
    if (!in_array($code, $accepted, true)) {
        throw new RuntimeException("SMTP server returned {$code}: {$response}");
    }
    return [$code, $response];
}

function sendSmtpMessage(string $to, string $subject, string $body): bool
{
    $host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
    $port = (int)(getenv('MAIL_PORT') ?: 587);
    $encryption = strtolower(trim(getenv('MAIL_ENCRYPTION') ?: 'tls'));
    $username = trim(getenv('MAIL_USERNAME') ?: '');
    $password = (string)(getenv('MAIL_PASSWORD') ?: '');
    $from = getenv('MAIL_FROM') ?: $username;
    $fromName = getenv('MAIL_FROM_NAME') ?: 'AMS Security';

    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if ($username === '' || $password === '') {
        error_log('AMS SMTP is not configured. Set MAIL_USERNAME and MAIL_PASSWORD using a Gmail App Password.');
        return false;
    }

    $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
    $errno = 0;
    $error = '';
    $socket = @stream_socket_client("{$transport}{$host}:{$port}", $errno, $error, 10);
    if (!$socket) {
        error_log("AMS SMTP connection failed: {$error}");
        return false;
    }

    stream_set_timeout($socket, 10);
    try {
        [$code, $greeting] = smtpReadResponse($socket);
        if ($code !== 220) {
            throw new RuntimeException("SMTP greeting failed: {$greeting}");
        }

        smtpCommand($socket, 'EHLO localhost', [250]);
        if ($encryption === 'tls') {
            smtpCommand($socket, 'STARTTLS', [220]);
            $crypto = defined('STREAM_CRYPTO_METHOD_TLS_CLIENT')
                ? STREAM_CRYPTO_METHOD_TLS_CLIENT
                : STREAM_CRYPTO_METHOD_SSLv23_CLIENT;
            if (!stream_socket_enable_crypto($socket, true, $crypto)) {
                throw new RuntimeException('Could not establish SMTP TLS encryption');
            }
            smtpCommand($socket, 'EHLO localhost', [250]);
        }

        smtpCommand($socket, 'AUTH LOGIN', [334]);
        smtpCommand($socket, base64_encode($username), [334]);
        smtpCommand($socket, base64_encode($password), [235]);
        smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250]);
        smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtpCommand($socket, 'DATA', [354]);

        $safeName = addcslashes(str_replace(["\r", "\n"], '', $fromName), "\\\"");
        $subject = str_replace(["\r", "\n"], '', $subject);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $message = "From: \"{$safeName}\" <{$from}>\r\n";
        $message .= "To: <{$to}>\r\n";
        $message .= "Subject: {$encodedSubject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($body), 76, "\r\n");
        $message = preg_replace('/\r?\n/', "\r\n", $message);
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message);

        if (fwrite($socket, $message . ".\r\n") === false) {
            throw new RuntimeException('Could not send the email content');
        }
        [$accepted, $response] = smtpReadResponse($socket);
        if ($accepted !== 250) {
            throw new RuntimeException("SMTP message was rejected: {$response}");
        }
        smtpCommand($socket, 'QUIT', [221]);
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        error_log('AMS SMTP send failed: ' . $e->getMessage());
        fclose($socket);
        return false;
    }
}
?>
