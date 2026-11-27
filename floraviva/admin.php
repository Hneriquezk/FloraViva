<?php require 'includes/app.php';admin_required();if(($_GET['secao']??'')==='usuarios'){require __DIR__.'/includes/admin-usuarios.php';return;}$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();$action=$_POST['action']??'';$id=(int)($_POST['id']??0);if($action==='delete'){$s=$pdo->prepare('SELECT COUNT(*) FROM plantas WHERE especie_id=?');$s->execute([$id]);if($s->fetchColumn()>0)$error='Não é possível excluir uma espécie vinculada a plantas.';else{$pdo->prepare('DELETE FROM especies WHERE id=?')->execute([$id]);flash('Espécie excluída.');go('admin.php');}}elseif(in_array($action,['create','update'],true)){$nome=trim($_POST['nome']??'');$um=filter_var($_POST['umidade']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);$luz=filter_var($_POST['luz']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);$temp=filter_var($_POST['temperatura_maxima']??35,FILTER_VALIDATE_FLOAT);if($temp===false||$temp<15||$temp>80||$nome===''||mb_strlen($nome)>120||$um===false||$luz===false)$error='Preencha nome, umidade e luz entre 0 e 100.';else{try{if($action==='create')$pdo->prepare('INSERT INTO especies(nome,umidade_ideal,luz_ideal,temperatura_maxima) VALUES(?,?,?,?)')->execute([$nome,$um,$luz,$temp]);else $pdo->prepare('UPDATE especies SET nome=?,umidade_ideal=?,luz_ideal=?,temperatura_maxima=? WHERE id=?')->execute([$nome,$um,$luz,$temp,$id]);flash('Espécie salva com sucesso.');go('admin.php');}catch(PDOException $e){$error='Nome de espécie já cadastrado ou operação inválida.';}}}}$especies=$pdo->query('SELECT e.*,(SELECT COUNT(*) FROM plantas p WHERE p.especie_id=e.id) total FROM especies e ORDER BY e.nome')->fetchAll();page_start('Administrador');require __DIR__.'/includes/admin-tabs.php';?><section class="admin-hero reveal-on-scroll"><div class="admin-hero-content"><div class="eyebrow">FLORAVIVA / ÁREA ADMINISTRATIVA</div><h1>Um jardim bem cuidado começa <em>aqui.</em></h1><p>Organize as espécies, personalize as condições ideais e mantenha o catálogo sempre atualizado.</p><div class="admin-hero-bottom"><span class="admin-stat"><strong><?=count($especies)?></strong> espécies cadastradas</span><a href="#catalogo-especies" class="admin-hero-link">Gerenciar catálogo <?=icon('arrow')?></a></div></div><div class="admin-hero-photo"><img src="https://images.unsplash.com/photo-1459156212016-c812468e2115?w=950&auto=format&fit=crop&q=85" alt="Plantas em vasos no jardim"></div></section><?php if($error && !in_array($action ?? '', ['create','update'], true)):?><div class="alert error"><?=e($error)?></div><?php endif;?><section class="panel admin-table-panel reveal-on-scroll" id="catalogo-especies"><div class="admin-list-heading"><div><div class="eyebrow">CATÁLOGO BOTÂNICO</div><h2>Espécies cadastradas</h2></div><div class="admin-catalog-actions">
        <span class="pill"><?= count($especies) ?> no catálogo</span>
        <button type="button" class="btn small species-icon" data-open-modal="speciesForm" aria-label="Adicionar espécie" title="Adicionar espécie"><?= icon('plus') ?></button>
    </div></div><div class="table-wrap"><table><thead><tr><th>Espécie</th><th>Umidade</th><th>Luz</th><th>Temp. máx.</th><th>Plantas</th><th>Ações</th></tr></thead><tbody><?php foreach($especies as $sp):?><tr><td><strong><?=e($sp['nome'])?></strong></td><td><?=e($sp['umidade_ideal'])?>%</td><td><?=e($sp['luz_ideal'])?>%</td><td><?=e($sp['temperatura_maxima'])?>°C</td><td><?=e($sp['total'])?></td><td><div class="table-actions"><button type="button" class="btn ghost small species-icon" data-open-modal="speciesForm"
        data-species-id="<?= (int) $sp['id'] ?>" data-species-name="<?= e($sp['nome']) ?>"
        data-species-moisture="<?= (int) $sp['umidade_ideal'] ?>" data-species-light="<?= (int) $sp['luz_ideal'] ?>" data-species-temp="<?= e($sp['temperatura_maxima']) ?>"
        aria-label="Editar <?= e($sp['nome']) ?>" title="Editar espécie"><?= icon('edit') ?></button><form method="post" onsubmit="return confirm('Excluir esta espécie?')"><?php token_input();?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$sp['id']?>"><button class="text-danger" <?=$sp['total']?'disabled title="Há plantas vinculadas"':''?>>Excluir</button></form></div></td></tr><?php endforeach;?></tbody></table></div></section>
<?php
$formFailed = $error !== '' && in_array($action ?? '', ['create', 'update'], true);
$isEditing = $formFailed && $action === 'update';
?>
<dialog id="speciesForm" class="modal species-modal" aria-labelledby="species-title" <?= $formFailed ? 'data-reopen' : '' ?>>
    <div class="modal-head">
        <h2 id="species-title"><?= $isEditing ? 'Editar espécie' : 'Nova espécie' ?></h2>
        <button type="button" class="close-modal" aria-label="Fechar">&times;</button>
    </div>
    <?php if ($formFailed): ?>
        <p class="alert error" role="alert" data-species-error><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="admin.php">
        <?php token_input(); ?>
        <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= $isEditing ? (int) $id : 0 ?>">
        <label>Nome da espécie
            <input name="nome" required maxlength="120" placeholder="Ex.: Samambaia" value="<?= e($formFailed ? ($_POST['nome'] ?? '') : '') ?>">
        </label>
        <label>Umidade ideal (%)
            <input name="umidade" type="number" min="0" max="100" required value="<?= e($formFailed ? ($_POST['umidade'] ?? '') : '') ?>">
        </label>
        <label>Luz ideal (%)
            <input name="luz" type="number" min="0" max="100" required value="<?= e($formFailed ? ($_POST['luz'] ?? '') : '') ?>">
        </label>
        <label>Temperatura máxima (°C)
            <input name="temperatura_maxima" type="number" min="15" max="80" step="0.1" required value="<?= e($formFailed ? ($_POST['temperatura_maxima'] ?? 35) : 35) ?>">
        </label>
        <button class="btn full"><?= $isEditing ? 'Salvar alterações' : 'Adicionar espécie' ?></button>
    </form>
</dialog>
<?php page_end(); ?>