<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function finish(int $status): void
{
    http_response_code($status);
    echo json_encode(['ok' => $status === 200]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    finish(405);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    finish(415);
}
$raw = file_get_contents('php://input', false, null, 0, 16385);
if ($raw === false || strlen($raw) > 16384) {
    finish(413);
}
$data = json_decode($raw, true);
if (!is_array($data)) {
    finish(400);
}
function field(array $data, string $key, int $limit, bool $required = false): string
{
    $value = $data[$key] ?? '';
    if (!is_string($value)) {
        finish(422);
    }
    $value = trim($value);
    if (($required && $value === '') || preg_match_all('/./us', $value) > $limit) {
        finish(422);
    }
    return $value;
}

$contact = field($data, 'contact', 200, true);
switch ($data['type'] ?? '') {
    case 'project':
        $lines = ['Заявка на разработку сайта для дайвинга', 'Контакт: ' . $contact];
        foreach (['plan' => ['Тариф', 120], 'task' => ['Задача', 1500]] as $key => [$label, $limit]) {
            $value = field($data, $key, $limit);
            if ($value !== '') {
                $lines[] = $label . ': ' . $value;
            }
        }
        break;
    case 'webinar':
        $lines = ['Запись на вебинар для дайвинг-центров', 'Имя: ' . field($data, 'name', 120, true), 'Контакт: ' . $contact];
        $role = field($data, 'role', 100);
        if ($role !== '') {
            $lines[] = 'Роль: ' . $role;
        }
        break;
    default:
        finish(422);
}

// Keep this site-specific configuration outside the domain's document root.
$configFile = dirname(__DIR__, 2) . '/sokmarketing-telegram.ini';
$config = is_readable($configFile) ? parse_ini_file($configFile, false, INI_SCANNER_RAW) : [];
$token = $config['bot_token'] ?? '';
$chat = $config['chat_id'] ?? '';
if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/D', $token) || !preg_match('/^[1-9]\d*$/D', $chat) || !function_exists('curl_init')) {
    finish(503);
}

// Limit repeat submissions from the same address during a short delivery window.
$key = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $token);
$gate = fopen(sys_get_temp_dir() . '/sokmarketing-lead-' . $key, 'c+');
if (!$gate || !flock($gate, LOCK_EX)) {
    finish(503);
}
if (time() - (int) stream_get_contents($gate) < 15) {
    finish(429);
}
rewind($gate);
fwrite($gate, (string) time());
fclose($gate);

$request = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
curl_setopt_array($request, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $chat, 'text' => implode("\n", $lines)]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 4,
    CURLOPT_TIMEOUT => 12,
]);
$result = curl_exec($request);
$status = curl_getinfo($request, CURLINFO_HTTP_CODE);
$reply = is_string($result) ? json_decode($result, true) : null;
finish($status === 200 && ($reply['ok'] ?? false) === true ? 200 : 502);
