<?php
require 'includes/app.php';login_required();$uid=(int)me()['id'];$error='';$q=$pdo->prepare('SELECT * FROM usuarios WHERE id=?');$q->execute([$uid]);$user=$q->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();
    if (($_POST['action'] ?? '') === 'remove_photo') {
        $pdo->prepare('UPDATE usuarios SET foto = NULL WHERE id = ?')->execute([$uid]);
        flash('Foto de perfil removida.');
        go('perfil.php');
    }
try{$nome=trim($_POST['nome']??'');$quant=filter_var($_POST['quantidade']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10000]]);if(mb_strlen($nome)<2||mb_strlen($nome)>120||$quant===false)throw new RuntimeException('Preencha nome e quantidade de plantas corretamente.');$foto=save_photo('foto',$user['foto']);$pdo->prepare('UPDATE usuarios SET nome=?,quantidade_plantas=?,foto=? WHERE id=?')->execute([$nome,$quant,$foto,$uid]);$_SESSION['user']['nome']=$nome;flash('Perfil atualizado com sucesso.');go('perfil.php');}catch(RuntimeException $ex){$error=$ex->getMessage();}}
$photoPath = 'uploads/plantas/'.($user['foto'] ?? '');
$defaultAvatar = 'data:image/svg+xml,'.rawurlencode(str_replace(
    '<svg ',
    '<svg xmlns="http://www.w3.org/2000/svg" color="#37745b" ',
    icon('user')
));
$avatar = !empty($user['foto']) && is_file(__DIR__.'/'.$photoPath) ? $photoPath : $defaultAvatar;
page_start('Meu perfil');
?>
<div class="profile-page">
    <section class="profile-hero" aria-labelledby="profile-title">
        <div>
            <h1 id="profile-title">Meu <em>perfil.</em></h1>
            <p class="muted">Atualize sua foto e os dados da sua conta no FloraViva.</p>
        </div>
    <a href="plantas.php" class="editorial-link">Voltar ao jardim <?= icon('arrow') ?></a>
    </section>

    <div class="profile-layout">
        <aside class="panel profile-aside reveal-on-scroll">
        <figure class="profile-photo-card">
            <img class="profile-hero-photo" src="assets/img/img1.jpg" width="1000" height="667" alt="">
        </figure>
            <div class="profile-avatar-wrap">
                <div class="profile-avatar">
                <img class="<?= $avatar === $defaultAvatar ? 'profile-avatar-default' : '' ?>" src="<?= e($avatar) ?>" alt="<?= $avatar === $defaultAvatar ? 'Avatar padrão' : 'Foto de perfil' ?>">
                <img id="profilePreview" class="profile-preview" alt="Prévia da nova foto" hidden>
            </div>
                <label class="profile-photo-trigger" title="Alterar foto de perfil"><?= icon('camera') ?><input form="profile-settings-form" aria-label="Alterar foto de perfil" type="file" name="foto" accept="image/png,image/jpeg,image/webp" data-preview="profilePreview"></label>
            </div>
            <h2><?= e($user['nome']) ?></h2>
            <p class="muted"><?= e($user['email']) ?></p>
            <span class="pill"><?= $user['papel'] === 'admin' ? 'Administrador' : 'Jardineiro' ?></span>
            <?php if (!empty($user['foto'])): ?>
                <form class="profile-remove-photo" method="post">
                    <?php token_input(); ?>
                    <button class="text-danger" type="submit" name="action" value="remove_photo">Remover foto</button>
                </form>
            <?php endif; ?>
        </aside>

        <section class="panel profile-settings reveal-on-scroll" aria-labelledby="profile-settings-title">
            <h2 id="profile-settings-title">Dados da conta</h2>
            <?php if ($error): ?>
                <div class="alert error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form id="profile-settings-form" method="post" enctype="multipart/form-data">
                <?php token_input(); ?>
                <div class="profile-fields">
                    <label>Nome completo
                        <input name="nome" value="<?= e($_POST['nome'] ?? $user['nome']) ?>" autocomplete="name" maxlength="120" required>
                    </label>
                    <label>E-mail
                        <input type="email" value="<?= e($user['email']) ?>" readonly>
                    </label>
                    <label>Quantidade de plantas em casa
                        <input type="number" name="quantidade" min="0" max="10000" value="<?= e($_POST['quantidade'] ?? $user['quantidade_plantas']) ?>" required>
                    </label>
                    <a class="btn ghost profile-password-link" href="redefinir.php">Trocar senha</a>
                </div>
                <div class="profile-actions">
                    <button class="btn">Salvar alterações</button>

                </div>
            </form>
        </section>
    </div>
</div>
<?php page_end(); ?>