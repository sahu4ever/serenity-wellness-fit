<?php
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

// Collect and sanitize submitted fields
$firstName  = htmlspecialchars(trim($_POST['first_name'] ?? ''));
$lastName   = htmlspecialchars(trim($_POST['last_name'] ?? ''));
$phone      = htmlspecialchars(trim($_POST['phone'] ?? ''));
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$preference = htmlspecialchars(trim($_POST['session_preference'] ?? ''));
$focus      = htmlspecialchars(trim($_POST['primary_focus'] ?? ''));
$note       = htmlspecialchars(trim($_POST['brief_note'] ?? ''));

if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid name and email address.']);
    exit;
}

// Mailtrap Sandbox SMTP credentials
// $smtpHost = 'sandbox.smtp.mailtrap.io';
// $smtpPort = 2525;
// $smtpUser = 'b621d21cd2306b';
// $smtpPass = '609a9af005645e';

/**
 * Load key=value pairs from a .env file into an associative array.
 */
function loadEnvFile(string $path): array
{
    if (!is_readable($path)) {
        return [];
    }

    $vars = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        $vars[$key] = $val;
    }

    return $vars;
}

$env = loadEnvFile(__DIR__ . '/.env');

// GoDaddy Microsoft 365 SMTP credentials
$smtpHost = 'smtp.office365.com';
$smtpPort = 587;
$smtpUser = $env['SMTP_USER'] ?? getenv('SMTP_USER') ?: '';
$smtpPass = $env['SMTP_PASS'] ?? getenv('SMTP_PASS') ?: '';

if ($smtpUser === '' || $smtpPass === '') {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'SMTP credentials are not configured.']);
    exit;
}

$to      = 'clientservices@serenitywellness.fit';
$from    = $smtpUser;
$subject = "New Consultation Request from {$firstName} {$lastName}";

$body = "New consultation form submission:\r\n\r\n"
      . "Name: {$firstName} {$lastName}\r\n"
      . "Phone: {$phone}\r\n"
      . "Email: {$email}\r\n"
      . "Session Preference: {$preference}\r\n"
      . "Primary Focus: {$focus}\r\n"
      . "Brief Note:\r\n{$note}\r\n";

$rawMessage = "From: Serenity Wellness Fit <{$from}>\r\n"
            . "To: <{$to}>\r\n"
            . "Reply-To: {$email}\r\n"
            . "Subject: {$subject}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . $body;

$stream = fopen('php://temp', 'r+');
fwrite($stream, $rawMessage);
rewind($stream);

$scheme = ($smtpPort === 465) ? 'smtps' : 'smtp';
$ch = curl_init("{$scheme}://{$smtpHost}:{$smtpPort}");
curl_setopt_array($ch, [
    CURLOPT_USE_SSL        => CURLUSESSL_ALL,
    CURLOPT_USERNAME       => $smtpUser,
    CURLOPT_PASSWORD       => $smtpPass,
    CURLOPT_MAIL_FROM      => "<{$from}>",
    CURLOPT_MAIL_RCPT      => ["<{$to}>"],
    CURLOPT_READDATA       => $stream,
    CURLOPT_UPLOAD         => true,
    CURLOPT_RETURNTRANSFER => true,
]);

$result = curl_exec($ch);
$error  = curl_error($ch);
curl_close($ch);
fclose($stream);

if ($result === false) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Mail delivery failed: ' . $error]);
} else {
    echo json_encode(['status' => 'success', 'message' => 'Thank you! Your consultation request has been sent.']);
}
