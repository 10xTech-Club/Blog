<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$autoloadCandidates = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../10xtechclub/vendor/autoload.php',
    __DIR__ . '/vendor/autoload.php',
];
$autoload = array_values(array_filter($autoloadCandidates, 'is_file'))[0] ?? null;
if (!$autoload) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Mail service is not installed on this server.']);
    exit;
}
require_once $autoload;
require_once __DIR__ . '/competition_mail_config.php';

use PHPMailer\PHPMailer\PHPMailer;

$value = static fn (string $key): string => trim((string) ($_POST[$key] ?? ''));
$name = $value('ba_name');
$link = $value('ba_link');
$domain = $value('ba_domain');
$age = $value('ba_age');
$participation = $value('ba_participation');
$contactName = $value('ba_contact_name');
$details = $value('ba_details');
$contactEmail = $value('ba_contact_email');
$turnstileToken = $value('cf-turnstile-response');

if ($value('ba_hp') !== '') {
    echo json_encode(['success' => true, 'message' => 'Thank you! We have received your suggestion.']);
    exit;
}
if ($turnstileToken === '' || !function_exists('curl_init')) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please complete the security check.']);
    exit;
}
$verification = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
curl_setopt_array($verification, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['secret' => projectEnvironment('TURNSTILE_SECRET_KEY'), 'response' => $turnstileToken, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '']), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
$verificationResponse = curl_exec($verification);
curl_close($verification);
$verificationResult = json_decode($verificationResponse ?: '', true);
if (!is_array($verificationResult) || empty($verificationResult['success'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Security verification failed. Please try again.']);
    exit;
}
if ($name === '' || $link === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please complete the required fields.']);
    exit;
}
if (mb_strlen($name) > 200 || !filter_var($link, FILTER_VALIDATE_URL) || !in_array(parse_url($link, PHP_URL_SCHEME), ['http', 'https'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid competition name and website URL.']);
    exit;
}
if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}
if (mb_strlen($age) > 100 || mb_strlen($contactName) > 120 || mb_strlen($details) > 2000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please shorten one or more fields.']);
    exit;
}

try {
    if (COMPETITION_MAIL_PASSWORD === '') {
        throw new RuntimeException('Mail password is not configured.');
    }
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = COMPETITION_MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = COMPETITION_MAIL_USERNAME;
    $mail->Password = COMPETITION_MAIL_PASSWORD;
    $mail->SMTPSecure = COMPETITION_MAIL_PROTOCOL;
    $mail->Port = COMPETITION_MAIL_PORT;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(COMPETITION_MAIL_FROM, COMPETITION_MAIL_FROM_NAME);
    $mail->addAddress(COMPETITION_MAIL_TO, '10xTechClub');
    if (COMPETITION_MAIL_CC !== '') $mail->addCC(COMPETITION_MAIL_CC);
    if (COMPETITION_MAIL_CC_2 !== '') $mail->addCC(COMPETITION_MAIL_CC_2);
    if ($contactEmail !== '') $mail->addReplyTo($contactEmail, $contactName ?: 'Suggestion sender');
    $mail->Subject = 'New competition suggestion';
    $mail->Body = implode("\n", [
        'New competition suggestion',
        'Competition: ' . $name,
        'Official website: ' . $link,
        'Domain: ' . ($domain ?: 'Not specified'),
        'Age/grade: ' . ($age ?: 'Not specified'),
        'Participation: ' . ($participation ?: 'Not specified'),
        'Submitted by: ' . ($contactName ?: 'Not provided'),
        'Email: ' . ($contactEmail ?: 'Not provided'),
        'Details: ' . ($details ?: 'Not provided'),
    ]);
    $mail->send();
    echo json_encode(['success' => true, 'message' => 'Thank you! We have received your suggestion and will review it.']);
} catch (Throwable $error) {
    error_log('Competition suggestion email failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'The suggestion could not be sent. Please try again later.']);
}
