# Segurança no ObraControl

Este documento explica, em linguagem simples, como o ObraControl se protege. Ele usa como checklist o **OWASP Top 10:2025**, a lista dos riscos mais comuns em sistemas web. Serve de base para as seções 2.11 e 4.8 do TCC.

Cada item indica a situação real e o teste automatizado que comprova (pasta `tests/`). Os itens das fases seguintes são acrescentados conforme forem implementados.

Última atualização: Fase 5 (10/12/2026).

---

## A01 — Controle de acesso e isolamento entre empresas

| Proteção | Como funciona | Situação | Evidência |
| --- | --- | --- | --- |
| Empresa atual | O middleware `SetCurrentOrganization` só aceita empresas com vínculo ativo (RN-002). Forjar o ID da empresa na sessão não funciona. | Feito | `CurrentOrganizationTest` (RN-002, CA-008) |
| Troca de empresa | Ao trocar para uma empresa sem vínculo, a resposta é "não encontrado", como se ela não existisse. | Feito | `CurrentOrganizationTest` (CA-006) |
| Permissões por empresa | O pacote spatie em modo *teams* faz cada empresa ter os próprios papéis. A matriz do Quadro 3 virou permissões específicas (`modulo.acao`). | Feito | `OrganizationRoleTest`, `CurrentOrganizationTest` (RF-007, RN-005) |
| Menu por permissão | Cada item do menu só aparece para quem tem a permissão do módulo. | Feito | `CurrentOrganizationTest` |
| Usuário desativado | Perde o acesso já na próxima requisição, mesmo com a sessão aberta. | Feito | `AuthenticationTest` (SEG) |
| Filtro global por empresa | O trait `BelongsToOrganization` filtra toda consulta pela empresa atual; sem empresa definida, a consulta não devolve nada. Como a empresa é definida **antes** de o Laravel resolver os IDs da URL, um ID de outra empresa responde 404. | Feito | `TenantIsolationTest` (CA-005, CA-006, RN-001) |
| Policies | Toda ação confere a Policy no servidor (`$this->authorize`). O colaborador vê só as obras da equipe dele e as atividades/pendências atribuídas a ele. | Feito | `ProjectTest`, `ActivityTest`, `IssueTest` (RN-003) |
| Chaves estrangeiras compostas | `(organization_id, id)` nas obras e `(organization_id, user_id)` nos responsáveis: o próprio banco recusa ligar dados de empresas diferentes, mesmo que o código falhe. | Feito | `TenantIsolationTest` (RN-011) |
| Usuários de outra empresa | O administrador não vê nem altera usuários fora da empresa dele. Desativar alguém bloqueia o acesso na hora; o último administrador não pode ser removido. | Feito | `TenantIsolationTest`, `UserManagementTest` (CA-006, RF-016, RN-005) |
| Áreas só de administrador | Usuários, configurações, papéis e auditoria conferem a permissão **antes** da validação do formulário (403 direto). | Feito | `UserManagementTest` (SEG-03) |

## A04/A08 — Anexos (uploads)

| Proteção | Como funciona | Evidência |
| --- | --- | --- |
| Tipo real | Extensão **e** tipo real pelo conteúdo (finfo). PHP renomeado para .jpg, SVG e executáveis são recusados. | `AttachmentTest` (SEG-04) |
| Tamanho | Até 10 MB por arquivo e 5 por envio; limite de 30 envios por minuto. | `AttachmentTest` (SEG-04) |
| Armazenamento | `storage/app/private/organizations/<empresa>/<uuid>.<ext>`, fora da pasta pública; o nome enviado só é exibido. | `AttachmentTest` (RN-053) |
| Fotos sem metadados (LGPD) | Toda imagem é decodificada e gravada de novo com GD: EXIF e localização GPS somem. | `AttachmentTest` (LGPD) |
| Entrega | Só pela rota `attachments.show`, depois da Policy, com `nosniff`, CSP `sandbox` e tipo gravado pelo servidor. Download de PDF fica na auditoria. | `AttachmentTest` (RN-054) |

## A02 — Falhas de criptografia e dados sensíveis

- Senhas guardadas só como hash (bcrypt do Laravel). A senha em si nunca é gravada.
- O `.env`, com a senha do banco e a chave da aplicação, fica fora do Git.
- O sistema usa um usuário próprio no PostgreSQL (`obracontrol`), sem poderes de administrador.
- Páginas de erro próprias (`resources/views/errors/minimal.blade.php`), sem detalhes técnicos. Teste: `SecurityHeadersTest`.
- HSTS (obriga HTTPS) é enviado em produção ou quando o acesso já é por HTTPS.

## A03 — Injeção (SQL) e XSS

- Todas as consultas usam o Eloquent ou o Query Builder, com parâmetros. Nenhum SQL é montado juntando texto do usuário. O único `DB::statement` cria uma restrição CHECK fixa na migration.
- As telas usam só `{{ }}`, que escapa o HTML automaticamente. Não há `{!! !!}` no projeto.
- Toda entrada é validada no servidor por Form Requests (`app/Http/Requests`).
- Proteção contra *mass assignment*: `$fillable` explícito. O campo `is_active` não pode ser preenchido por formulário, e `organization_id` não está em nenhum `$fillable` (vem sempre da empresa atual).
- Os `orderByRaw`/`selectRaw` da Fase 3 usam só texto fixo do código (ordem de prioridade, agrupamento por semana).
- Texto com várias linhas é exibido com CSS (`white-space: pre-line`), sem `nl2br` nem `{!! !!}`. Teste de XSS armazenado: `ProjectTest` (SEG-05).

## A05 — Configuração e cabeçalhos do navegador

O middleware `SecurityHeaders` envia em todas as respostas:

| Cabeçalho | Para que serve |
| --- | --- |
| `Content-Security-Policy` com *nonce* | Só rodam scripts e estilos gerados pelo próprio sistema. Sem `unsafe-inline` e sem CDN: Bootstrap, ícones, fonte e Chart.js são servidos localmente. |
| `X-Frame-Options: DENY` e `frame-ancestors 'none'` | Impede que o sistema seja exibido dentro de outro site (*clickjacking*). |
| `X-Content-Type-Options: nosniff` | O navegador não "adivinha" o tipo de um arquivo. |
| `Referrer-Policy: strict-origin-when-cross-origin` | Não vaza endereços internos para outros sites. |
| `Permissions-Policy` | Desliga câmera, microfone, geolocalização e pagamento. |

Teste: `SecurityHeadersTest`, que confere os cabeçalhos e se o nonce é aplicado aos scripts. As capturas automáticas (Playwright) falham se o navegador acusar qualquer violação de CSP. Na Fase 2 não houve nenhuma.

Também em produção: `DB::prohibitDestructiveCommands` impede comandos que apagam o banco.

## A07 — Autenticação e sessão

| Proteção | Situação | Evidência |
| --- | --- | --- |
| Senha forte: mínimo 10 caracteres, maiúsculas, minúsculas e números. Em produção, também é recusada senha que já vazou em ataques (base *Have I Been Pwned*, que recebe só o início do hash). | Feito | `RegistrationTest` |
| Limite de 5 tentativas de login por minuto por e-mail + IP | Feito | `AuthenticationTest` |
| Limite de 20 tentativas por minuto por IP, contra quem testa muitos e-mails (*credential stuffing*) | Feito (achado da revisão) | `AuthenticationTest` |
| Limite em cadastro, recuperação de senha e reenvio de e-mail (5 por minuto por IP) | Feito | rotas `throttle:auth-forms` |
| Sessão regenerada no login (contra fixação de sessão) | Feito | `AuthenticatedSessionController` |
| Confirmação de e-mail obrigatória no cadastro | Feito | `RegistrationTest` |
| Recuperação de senha que não revela quais e-mails existem | Feito | `PasswordResetTest` |
| Trocar ou redefinir a senha encerra as sessões dos outros aparelhos | Feito | `ProfileTest`, `PasswordResetTest` |
| E-mail sem diferença entre maiúsculas e minúsculas no login | Feito (achado da revisão) | `AuthenticationTest` |
| Cookies `HttpOnly` e `SameSite=Lax` (padrão do Laravel). `Secure` em produção via `SESSION_SECURE_COOKIE=true` | Parcial: o `Secure` é ligado na publicação (Fase 6) | — |
| Expiração por inatividade (120 minutos, `SESSION_LIFETIME`) | Feito | `config/session.php` |
| 2FA | Arquitetura pronta: login centralizado no `LoginRequest`. Não obrigatório no MVP. | Futuro |

**CSRF:** todo formulário tem token. O teste SEG-02 religa a verificação, que o Laravel desliga nos testes, e confirma que um envio sem token é recusado com o código 419.

## A09 — Registro e monitoramento

A tabela `audit_logs` registra: login, falha de login, logout, redefinição e troca de senha, e alteração de perfil. Ficam gravados o usuário, a empresa, o IP, o navegador e os valores anteriores e novos.

O `AuditLogger` **nunca grava senhas nem tokens** e mascara CPF, CNPJ e e-mail (LGPD). Teste: `AuditLoggerTest`, `AuthenticationTest` (CA-002).

A tela de consulta para o administrador (RF-139) entra na Fase 3 ou 5.

## Redirecionamento aberto

A troca de idioma só volta para a página anterior se ela for do próprio sistema. Um cabeçalho `Referer` que aponte para outro site é ignorado. Achado da revisão; teste em `LocaleTest`.

Ao abrir uma notificação, o sistema só segue endereços internos (começados por `/` e não por `//`); qualquer outro leva à lista de notificações. Teste em `NotificationTest` (NOT-07).

## Dependências (A06)

| Fase | `composer audit` | `npm audit` |
| --- | --- | --- |
| 1 | nenhuma vulnerabilidade | 0 vulnerabilidades |
| 2 | nenhuma vulnerabilidade | 0 vulnerabilidades |
| 3 | nenhuma vulnerabilidade | 0 vulnerabilidades |
| 4 | nenhuma vulnerabilidade | 0 vulnerabilidades |

As versões ficam fixadas em `composer.lock` e `package-lock.json`.

## Revisões de segurança por fase

| Fase | Como foi feita | Achados | Correção |
| --- | --- | --- | --- |
| 2 | Revisão manual do diff da fase com o checklist OWASP. O comando `/security-review` não pôde rodar porque a sessão foi aberta fora do repositório Git. | 1) login sensível a maiúsculas no e-mail; 2) sem limite por IP no login; 3) redirecionamento aberto na troca de idioma | As três foram corrigidas, cada uma com teste |
| 3 | Revisão manual (mesmo motivo): consultas brutas, `{!! !!}`, *mass assignment*, Policies de cada rota, uploads. | 1) quem enviou foto de pendência podia excluí-la depois de sair da equipe; 2) quem registrou uma pendência continuava a vê-la sem acesso à obra; 3) usuário sem permissão via erros de validação antes do 403 nas áreas de administrador | As três foram corrigidas, cada uma com teste. Pendente (decisão de produto): hoje o administrador vincula uma conta existente pelo e-mail sem pedir aceite do convidado; um fluxo de aceite fica para a Fase 5 |
| 4 | Revisão manual (mesmo motivo): isolamento das novas tabelas (FKs compostas, Policies, binding com escopo), cálculos no servidor, *mass assignment*, upload do comprovante, concorrência. | 1) duas pessoas podiam escolher propostas diferentes ao mesmo tempo na mesma cotação; 2) `fill()` recebia `reference_price` fora do `$fillable` e o histórico de preço não era gravado | 1) a escolha trava a cotação (`lockForUpdate`) e confere o status de novo dentro da transação (sem teste automatizado de concorrência); 2) corrigido e coberto pelo teste do histórico de preços |
| 5 | Revisão manual dos relatórios e PDFs: permissão por tipo de relatório, obra do filtro validada na empresa, scopes de visibilidade, saída escapada no HTML e no PDF, limite de requisições nos PDFs. | Nenhum achado novo | Testes de isolamento e de permissão em `tests/Feature/Reports/ReportTest.php` (obra de outra empresa no filtro, colaborador sem permissão, PDF de orçamento de outra empresa) |
| 5 (notificações e logotipo) | Revisão manual: cada notificação leva o `organization_id` e o sino/lista filtram pela empresa atual; ninguém abre aviso de outro usuário (busca pelo próprio usuário, 404); só recebe aviso quem segue ativo na empresa; logotipo validado pelo conteúdo real (PHP disfarçado é recusado), regravado sem EXIF e embutido nos PDFs em base64, sem rota pública. | Nenhum achado novo | `NotificationTest` (NOT-04, NOT-05, NOT-07, NOT-08, NOT-10) e `UserManagementTest` (RF-016, SEG-04) |
