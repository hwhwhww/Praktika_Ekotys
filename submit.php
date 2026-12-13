<?php
// Приймає заявку з форми (JSON) і записує її в MySQL.
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

function reply(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, ['ok' => false, 'error' => 'Метод не підтримується.']);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST; // запасний варіант, якщо прийшла звичайна форма
}

$name    = trim((string)($data['name'] ?? ''));
$phone   = trim((string)($data['phone'] ?? ''));
$message = trim((string)($data['message'] ?? ''));

$nameOk  = len($name) >= 2 && len($name) <= 100;
$phoneOk = preg_match('/^[+\d][\d\s()-]{8,}$/', $phone) && len($phone) <= 30;

if (!$nameOk || !$phoneOk || len($message) > 2000) {
    reply(400, ['ok' => false, 'error' => 'Перевірте ім’я та телефон (+380...).']);
}

try {
    // Підготовлений запит: значення передаються параметрами (захист від SQL-ін'єкцій)
    $stmt = db()->prepare('INSERT INTO requests (name, phone, message) VALUES (?, ?, ?)');
    $stmt->execute([$name, $phone, $message]);
    reply(201, ['ok' => true, 'id' => (int)db()->lastInsertId()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    reply(500, ['ok' => false, 'error' => 'Не вдалося зберегти заявку. Перевірте, що MySQL запущено, або зателефонуйте нам.']);
}
