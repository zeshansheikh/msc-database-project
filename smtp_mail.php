<?php
function smtp_expect($fp, array $okCodes) {
  $response = '';
  while (($line = fgets($fp, 515)) !== false) {
    $response .= $line;
    if (isset($line[3]) && $line[3] === ' ') {
      break;
    }
  }
  $code = (int)substr($response, 0, 3);
  if (!in_array($code, $okCodes, true)) {
    throw new RuntimeException('SMTP unexpected reply: ' . trim($response));
  }
  return $response;
}

function smtp_cmd($fp, $command, array $okCodes) {
  fwrite($fp, $command . "\r\n");
  return smtp_expect($fp, $okCodes);
}

/**
 * @return true on success
 * @throws RuntimeException on failure
 */
function smtp_send_mail(
  string $host,
  int $port,
  string $username,
  string $password,
  string $fromEmail,
  string $fromName,
  string $toEmail,
  string $subject,
  string $body
): bool {
  $errno = 0;
  $errstr = '';
  $fp = @stream_socket_client(
    "tcp://{$host}:{$port}",
    $errno,
    $errstr,
    20,
    STREAM_CLIENT_CONNECT
  );
  if (!$fp) {
    throw new RuntimeException("SMTP connect failed: {$errstr} ({$errno})");
  }
  stream_set_timeout($fp, 20);

  smtp_expect($fp, [220]);
  $ehloHost = 'localhost';
  smtp_cmd($fp, 'EHLO ' . $ehloHost, [250]);
  smtp_cmd($fp, 'STARTTLS', [220]);

  if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
    fclose($fp);
    throw new RuntimeException('SMTP STARTTLS failed');
  }

  smtp_cmd($fp, 'EHLO ' . $ehloHost, [250]);
  smtp_cmd($fp, 'AUTH LOGIN', [334]);
  smtp_cmd($fp, base64_encode($username), [334]);
  smtp_cmd($fp, base64_encode($password), [235]);

  smtp_cmd($fp, 'MAIL FROM:<' . $fromEmail . '>', [250]);
  smtp_cmd($fp, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
  smtp_cmd($fp, 'DATA', [354]);

  $safeSubject = preg_replace("/[\r\n]+/", ' ', $subject);
  $safeFromName = preg_replace("/[\r\n\"]+/", '', $fromName);
  $headers = [
    'Date: ' . date('r'),
    'From: ' . sprintf('"%s" <%s>', $safeFromName, $fromEmail),
    'To: <' . $toEmail . '>',
    'Subject: ' . $safeSubject,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
  ];
  $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
  $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);
  // Dot-stuff lines that start with '.'
  $normalizedBody = preg_replace('/^\./m', '..', $normalizedBody);

  $data = implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody . "\r\n.";
  fwrite($fp, $data . "\r\n");
  smtp_expect($fp, [250]);
  smtp_cmd($fp, 'QUIT', [221]);
  fclose($fp);
  return true;
}
