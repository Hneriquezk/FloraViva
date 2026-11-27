<?php
require_once __DIR__ . '/../includes/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!me()) {
    http_response_code(401);
    exit;
}
verify_post();
$id = filter_input(INPUT_POST, 'planta_id', FILTER_VALIDATE_INT);
$uid = me()['id'];
session_write_close();
try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT id,umidade_atual FROM plantas WHERE id=? AND usuario_id=? FOR UPDATE');
    $query->execute([$id ?: 0,$uid]);
    $plant = $query->fetch();
    if (!$plant) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['erro'=>'Planta nao encontrada.']);
        exit;
    }
    $pdo->prepare("INSERT INTO regas(planta_id,origem,umidade_antes,simulada) VALUES(?,'manual',?,0)")
        ->execute([$id,$plant['umidade_atual']]);
    $pdo->commit();
    echo json_encode(['ok'=>true]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['erro'=>'Falha ao registrar rega.']);
}
