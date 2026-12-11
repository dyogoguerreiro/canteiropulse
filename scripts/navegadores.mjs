// RNF de compatibilidade: abre as telas principais no Chromium, no Firefox e no Microsoft Edge,
// no celular (375 px) e no computador (1366 px), e confere: resposta HTTP, erros de JavaScript/CSP
// no console e rolagem horizontal da página (que indicaria quebra de layout).
// Uso: com o servidor rodando e o banco com os seeders, execute: node scripts/navegadores.mjs
import { chromium, firefox } from '@playwright/test';
import { mkdirSync, writeFileSync } from 'node:fs';

const BASE = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const EMAIL = process.env.DEMO_EMAIL ?? 'admin@demo.canteiropulse.test';
const PASSWORD = process.env.DEMO_USER_PASSWORD ?? 'Demo@Obra2026';

const BROWSERS = {
    Chromium: () => chromium.launch(),
    Firefox: () => firefox.launch(),
    'Microsoft Edge': () => chromium.launch({ channel: 'msedge' }),
};
const VIEWPORTS = { celular: { width: 375, height: 812 }, tablet: { width: 768, height: 1024 }, computador: { width: 1366, height: 900 }, monitor: { width: 1440, height: 900 } };
const PAGES = [
    '/dashboard', '/projects', '/projects/1', '/projects/1?tab=budget', '/activities', '/issues',
    '/catalog/materials', '/suppliers', '/quotations/1', '/quotations/1/compare', '/budgets/2',
    '/reports?type=projects', '/notifications', '/users', '/settings',
];

const rows = [];
let failures = 0;
for (const [browserName, launch] of Object.entries(BROWSERS)) {
    const browser = await launch();
    const version = browser.version();
    for (const [vpName, viewport] of Object.entries(VIEWPORTS)) {
        const context = await browser.newContext({ viewport });
        const page = await context.newPage();
        const problems = [];
        page.on('console', (msg) => msg.type() === 'error' && problems.push(`${page.url()}: ${msg.text()}`));
        page.on('pageerror', (err) => problems.push(`${page.url()}: ${err.message}`));

        await page.goto(`${BASE}/login`);
        await page.fill('#email', EMAIL);
        await page.fill('#password', PASSWORD);
        await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type="submit"]')]);

        for (const path of PAGES) {
            const response = await page.goto(`${BASE}${path}`, { waitUntil: 'networkidle' });
            if (!response.ok()) problems.push(`${path}: HTTP ${response.status()}`);
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            if (overflow > 1) problems.push(`${path}: rolagem horizontal de ${overflow}px`);
        }
        // O menu do celular (offcanvas) precisa abrir
        if (vpName === 'celular') {
            await page.goto(`${BASE}/dashboard`);
            await page.locator('[data-oc-toggle="sidebar"]').first().click();
            await page.locator('#oc-sidebar.show').waitFor({ timeout: 5000 }).catch(() => problems.push('menu offcanvas não abriu'));
        }
        failures += problems.length;
        rows.push({ browserName, version, vpName, pages: PAGES.length, problems });
        await context.close();
    }
    await browser.close();
}

const now = new Date().toLocaleString('pt-BR');
let md = `# Teste de compatibilidade entre navegadores\n\nExecutado em ${now} com \`node scripts/navegadores.mjs\` (Playwright).\n`;
md += `Telas verificadas: ${PAGES.join(', ')}.\n\n| Navegador | Versão | Tamanho | Telas | Problemas |\n| --- | --- | --- | --- | --- |\n`;
for (const r of rows) md += `| ${r.browserName} | ${r.version} | ${r.vpName} | ${r.pages} | ${r.problems.length ? r.problems.join('<br>') : 'nenhum'} |\n`;
mkdirSync('docs/resultados', { recursive: true });
writeFileSync('docs/resultados/navegadores.md', md);
console.log(md);
process.exit(failures ? 1 : 0);
