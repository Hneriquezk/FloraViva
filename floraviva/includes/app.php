<?php
if(session_status()===PHP_SESSION_NONE){session_start();}
require_once __DIR__.'/../config/conexao.php';
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function me(){
    global $pdo;
    static $resolved = false, $current = null;
    if ($resolved) return $current;
    $resolved = true;
    if (empty($_SESSION['user']['id'])) return null;
    $query = $pdo->prepare('SELECT id,nome,papel,ativo FROM usuarios WHERE id=?');
    $query->execute([$_SESSION['user']['id']]);
    $user = $query->fetch();
    if (!$user || !$user['ativo']) {
        unset($_SESSION['user']);
        return null;
    }
    unset($user['ativo']);
    $_SESSION['user'] = $current = $user;
    return $current;
}
function icon($name){$paths=['leaf'=>'<path d="M20 4c-9 0-15 5-15 12a5 5 0 0 0 5 5c7 0 12-6 10-17Z"/><path d="M4 22c3-8 8-12 14-15"/>','user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>','menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>','droplet'=>'<path d="M12 2C9 7 5 11 5 15a7 7 0 0 0 14 0c0-4-4-8-7-13Z"/>','sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>','thermometer'=>'<path d="M10 14V5a2 2 0 0 1 4 0v9a4 4 0 1 1-4 0Z"/>','edit'=>'<path d="m15 5 4 4M4 20l4-1L21 6l-4-4L4 15Z"/>','plus'=>'<path d="M12 5v14M5 12h14"/>','arrow'=>'<path d="M5 12h14m-6-6 6 6-6 6"/>','bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>','camera'=>'<path d="M3 7h4l2-3h6l2 3h4v13H3Z"/><circle cx="12" cy="13" r="3"/>'];return '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['leaf']).'</svg>';}
function plant_image($plant){if(!empty($plant['foto']))return 'uploads/plantas/'.rawurlencode($plant['foto']);$name=mb_strtolower($plant['especie']??'');$file=str_contains($name,'samambaia')?'samambaia':(str_contains($name,'suculenta')?'suculenta':(str_contains($name,'jiboia')?'jiboia':(str_contains($name,'espada')?'espada':(str_contains($name,'lírio')||str_contains($name,'lirio')?'lirio':'generica'))));return 'assets/img/'.$file.(is_file(__DIR__.'/../assets/img/'.$file.'.webp')?'.webp':'.svg');}
function save_photo($field,$old=null){if(empty($_FILES[$field])||$_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return $old;if($_FILES[$field]['error']!==UPLOAD_ERR_OK||$_FILES[$field]['size']>3*1024*1024)throw new RuntimeException('A foto deve ter até 3 MB.');$tmp=$_FILES[$field]['tmp_name'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext||!getimagesize($tmp))throw new RuntimeException('Envie uma imagem JPG, PNG ou WebP válida.');$folder=__DIR__.'/../uploads/plantas';if(!is_dir($folder)&&!mkdir($folder,0755,true))throw new RuntimeException('Não foi possível criar a pasta de imagens.');$name=bin2hex(random_bytes(16)).'.'.$ext;if(!move_uploaded_file($tmp,$folder.'/'.$name))throw new RuntimeException('Falha ao salvar a imagem.');return $name;}

function go($path){header('Location: '.$path);exit;}
function login_required(){if(!me())go('login.php');}
function admin_required(){login_required();if(me()['papel']!=='admin'){http_response_code(403);page_start('Acesso negado');echo '<section class="panel"><h2>Acesso negado</h2><p>Esta página é exclusiva do administrador.</p></section>';page_end();exit;}}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));return $_SESSION['csrf'];}
function token_input(){echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function verify_post(){if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(csrf(),$_POST['csrf']??'')){http_response_code(419);exit('Requisição inválida.');}}
function flash($message,$kind='ok'){$_SESSION['flash']=['message'=>$message,'kind'=>$kind];}
function show_flash(){if(isset($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);echo '<div class="alert '.e($f['kind']).'">'.e($f['message']).'</div>';}}
function page_start($title){$u=me();$active=basename($_SERVER['SCRIPT_NAME']);echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#173d32"><title>'.e($title).' · FloraViva</title><link rel="stylesheet" href="assets/css/style.css?v='.filemtime(__DIR__.'/../assets/css/style.css').'"></head><body><header class="top"><div class="shell nav"><a class="brand" href="index.php"><span class="brand-icon"><img class="brand-logo" src="assets/img/logo_icon.png" alt=""></span><span class="brand-name">Flora<span>Viva</span></span></a><button class="menu-toggle" aria-label="Abrir menu" aria-expanded="false">MENU</button><nav id="nav">';if($u){echo '<a href="plantas.php">Minhas plantas</a>';if($u['papel']==='admin')echo '<a href="admin.php">Administrador</a>';echo '<a class="notification-link" href="notificacoes.php" data-notification-toggle aria-haspopup="dialog" aria-controls="notificationDrawer" aria-expanded="false" aria-label="Notificações">'.icon('bell').'<span>Notificações</span><b data-notification-count hidden></b></a>';echo '<a class="profile-link" href="perfil.php">'.icon('user').' Meu perfil</a><a class="nav-btn" href="logout.php">Sair</a>'; }else{echo '<a href="index.php">Início</a><a href="login.php">Entrar</a><a class="nav-btn" href="cadastro.php">Criar conta</a>';}echo '</nav></div></header><main class="shell">';show_flash();}
function page_end(bool $showFooter = true){echo '</main>';if ($showFooter) {echo '<footer class="footer footer-v4"><div class="shell footer-main"><div class="footer-about"><a class="brand footer-brand" href="index.php"><span class="brand-icon"><img class="brand-logo" src="assets/img/logo_icon.png" alt=""></span><span class="brand-name">Flora<span>Viva</span></span></a><p>Um novo jeito de viver com plantas. Tecnologia sensível, cuidado inteligente e mais natureza em cada espaço.</p><div class="footer-signature">NATUREZA & TECNOLOGIA, EM EQUILÍBRIO</div></div><div class="footer-column"><h3>Explore</h3><a href="index.php">Página inicial</a><a href="index.php#como-funciona">Como funciona</a><a href="'.(me()?'plantas.php':'cadastro.php').'">Minhas plantas</a></div><div class="footer-column"><h3>Sua conta</h3>'.(me()?'<a href="perfil.php">Meu perfil</a><a href="logout.php">Sair da conta</a>':'<a href="login.php">Entrar</a><a href="cadastro.php">Criar conta</a><a href="redefinir.php">Recuperar acesso</a>').'</div><div class="footer-column"><h3>FloraViva</h3><p>Seu jardim conectado, todos os dias.</p></div></div><div class="shell footer-bottom"><span>© '.date('Y').' FloraViva. Todos os direitos reservados.</span><span>Feito para cultivar conexões.</span></div></footer>';}if(me()){require __DIR__.'/notification-drawer.php';}echo '<script src="assets/js/app.js?v='.filemtime(__DIR__.'/../assets/js/app.js').'"></script></body></html>';}

function plant_message($soil,$light,$temp,$ideal,$lightIdeal,$tempMax=35){if($soil<$ideal)return 'Estou com sede! Preciso de água.';if($light<max(0,$lightIdeal-15))return 'Preciso de um cantinho com mais luz.';if($temp<15)return 'Está frio por aqui! Me aqueça.';if($temp>$tempMax)return 'Está muito quente! Preciso de frescor.';return 'Estou feliz e saudável! Continue assim.';}
