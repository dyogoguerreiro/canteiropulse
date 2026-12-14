// JavaScript do CanteiroPulse: componentes do Bootstrap e pequenos comportamentos da interface.
// Sem atributos onclick no HTML: o CSP bloqueia scripts embutidos (OWASP A05).
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const SIDEBAR_KEY = 'oc.sidebarCollapsed';
const QUEUE_KEY = 'oc.offlineQueue';

// Etapa 7: instala o service worker (o diário de obra abre sem internet)
if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

/** Fila de formulários guardados sem internet: [{key, action, fields: [[nome, valor]], savedAt}] */
const readQueue = () => { try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch { return []; } };
const writeQueue = (queue) => localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));

/** Envia os formulários guardados; o que der erro de rede fica para a próxima vez. */
async function flushQueue(status) {
    const queue = readQueue();
    if (!queue.length || !navigator.onLine) return;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const keep = [];
    let sent = 0;
    for (const item of queue) {
        const body = new FormData();
        item.fields.forEach(([name, value]) => body.append(name, value));
        if (token) body.set('_token', token);
        try {
            const response = await fetch(item.action, { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.ok) { sent++; continue; }
            keep.push(item);
            showStatus(status, status?.dataset.msgFailed?.replace('{status}', response.status), 'danger');
        } catch { keep.push(item); }
    }
    writeQueue(keep);
    if (sent && status) showStatus(status, status.dataset.msgSent, 'success');
}

function showStatus(el, text, tone = 'warning') {
    if (!el || !text) return;
    el.textContent = text;
    el.classList.remove('d-none', 'alert-warning', 'alert-success', 'alert-danger');
    el.classList.add(`alert-${tone}`);
}

document.addEventListener('DOMContentLoaded', () => {
    // Recolher o menu lateral no computador; a escolha fica salva no navegador
    if (localStorage.getItem(SIDEBAR_KEY) === '1') {
        document.body.classList.add('oc-sidebar-collapsed');
    }
    // Liga as animações só depois do primeiro desenho da página
    requestAnimationFrame(() => requestAnimationFrame(() => document.body.classList.add('oc-ready')));
    document.querySelectorAll('[data-oc-toggle="sidebar"]').forEach((button) => {
        button.addEventListener('click', () => {
            if (window.matchMedia('(min-width: 992px)').matches) {
                const collapsed = document.body.classList.toggle('oc-sidebar-collapsed');
                localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
            } else {
                bootstrap.Offcanvas.getOrCreateInstance('#oc-sidebar').toggle();
            }
        });
    });

    // Avisos (toasts) de sucesso e erro aparecem sozinhos
    document.querySelectorAll('.toast').forEach((el) => bootstrap.Toast.getOrCreateInstance(el).show());

    // Selects que enviam o formulário ao mudar (idioma, empresa, obra ativa)
    document.querySelectorAll('[data-oc-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form?.requestSubmit());
    });

    // Barras de progresso: a largura vem de data-width, porque o CSP bloqueia style="" no HTML
    document.querySelectorAll('[data-width]').forEach((el) => {
        el.style.width = `${Math.min(Math.max(Number(el.dataset.width) || 0, 0), 100)}%`;
    });

    // Confirmação antes de ações sensíveis (arquivar, desativar, excluir anexo)
    document.querySelectorAll('form[data-oc-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.ocConfirm)) {
                event.preventDefault();
            }
        });
    });

    // Etapa 9: "Adicionar linha" na composição — copia a última linha em branco, com o próximo índice
    document.querySelectorAll('[data-oc-add-row]').forEach((button) => {
        button.addEventListener('click', () => {
            const body = button.closest('form')?.querySelector('[data-oc-rows] tbody');
            const last = body?.querySelector('[data-oc-row]:last-child');
            if (!last) return;
            const next = body.querySelectorAll('[data-oc-row]').length;
            const row = last.cloneNode(true);
            row.querySelectorAll('input, select').forEach((field) => {
                field.name = field.name.replace(/\[\d+\]/, `[${next}]`);
                field.classList.remove('is-invalid');
                if (field.tagName === 'INPUT') field.value = '';
            });
            body.appendChild(row);
            row.querySelector('input')?.focus();
        });
    });

    // Situação "resolvida" exige a resolução (RN-021): mostra o campo só quando faz sentido
    document.querySelectorAll('[data-oc-show-when]').forEach((target) => {
        const [selectId, value] = target.dataset.ocShowWhen.split(':');
        const select = document.getElementById(selectId);
        const sync = () => target.classList.toggle('d-none', select.value !== value);
        select?.addEventListener('change', sync);
        if (select) sync();
    });

    // Mostrar/ocultar senha
    document.querySelectorAll('[data-oc-toggle="password"]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.target);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('.bi')?.classList.toggle('bi-eye', !show);
            button.querySelector('.bi')?.classList.toggle('bi-eye-slash', show);
            button.setAttribute('aria-pressed', String(show));
        });
    });

    // Item da cotação: a lista do catálogo mostra só o grupo do tipo escolhido (material ou serviço)
    document.querySelectorAll('[data-oc-kind-filter]').forEach((list) => {
        const kind = document.getElementById(list.dataset.ocKindFilter);
        const sync = () => {
            list.querySelectorAll('optgroup').forEach((group) => {
                const visible = group.dataset.kind === kind.value;
                group.hidden = !visible;
                group.disabled = !visible;
            });
            if (list.selectedOptions[0]?.parentElement?.disabled) list.value = '';
        };
        kind?.addEventListener('change', sync);
        if (kind) sync();
    });

    // Lista de insumos: a caixa do grupo marca/desmarca todos os insumos daquele tipo
    document.querySelectorAll('[data-oc-check-group]').forEach((master) => {
        master.addEventListener('change', () => {
            document.querySelectorAll(`[data-oc-group="${master.dataset.ocCheckGroup}"]`).forEach((box) => { box.checked = master.checked; });
        });
    });

    // Botão que pede confirmação só para ele (ex.: aprovar a medição; "salvar" não pergunta)
    document.querySelectorAll('[data-oc-confirm-button]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!window.confirm(button.dataset.ocConfirmButton)) event.preventDefault();
        });
    });

    // Cronograma do engenheiro: valor de cada célula, soma da etapa (deve dar 100%), total e acumulado do mês
    document.querySelectorAll('form[data-oc-grid]').forEach((form) => {
        const locale = document.documentElement.lang || 'pt-BR';
        const money = new Intl.NumberFormat(locale, { style: 'currency', currency: form.dataset.currency || 'BRL' });
        const pct = new Intl.NumberFormat(locale, { maximumFractionDigits: 2 });
        const parse = (v) => { const n = parseFloat(String(v).replace(',', '.')); return Number.isFinite(n) ? n : 0; };
        const rows = [...form.querySelectorAll('[data-oc-grid-row]')];
        const grand = rows.reduce((s, r) => s + parseFloat(r.dataset.total || '0'), 0);
        const update = () => {
            const perPeriod = {};
            rows.forEach((row) => {
                const total = parseFloat(row.dataset.total || '0');
                let sum = 0;
                row.querySelectorAll('[data-oc-grid-input]').forEach((input) => {
                    const p = parse(input.value);
                    sum += p;
                    const value = total * p / 100;
                    perPeriod[input.dataset.period] = (perPeriod[input.dataset.period] || 0) + value;
                    const cell = input.parentElement.querySelector('[data-oc-grid-value]');
                    cell.textContent = p > 0 ? money.format(value) : '';
                    input.classList.toggle('is-invalid', p < 0 || p > 100);
                });
                const out = row.querySelector('[data-oc-grid-sum]');
                out.textContent = `${pct.format(sum)}%`;
                const ok = Math.abs(sum - 100) < 0.01;
                out.classList.toggle('text-success', ok);
                out.classList.toggle('text-danger', !ok && sum > 0);
            });
            let acc = 0;
            form.querySelectorAll('[data-oc-grid-period]').forEach((cell) => {
                const v = perPeriod[cell.dataset.ocGridPeriod] || 0;
                acc += v;
                cell.textContent = money.format(v);
                const accCell = form.querySelector(`[data-oc-grid-acc="${cell.dataset.ocGridPeriod}"]`);
                if (accCell) accCell.textContent = grand > 0 ? `${money.format(acc)} · ${pct.format(acc / grand * 100)}%` : money.format(acc);
            });
        };
        form.addEventListener('input', update);
        update();
    });

    // Etapa 7: formulário que funciona sem internet (diário de obra)
    const offlineStatus = document.querySelector('[data-oc-offline-status]');
    document.querySelectorAll('form[data-oc-offline]').forEach((form) => {
        const uuid = form.querySelector('[data-oc-uuid]');
        if (uuid && !uuid.value && window.crypto?.randomUUID) uuid.value = crypto.randomUUID();
        form.addEventListener('submit', (event) => {
            if (navigator.onLine) return;
            event.preventDefault();
            const fields = [...new FormData(form).entries()].filter(([n, v]) => typeof v === 'string' && v !== '' && n !== '_token');
            const queue = readQueue().filter((item) => item.uuid !== uuid?.value);
            queue.push({ key: form.dataset.ocOffline, uuid: uuid?.value, action: form.action, fields, savedAt: Date.now() });
            writeQueue(queue);
            showStatus(offlineStatus, offlineStatus?.dataset.msgSaved);
            if (uuid && window.crypto?.randomUUID) uuid.value = crypto.randomUUID();
        });
    });
    const pending = readQueue().length;
    if (pending && offlineStatus) showStatus(offlineStatus, offlineStatus.dataset.msgPending?.replace('{count}', pending));
    flushQueue(offlineStatus);
    window.addEventListener('online', () => flushQueue(offlineStatus));

    // Ao sair, apaga as páginas guardadas pelo service worker
    document.querySelectorAll('form[data-oc-logout]').forEach((form) => {
        form.addEventListener('submit', () => navigator.serviceWorker?.controller?.postMessage('logout'));
    });
});
