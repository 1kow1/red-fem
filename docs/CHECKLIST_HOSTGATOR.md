# Checklist de go-live — HostGator

Checklist executável para publicar a aplicação. Marque cada item e guarde o
resultado (commit/deploy).

## 0. Antes de subir (local)

- [ ] `git status` limpo; build do commit que será publicado.
- [ ] `composer install --no-dev --optimize-autoloader` sem erros.
- [ ] `php artisan test` **104 testes** passando.
- [ ] Smoke local: `/up`, `/register`, `/login`, `/login/me`.
- [ ] Backup do banco atual (se já existir ambiente).

## 1. PHP no cPanel

- [ ] **MultiPHP Manager / Select PHP Version**: selecionar **PHP ≥ 8.2** para
      o domínio/subdomínio.
- [ ] Habilitar extensões:
      **`pdo_mysql`** (essencial), `mbstring`, `openssl`, `tokenizer`, `xml`,
      `ctype`, `json`, `fileinfo`, `curl`, `dom`, `bcmath`, `intl`.
- [ ] Confirmar que vale para o **PHP do site** (não só o CLI):
      crie temporariamente `public/phpinfo.php` com `<?php phpinfo();`,
      procure `pdo_mysql` em *Loaded Modules* e **apague o arquivo**.
- [ ] Se `pdo_mysql` não estiver disponível no painel, abrir chamado no suporte.

## 2. MySQL

- [ ] cPanel → **MySQL Databases**: criar banco e usuário; anotar:
      host, nome do banco, usuário, senha.
- [ ] Conceder todos os privilégios do usuário ao banco.
- [ ] Confirmar versão **MySQL ≥ 5.7** (ou MariaDB ≥ 10.2) — necessário para
      colunas JSON (`formularios.formulario_perguntas`,
      `perguntas.alternativas`, `execucoes_formulario.respostas`).
- [ ] Testar conexão (via phpMyAdmin ou CLI):
      `SELECT VERSION();`

## 3. Arquivos e dependências

- [ ] Enviar o projeto (git, FTP ou Gerenciador de Arquivos).
- [ ] Document root do domínio apontando para **`public/`**.
      Se não for possível, aplicar `.htaccess` na raiz redirecionando para
      `public/` (ou publicar o conteúdo de `public/` e ajustar caminhos).
- [ ] `composer install --no-dev --optimize-autoloader`
      (se não houver SSH/Composer no plano: rodar localmente e enviar
      `vendor/`).
- [ ] Permissões de escrita: `storage/` (e subpastas) e `bootstrap/cache/`.
- [ ] `public/storage` (se usar storage público): `php artisan storage:link`.

## 4. `.env` de produção

Copiar de `deploy/env.hostgator.example` e preencher:

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` → `php artisan key:generate`
- [ ] `APP_URL=https://api.seudominio.com.br`
- [ ] `APP_TIMEZONE=UTC` (o domínio converte para `America/Sao_Paulo` quando
      necessário)
- [ ] `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
      `DB_USERNAME`, `DB_PASSWORD`
- [ ] `CACHE_STORE=file`
- [ ] `SESSION_DRIVER=file`
- [ ] `QUEUE_CONNECTION=sync`
- [ ] `LOG_CHANNEL=daily`, `LOG_LEVEL=error`
- [ ] `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`,
      `MAIL_USERNAME`, `MAIL_PASSWORD` (senha de app do Gmail),
      `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- [ ] `FRONTEND_RESET_URL=https://app.seudominio.com.br/resetarSenha`
- [ ] `CORS_ALLOWED_ORIGINS=https://app.seudominio.com.br`
      (com credenciais, **não** use `*`)
- [ ] `SANCTUM_STATEFUL_DOMAINS` (só se o front usar cookies stateful; com
      Bearer não é necessário)

## 5. Banco (migrations)

- [ ] `php artisan migrate --force`
- [ ] `php artisan migrate:status` → todas `Ran`
- [ ] (Opcional) `php artisan db:seed` → admin inicial
- [ ] (Opcional, se houver médico GINECOLOGIA)
      `php artisan db:seed --class=AnamneseGinecologicaSeeder`
- [ ] **Trocar a senha do admin** criado pelo seeder (`AguasProfundas1`).
- [ ] Não rodar `app:seed-users` / `app:seed-patients` em produção.

## 6. Otimização

- [ ] `php artisan config:cache`
- [ ] `php artisan route:cache`
- [ ] `php artisan view:cache`
- [ ] Verificar que não há erro de cache (se houver, `optimize:clear` e
      investigar).

## 7. Cron (tarefas agendadas)

Adicionar em cPanel → **Cron Jobs**:

```
* * * * * cd /home/USUARIO/caminho-do-projeto && php artisan schedule:run >> /dev/null 2>&1
```

- [ ] Cron criado.
- [ ] `php artisan schedule:list` mostra as duas tarefas.
- [ ] Confirmar intervalo mínimo permitido no plano (ideal: 1 minuto).

## 8. Smoke test em produção

Substitua `https://api.seudominio.com.br` pela URL real.

- [ ] `GET /up` → 200
- [ ] `POST /register` (se habilitado) → 201 + token
- [ ] `POST /login` com admin → 200 + token
- [ ] `GET /login/me` com `Authorization: Bearer <token>` → 200
- [ ] `GET /login/me` sem token → **401**
- [ ] `POST /pacientes` → 201
- [ ] `POST /form` (autenticado) → 201
- [ ] `POST /consultas` → 201
- [ ] `POST /exec` (autenticado) → 201
- [ ] `PATCH /exec/{id}` → 200 e consulta `CONCLUIDA`
- [ ] CORS: requisição do front com `Origin` permitido retorna
      `Access-Control-Allow-Origin`

## 9. Monitoramento pós-deploy

- [ ] `tail -f storage/logs/laravel.log` sem erros recorrentes.
- [ ] Verificar `X-Request-Id` em eventuais 500 e buscar no log.
- [ ] Conferir envio de e-mail (criação de usuário / reset de senha).
- [ ] Conferir execução do cron no dia seguinte (tarefa da meia-noite).
- [ ] Conferir tamanho/rotação dos logs (`LOG_CHANNEL=daily`).

## 10. Rollback

- [ ] Código: voltar ao commit anterior e refazer `composer install` +
      `config:cache`/`route:cache`.
- [ ] Banco: restaurar backup (migrations não têm rollback automático de dados).
- [ ] Se necessário, `php artisan down` para manutenção e `php artisan up`
      depois.

## 11. Pendências conhecidas a decidir

- [ ] Índice único em `pacientes.email` (hoje só validação na aplicação).
- [ ] Mensagens PT-BR de conflito de paciente diferem do Spring.
- [ ] Limites de validação ampliados (nome 100 / e-mail 254).
- [ ] `SameSite` do cookie `auth_token` (`lax` vs `Strict`).
- [ ] Normalizar corpos de 4xx do framework (405/419/429) para
      `{message,statusCode}`?
- [ ] Manter `POST /register` público?
