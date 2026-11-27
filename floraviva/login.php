<?php require 'includes/app.php';if(me())go(me()['papel']==='admin'?'admin.php':'plantas.php');$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();$s=$pdo->prepare('SELECT * FROM usuarios WHERE email=?');$s->execute([strtolower(trim($_POST['email']??''))]);$u=$s->fetch();if(!$u||!$u['ativo']||!password_verify($_POST['senha']??'',$u['senha_hash']))$error='E-mail ou senha inválidos.';else{session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'nome'=>$u['nome'],'papel'=>$u['papel']];go($u['papel']==='admin'?'admin.php':'plantas.php');}}page_start('Entrar');?><div class="account-layout">
  <section class="account-card" aria-labelledby="account-title">
    <h1 id="account-title">Bem-vindo de volta</h1><p class="account-intro">Acesse seu jardim inteligente.</p><?php if($error):?><div class="alert error" role="alert"><?=e($error)?></div><?php endif;?>
    <form method="post"><?php token_input();?>
    <label>E-mail<input type="email" name="email" required autocomplete="email" placeholder="voce@exemplo.com"></label>
    <label>Senha<input type="password" name="senha" required autocomplete="current-password" placeholder="Sua senha"></label>
    <button class="btn full">Entrar no meu jardim</button>
    </form>
    <p class="auth-foot">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
  </section>
  <figure class="account-visual"><img src="assets/img/img1.jpg" alt=""><figcaption>Seu jardim sentiu sua falta.</figcaption></figure>
</div><?php page_end(false); ?>