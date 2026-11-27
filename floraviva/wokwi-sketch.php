<?php
require_once __DIR__ . '/includes/app.php';
login_required();

$plantId = filter_input(INPUT_GET, 'planta', FILTER_VALIDATE_INT);
$query = $pdo->prepare('SELECT id FROM plantas WHERE id = ? AND usuario_id = ?');
$query->execute([$plantId ?: 0, me()['id']]);
if (!$query->fetchColumn()) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config/wokwi.php';
$sketch = file_get_contents(__DIR__ . '/wokwi/sketch.ino');
if ($sketch === false || !str_contains($sketch, 'const char* DEMO_CHANNEL = "";')) {
    http_response_code(500);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="sketch.ino"');
header('Cache-Control: private, no-store');
echo str_replace('const char* DEMO_CHANNEL = "";', 'const char* DEMO_CHANNEL = "' . wokwi_demo_channel($plantId) . '";', $sketch);
