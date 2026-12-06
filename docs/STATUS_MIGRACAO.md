# Status da migração — handoff

Documento para retomar o projeto em outro computador (ou por outra pessoa/IA)
sem perder o contexto. Última atualização: **2026-12-06**.

## Visão geral

Migração do backend **Java/Spring Boot + MongoDB** (`red_fem_back_end/`) para
**PHP/Laravel 11 + MySQL**, preservando regras de negócio e contratos.

Estado: **migração funcional concluída e testada localmente**. Falta a
validação/publicação no ambiente real (HostGator).

- Branch: `main`
- Último commit: `bc3c0f0`
- Testes: **104 passando** (nenhuma falha; 100 emitem apenas aviso de
  deprecação do PHP 8.5 em uma linha padrão do Laravel)

> Atenção: a pasta `red_fem_back_end/` (código Spring de referência) está no
> `.gitignore`. Ela **não** vem no clone deste repositório; se precisar da
> referência, clone o projeto Spring separadamente.

## Verificação local (2026-12-06)

Ambiente validado após habilitar o driver no PHP do sistema:

- `pdo_mysql` habilitado no `/etc/php/php.ini` — o ini por usuário
  (`~/.php/conf.d` + `PHP_INI_SCAN_DIR`) **não é mais necessário** nesta
  máquina; o `scripts/artisan` continua funcionando como fallback.
- MySQL 8 via Podman (`red_fem_mysql`) **healthy**; migrations aplicadas.
- Servidor em `http://127.0.0.1:8000`.
- `GET /up` → 200; `POST /login` (admin do seeder) → 200;
  `GET /login/me` sem token → 401.
- Suíte: **104 testes** sem falhas (100 apenas com aviso de deprecação do
  PHP 8.5 em linha padrão do Laravel).

Comandos usados na verificação:

```bash
make db-up-host                 # ou make db-up
php artisan migrate:status
php artisan serve --port=8000
php artisan test
```

> Em outra máquina, confira `php -m | grep pdo_mysql`. Se estiver vazio,
> habilite conforme `docs/AMBIENTE_PHP.md`.

## Como retomar em outro PC

```bash
# 1. Clonar
git clone <repo> && cd red-fem

# 2. Dependências
composer install

# 3. Configuração (local)
cp deploy/env.local.example .env
php artisan key:generate

# 4. MySQL local (Podman)
podman compose -f podman-compose.yml up -d
# se nftables/netavark não funcionar: podman-compose.host.yml

# 5. Driver MySQL
php -m | grep -i pdo_mysql      # precisa aparecer
# se não aparecer e não houver root:
mkdir -p ~/.php/conf.d
echo 'extension=pdo_mysql.so' > ~/.php/conf.d/20-pdo_mysql.ini
export PHP_INI_SCAN_DIR=":$HOME/.php/conf.d"
# ou use sempre: scripts/artisan ... (já exporta isso)

# 6. Banco e servidor
php artisan migrate
php artisan db:seed            # admin inicial (idempotente)
php artisan serve              # ou scripts/artisan serve
```

Ou, de forma resumida, com o `Makefile`:

```bash
make install env key db-up migrate seed serve
```

Detalhes de PHP/php.ini/drivers: `docs/AMBIENTE_PHP.md`.
Deploy: `docs/DEPLOY_HOSTGATOR.md`. Contrato: `docs/CONTRATO_API.md`.

### Rodar os testes

```bash
scripts/artisan test           # SQLite em memória (phpunit.xml)
```

Contra o MySQL real (opcional):

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
DB_DATABASE=red_fem DB_USERNAME=red_fem DB_PASSWORD=red_fem \
scripts/artisan test
```

## Mapa do repositório

| Caminho | Conteúdo |
|---|---|
| `app/Http/Controllers/` | Auth, Usuario, Paciente, Consulta, Formulario, Execucao |
| `app/Http/Requests/` | validação equivalente aos DTOs do Spring |
| `app/Http/Resources/` | serialização (inclui Consulta/Execucao/Formulario aninhados) |
| `app/Http/Middleware/` | `AssignRequestId` (X-Request-Id) e `TokenFromCookie` |
| `app/Enums/` | Cargo, Especialidade, Status, TipoPergunta, EstadoCivil |
| `app/Exceptions/` | exceções de domínio no formato do Spring |
| `app/Models/` | Eloquent (User, Paciente, Consulta, Formulario, Pergunta, ExecucaoFormulario, PasswordResetToken) |
| `app/Services/` | regras de negócio (Auth, Usuario, Paciente, Consulta, Formulario, Execucao, Tarefa, TokenCleanup) |
| `app/Support/` | `SpringPage` (paginação) e `QueryFilters` (params repetidos) |
| `bootstrap/app.php` | rotas, middleware, CORS/exceções (mascaramento e log) |
| `config/cors.php` | CORS equivalente ao SecurityConfig |
| `database/migrations/` | 11 migrations do schema MySQL |
| `database/seeders/` | admin, anamnese e seeders de desenvolvimento |
| `routes/api.php` | endpoints (sem prefixo `/api`) |
| `routes/console.php` | agendamentos (meia-noite e horário) |
| `scripts/artisan` | wrapper que garante `pdo_mysql` local |
| `Makefile` | atalhos (`make help`) |
| `deploy/env.local.example` | template de `.env` local |
| `deploy/env.hostgator.example` | template de `.env` de produção |
| `docs/` | status, decisões, contrato, runbook, deploy e PHP |
| `podman-compose.yml` / `.host.yml` | MySQL 8 local |
| `red_fem_back_end/` | **não versionado** (Spring de referência, repo separado) |

## O que já foi feito

### Fases

| Fase | Escopo | Commit |
|---|---|---|
| 0+1 | Fundação (remove Mongo, PSR-4, enums) + schema MySQL + models | `b18c18e` |
| 2+3 | Camada de erros + Auth + Usuário | `9702cad` |
| 4 | Paciente | `734a695` |
| 5 | Consulta | `fca3ed4` |
| 6 | Formulário (versionamento, liberação) | `cc0cd73` |
| 7 | Execução de formulário | `0416297` |
| 8 | Tarefas agendadas + seeders | `5835f8f` |
| — | Contrato, deploy, verificação E2E | `906b3c7` |
| — | CORS, mascaramento/log de erros, Podman, cookie auth, seeder anamnese | commits seguintes |

### Entregue

- **39 endpoints** do Spring migrados (mesmos caminhos, sem prefixo `/api`).
- **Schema MySQL** com 11 migrations: `users`, `pacientes`, `consultas`,
  `formularios`, `perguntas`, `execucoes_formulario`,
  `password_reset_tokens`, `personal_access_tokens`, cache/jobs.
- **Auth** via Sanctum (Bearer) **e** cookie httpOnly `auth_token`
  (compatibilidade com o front do Spring).
- **CORS** equivalente ao `SecurityConfig` (`config/cors.php`).
- **Erros**: formato do Spring, 4xx preservado, 500 mascarado, log do erro real
  com `X-Request-Id`.
- **Paginação** no formato `Page<T>` do Spring; filtros com parâmetros
  repetidos (`?nomes=A&nomes=B`).
- **Tarefas agendadas**: liberação de execuções diariamente à meia-noite
  (`America/Sao_Paulo`) e limpeza de tokens de hora em hora.
- **Docs**: contrato da API, deploy, ambiente PHP, este status.
- **Infra local**: `podman-compose.yml`/`.host.yml` (MySQL 8), `scripts/artisan`.

### Decisões de arquitetura (aprovadas)

1. MySQL relacional; **arrays embutidos em colunas JSON**
   (`formulario_perguntas`, `alternativas`, `respostas`); referências viram
   **chaves estrangeiras**; `paciente.consultas` derivado de `consultas`.
2. **Chaves `bigint` auto-incremento** (no Spring eram `ObjectId` string).
3. **Sanctum Bearer** como auth principal (posteriormente também cookie).
4. Migração **incremental**, módulo a módulo.
5. Sem Redis/filas/workers/Docker em produção; cache/sessão em arquivo.
6. `TarefaService` diária à meia-noite (decisão de negócio; no Spring era 60s).

## O que falta

### 1. Publicar/validar na HostGator (prioritário)

- [ ] Habilitar **`pdo_mysql`** no PHP **do domínio** (cPanel → Select PHP
      Version). Confirmar com o PHP do site, não só o do SSH.
- [ ] Confirmar **MySQL ≥ 5.7** / MariaDB ≥ 10.2 (colunas JSON).
- [ ] Criar banco/usuário e preencher `DB_*` no `.env`.
- [ ] Document root em **`public/`**.
- [ ] `.env` de produção: `APP_ENV=production`, `APP_DEBUG=false`,
      `APP_KEY`, `APP_URL`, `FRONTEND_RESET_URL`, `CORS_ALLOWED_ORIGINS`,
      `MAIL_*` (Gmail + senha de app), `CACHE_STORE=file`,
      `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`.
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan migrate --force` e, se necessário, `db:seed`
- [ ] `php artisan config:cache && route:cache && view:cache`
- [ ] Permissões em `storage/` e `bootstrap/cache/`
- [ ] Cron: `* * * * * cd /caminho && php artisan schedule:run`
- [ ] Repetir o fluxo E2E (registro → login → paciente → formulário →
      consulta → execução → liberação)

### 2. Decisões pendentes (precisam de aprovação)

- [ ] **E-mail único de paciente**: hoje validado só na aplicação. Criar
      índice único em `pacientes.email`? (migration/alteração de modelo)
- [ ] **Mensagens de erro em PT-BR** (`CPF já cadastrado`, `E-mail já
      cadastrado`) diferem do Spring (`Cpf already exists`). O front compara
      texto? Se sim, alinhar.
- [ ] **Limites de validação** foram ampliados (nome 100, e-mail 254) em
      relação ao DTO do Spring (75/200).
- [ ] **`SameSite` do cookie** `auth_token`: hoje `lax`; o Spring usava
      `Strict`. Ajustar se o front exigir.
- [ ] **Corpo de erros 4xx do framework** (405/419/429) ainda segue o padrão
      do Laravel, não `{message,statusCode}`. Normalizar? (mudaria contrato)
- [ ] Manter o endpoint de conveniência **`POST /register`** (não existe no
      Spring)?
- [ ] Trocar a senha do admin do seeder (`AguasProfundas1`) em produção.

### 3. Riscos/observações conhecidas

- E-mail é enviado **dentro da transação** de criação de usuário (garante
  rollback se o SMTP falhar, mas mantém a transação aberta durante a conexão
  SMTP). Avaliar mover para depois do commit, se necessário.
- O `.env` local contém `APP_KEY` gerada; produção precisa de outra.
- A deprecação do PHP 8.5 vem de `PDO::MYSQL_ATTR_SSL_CA` no
  `config/database.php` padrão do Laravel — inofensiva; HostGator normalmente
  usa PHP < 8.5.
- Os testes usam SQLite por padrão (`phpunit.xml`); a suite também foi
  validada contra o MySQL do Podman.
- Seeders de desenvolvimento (`app:seed-users`, `app:seed-patients`,
  `AnamneseGinecologicaSeeder`) não devem rodar em produção sem intenção.

## Comandos úteis

```bash
# Banco local
podman compose -f podman-compose.yml up -d
podman compose -f podman-compose.yml down

# App (com pdo_mysql garantido)
scripts/artisan serve
scripts/artisan migrate
scripts/artisan test
scripts/artisan schedule:list

# Seed do formulário ginecológico (precisa de médico GINECOLOGIA ativo)
php artisan db:seed --class=AnamneseGinecologicaSeeder
```

## Referências

- `AGENTS.md` — regras da migração
- `docs/STATUS_MIGRACAO.md` — este documento (estado e pendências)
- `docs/DECISOES.md` — ADRs com contexto, alternativas e consequências
- `docs/RUNBOOK.md` — como rodar localmente, testes, banco e agendador
- `docs/CHECKLIST_HOSTGATOR.md` — checklist de go-live
- `docs/CONTRATO_API.md` — endpoints, status, adaptações e desvios
- `docs/DEPLOY_HOSTGATOR.md` — publicação e cron
- `docs/AMBIENTE_PHP.md` — php.ini, PDO, drivers e extensões
