<?php
require_once __DIR__ . '/includes/app.php';
login_required();
$userId = me()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $query = $pdo->prepare('UPDATE notificacoes n JOIN plantas p ON p.id=n.planta_id SET n.lida_em=NOW() WHERE p.usuario_id=? AND n.lida_em IS NULL');
    $query->execute([$userId]);
    go('notificacoes.php');
}
$query = $pdo->prepare('SELECT n.*, p.apelido FROM notificacoes n JOIN plantas p ON p.id=n.planta_id WHERE p.usuario_id=? ORDER BY n.id DESC LIMIT 100');
$query->execute([$userId]);
$notifications = $query->fetchAll();
page_start('Notificações');
?>
<section class="notifications-page">
    <a href="plantas.php" class="garden-back">&larr; Meu jardim</a>
    <div class="notifications-heading">
        <div><h1>Notificações</h1><p class="muted">Acompanhe os alertas de temperatura das suas plantas.</p></div>
        <?php if ($notifications): ?>
        <form method="post"><?php token_input(); ?><button class="btn small ghost">Marcar todas como lidas</button></form>
        <?php endif; ?>
    </div>
    <div class="panel notification-list">
        <?php if (!$notifications): ?>
        <div class="notification-empty"><?= icon('bell') ?><h3>Nenhum alerta por enquanto</h3><p class="muted">Você receberá um alerta quando uma planta ultrapassar sua temperatura máxima.</p></div>
        <?php endif; ?>
        <?php foreach ($notifications as $notice): ?>
        <article class="notification-item <?= $notice['lida_em'] === null ? 'notification-unread' : '' ?>">
            <span class="notification-symbol"><?= icon('thermometer') ?></span>
            <div>
                <strong>Temperatura elevada em <?= e($notice['apelido']) ?></strong>
                <p>A leitura atingiu <?= e($notice['temperatura']) ?>°C, acima do limite de <?= e($notice['limite']) ?>°C. Verifique se a planta está em um local muito quente.</p>
                <small><?= e(date('d/m/Y H:i', strtotime($notice['criada_em']))) ?></small>
            </div>
            <a class="editorial-link" href="plantas.php?planta=<?= (int) $notice['planta_id'] ?>#detalhes">Ver planta <?= icon('arrow') ?></a>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php page_end(); ?>