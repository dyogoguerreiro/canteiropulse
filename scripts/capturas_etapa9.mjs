// Capturas da etapa 9 (importador flexível, composições, cronograma do engenheiro).
// Uso: com "php artisan serve" rodando e o banco semeado: node scripts/capturas_etapa9.mjs
// Importa a planilha de teste analítica na obra 2 (vira uma revisão nova) e abre a planilha própria na obra 3 (sem confirmar).
import { chromium } from 'playwright';

const BASE = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const OUT = 'docs/capturas/etapa9';
const FX = 'tests/Fixtures/orcamentos';
const browser = await chromium.launch();
const errors = [];

async function login(viewport) {
    const context = await browser.newContext({ viewport, deviceScaleFactor: 1 });
    const page = await context.newPage();
    page.on('console', (m) => m.type() === 'error' && errors.push(`${page.url()}: ${m.text()}`));
    page.on('pageerror', (e) => errors.push(`${page.url()}: ${e.message}`));
    await page.goto(`${BASE}/login`);
    await page.fill('#email', process.env.DEMO_EMAIL ?? 'admin@demo.canteiropulse.test');
    await page.fill('#password', process.env.DEMO_USER_PASSWORD ?? 'Demo@Obra2026');
    await Promise.all([page.waitForNavigation(), page.click('button[type="submit"]')]);
    return { context, page };
}

const shot = (page, name) => page.screenshot({ path: `${OUT}/${name}.png`, fullPage: true });

const { context, page } = await login({ width: 1440, height: 900 });
// Analítico SINAPI: enviar → conferência → confirmar
await page.goto(`${BASE}/projects/2/budget/import`);
await page.setInputFiles('#budget_file', `${FX}/TESTE_sinapi_analitico.xlsx`);
await Promise.all([page.waitForNavigation(), page.click('form[enctype] button[type="submit"]')]);
await shot(page, '01-conferencia-analitico');
await Promise.all([page.waitForNavigation(), page.click('form[action*="/budget/import/"] button[type="submit"]')]);
await shot(page, '02-aba-orcamento');
await page.goto(`${BASE}/projects/2/budget/compositions`);
await shot(page, '03-composicoes');
await Promise.all([page.waitForNavigation(), page.locator('a:has-text("Abrir")').last().click()]);
await shot(page, '04-composicao-servico');
await page.goto(`${BASE}/projects/2?tab=schedule&view=engineer`);
await shot(page, '05-cronograma-engenheiro');
// Planilha própria: passo "indicar as colunas"
await page.goto(`${BASE}/projects/3/budget/import`);
await page.setInputFiles('#budget_file', `${FX}/TESTE_planilha_propria.xlsx`);
await Promise.all([page.waitForNavigation(), page.click('form[enctype] button[type="submit"]')]);
await shot(page, '06-indicar-colunas');
await context.close();

const mobile = await login({ width: 390, height: 844 });
await mobile.page.goto(`${BASE}/projects/2/budget/compositions`);
await shot(mobile.page, '07-composicoes-celular');
await mobile.page.goto(`${BASE}/projects/2?tab=schedule&view=engineer`);
await shot(mobile.page, '08-cronograma-engenheiro-celular');
await mobile.context.close();

await browser.close();
console.log(errors.length ? `Erros no navegador:\n${errors.join('\n')}` : 'Sem erros no navegador.');
