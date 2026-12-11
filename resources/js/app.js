// JavaScript do CanteiroPulse: componentes do Bootstrap e pequenos comportamentos da interface.
// Sem atributos onclick no HTML: o CSP bloqueia scripts embutidos (OWASP A05).
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const SIDEBAR_KEY = 'oc.sidebarCollapsed';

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
});
