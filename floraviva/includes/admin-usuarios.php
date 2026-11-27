<?php
// Renderizado por admin.php?secao=usuarios.
if (!isset($pdo)) {
    http_response_code(404);
    exit;
}
admin_required();
$selfId = (int) me()['id'];
$usersUrl = 'admin.php?secao=usuarios';
$error = '';
$editingUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_post();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $name = trim($_POST['nome'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['papel'] ?? '';
    $active = $_POST['ativo'] ?? '';
    $editingUser = ['id' => $id, 'nome' => $name, 'email' => $email, 'papel' => $role, 'ativo' => $active];

    if (!$id || mb_strlen($name) < 2 || mb_strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Informe um nome e um e-mail válidos.';
    } else {
        try {
            $pdo->beginTransaction();
            // Bloqueia ambas as contas na mesma ordem para evitar alterações concorrentes de permissões.
            $query = $pdo->prepare('SELECT id,papel,ativo FROM usuarios WHERE id IN (?,?) ORDER BY id FOR UPDATE');
            $query->execute([$selfId, $id]);
            $accounts = array_column($query->fetchAll(), null, 'id');
            $actor = $accounts[$selfId] ?? null;
            $target = $accounts[$id] ?? null;
            if (!$actor || $actor['papel'] !== 'admin' || !$actor['ativo'] || !$target) {
                throw new RuntimeException('Não foi possível editar essa conta.');
            }
            if ($id === $selfId) {
                $role = $target['papel'];
                $active = (string) $target['ativo'];
            }
            if (!in_array($role, ['usuario','admin'], true) || !in_array($active, ['0','1'], true)) {
                throw new RuntimeException('Selecione uma permissão e uma situação válidas.');
            }

            $query = $pdo->prepare('UPDATE usuarios SET nome=?,email=?,papel=?,ativo=? WHERE id=?');
            $query->execute([$name,$email,$role,(int)$active,$id]);
            $pdo->commit();
            flash('Dados do usuário atualizados.');
            go($usersUrl);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getCode() === '23000' ? 'Esse e-mail já está cadastrado.' : 'Não foi possível salvar os dados.';
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        }
    }
}

$search = trim($_GET['busca'] ?? '');
$filter = $_GET['situacao'] ?? '';
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(u.nome LIKE ? OR u.email LIKE ?)';
    $params[] = '%'.$search.'%';
    $params[] = '%'.$search.'%';
}
if (in_array($filter, ['0','1'], true)) {
    $where[] = 'u.ativo=?';
    $params[] = (int)$filter;
}
$sql = 'SELECT u.id,u.nome,u.email,u.papel,u.ativo,u.criado_em,(SELECT COUNT(*) FROM plantas p WHERE p.usuario_id=u.id) total_plantas FROM usuarios u';
if ($where) $sql .= ' WHERE '.implode(' AND ', $where);
$query = $pdo->prepare($sql.' ORDER BY u.nome,u.id');
$query->execute($params);
$users = $query->fetchAll();

page_start('Gerenciar usuários');
?>
<section class="admin-users-page">
    <?php require __DIR__.'/admin-tabs.php'; ?>
    <div class="admin-users-heading">
        <div><h1>Usuários do site</h1><p class="muted">Gerencie as contas, permissões e acesso ao FloraViva.</p></div>
        <span class="pill"><?= count($users) ?> <?= count($users) === 1 ? 'usuário' : 'usuários' ?></span>
    </div>
    <section class="panel admin-table-panel">
        <form class="admin-users-search" method="get" action="admin.php">
            <input type="hidden" name="secao" value="usuarios">
            <label>Buscar usuário<input name="busca" value="<?= e($search) ?>" placeholder="Nome ou e-mail"></label>
            <label>Situação<select name="situacao"><option value="">Todas</option><option value="1" <?= $filter==='1'?'selected':'' ?>>Ativos</option><option value="0" <?= $filter==='0'?'selected':'' ?>>Bloqueados</option></select></label>
            <button class="btn small">Buscar</button>
            <?php if($search!=='' || $filter!==''): ?><a href="<?= e($usersUrl) ?>">Limpar</a><?php endif; ?>
        </form>
        <div class="table-wrap">
            <table class="admin-users-table">
                <thead><tr><th>Usuário</th><th>Permissão</th><th>Situação</th><th>Plantas</th><th>Cadastro</th><th>Ações</th></tr></thead>
                <tbody>
                <?php if (!$users): ?><tr><td colspan="6" class="muted">Nenhum usuário encontrado.</td></tr><?php endif; ?>
                <?php foreach($users as $user): ?>
                    <tr>
                        <td><div class="admin-user-identity"><span class="admin-user-avatar"><?= icon('user') ?></span><div><strong><?= e($user['nome']) ?><?= (int)$user['id']===$selfId?' (você)':'' ?></strong><small><?= e($user['email']) ?></small></div></div></td>
                        <td><?= $user['papel']==='admin'?'Administrador':'Usuário' ?></td>
                        <td><span class="admin-user-status <?= $user['ativo']?'is-active':'is-blocked' ?>"><?= $user['ativo']?'Ativo':'Bloqueado' ?></span></td>
                        <td><?= (int)$user['total_plantas'] ?></td>
                        <td><?= e(date('d/m/Y',strtotime($user['criado_em']))) ?></td>
                        <td><button type="button" class="btn ghost small species-icon" data-open-modal="userForm" data-user-id="<?= (int)$user['id'] ?>" data-user-name="<?= e($user['nome']) ?>" data-user-email="<?= e($user['email']) ?>" data-user-role="<?= e($user['papel']) ?>" data-user-active="<?= (int)$user['ativo'] ?>" data-user-self="<?= (int)$user['id']===$selfId?'1':'0' ?>" aria-label="Editar <?= e($user['nome']) ?>" title="Editar usuário"><?= icon('edit') ?></button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
<dialog id="userForm" class="modal species-modal" aria-labelledby="user-form-title" <?= $error!==''?'data-reopen':'' ?>>
    <div class="modal-head"><h2 id="user-form-title">Editar usuário</h2><button type="button" class="close-modal" aria-label="Fechar">&times;</button></div>
    <?php if ($error!==''): ?><p class="alert error" data-user-error><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e($usersUrl) ?>">
        <?php token_input(); ?>
        <input type="hidden" name="id" value="<?= e($editingUser['id']??'') ?>">
        <label>Nome<input name="nome" required maxlength="120" value="<?= e($editingUser['nome']??'') ?>"></label>
        <label>E-mail<input name="email" type="email" required maxlength="190" value="<?= e($editingUser['email']??'') ?>"></label>
        <label>Permissão<select name="papel" <?= (int)($editingUser['id']??0)===$selfId?'disabled':'' ?>><option value="usuario" <?= ($editingUser['papel']??'')==='usuario'?'selected':'' ?>>Usuário</option><option value="admin" <?= ($editingUser['papel']??'')==='admin'?'selected':'' ?>>Administrador</option></select></label>
        <label>Situação<select name="ativo" <?= (int)($editingUser['id']??0)===$selfId?'disabled':'' ?>><option value="1" <?= ($editingUser['ativo']??'')==='1'?'selected':'' ?>>Ativo</option><option value="0" <?= ($editingUser['ativo']??'')==='0'?'selected':'' ?>>Bloqueado</option></select></label>
        <p class="muted admin-self-note" data-user-self-note <?= (int)($editingUser['id']??0)===$selfId?'':'hidden' ?>>Sua própria permissão e situação são protegidas.</p>
        <button class="btn full">Salvar alterações</button>
    </form>
</dialog>
<?php page_end(); ?>