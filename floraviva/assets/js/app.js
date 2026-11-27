document.querySelector('.menu-toggle')?.addEventListener('click',function(){const n=document.querySelector('#nav');n.classList.toggle('open');this.setAttribute('aria-expanded',n.classList.contains('open')?'true':'false')});document.querySelectorAll('[data-open-modal]').forEach(b=>b.addEventListener('click',()=>document.getElementById(b.dataset.openModal)?.showModal()));document.querySelectorAll('.close-modal').forEach(b=>b.addEventListener('click',()=>b.closest('dialog')?.close()));document.querySelectorAll('dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close()}));document.querySelector('#especie')?.addEventListener('change',function(){const v=this.selectedOptions[0]?.dataset.umidade;if(v!==undefined)document.querySelector('#umidadeIdeal').value=v});
// Pré-visualização local das imagens selecionadas
for(const input of document.querySelectorAll('input[type="file"][data-preview]')){input.addEventListener('change',()=>{const preview=document.getElementById(input.dataset.preview);if(!preview)return;const file=input.files?.[0];if(!file){preview.hidden=true;return;}if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>3*1024*1024){alert('Selecione JPG, PNG ou WebP com até 3 MB.');input.value='';preview.hidden=true;return;}preview.src=URL.createObjectURL(file);preview.hidden=false;preview.onload=()=>URL.revokeObjectURL(preview.src);});}
// Revelação progressiva com respeito às preferências de acessibilidade.
if('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches){const observer=new IntersectionObserver((entries)=>{entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('is-visible');observer.unobserve(entry.target)}})},{threshold:.12});document.querySelectorAll('.reveal-on-scroll').forEach(el=>observer.observe(el));}else{document.querySelectorAll('.reveal-on-scroll').forEach(el=>el.classList.add('is-visible'));}


const plantDetails = document.querySelector('dialog.garden-details-modal');
if (plantDetails) {
    const plantId = new URLSearchParams(window.location.search).get('planta');
    const detailsLink = [...document.querySelectorAll('.garden-dashboard .card-footer a')]
        .find(link => new URL(link.href).searchParams.get('planta') === plantId);
    plantDetails.showModal();
    plantDetails.addEventListener('close', () => {
        const url = new URL(window.location.href);
        url.searchParams.delete('planta');
        url.hash = 'colecao';
        window.history.replaceState(null, '', url);
        detailsLink?.focus();
    });
}


const speciesDialog = document.querySelector('#speciesForm');
if (speciesDialog) {
    const form = speciesDialog.querySelector('form');
    for (const trigger of document.querySelectorAll('[data-open-modal="speciesForm"]')) {
        trigger.addEventListener('click', () => {
            const { speciesId, speciesName, speciesMoisture, speciesLight, speciesTemp } = trigger.dataset;
            form.elements.namedItem('action').value = speciesId ? 'update' : 'create';
            form.elements.namedItem('id').value = speciesId || '0';
            form.elements.namedItem('nome').value = speciesName || '';
            form.elements.namedItem('umidade').value = speciesMoisture ?? '';
            form.elements.namedItem('luz').value = speciesLight ?? '';
            form.elements.namedItem('temperatura_maxima').value = speciesTemp ?? '35';
            speciesDialog.querySelector('#species-title').textContent = speciesId ? 'Editar espécie' : 'Nova espécie';
            form.querySelector('button').textContent = speciesId ? 'Salvar alterações' : 'Adicionar espécie';
            speciesDialog.querySelector('[data-species-error]')?.remove();
        }, { capture: true });
    }
    if (speciesDialog.hasAttribute('data-reopen')) {
        speciesDialog.showModal();
    }
}

const notificationBadge = document.querySelector('[data-notification-count]');
const notificationDrawer = document.querySelector('#notificationDrawer');
if (notificationBadge && notificationDrawer) {
    const toggle = document.querySelector('[data-notification-toggle]');
    const list = notificationDrawer.querySelector('[data-notification-list]');
    const summary = notificationDrawer.querySelector('[data-notification-summary]');
    const readForm = notificationDrawer.querySelector('[data-notification-read]');
    const readButton = readForm.querySelector('button');
    let checkingNotifications = false;
    let refreshPending = false;
    let markingRead = false;
    let lastList = '';

    function renderNotifications(data) {
        notificationBadge.hidden = data.nao_lidas === 0;
        notificationBadge.textContent = data.nao_lidas > 99 ? '99+' : data.nao_lidas;
        toggle.setAttribute('aria-label', 'Notificações (' + data.nao_lidas + ' não lidas)');
        summary.textContent = data.nao_lidas === 1 ? '1 não lida' : data.nao_lidas + ' não lidas';
        readButton.disabled = markingRead || data.nao_lidas === 0;
        if (!Array.isArray(data.notificacoes)) return;

        const fingerprint = JSON.stringify(data.notificacoes);
        if (fingerprint === lastList) return;
        lastList = fingerprint;
        const fragment = document.createDocumentFragment();
        if (!data.notificacoes.length) {
            fragment.append(document.querySelector('#notificationDrawerEmpty').content.cloneNode(true));
        }
        for (const notice of data.notificacoes) {
            const item = document.querySelector('#notificationDrawerItem').content.cloneNode(true);
            item.querySelector('article').classList.toggle('notification-unread', notice.lida_em === null);
            item.querySelector('[data-notice-title]').textContent = 'Temperatura elevada em ' + notice.apelido;
            item.querySelector('[data-notice-message]').textContent = 'A leitura atingiu ' + notice.temperatura + '°C, acima do limite de ' + notice.limite + '°C. Verifique a planta.';
            item.querySelector('[data-notice-date]').textContent = notice.data_formatada;
            item.querySelector('[data-notice-link]').href = 'plantas.php?planta=' + encodeURIComponent(notice.planta_id) + '#detalhes';
            fragment.append(item);
        }
        list.replaceChildren(fragment);
    }

    async function updateNotifications() {
        if (checkingNotifications || markingRead) {
            refreshPending = true;
            return;
        }
        checkingNotifications = true;
        try {
            const response = await fetch('api/notificacoes.php' + (notificationDrawer.open ? '?lista=1' : ''), { cache: 'no-store' });
            if (!response.ok) throw new Error('Falha ao carregar alertas');
            const data = await response.json();
            if (!markingRead) renderNotifications(data);
        } catch {
            if (notificationDrawer.open) summary.textContent = 'Não foi possível atualizar os alertas.';
        } finally {
            checkingNotifications = false;
            if (refreshPending && !markingRead) {
                refreshPending = false;
                updateNotifications();
            }
        }
    }

    toggle.addEventListener('click', event => {
        event.preventDefault();
        if (!notificationDrawer.open) notificationDrawer.showModal();
        toggle.setAttribute('aria-expanded', 'true');
        updateNotifications();
    });
    notificationDrawer.querySelector('[data-notification-close]').addEventListener('click', () => notificationDrawer.close());
    notificationDrawer.addEventListener('click', event => {
        if (event.target !== notificationDrawer) return;
        const bounds = notificationDrawer.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) notificationDrawer.close();
    });
    notificationDrawer.addEventListener('close', () => {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });
    readForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (markingRead) return;
        markingRead = true;
        readButton.disabled = true;
        try {
            const response = await fetch(readForm.action, { method: 'POST', body: new FormData(readForm) });
            if (!response.ok) throw new Error('Falha ao marcar alertas');
            const data = await response.json();
            markingRead = false;
            renderNotifications(data);
        } catch {
            summary.textContent = 'Não foi possível marcar os alertas.';
        } finally {
            markingRead = false;
            updateNotifications();
        }
    });
    updateNotifications();
    setInterval(updateNotifications, 10000);
    document.addEventListener('floraviva:reading', updateNotifications);
}
const userDialog = document.querySelector('#userForm');
if (userDialog) {
    const form = userDialog.querySelector('form');
    for (const trigger of document.querySelectorAll('[data-open-modal="userForm"]')) {
        trigger.addEventListener('click', () => {
            const { userId, userName, userEmail, userRole, userActive, userSelf } = trigger.dataset;
            form.elements.namedItem('id').value = userId;
            form.elements.namedItem('nome').value = userName;
            form.elements.namedItem('email').value = userEmail;
            form.elements.namedItem('papel').value = userRole;
            form.elements.namedItem('ativo').value = userActive;
            form.elements.namedItem('papel').disabled = userSelf === '1';
            form.elements.namedItem('ativo').disabled = userSelf === '1';
            form.querySelector('[data-user-self-note]').hidden = userSelf !== '1';
            userDialog.querySelector('[data-user-error]')?.remove();
        }, { capture: true });
    }
    if (userDialog.hasAttribute('data-reopen')) userDialog.showModal();
}
const detailTabs = document.querySelector('.garden-details-compact');
if (detailTabs) {
    const tabs = [...detailTabs.querySelectorAll('[data-detail-tab]')];
    function selectDetailTab(name, focus = false) {
        for (const tab of tabs) {
            const active = tab.dataset.detailTab === name;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            if (active && focus) tab.focus();
        }
        detailTabs.querySelectorAll('[data-detail-content]').forEach(content => {
            content.hidden = content.dataset.detailContent !== name;
        });
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectDetailTab(tab.dataset.detailTab));
        tab.addEventListener('keydown', event => {
            const next = {ArrowRight:(index+1)%tabs.length, ArrowLeft:(index+tabs.length-1)%tabs.length, Home:0, End:tabs.length-1}[event.key];
            if (next === undefined) return;
            event.preventDefault();
            selectDetailTab(tabs[next].dataset.detailTab, true);
        });
    });
    detailTabs.querySelectorAll('[data-detail-jump]').forEach(button => {
        button.addEventListener('click', () => selectDetailTab(button.dataset.detailJump, true));
    });
    selectDetailTab(tabs.find(tab => tab.getAttribute('aria-selected') === 'true')?.dataset.detailTab || 'resumo');

    const photoInput = detailTabs.querySelector('#plantPhoto');
    const photoSave = detailTabs.querySelector('[data-photo-save]');
    photoInput?.addEventListener('change', () => {
        photoSave.hidden = !photoInput.files?.length;
    });
}