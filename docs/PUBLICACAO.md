# Publicação do CanteiroPulse (Render + Supabase, planos gratuitos)

Arquitetura: navegador → **Render** (Docker, Apache + PHP 8.4, região Virginia) → **Supabase** (PostgreSQL e Storage S3, região São Paulo). Agendador diário: **GitHub Actions** (`.github/workflows/tarefas-diarias.yml`). Segredos só no painel do Render e nos *secrets* do GitHub, nunca no Git.

## 1. Supabase (projeto `diailiytsaarejhjxeeh`, São Paulo)
1. **Senha do banco:** Project Settings → Database → *Reset database password* se não tiver anotado. Guarde num gerenciador de senhas.
2. **Conexão:** botão **Connect** → aba *Session pooler* (não use a conexão direta, que é só IPv6). Anote:
   - host, por exemplo `aws-0-sa-east-1.pooler.supabase.com`;
   - porta `5432`;
   - usuário `postgres.diailiytsaarejhjxeeh`;
   - banco `postgres`.
3. **Arquivos:** Storage → *New bucket* → nome `canteiropulse-files`, **Private** (não público).
4. **Chaves S3:** Storage → *S3 Configuration* → *New access key*. Anote o *Access key ID* e o *Secret access key*. O segredo aparece uma vez só.
5. **API REST:** todas as tabelas recebem RLS ligada automaticamente ao fim de cada migrate (`App\Support\RowLevelSecurity`, teste PUB-03). Nada fica legível pela chave anônima.

## 2. Chave da aplicação (APP_KEY)
No prompt do Claude Code: `! php artisan key:generate --show` → copie o valor `base64:...`. Ele é secreto: vai só no Render.

## 3. E-mail de saída (recuperação de senha, convites)
Opção gratuita: Gmail do programa com **senha de app**.
1. Ligue a verificação em duas etapas.
2. Abra myaccount.google.com → Senhas de app e crie uma.
3. Configure: `MAIL_HOST=smtp.gmail.com`, `MAIL_USERNAME` = e-mail, `MAIL_PASSWORD` = senha de app, `MAIL_FROM_ADDRESS` = e-mail. Limite de cerca de 500 envios por dia.

## 4. Render
1. render.com → entrar com o GitHub → **New → Blueprint** → repositório `dyogoguerreiro/canteiropulse`. O Render lê o `render.yaml`.
2. Preencha as variáveis marcadas como secretas:
   - `APP_KEY`;
   - `APP_URL`, por exemplo `https://canteiropulse.onrender.com`;
   - `DB_HOST`, `DB_USERNAME` e `DB_PASSWORD`;
   - `AWS_ACCESS_KEY_ID` e `AWS_SECRET_ACCESS_KEY`;
   - `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS`.
3. *Apply*. O primeiro build leva alguns minutos. Ao iniciar, o contêiner roda `migrate --force` sozinho.
4. Copie o valor gerado de `CRON_TOKEN` (Environment).

## 5. GitHub (agendador diário)
Repositório → Settings → Secrets and variables → Actions → *New repository secret*:
- `APP_URL` = a URL do Render;
- `CRON_TOKEN` = o valor copiado do Render.

Teste em Actions → "Tarefas diárias" → *Run workflow*.

## 6. Base SEINFRA/SINAPI no banco de produção
O Render gratuito não tem terminal. A importação roda a partir deste computador, apontando para o Supabase só durante o comando, sem gravar a senha em arquivo. Os dados são os CSV de `scripts/exportar_base_referencia.py`, cerca de 50 MB no banco.

## 7. Primeiro acesso
Abra a URL, clique em **Criar conta**, confirme o e-mail e cadastre a empresa. Em produção não há dados de demonstração. Para ter um ambiente de testes, use outro serviço com `APP_DEMO=true`, que exibe a faixa "DEMONSTRAÇÃO".

## Limites do plano gratuito (conferidos em 12/12/2026; revise no painel)
| Serviço | Limite | Efeito |
|---|---|---|
| Render Free | Dorme após ~15 min sem acesso; ~750 h/mês; 512 MB de RAM | Primeiro acesso depois do repouso leva ~30–60 s |
| Supabase Free | Banco de 500 MB, Storage de 1 GB, pausa após 7 dias sem uso | O agendador diário mantém o projeto ativo; fotos ocupam o Storage |
| Gmail SMTP | ~500 e-mails/dia | Suficiente para o início |
| GitHub Actions | 2.000 min/mês em repositório privado | O agendador usa menos de 1 min/dia |

Precisa de upgrade quando houver: muitas empresas ao mesmo tempo (RAM), mais de 1 GB de fotos, ou exigência de não haver espera no primeiro acesso.
