<?php
/**
 * Обработчик формы для UTCO.ru
 * Хостинг: Timeweb, SMTP: smtp.timeweb.ru:465 (SSL)
 */

// Настройки
define('SMTP_HOST', 'smtp.timeweb.ru');
define('SMTP_PORT', 465);
define('SMTP_USER', 'lawyer@utco.ru');
define('SMTP_PASS', 'ВАШ_НОВЫЙ_ПАРОЛЬ'); // ← Замените на новый пароль!
define('FROM_EMAIL', 'lawyer@utco.ru');
define('FROM_NAME', 'UTCO.ru — Юридическая консультация');
define('RECIPIENT_EMAIL', 'lawyer@utco.ru');

header('Content-Type: application/json; charset=utf-8');

// Только POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Санитизация и валидация
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

$name = sanitize($_POST['name'] ?? '');
$phone = sanitize($_POST['phone'] ?? '');
$email = filter_var(sanitize($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$topic = sanitize($_POST['topic'] ?? '');
$message = sanitize($_POST['message'] ?? '');

$errors = [];
if (mb_strlen($name) < 2) $errors[] = 'Некорректное имя';
if (!preg_match('/^\+7\s?\(\d{3}\)\s?\d{3}-\d{2}-\d{2}$/', $phone)) $errors[] = 'Некорректный телефон';
if (mb_strlen($message) < 10) $errors[] = 'Слишком короткое описание';

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => implode('; ', $errors)]);
    exit;
}

// Формирование письма
$subject = "📩 Новая заявка с UTCO.ru" . ($topic ? " — $topic" : "");
$body = "
<!DOCTYPE html>
<html>
<head><meta charset='utf-8'><style>
    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
    .header { background: #0f172a; color: #fff; padding: 20px; border-radius: 8px 8px 0 0; }
    .content { background: #f8fafc; padding: 20px; border: 1px solid #e2e8f0; border-radius: 0 0 8px 8px; }
    .field { margin: 10px 0; }
    .label { font-weight: bold; color: #065f46; }
</style></head>
<body>
    <div class='header'><h2>UTCO.ru — Новая заявка</h2></div>
    <div class='content'>
        <div class='field'><span class='label'>Имя:</span> $name</div>
        <div class='field'><span class='label'>Телефон:</span> $phone</div>
        <div class='field'><span class='label'>Email:</span> " . ($email ?: 'не указан') . "</div>
        <div class='field'><span class='label'>Тема:</span> " . ($topic ?: 'не указана') . "</div>
        <div class='field'><span class='label'>Сообщение:</span><br>$message</div>
        <hr style='margin:20px 0;border:0;border-top:1px solid #e2e8f0'>
        <small style='color:#64748b'>Отправлено с сайта utco.ru | " . date('d.m.Y H:i') . " МСК</small>
    </div>
</body>
</html>
";

// Отправка через PHPMailer (рекомендуется) или mail()
// Вариант 1: Если PHPMailer установлен (предпочтительно)
/*
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = SMTP_PORT;
    $mail->setFrom(FROM_EMAIL, FROM_NAME);
    $mail->addAddress(RECIPIENT_EMAIL);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->send();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Mail error: {$mail->ErrorInfo}");
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка отправки письма']);
}
*/

// Вариант 2: Простая отправка через mail() (менее надёжно, но работает на большинстве хостингов)
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=utf-8\r\n";
$headers .= "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
$headers .= "Reply-To: " . ($email ?: FROM_EMAIL) . "\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

if (mail(RECIPIENT_EMAIL, $subject, $body, $headers)) {
    echo json_encode(['success' => true]);
} else {
    error_log("Mail() failed for form submission");
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Не удалось отправить письмо. Напишите напрямую: lawyer@utco.ru']);
}
?>