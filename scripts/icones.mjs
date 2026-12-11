// Gera resources/scss/_icons.scss só com os ícones do Bootstrap Icons usados no sistema.
// O pacote completo tem mais de 2.000 regras, e o navegador do celular gasta tempo de estilo com todas.
// Uso: node scripts/icones.mjs (rodar ao usar um ícone novo; o teste IconsTest avisa se faltar algum).
import { readFileSync, readdirSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const SOURCE = 'node_modules/bootstrap-icons/font/bootstrap-icons.css';
const css = readFileSync(SOURCE, 'utf8');

function* files(dir) {
    for (const name of readdirSync(dir)) {
        const path = join(dir, name);
        if (statSync(path).isDirectory()) yield* files(path);
        else if (/\.(php|js)$/.test(name)) yield path;
    }
}
const used = new Set();
for (const dir of ['resources/views', 'resources/js', 'app', 'lang']) {
    for (const file of files(dir)) {
        for (const m of readFileSync(file, 'utf8').matchAll(/\bbi-[a-z0-9]+(?:-[a-z0-9]+)*/g)) used.add(m[0]);
    }
}

const rules = [];
for (const name of [...used].sort()) {
    const m = css.match(new RegExp(`\\.${name}::before \\{ content: "(\\\\[0-9a-f]+)"; \\}`));
    if (m) rules.push(`.${name}::before { content: "${m[1]}"; }`);
    else console.warn(`ícone não encontrado no pacote: ${name}`);
}
const base = css.slice(css.indexOf('.bi::before'), css.indexOf('}', css.indexOf('.bi::before')) + 1);
const font = '../../node_modules/bootstrap-icons/font/fonts/bootstrap-icons';
const out = `// Arquivo gerado por scripts/icones.mjs: não editar à mão.
@font-face {
  font-display: block;
  font-family: "bootstrap-icons";
  src: url("${font}.woff2") format("woff2"), url("${font}.woff") format("woff");
}

${base}

${rules.join('\n')}
`;
writeFileSync('resources/scss/_icons.scss', out);
console.log(`${rules.length} ícones gravados em resources/scss/_icons.scss`);
