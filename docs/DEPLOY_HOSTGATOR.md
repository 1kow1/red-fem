# Deploy na HostGator (hospedagem compartilhada)

Guia para publicar a aplicação Laravel migrada no ambiente de produção.

## 1. Requisitos

- **PHP ≥ 8.2** (o projeto usa Laravel 11; localmente validado com 8.5).
- Extensões PHP: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`,
  `ctype`, `json`, `fileinfo`, `curl`, `dom`, `bcmath`, `intl`.
- **MySQL ≥ 5.7** (as colunas JSON de `formularios.formulario_perguntas`,
  `perguntas.alternativas` e `execucoes_formulario.respostas` exigem 5.7+ ou
  MariaDB ≥ 10.2).
- **Composer** disponível (via SSH ou upload do `vendor/`).
- **Cron** habilitado no painel.

> ⚠️ A disponibilidade desses recursos deve ser confirmada no plano contratado.
> Em especial: versão do MySQL e intervalo mínimo do cron.

## 2. Document root

O domínio/subdomínio deve apontar para a pasta **`public/`** do projeto, não
para a raiz. Se não for possível alterar o document root, use um `.htaccess`
na raiz redirecionando para `public/`.

## 3. Passo a passo

```bash
# 1. Enviar os arquivos (git, FTP ou Gerenciador de Arquivos)

# 2. Instalar dependências sem pacotes de desenvolvimento
composer install --no-dev --optimize-autoloader

# 3. Criar o .env a partir do modelo
cp deploy/env.hostgator.example .env
# preencha DB_*, MAIL_*, APP_URL, FRONTEND_RESET_URL e CORS_ALLOWED_ORIGINS

# 4. Gerar a chave da aplicação
php artisan key:generate

# 5. Criar as tabelas
php artisan migrate --force

# 6. (Opcional) usuário administrador inicial
php artisan db:seed --force
```

### Permissões

As pastas abaixo precisam ser graváveis pelo usuário do PHP:

```bash
storage/            (e subpastas)
bootstrap/cache/
```

Se o PHP precisar gravar logs/cache, prefira `CACHE_STORE=file` e
`SESSION_DRIVER=file` (evita depender de tabelas `cache`/`sessions`).

## 4. Otimização (produção)

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Para reverter durante manutenção: `php artisan optimize:clear`.

## 5. Cron (tarefas agendadas)

Adicione **um** cron no painel da HostGator:

```
* * * * * cd /home/USUARIO/caminho-do-projeto && php artisan schedule:run >> /dev/null 2>&1
```

Tarefas agendadas:

| Tarefa | Frequência |
|---|---|
| `liberar-execucoes-formulario` | diária à meia-noite (America/Sao_Paulo) |
| `limpar-tokens-reset` | de hora em hora |

Se o plano não permitir cron de **1 minuto**, os horários ficam aproximados ao
menor intervalo disponível — a tarefa diária ainda roda próxima da meia-noite.

## 6. Verificação pós-deploy

```bash
php artisan migrate:status
php artisan schedule:list
```

- `GET /up` deve responder 200.
- `POST /login` com o usuário administrador deve retornar 200 com `token`.
- `GET /login/me` com `Authorization: Bearer <token>` deve retornar 200.

## 7. Pendências a confirmar com a HostGator

- [ ] Versão do MySQL (≥ 5.7 / MariaDB ≥ 10.2) para as colunas JSON.
- [ ] `pdo_mysql` habilitado.
- [ ] Cron com frequência de 1 minuto (ou menor intervalo disponível).
- [ ] Document root apontando para `public/`.
- [ ] Envio de e-mail SMTP de saída (porta 587) liberado.

## 8. Solução de problemas

### `could not find driver (Connection: mysql, SQL: select ...)`

A extensão **`pdo_mysql` não está habilitada no PHP que atende as requisições**
(CLI e PHP-FPM/Apache são configurações diferentes). Passos:

1. No painel (cPanel → *Select PHP Version* / *MultiPHP INI Editor*), habilite a
   extensão `pdo_mysql` para a versão de PHP do domínio.
2. Confirme no servidor:
   ```bash
   php -m | grep -i pdo_mysql
   ```
   (rode com o **mesmo PHP** do site; em alguns planos é `/opt/cpanel/ea-phpXX/root/usr/bin/php`)
3. Reinicie o PHP-FPM/opcache do domínio, se o painel exigir.

Enquanto isso, a API responde **500 genérico** (não vaza o erro). O erro real
fica em `storage/logs/laravel.log`, e a resposta traz o cabeçalho
`X-Request-Id` — use-o para achar o registro exato:

```bash
grep "<X-Request-Id da resposta>" storage/logs/laravel.log
```

Cada registro tem o formato:

```
local.ERROR: Erro interno nao tratado {"request_id":"...","exception":"... SQLSTATE[...] ...","method":"POST","path":"login"}
```

### Erros internos aparecendo para o usuário

A aplicação mascara erros 500, mas mantenha em produção:

```
APP_DEBUG=false
LOG_LEVEL=error
```
