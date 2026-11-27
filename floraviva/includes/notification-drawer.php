<dialog id="notificationDrawer" class="notification-drawer" aria-labelledby="notificationDrawerTitle">
    <div class="notification-drawer-header">
        <div>
            <h2 id="notificationDrawerTitle">Notificações</h2>
            <p class="muted">Alertas das suas plantas</p>
        </div>
        <button type="button" class="notification-drawer-close" data-notification-close aria-label="Fechar notificações" autofocus>&times;</button>
    </div>
    <div class="notification-drawer-toolbar">
        <span data-notification-summary aria-live="polite">Carregando...</span>
        <form data-notification-read method="post" action="api/notificacoes.php">
            <?php token_input(); ?>
            <button type="submit" disabled>Marcar todas como lidas</button>
        </form>
    </div>
    <div class="notification-drawer-list" data-notification-list aria-live="polite"></div>
    <template id="notificationDrawerItem">
        <article class="notification-item">
            <span class="notification-symbol"><?= icon('thermometer') ?></span>
            <div>
                <strong data-notice-title></strong>
                <p data-notice-message></p>
                <small data-notice-date></small>
                <a class="editorial-link" data-notice-link>Ver planta <?= icon('arrow') ?></a>
            </div>
        </article>
    </template>
    <template id="notificationDrawerEmpty">
        <div class="notification-empty"><?= icon('bell') ?><h3>Nenhum alerta por enquanto</h3><p class="muted">Os alertas de temperatura aparecerão aqui.</p></div>
    </template>
</dialog>