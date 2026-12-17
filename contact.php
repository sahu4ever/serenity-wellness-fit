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

// Hostinger Live SMTP credentials
$smtpHost = 'smtp.hostinger.com';
$smtpPort = 465;
$smtpUser = 'clientservices@serenitywellness.fit';
$smtpPass = 'Yohannan123*';

//$to      = 'clientservices@serenitywellness.fit';
$to      = 'sahu4ever@gmail.com';
$from    = 'clientservices@serenitywellness.fit';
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

$ch = curl_init("smtps://{$smtpHost}:{$smtpPort}");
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
