<?php
require 'includes/app.php';
login_required();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $uid = (int) me()['id'];
    $current = $_POST['senha_atual'] ?? '';
    $password = $_POST['senha'] ?? '';
    $confirmation = $_POST['confirmar'] ?? '';
    $query = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
    $query->execute([$uid]);
    $hash = $query->fetchColumn();

    if (!$hash || !is_string($current) || !password_verify($current, $hash)) {
        $error = 'Senha atual incorreta.';
    } elseif (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || strpos($password, chr(0)) !== false) {
        $error = 'Informe uma senha v&aacute;lida com pelo menos 8 caracteres e at&eacute; 72 bytes.';
    } elseif ($password !== $confirmation) {
        $error = 'As senhas n&atilde;o coincidem.';
    } else {
        $update = $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ? AND senha_hash = ?');
        $update->execute([password_hash($password, PASSWORD_DEFAULT), $uid, $hash]);
        if ($update->rowCount() === 1) {
            session_regenerate_id(true);
            flash('Senha atualizada.');
            go('perfil.php');
        }
        $error = 'A senha mudou durante a solicita&ccedil;&atilde;o. Tente novamente.';
    }
}

page_start('Trocar senha');
?>
<div class="account-layout">
    <section class="account-card" aria-labelledby="password-title">
        <h1 id="password-title">Trocar senha</h1>
        <p class="account-intro">Confirme sua senha atual e escolha uma nova.</p>
        <?php if ($error): ?>
            <div class="alert error" role="alert"><?= e(html_entity_decode($error, ENT_QUOTES, 'UTF-8')) ?></div>
        <?php endif; ?>
        <form method="post">
            <?php token_input(); ?>
            <label>Senha atual<input type="password" name="senha_atual" autocomplete="current-password" required></label>
            <label>Nova senha<input type="password" name="senha" autocomplete="new-password" minlength="8" required></label>
            <label>Confirmar nova senha<input type="password" name="confirmar" autocomplete="new-password" minlength="8" required></label>
            <button class="btn full">Salvar nova senha</button>
        </form>
        <p class="auth-foot"><a href="perfil.php">Voltar ao perfil</a></p>
    </section>
    <figure class="account-visual">
        <img src="assets/img/image3.jpeg" alt="">
        <figcaption>De volta ao seu jardim.</figcaption>
    </figure>
</div>
<?php page_end(false); ?>