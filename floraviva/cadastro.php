<?php require 'includes/app.php';if(me())go('plantas.php');$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();$nome=trim($_POST['nome']??'');$email=strtolower(trim($_POST['email']??''));$senha=$_POST['senha']??'';$q=filter_var($_POST['quantidade']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>10000]]);if(mb_strlen($nome)<2||mb_strlen($nome)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($senha)<8||$q===false)$error='Preencha todos os campos corretamente. A senha deve ter ao menos 8 caracteres.';else{try{$s=$pdo->prepare('INSERT INTO usuarios(nome,email,senha_hash,quantidade_plantas) VALUES(?,?,?,?)');$s->execute([$nome,$email,password_hash($senha,PASSWORD_DEFAULT),$q]);flash('Conta criada! Entre para começar seu jardim.');go('login.php');}catch(PDOException $ex){if($ex->getCode()==='23000')$error='Este e-mail já está cadastrado.';else $error='Não foi possível cadastrar. Tente novamente.';}}}page_start('Criar conta');?><div class="account-layout">
  <section class="account-card" aria-labelledby="account-title">
    <h1 id="account-title">Crie sua conta</h1><p class="account-intro">É rápido, gratuito e cheio de vida.</p><?php if($error):?><div class="alert error" role="alert"><?=e($error)?></div><?php endif;?>
    <form method="post"><?php token_input();?>
    <label>Nome completo<input name="nome" required maxlength="120" autocomplete="name" value="<?=e($_POST['nome']??'')?>" placeholder="Seu nome"></label>
    <label>E-mail<input name="email" type="email" required autocomplete="email" value="<?=e($_POST['email']??'')?>" placeholder="voce@exemplo.com"></label>
    <label>Senha<input name="senha" type="password" required minlength="8" autocomplete="new-password" placeholder="Mínimo de 8 caracteres"></label>
    <label>Quantidade de plantas em casa<input name="quantidade" type="number" min="0" max="10000" required value="<?=e($_POST['quantidade']??'')?>" placeholder="Ex.: 3"></label>
    <button class="btn full">Criar minha conta</button>
    </form>
    <p class="auth-foot">Já tem uma conta? <a href="login.php">Entrar</a></p>
  </section>
  <figure class="account-visual"><img src="assets/img/img2.jpg" alt=""><figcaption>Cultive uma nova forma de cuidar.</figcaption></figure>
</div><?php page_end(false); ?>