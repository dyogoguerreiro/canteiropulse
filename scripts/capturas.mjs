// Gera capturas de tela das telas principais em vários tamanhos e idiomas (docs/capturas).
// Uso: com o servidor rodando (php artisan serve), execute: node scripts/capturas.mjs
// As telas mostram os dados de demonstração dos seeders (php artisan migrate:fresh --seed).
import { chromium } from '@playwright/test';
import { mkdirSync, writeFileSync } from 'node:fs';

const BASE = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const EMAIL = process.env.DEMO_EMAIL ?? 'admin@demo.canteiropulse.test';
const PASSWORD = process.env.DEMO_USER_PASSWORD ?? 'Demo@Obra2026';
const OUT = 'docs/capturas';

const VIEWPORTS = {
    celular: { width: 375, height: 812 },
    tablet: { width: 768, height: 1024 },
    desktop: { width: 1366, height: 900 },
};

mkdirSync(OUT, { recursive: true });
const browser = await chromium.launch();
const errors = [];

async function newPage(viewport) {
    const context = await browser.newContext({ viewport, deviceScaleFactor: 1 });
    const page = await context.newPage();
    // Qualquer erro de JavaScript ou violação de CSP no console reprova a captura
    page.on('console', (msg) => msg.type() === 'error' && errors.push(`${page.url()}: ${msg.text()}`));
    page.on('pageerror', (err) => errors.push(`${page.url()}: ${err.message}`));
    return { context, page };
}

async function setLocale(page, locale) {
    const select = page.locator('select[name="locale"]').first();
    if (await select.isVisible()) {
        await Promise.all([page.waitForLoadState('networkidle'), select.selectOption(locale)]);
    } else {
        // No cabeçalho o seletor fica dentro do menu do usuário
        await page.locator('.oc-user-chip').click();
        await Promise.all([page.waitForNavigation(), page.locator('#oc-locale').selectOption(locale)]);
    }
}

// Telas de visitante
for (const [name, viewport] of Object.entries(VIEWPORTS)) {
    const { context, page } = await newPage(viewport);
    await page.goto(`${BASE}/login`);
    await page.screenshot({ path: `${OUT}/login-${name}.png`, fullPage: true });
    if (name === 'desktop') {
        await page.goto(`${BASE}/register`);
        await page.screenshot({ path: `${OUT}/cadastro-${name}.png`, fullPage: true });
    }
    await context.close();
}

// Telas internas, logado como administrador da empresa de demonstração
for (const [name, viewport] of Object.entries(VIEWPORTS)) {
    const { context, page } = await newPage(viewport);
    await page.goto(`${BASE}/login`);
    await page.fill('#email', EMAIL);
    await page.fill('#password', PASSWORD);
    await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type="submit"]')]);

    await page.screenshot({ path: `${OUT}/dashboard-${name}.png`, fullPage: true });

    if (name === 'celular') {
        await page.click('[data-oc-toggle="sidebar"]');
        await page.waitForTimeout(400);
        await page.screenshot({ path: `${OUT}/menu-${name}.png` });
    }

    if (name === 'desktop') {
        await page.goto(`${BASE}/profile`);
        await page.screenshot({ path: `${OUT}/perfil-${name}.png`, fullPage: true });

        // Multilíngue: o mesmo painel em inglês e espanhol, depois volta ao padrão
        for (const locale of ['en', 'es']) {
            await page.goto(`${BASE}/dashboard`);
            await setLocale(page, locale);
            await page.screenshot({ path: `${OUT}/dashboard-${name}-${locale}.png`, fullPage: true });
        }
        await setLocale(page, 'pt_BR');
    }

    // Fase 3: obras, atividades, pendências, usuários e configurações
    const telas = name === 'desktop'
        ? {
            obras: '/projects',
            'obra-visao-geral': '/projects/1',
            'obra-atividades': '/projects/1?tab=activities',
            'obra-pendencias': '/projects/1?tab=issues',
            'obra-equipe': '/projects/1?tab=team',
            'obra-formulario': '/projects/create',
            atividades: '/activities',
            'atividade-detalhe': '/activities/3',
            pendencias: '/issues',
            'pendencia-detalhe': '/issues/1',
            usuarios: '/users',
            configuracoes: '/settings',
            'configuracoes-papeis': '/settings/roles',
            'configuracoes-auditoria': '/settings/audit',
            // Fase 4: catálogo, fornecedores, cotações, comparação e orçamentos (IDs do migrate:fresh --seed)
            materiais: '/catalog/materials',
            'material-detalhe': '/catalog/materials/1',
            fornecedores: '/suppliers',
            'fornecedor-detalhe': '/suppliers/1',
            cotacoes: '/quotations',
            'cotacao-detalhe': '/quotations/1',
            'comparacao-propostas': '/quotations/1/compare',
            'comparacao-em-analise': '/quotations/2/compare',
            'proposta-formulario': '/quotations/2/proposals/create',
            orcamentos: '/budgets',
            'orcamento-detalhe': '/budgets/2',
            'obra-materiais': '/projects/1?tab=materials',
            'obra-cotacoes': '/projects/1?tab=quotations',
            'obra-orcamento': '/projects/1?tab=budget',
            // Fase 5: relatórios com filtros (RF-127 a RF-133)
            relatorios: '/reports?type=projects',
            'relatorio-atividades': '/reports?type=activities&project_id=1',
            'relatorio-cotacoes': '/reports?type=quotations',
            'relatorio-fornecedores': '/reports?type=suppliers',
            'relatorio-orcamentos': '/reports?type=budgets',
        }
        : { obras: '/projects', 'obra-visao-geral': '/projects/1', atividades: '/activities', 'comparacao-propostas': '/quotations/1/compare', 'obra-orcamento': '/projects/1?tab=budget', relatorios: '/reports?type=activities' };
    for (const [file, path] of Object.entries(telas)) {
        const response = await page.goto(`${BASE}${path}`);
        if (!response.ok()) errors.push(`${path}: HTTP ${response.status()}`);
        await page.screenshot({ path: `${OUT}/${file}-${name}.png`, fullPage: true });
    }
    if (name === 'desktop') {
        // RF-132 e RF-134: exemplos reais dos PDFs, gravados com a sessão do navegador
        mkdirSync('docs/resultados/pdf', { recursive: true });
        for (const [file, path] of Object.entries({
            'orcamento-ORC-2026-0001-v2': '/budgets/2/pdf',
            'relatorio-obras': '/reports/pdf?type=projects',
            'relatorio-cotacoes': '/reports/pdf?type=quotations',
            'relatorio-fornecedores': '/reports/pdf?type=suppliers',
        })) {
            const res = await page.request.get(`${BASE}${path}`);
            if (!res.ok() || !(res.headers()['content-type'] ?? '').includes('pdf')) errors.push(`${path}: HTTP ${res.status()}`);
            writeFileSync(`docs/resultados/pdf/${file}.pdf`, await res.body());
        }

        // RF-145: a comparação também em inglês e espanhol
        for (const locale of ['en', 'es']) {
            await setLocale(page, locale);
            await page.goto(`${BASE}/quotations/1/compare`);
            await page.screenshot({ path: `${OUT}/comparacao-propostas-${name}-${locale}.png`, fullPage: true });
        }
        await setLocale(page, 'pt_BR');
    }
    await context.close();
}

await browser.close();

if (errors.length) {
    console.error('Erros no navegador:\n' + errors.join('\n'));
    process.exit(1);
}
console.log('Capturas salvas em ' + OUT);
