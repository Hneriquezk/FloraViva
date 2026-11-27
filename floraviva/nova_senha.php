<?php require 'includes/app.php';$token=$_GET['token']??$_POST['token']??'';$s=$pdo->prepare('SELECT r.id FROM recuperacoes r WHERE r.token_hash=? AND r.usado_em IS NULL AND r.expira_em>NOW()');$s->execute([hash('sha256',$token)]);$r=(strlen($token)===64)?$s->fetch():false;$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();if(!$r)$error='Link inválido ou expirado.';elseif(strlen($_POST['senha']??'')<8)$error='A senha precisa ter pelo menos 8 caracteres.';elseif($_POST['senha']!==($_POST['confirmar']??''))$error='As senhas não coincidem.';else{$pdo->beginTransaction();$pdo->prepare('UPDATE usuarios u JOIN recuperacoes r ON r.usuario_id=u.id SET u.senha_hash=? WHERE r.id=?')->execute([password_hash($_POST['senha'],PASSWORD_DEFAULT),$r['id']]);$pdo->prepare('UPDATE recuperacoes SET usado_em=NOW() WHERE id=?')->execute([$r['id']]);$pdo->commit();flash('Senha atualizada. Entre com a nova senha.');go('login.php');}}page_start('Nova senha');
?>
<div class="account-layout">
    <section class="account-card" aria-labelledby="reset-title">
        <h1 id="reset-title">Definir nova senha</h1>
        <?php if ($r): ?>
            <p class="account-intro">Use pelo menos 8 caracteres na nova senha.</p>
            <?php if ($error): ?>
                <div class="alert error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <?php token_input(); ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <label>Nova senha
                    <input type="password" name="senha" minlength="8" autocomplete="new-password" required>
                </label>
                <label>Confirmar senha
                    <input type="password" name="confirmar" minlength="8" autocomplete="new-password" required>
                </label>
                <button class="btn full">Salvar nova senha</button>
            </form>
        <?php else: ?>
            <div class="alert error" role="alert">O link de recupera&ccedil;&atilde;o &eacute; inv&aacute;lido ou expirou.</div>
            <a class="btn full" href="redefinir.php">Solicitar novo link</a>
        <?php endif; ?>
        <p class="auth-foot"><a href="login.php">Voltar ao login</a></p>
    </section>
    <figure class="account-visual">
        <img src="assets/img/image3.jpeg" alt="">
        <figcaption>De volta ao seu jardim.</figcaption>
    </figure>
</div>
<?php page_end(false); ?>