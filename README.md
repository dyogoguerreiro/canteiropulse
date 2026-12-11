# CanteiroPulse

Sistema web multiempresa para gerenciamento de obras e serviços da construção civil: obras, equipes,
atividades, pendências, materiais e serviços, fornecedores, cotações com comparação de propostas e
orçamentos com BDI. Projeto do Trabalho de Conclusão de Curso (Técnico em Informática para Internet).

## Tecnologias

- PHP 8.4 e Laravel 13 (monolito modular MVC)
- PostgreSQL 16 ou superior (desenvolvido com o 18)
- Blade, Bootstrap 5.3 (Sass), Bootstrap Icons, JavaScript puro e Chart.js, compilados com Vite
- spatie/laravel-permission (papéis por empresa), barryvdh/laravel-dompdf (PDF)
- Pest (testes) e Playwright (capturas de tela)

## Requisitos

- PHP 8.4 com as extensões `pdo_pgsql`, `intl`, `bcmath`, `gd`, `zip`, `fileinfo`, `mbstring` e `openssl`
- Composer 2
- Node.js 20 ou superior e npm
- PostgreSQL com um banco e um usuário para o sistema

## Instalação

```bash
git clone <endereço-do-repositório> canteiropulse
cd canteiropulse
composer install
npm install
cp .env.example .env
php artisan key:generate
```

No `.env`, configure o banco:

```ini
APP_NAME=CanteiroPulse
APP_LOCALE=pt_BR
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=canteiropulse
DB_USERNAME=canteiropulse
DB_PASSWORD=sua-senha
```

Depois:

```bash
php artisan migrate --seed   # cria as tabelas e os dados de demonstração
npm run build                # compila CSS e JavaScript
php artisan serve            # http://127.0.0.1:8000
```

## Usuários de demonstração

Criados pelo seeder, todos com a senha `Demo@Obra2026`:

| E-mail | Perfil |
| --- | --- |
| `admin@demo.canteiropulse.test` | Administrador da empresa "Construtora Horizonte Ltda" |
| `gerente@demo.canteiropulse.test` | Gerente de obras |
| `orcamento@demo.canteiropulse.test` | Orçamentista |
| `admin@outra.canteiropulse.test` | Administrador de outra empresa (para conferir o isolamento) |

## Como usar

1. Entre com um usuário. O painel mostra os indicadores da empresa.
2. Em **Obras**, cadastre a obra e a equipe. A página da obra reúne, em abas, atividades, pendências,
   materiais, cotações e orçamento.
3. Em **Materiais e serviços** e **Fornecedores**, monte o catálogo usado nas cotações.
4. Em **Cotações**, crie a cotação, adicione itens, envie aos fornecedores, registre as propostas,
   compare e escolha (escolher uma proposta que não é a menor exige justificativa). O relatório sai em PDF.
5. Em **Orçamentos**, crie o orçamento da obra com etapas, itens e BDI; aprove e, se precisar, crie uma revisão.
   Na aba Orçamento da obra, registre as despesas e compare previsto, cotado e realizado.

## Testes

```bash
php artisan test          # testes unitários e funcionais (Pest)
node scripts/capturas.mjs # capturas de tela em docs/capturas (com o servidor rodando e o banco semeado)
```

Resultados registrados em `docs/resultados/`. Segurança: `docs/SEGURANCA.md`.

## Licença

Uso acadêmico. Todos os direitos reservados ao autor.
