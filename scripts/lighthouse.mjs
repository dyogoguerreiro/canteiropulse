// Mede login, dashboard e página da obra com o Lighthouse (celular: 3 execuções; computador: 1).
// Uso: servidor rodando com "npm run build" feito; node scripts/lighthouse.mjs
// As páginas internas são medidas com o cookie de sessão de um login feito pelo Playwright.
import { chromium } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, unlinkSync, writeFileSync } from 'node:fs';

const BASE = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const OUT = 'docs/resultados/lighthouse';
const RUNS = Number(process.env.LH_RUNS ?? 3);
mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch();
const page = await (await browser.newContext()).newPage();
await page.goto(`${BASE}/login`);
await page.fill('#email', process.env.DEMO_EMAIL ?? 'admin@demo.canteiropulse.test');
await page.fill('#password', process.env.DEMO_USER_PASSWORD ?? 'Demo@Obra2026');
await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type="submit"]')]);
const cookie = (await page.context().cookies()).map((c) => `${c.name}=${c.value}`).join('; ');
await browser.close();
// O cabeçalho vai num arquivo para não depender das aspas do shell (fica fora do Git: docs/resultados/lighthouse/)
const HEADERS = `${OUT}/_headers.json`;
writeFileSync(HEADERS, JSON.stringify({ Cookie: cookie }));

const TARGETS = [
    { name: 'login', path: '/login', auth: false },
    { name: 'dashboard', path: '/dashboard', auth: true },
    { name: 'obra', path: '/projects/1', auth: true },
];
const CATS = ['performance', 'accessibility', 'best-practices', 'seo'];
const rows = [];
for (const t of TARGETS) {
    const plans = [...Array.from({ length: RUNS }, (_, i) => ['celular', i + 1]), ['computador', 1]];
    for (const [device, run] of plans) {
        const file = `${OUT}/${t.name}-${device}-${run}.json`;
        const args = ['--yes', 'lighthouse', `${BASE}${t.path}`, '--output=json', `--output-path=${file}`, '--quiet',
            '--chrome-flags=--headless=new', `--only-categories=${CATS.join(',')}`];
        if (device === 'computador') args.push('--preset=desktop');
        if (t.auth) args.push(`--extra-headers=${HEADERS}`);
        // O Lighthouse às vezes falha ao gravar o rastreamento (NO_NAVSTART): tenta até 3 vezes
        for (let attempt = 1; ; attempt++) {
            try {
                execFileSync('npx', args, { stdio: 'inherit', shell: true });
                break;
            } catch (error) {
                if (attempt === 3) throw error;
            }
        }
        const r = JSON.parse(readFileSync(file, 'utf8'));
        if (!r.finalDisplayedUrl.endsWith(t.path)) throw new Error(`${t.name}: redirecionado para ${r.finalDisplayedUrl}`);
        const a = r.audits;
        rows.push({
            page: t.name, device, run,
            scores: CATS.map((c) => Math.round(r.categories[c].score * 100)),
            fcp: a['first-contentful-paint'].displayValue, lcp: a['largest-contentful-paint'].displayValue,
            tbt: a['total-blocking-time'].displayValue, cls: a['cumulative-layout-shift'].displayValue,
        });
        console.log(rows.at(-1));
    }
}

let md = `# Resultados do Lighthouse\n\nMedido em ${new Date().toLocaleString('pt-BR')} com \`node scripts/lighthouse.mjs\` (Lighthouse via npx),\n`;
md += 'no servidor local com os arquivos de produção do Vite. Celular = emulação padrão (4G lento, CPU 4x); computador = preset desktop.\n\n';
md += '| Página | Dispositivo | Execução | Desempenho | Acessibilidade | Boas práticas | SEO | FCP | LCP | TBT | CLS |\n| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |\n';
for (const r of rows) md += `| ${r.page} | ${r.device} | ${r.run} | ${r.scores.join(' | ')} | ${r.fcp} | ${r.lcp} | ${r.tbt} | ${r.cls} |\n`;
writeFileSync('docs/resultados/lighthouse.md', md);
unlinkSync(HEADERS);
console.log(md);
