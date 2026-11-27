<?php require 'includes/app.php';login_required();$uid=me()['id'];$error='';if($_SERVER['REQUEST_METHOD']==='POST'){verify_post();$action=$_POST['action']??'';if($action==='create'){$apelido=trim($_POST['apelido']??'');$eid=(int)($_POST['especie_id']??0);$um=filter_var($_POST['umidade_ideal']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);$s=$pdo->prepare('SELECT id FROM especies WHERE id=?');$s->execute([$eid]);if($apelido===''||mb_strlen($apelido)>120||$um===false||!$s->fetch())$error='Informe apelido, espécie e umidade ideal entre 0 e 100.';else{$foto=save_photo('foto');$pdo->prepare('INSERT INTO plantas(usuario_id,especie_id,apelido,umidade_ideal,foto) VALUES(?,?,?,?,?)')->execute([$uid,$eid,$apelido,$um,$foto]);flash('Sua planta foi adicionada ao jardim!');go('plantas.php');}}
elseif ($action === 'edit') {
    $id = (int) ($_POST['id'] ?? 0);
    $apelido = trim($_POST['apelido'] ?? '');
    $especieId = (int) ($_POST['especie_id'] ?? 0);
    $umidadeIdeal = filter_var($_POST['umidade_ideal'] ?? '', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 100],
    ]);
    $query = $pdo->prepare('SELECT id FROM plantas WHERE id = ? AND usuario_id = ?');
    $query->execute([$id, $uid]);
    if (!$query->fetchColumn()) {
        $error = 'Planta não encontrada.';
    } else {
        $query = $pdo->prepare('SELECT id FROM especies WHERE id = ?');
        $query->execute([$especieId]);
        if ($apelido === '' || mb_strlen($apelido) > 120 || $umidadeIdeal === false || !$query->fetchColumn()) {
            $error = 'Informe um apelido, uma espécie válida e a umidade ideal entre 0 e 100%.';
        } else {
            $query = $pdo->prepare('UPDATE plantas SET apelido = ?, especie_id = ?, umidade_ideal = ? WHERE id = ? AND usuario_id = ?');
            $query->execute([$apelido, $especieId, $umidadeIdeal, $id, $uid]);
            flash('Informações da planta atualizadas.');
            go('plantas.php?planta='.$id.'#detalhes');
        }
    }
}
elseif($action==='photo'){$id=(int)($_POST['id']??0);$s=$pdo->prepare('SELECT foto FROM plantas WHERE id=? AND usuario_id=?');$s->execute([$id,$uid]);$old=$s->fetchColumn();if($old===false){$error='Planta não encontrada.';}else{try{$foto=save_photo('foto',$old);$pdo->prepare('UPDATE plantas SET foto=? WHERE id=? AND usuario_id=?')->execute([$foto,$id,$uid]);flash('Foto da planta atualizada.');go('plantas.php?planta='.$id.'#detalhes');}catch(RuntimeException $ex){$error=$ex->getMessage();}}}elseif($action==='delete'){$pdo->prepare('DELETE FROM plantas WHERE id=? AND usuario_id=?')->execute([(int)($_POST['id']??0),$uid]);flash('Planta removida.');go('plantas.php');}elseif($action==='read'){$id=(int)($_POST['id']??0);$s=$pdo->prepare('SELECT p.*,e.luz_ideal FROM plantas p JOIN especies e ON e.id=p.especie_id WHERE p.id=? AND p.usuario_id=?');$s->execute([$id,$uid]);$plant=$s->fetch();$soil=filter_var($_POST['umidade']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);$light=filter_var($_POST['luz']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);$temp=filter_var($_POST['temperatura']??'',FILTER_VALIDATE_FLOAT);if(!$plant||$soil===false||$light===false||$temp===false||$temp< -40||$temp>80)$error='Leitura inválida. Use 0–100% e temperatura entre -40 e 80 °C.';else{$msg=plant_message($soil,$light,$temp,$plant['umidade_ideal'],$plant['luz_ideal']);$pdo->beginTransaction();$pdo->prepare('INSERT INTO leituras(planta_id,umidade,luz,temperatura,mensagem) VALUES(?,?,?,?,?)')->execute([$id,$soil,$light,$temp,$msg]);$pdo->prepare('UPDATE plantas SET umidade_atual=?,luz_atual=?,temperatura_atual=?,ultima_mensagem=?,ultima_leitura=NOW() WHERE id=?')->execute([$soil,$light,$temp,$msg,$id]);if($soil<$plant['umidade_ideal']&&($plant['umidade_atual']===null||$plant['umidade_atual']>=$plant['umidade_ideal'])){$pdo->prepare("INSERT INTO regas(planta_id,origem,umidade_antes,simulada) VALUES(?,'automatica',?,1)")->execute([$id,$soil]);} $pdo->commit();flash($soil<$plant['umidade_ideal']?'Leitura salva. Rega automática simulada e registrada.':'Leitura registrada com sucesso.');go('plantas.php?planta='.$id);}}}$especies=$pdo->query('SELECT * FROM especies ORDER BY nome')->fetchAll();$s=$pdo->prepare('SELECT p.*,e.nome especie,e.luz_ideal,e.temperatura_maxima FROM plantas p JOIN especies e ON e.id=p.especie_id WHERE p.usuario_id=? ORDER BY p.id DESC');$s->execute([$uid]);$plants=$s->fetchAll();$selected=null;$history=[];$watering=[];if(isset($_GET['planta'])){foreach($plants as $pp)if((int)$pp['id']===(int)$_GET['planta'])$selected=$pp;if($selected){$s=$pdo->prepare('SELECT * FROM leituras WHERE planta_id=? ORDER BY id DESC LIMIT 12');$s->execute([$selected['id']]);$history=$s->fetchAll();$s=$pdo->prepare('SELECT * FROM regas WHERE planta_id=? ORDER BY id DESC LIMIT 12');$s->execute([$selected['id']]);$watering=$s->fetchAll();}}require_once __DIR__ . '/config/wokwi.php';page_start('Minhas plantas');?><div class="garden-dashboard">
    <a class="garden-back" href="index.php"><span aria-hidden="true">&larr;</span> Voltar ao in&iacute;cio</a>
    <section class="garden-hero" aria-labelledby="garden-title">
        <div class="garden-intro">
            <h1 id="garden-title">Meu <em>jardim.</em></h1>
            <p>Ol&aacute;, <?= e(explode(' ', me()['nome'])[0]) ?>! Veja como suas plantas est&atilde;o hoje e acompanhe os cuidados de cada uma.</p>
            <div class="actions">
                <button class="btn" data-open-modal="newPlant">+ Nova planta</button>
                <?php if ($plants): ?>
                    <a class="editorial-link" href="#colecao">Ver minhas plantas <?= icon('arrow') ?></a>
                <?php endif; ?>
            </div>
        </div>
        <div class="garden-hero-photo">
            <img src="assets/img/home-vasos-na-janela.jpg" alt="" fetchpriority="high">
        </div>
    </section>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?php if(!$plants):?><section class="empty garden-empty"><h2>Seu jardim começa aqui.</h2><p>Cadastre sua primeira planta e acompanhe cada detalhe do cuidado.</p><button class="btn" data-open-modal="newPlant">Adicionar minha primeira planta</button></section><?php else:?><div class="section-title garden-collection" id="colecao"><h2>Minhas plantas</h2><span class="muted"><?=count($plants)?> <?=count($plants) === 1 ? "planta" : "plantas"?></span></div><div class="plant-grid"><?php foreach($plants as $pl):?><article class="plant-card" data-plant-card="<?= (int) $pl['id'] ?>" data-monitor-plant="<?= (int) $pl['id'] ?>" data-wokwi-csrf="<?= e(csrf()) ?>" data-wokwi-demo="<?= e('floraviva/public-demo/' . wokwi_demo_channel((int) $pl['id'])) ?>" data-wokwi-topic="<?= e('floraviva/demo/' . hash_hmac('sha256', 'canal', wokwi_key((int) $pl['id']))) ?>"><div class="plant-cover"><img class="plant-photo" src="<?=e(plant_image($pl))?>" alt="<?=e($pl['especie'])?>" loading="lazy"><span class="status-tag <?= $pl["umidade_atual"] === null ? "status-pending" : ($pl["umidade_atual"] < $pl["umidade_ideal"] ? "status-water" : "status-active") ?>"><?=$pl['umidade_atual']===null?'Aguardando leitura':($pl['umidade_atual']<$pl['umidade_ideal']?'Precisa de água':'Monitorada')?></span></div><div class="plant-body"><span class="eyebrow"><?=e($pl['especie'])?></span><h3><?=e($pl['apelido'])?></h3><div class="plant-quote">“<?=e($pl['ultima_mensagem'])?>”</div><div class="metrics"><div><span> Umidade</span><strong><?=$pl['umidade_atual']===null?'—':e($pl['umidade_atual']).'%'?></strong></div><div><span> Luz</span><strong><?=$pl['luz_atual']===null?'—':e($pl['luz_atual']).'%'?></strong></div><div><span> Temp.</span><strong><?=$pl['temperatura_atual']===null?'—':e($pl['temperatura_atual']).'°C'?></strong></div></div><div class="card-footer"><a class="btn small" href="plantas.php?planta=<?=$pl['id']?>#detalhes">Ver detalhes <?=icon("arrow")?></a><form method="post" onsubmit="return confirm('Remover esta planta e seu histórico?')"><?php token_input();?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$pl['id']?>"><button class="text-danger">Remover</button></form></div></div></article><?php endforeach;?></div><?php endif;?>
<?php if ($selected): 
    $settingsOpen = ($_POST['action'] ?? '') === 'edit' || (isset($_GET['aba']) && $_GET['aba'] === 'configuracoes');
    $currentTab = $settingsOpen ? 'configuracoes' : 'resumo';
    $summaryMessage = preg_replace('/^Wokwi(?: demo)? \(solo e luz simulados, (?:movimento detectado|sem movimento)\)\.\s*/u', '', $selected['ultima_mensagem'] ?? '');
?>
<dialog id="detalhes" class="modal garden-details-modal garden-details-compact" aria-labelledby="garden-details-title">
    <div class="detail-modal-heading">
        <div><div class="eyebrow"><?= e($selected['especie']) ?></div><h2 id="garden-details-title"><?= e($selected['apelido']) ?></h2></div>
        <button type="button" class="close-modal" aria-label="Fechar detalhes" autofocus>&times;</button>
    </div>
    <div class="detail-tabs" role="tablist" aria-label="Acompanhamento da planta">
        <button type="button" role="tab" id="detail-tab-resumo" data-detail-tab="resumo" aria-controls="detail-resumo" aria-selected="<?= $currentTab==='resumo'?'true':'false' ?>">Resumo</button>
        <button type="button" role="tab" id="detail-tab-historico" data-detail-tab="historico" aria-controls="detail-historico" aria-selected="false">Histórico</button>
        <button type="button" role="tab" id="detail-tab-configuracoes" data-detail-tab="configuracoes" aria-controls="detail-configuracoes" aria-selected="<?= $currentTab==='configuracoes'?'true':'false' ?>">Configurações</button>
    </div>
    <section id="detail-resumo" role="tabpanel" aria-labelledby="detail-tab-resumo" data-detail-content="resumo" <?= $currentTab==='resumo'?'':'hidden' ?>>
        <div class="detail-overview">
<section class="photo-editor plant-photo-panel detail-photo-compact">
    
    <form method="post" enctype="multipart/form-data">
        <?php token_input(); ?>
        <input type="hidden" name="action" value="photo">
        <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
        <div class="plant-photo-frame">
            <img class="detail-photo" src="<?= e(plant_image($selected)) ?>" alt="<?= e($selected['apelido']) ?>">
            <img id="plantPreview" class="upload-preview" alt="Prévia da nova foto" hidden>
            <label class="plant-photo-change" for="plantPhoto" title="Alterar foto" aria-label="Alterar foto"><?= icon('camera') ?></label>
        </div>
        <input class="plant-photo-input" id="plantPhoto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required data-preview="plantPreview">
        <div class="plant-photo-caption"><button class="btn small" data-photo-save hidden>Salvar foto</button></div>
    </form>
</section>

            <div class="detail-overview-info">
                <h3>Condições atuais</h3>
                <div class="detail-live-metrics" data-detail-metrics>
                    <div><?= icon('droplet') ?><span>Umidade</span><strong><?= $selected['umidade_atual']===null?'—':e($selected['umidade_atual']).'%' ?></strong><small>Ideal <?= e($selected['umidade_ideal']) ?>%</small></div>
                    <div><?= icon('sun') ?><span>Luz</span><strong><?= $selected['luz_atual']===null?'—':e($selected['luz_atual']).'%' ?></strong><small>Ideal <?= e($selected['luz_ideal']) ?>%</small></div>
                    <div><?= icon('thermometer') ?><span>Temperatura</span><strong><?= $selected['temperatura_atual']===null?'—':e($selected['temperatura_atual']).'°C' ?></strong><small>Máx. <?= e($selected['temperatura_maxima']) ?>°C</small></div>
                </div>
                <div class="detail-message"><?= icon('leaf') ?><p data-detail-message><?= e($summaryMessage ?: 'Aguardando a primeira leitura.') ?></p></div>
                <p class="muted detail-live-note">Solo e luz simulados.</p><p class="detail-monitor-status" data-detail-monitor-status role="status" aria-live="polite">Conectando ao Wokwi...</p>
                <button type="button" class="btn small" data-detail-jump="historico"><?= icon('droplet') ?> Ver regas e mensagens</button>
            </div>
        </div>
    </section>
    <section id="detail-historico" role="tabpanel" aria-labelledby="detail-tab-historico" data-detail-content="historico" hidden>
        <div class="detail-history-grid">
<div class="garden-history detail-history-section" data-reading-history>
    <h3>Últimas mensagens</h3>
    <?php if (!$history): ?>
        <p class="muted">Nenhuma leitura registrada ainda.</p>
    <?php else: ?>
        <div class="history">
        <?php foreach ($history as $h):
            $message = $h['mensagem'];
            $source = '';
            if (preg_match('/^Wokwi(?: demo)? \(solo e luz simulados, (movimento detectado|sem movimento)\)\.\s*(.*)$/u', $message, $match)) {
                $source = 'Solo e luz simulados · ' . $match[1];
                $message = $match[2];
            }
        ?>
            <div class="history-item reading-history-item">
                <span class="history-dot"></span>
                <div>
                    <strong><?= e($message) ?></strong>
                    <small class="reading-history-metrics">Umidade <?= e($h['umidade']) ?>% · Luz <?= e($h['luz']) ?>% · Temperatura <?= e($h['temperatura']) ?>°C</small>
                    <?php if ($source): ?><small><?= e($source) ?></small><?php endif; ?>
                    <small class="reading-history-date"><?= e(date('d/m/Y H:i:s', strtotime($h['registrada_em']))) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<section class="garden-history watering-panel detail-history-section">
    <h3>Histórico de regas</h3>
    <p class="muted watering-intro">Regas manuais e automáticas simuladas.</p>
    <form data-watering-form method="post" action="api/rega.php">
        <?php token_input(); ?>
        <input type="hidden" name="planta_id" value="<?= (int)$selected['id'] ?>">
        <button class="btn small" type="submit"><?= icon('droplet') ?> Registrar rega manual</button>
    </form>
    <p class="muted watering-status" data-watering-status role="status" aria-live="polite"></p>
    <div data-watering-history>
        <?php if (!$watering): ?>
            <p class="muted">Nenhuma rega registrada ainda.</p>
        <?php else: ?>
            <div class="history">
                <?php foreach ($watering as $r): ?>
                    <div class="history-item reading-history-item">
                        <span class="history-dot"></span>
                        <div>
                            <strong><?= $r['origem']==='manual'?'Rega manual':($r['simulada']?'Rega automática simulada':'Rega automática') ?></strong>
                            <small><?= $r['umidade_antes']===null?'Umidade ainda não informada':'Umidade antes da rega: '.e($r['umidade_antes']).'%' ?></small>
                            <small class="reading-history-date"><?= e(date('d/m/Y H:i:s',strtotime($r['registrada_em']))) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
        </div>
    </section>
    <section id="detail-configuracoes" role="tabpanel" aria-labelledby="detail-tab-configuracoes" data-detail-content="configuracoes" <?= $currentTab==='configuracoes'?'':'hidden' ?>>
        <div class="detail-settings-grid">
<section class="garden-edit detail-settings-section" aria-labelledby="garden-edit-title">
    <h3 id="garden-edit-title">Editar planta</h3>
    <form method="post" action="plantas.php?planta=<?= (int) $selected['id'] ?>#editar-planta" id="editar-planta">
        <?php token_input(); ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
        <?php $editFailed = ($_POST['action'] ?? '') === 'edit' && (int) ($_POST['id'] ?? 0) === (int) $selected['id'] && $error !== ''; ?>
        <?php if ($editFailed): ?>
            <p class="alert error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>
        <label>Apelido da planta
            <input name="apelido" required maxlength="120" value="<?= e($editFailed ? ($_POST['apelido'] ?? '') : $selected['apelido']) ?>">
        </label>
        <label>Espécie
            <select name="especie_id" required>
                <?php $currentSpecies = (int) ($editFailed ? ($_POST['especie_id'] ?? 0) : $selected['especie_id']); ?>
                <option value="">Selecione uma espécie</option>
                <?php foreach ($especies as $species): ?>
                    <option value="<?= (int) $species['id'] ?>" <?= (int) $species['id'] === $currentSpecies ? 'selected' : '' ?>><?= e($species['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Umidade ideal (%)
            <input name="umidade_ideal" type="number" min="0" max="100" required value="<?= e($editFailed ? ($_POST['umidade_ideal'] ?? '') : $selected['umidade_ideal']) ?>">
        </label>
        <button class="btn full">Salvar alterações</button>
    </form>
</section>

<section class="wokwi-panel detail-settings-section" aria-labelledby="wokwi-title" data-wokwi-plant="<?= (int) $selected['id'] ?>" data-wokwi-csrf="<?= e(csrf()) ?>" data-wokwi-demo="<?= e('floraviva/public-demo/' . wokwi_demo_channel((int) $selected['id'])) ?>" data-wokwi-topic="<?= e('floraviva/demo/' . hash_hmac('sha256', 'canal', wokwi_key((int) $selected['id']))) ?>">
    <h3 id="wokwi-title">Conectar ao Wokwi</h3>
    <p class="muted wokwi-intro">Monitoramento automático pelo Wokwi.</p>

    <div class="wokwi-actions">
        <button type="button" class="btn small" data-wokwi-connect>Pausar monitoramento</button>
        <a class="wokwi-download" href="https://wokwi.com/projects/471333468679165953" target="_blank" rel="noopener noreferrer">Abrir Wokwi</a>
    </div>
    <p class="wokwi-status" role="status" aria-live="polite"></p>

    <div class="wokwi-setup">
        <strong>Primeiro acesso</strong>
        <p class="muted">Cole o código no sketch.ino uma vez.</p>
        <div class="wokwi-actions">
            <button type="button" class="btn small" data-wokwi-copy>Copiar código</button>
            <a class="wokwi-download" href="wokwi-sketch.php?planta=<?= (int) $selected['id'] ?>" data-wokwi-sketch>Baixar sketch</a>
        </div>
        <p class="muted wokwi-demo-note">A conexão automática usa um canal público de demonstração.</p>
    </div>
    <details class="wokwi-advanced">
        <summary>Pareamento manual</summary>
        <p class="muted">ID da planta <strong><?= (int) $selected['id'] ?></strong></p>
        <label>Comando para o Monitor Serial
            <input type="text" readonly value="conectar <?= (int) $selected['id'] ?> <?= e(wokwi_key((int) $selected['id'])) ?>">
        </label>
    </details>

    <div class="wokwi-footer">
        <p class="muted">Temperatura e movimento vêm do circuito. Solo e luz são simulados.</p>
        <a href="plantas.php?planta=<?= (int) $selected['id'] ?>#detalhes" data-refresh-readings>Atualizar leituras</a>
    </div>
</section>

</div></section></dialog><?php endif;?>
<dialog id="newPlant" class="modal" aria-labelledby="new-plant-title"><div class="modal-head"><div><div class="eyebrow">NOVO MEMBRO DO JARDIM</div><h2 id="new-plant-title">Adicionar planta</h2></div><button type="button" class="close-modal" aria-label="Fechar">×</button></div><form method="post" enctype="multipart/form-data"><?php token_input();?><input type="hidden" name="action" value="create"><label>Apelido da planta<input name="apelido" maxlength="120" required placeholder="Ex.: Jiboia da sala"></label><label>Espécie<select name="especie_id" id="especie" required><option value="">Selecione uma espécie</option><?php foreach($especies as $sp):?><option value="<?=$sp['id']?>" data-umidade="<?=$sp['umidade_ideal']?>"><?=e($sp['nome'])?></option><?php endforeach;?></select></label><label>Umidade ideal (%)<input name="umidade_ideal" id="umidadeIdeal" type="number" min="0" max="100" required placeholder="Ex.: 50"></label><label>Foto da planta (opcional)<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="newPlantPreview"><small>Sem foto? Usaremos uma ilustração da espécie.</small></label><img id="newPlantPreview" class="upload-preview" alt="Prévia" hidden><button class="btn full">Salvar minha planta</button></form></dialog></div><?php if ($plants): ?>
<script defer src="https://cdn.jsdelivr.net/npm/mqtt@5.10.4/dist/mqtt.min.js"></script>
<script defer src="assets/js/wokwi.js?v=<?= filemtime(__DIR__ . '/assets/js/wokwi.js') ?>"></script>
<?php endif; ?>
<?php page_end(); ?>