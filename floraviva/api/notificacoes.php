<?php
require_once __DIR__ . '/../includes/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!me()) {
    http_response_code(401);
    exit;
}
$userId = me()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $query = $pdo->prepare('UPDATE notificacoes n JOIN plantas p ON p.id=n.planta_id SET n.lida_em=NOW() WHERE p.usuario_id=? AND n.lida_em IS NULL');
    $query->execute([$userId]);
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
session_write_close();
$query = $pdo->prepare('SELECT COUNT(*) FROM notificacoes n JOIN plantas p ON p.id=n.planta_id WHERE p.usuario_id=? AND n.lida_em IS NULL');
$query->execute([$userId]);
$result = ['nao_lidas' => (int) $query->fetchColumn()];

if (isset($_GET['lista']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $query = $pdo->prepare('SELECT n.id,n.planta_id,n.temperatura,n.limite,n.criada_em,n.lida_em,p.apelido FROM notificacoes n JOIN plantas p ON p.id=n.planta_id WHERE p.usuario_id=? ORDER BY n.id DESC LIMIT 100');
    $query->execute([$userId]);
    $result['notificacoes'] = $query->fetchAll();
    foreach ($result['notificacoes'] as &$notice) {
        $notice['data_formatada'] = date('d/m/Y H:i', strtotime($notice['criada_em']));
    }
    unset($notice);
}
echo json_encode($result, JSON_UNESCAPED_UNICODE);
