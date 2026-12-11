# Publicação do ObraControl em produção

Este guia lista o que é preciso para colocar o sistema no ar. A publicação depende de uma conta
de hospedagem do responsável pelo projeto, por isso ela ainda não foi feita. A regra do projeto é
**custo zero**: antes de criar qualquer conta, confira se o plano é mesmo gratuito e se não pede
cartão com cobrança automática.

## 1. O que o servidor precisa ter

| Item | Versão ou observação |
| --- | --- |
| PHP | 8.3 ou mais novo, com as extensões pdo_pgsql, intl, bcmath, gd, zip, fileinfo, mbstring e openssl |
| Composer | 2.x |
| Node.js | só para gerar os arquivos do Vite (`npm run build`); pode rodar na sua máquina, e aí basta enviar `public/build` |
| PostgreSQL | 16 ou mais novo |
| Servidor web | Nginx ou Apache com a raiz apontando para a pasta `public/` (nunca para a raiz do projeto) |
| HTTPS | obrigatório (certificado gratuito do Let's Encrypt) |
| Cron | uma linha para o agendador do Laravel (item 5) |
| Disco | gravável em `storage/` e `bootstrap/cache/`; os anexos ficam em `storage/app/private` |

Caminhos gratuitos que costumam atender (confirme as condições atuais antes de usar):
uma máquina virtual de nível gratuito de um provedor de nuvem, com PHP e PostgreSQL instalados;
ou o PHP num serviço e o PostgreSQL num banco gerenciado de plano gratuito.
Hospedagens que não deixam rodar o Composer nem o cron não servem.

## 2. Arquivo `.env` de produção

Copie o `.env.example` e altere pelo menos isto (o `.env` **nunca** vai para o Git):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=...
DB_PORT=5432
DB_DATABASE=obracontrol
DB_USERNAME=...          # usuário próprio do sistema, sem ser superusuário
DB_PASSWORD=...          # senha longa e única

SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

MAIL_MAILER=smtp         # para os convites e a recuperação de senha chegarem por e-mail
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
```

Depois gere a chave: `php artisan key:generate`.

## 3. Instalação

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # ou envie a pasta public/build gerada na sua máquina
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Não rode `db:seed` em produção.** Os seeders criam a empresa e os usuários de demonstração,
com senha conhecida. A primeira empresa é criada pela tela de cadastro (`/register`).

## 4. Permissões de pastas

O usuário do servidor web precisa gravar em `storage/` e `bootstrap/cache/`. Nenhuma outra pasta
precisa ser gravável. A pasta `storage/app/private` não pode ficar acessível pela web: os anexos e
o logotipo só saem pelas rotas do sistema, que conferem a permissão.

## 5. Agendador (avisos de atividade atrasada, RF-144)

Adicione ao cron do servidor:

```cron
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

O comando `obracontrol:notify-overdue` roda todo dia às 7h.

## 6. Conferência depois de publicar

- [ ] `https://seu-dominio/login` abre com cadeado (HTTPS) e `http://` redireciona para `https://`.
- [ ] Uma página de erro (`/nao-existe`) não mostra detalhes técnicos (`APP_DEBUG=false`).
- [ ] `https://seu-dominio/.env` e `https://seu-dominio/storage/app/private` respondem 404.
- [ ] Cadastro de empresa, convite de usuário e recuperação de senha funcionam (o e-mail chega).
- [ ] O envio de anexo e de logotipo funciona.
- [ ] Rodar `node scripts/lighthouse.mjs` com `APP_URL=https://seu-dominio` e guardar o resultado em `docs/resultados/`.
- [ ] Backup diário do banco (`pg_dump`) e da pasta `storage/app/private`.

## 7. Atualizações

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
