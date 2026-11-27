<?php
require_once __DIR__ . '/../config/wokwi.php';

header('Content-Type: application/json; charset=utf-8');

function reading_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reading_response(405, ['erro' => 'Use POST.']);
}

$body = file_get_contents('php://input', false, null, 0, 4097);
$data = json_decode($body, true);
$plantId = filter_var($data['planta_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$key = $_SERVER['HTTP_X_DEVICE_KEY'] ?? '';
$globalKey = getenv('DEVICE_API_KEY');
$signature = $_SERVER['HTTP_X_WOKWI_SIGNATURE'] ?? '';
$paired = $plantId && (
    hash_equals(wokwi_key($plantId), $key) ||
    hash_equals(hash_hmac('sha256', $body, wokwi_key($plantId)), $signature)
);
$demo = isset($_SERVER['HTTP_X_WOKWI_DEMO']);
if ($demo) {
    require_once __DIR__ . '/../includes/app.php';
    if (!me() || !$plantId || !hash_equals(csrf(), $_SERVER['HTTP_X_WOKWI_CSRF'] ?? '')) {
        reading_response(403, ['erro' => 'Sessao da simulacao invalida.']);
    }

    $owner = $pdo->prepare('SELECT 1 FROM plantas WHERE id = ? AND usuario_id = ?');
    $owner->execute([$plantId, me()['id']]);
    if (!$owner->fetchColumn()) {
        reading_response(404, ['erro' => 'Planta nao encontrada.']);
    }
    $paired = true;
}
if (!$paired && (!$globalKey || !hash_equals($globalKey, $key))) {
    reading_response(401, ['erro' => 'Chave do dispositivo invalida.']);
}

$percentOptions = ['options' => ['min_range' => 0, 'max_range' => 100]];
$soil = filter_var($data['umidade'] ?? null, FILTER_VALIDATE_INT, $percentOptions);
$light = filter_var($data['luz'] ?? null, FILTER_VALIDATE_INT, $percentOptions);
$temp = filter_var($data['temperatura'] ?? null, FILTER_VALIDATE_FLOAT);
$motion = $data['movimento'] ?? null;
if (!$plantId || $soil === false || $light === false || $temp === false ||
    $temp < -40 || $temp > 80 || ($paired && !is_bool($motion))) {
    reading_response(422, ['erro' => 'Dados invalidos.']);
}

require_once __DIR__ . '/../includes/app.php';
session_write_close();

try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT p.umidade_ideal, p.umidade_atual, p.temperatura_atual, e.luz_ideal, e.temperatura_maxima FROM plantas p JOIN especies e ON e.id = p.especie_id WHERE p.id = ? FOR UPDATE');
    $query->execute([$plantId]);
    $plant = $query->fetch();
    if (!$plant) {
        $pdo->rollBack();
        reading_response(404, ['erro' => 'Planta nao encontrada.']);
    }

    $limit = (float) $plant['temperatura_maxima'];
    $message = plant_message($soil, $light, $temp, $plant['umidade_ideal'], $plant['luz_ideal'], $limit);
    $water = $soil < $plant['umidade_ideal'];
    if ($paired) {
        $source = $demo ? 'Wokwi demo' : 'Wokwi';
        $motionLabel = $motion ? 'movimento detectado' : 'sem movimento';
        $message = "$source (solo e luz simulados, $motionLabel). $message";
    }

    if ($temp > $limit) {
        $previous = $pdo->prepare('SELECT 1 FROM notificacoes WHERE planta_id = ? ORDER BY id DESC LIMIT 1');
        $previous->execute([$plantId]);
        if ($plant['temperatura_atual'] === null || (float) $plant['temperatura_atual'] <= $limit || !$previous->fetchColumn()) {
            $pdo->prepare('INSERT INTO notificacoes(planta_id, temperatura, limite) VALUES (?, ?, ?)')
                ->execute([$plantId, $temp, $limit]);
        }
    }
    $pdo->prepare('INSERT INTO leituras(planta_id, umidade, luz, temperatura, mensagem) VALUES(?, ?, ?, ?, ?)')
        ->execute([$plantId, $soil, $light, $temp, $message]);
    $pdo->prepare('UPDATE plantas SET umidade_atual = ?, luz_atual = ?, temperatura_atual = ?, ultima_mensagem = ?, ultima_leitura = NOW() WHERE id = ?')
        ->execute([$soil, $light, $temp, $message, $plantId]);
    // Registra somente a entrada em uma condição de solo seco.
    // O circuito Wokwi atual não possui bomba: a rega é uma simulação.
    if ($water && ($plant['umidade_atual'] === null || (int)$plant['umidade_atual'] >= (int)$plant['umidade_ideal'])) {
        $pdo->prepare("INSERT INTO regas(planta_id, origem, umidade_antes, simulada) VALUES(?, 'automatica', ?, 1)")
            ->execute([$plantId, $soil]);
    }
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    reading_response(500, ['erro' => 'Falha ao salvar a leitura.']);
}

reading_response(200, [
    'mensagem' => $message,
    'regar' => $water,
    'planta_id' => $plantId,
    'umidade' => $soil,
    'luz' => $light,
    'temperatura' => number_format($temp, 2, '.', ''),
]);
