<?php
// send-lead.php - Обработчик формы лид-магнита

header('Content-Type: application/json');

// Только POST-запросы
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Получаем и очищаем данные
$name = trim($_POST['name'] ?? '');
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$marketplace = trim($_POST['marketplace'] ?? '');

// Валидация
if (!$email) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Некорректный email']);
    exit;
}

// Сохраняем лид в файл (простой вариант)
$lead = [
    'date' => date('Y-m-d H:i:s'),
    'name' => $name,
    'email' => $email,
    'marketplace' => $marketplace,
    'source' => 'checklist-marketplace'
];

$file = 'leads.json';
$leads = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
$leads[] = $lead;
file_put_contents($file, json_encode($leads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Отправляем чек-лист на email (упрощённо)
// В продакшене используйте PHPMailer или сторонний сервис
$to = $email;
$subject = 'Ваш чек-лист: 10 рисков селлера на маркетплейсах';
$message = "Здравствуйте, $name!\n\n";
$message .= "Спасибо за интерес к нашему чек-листу.\n\n";
$message .= "Скачать: https://utco.ru/files/checklist-marketplace.pdf\n\n";
$message .= "Если файл не открылся — напишите нам: lawyer@utco.ru\n\n";
$message .= "С уважением,\nЯмаев Артём Дмитриевич\nUTCO.ru";

$headers = "From: lawyer@utco.ru\r\n";
$headers .= "Reply-To: lawyer@utco.ru\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

@mail($to, $subject, $message, $headers);

// Уведомление администратору
$adminEmail = 'lawyer@utco.ru';
$adminSubject = 'Новый лид: чек-лист для селлеров';
$adminMessage = "Новая заявка на чек-лист:\n";
$adminMessage .= "Имя: $name\n";
$adminMessage .= "Email: $email\n";
$adminMessage .= "Площадка: $marketplace\n";
$adminMessage .= "Дата: " . date('Y-m-d H:i:s');

@mail($adminEmail, $adminSubject, $adminMessage, "From: noreply@utco.ru");

// Ответ клиенту
echo json_encode(['success' => true]);