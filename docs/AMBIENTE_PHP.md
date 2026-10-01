# PHP, php.ini e drivers (ambiente local e HostGator)

Este documento explica o `php.ini`, o que são os drivers de banco, como rodar o
projeto localmente e o que precisa ser habilitado/atualizado na HostGator.

## 1. O que é o `php.ini`

É o arquivo de configuração do PHP. Há **duas partes**:

1. O arquivo principal (`php.ini`);
2. Um **diretório de scan** (`conf.d`), onde extensões costumam ser ativadas por
   arquivos `.ini` avulsos.

Neste ambiente:

```bash
$ php --ini
Configuration File (php.ini) Path: /etc/php
Loaded Configuration File:         /etc/php/php.ini
Scan for additional .ini files in: /etc/php/conf.d
Additional .ini files parsed:      (none)
```

- `extension=pdo_mysql.so` dentro de um `.ini` carrega o módulo
  `/usr/lib/php/modules/pdo_mysql.so` (`php -i | grep extension_dir`).
- O PHP é dividido em **SAPIs**: `cli` (terminal), `php-fpm`/`apache` (site).
  **Cada SAPI pode usar um `php.ini` diferente.** Por isso `php -m` no terminal
  pode listar uma extensão que o site não tem (e vice-versa). Esse é o erro mais
  comum em hospedagem.
- `PHP_INI_SCAN_DIR` é uma variável de ambiente que permite adicionar/alterar o
  diretório de scan sem mexer em `/etc`. Um **dois-pontos no início** (`:/dir`)
  significa "escaneie também o diretório padrão".

## 2. O que são os drivers (PDO)

O PHP não fala com o banco diretamente: ele usa **extensões**. O **PDO**
(*PHP Data Objects*) é uma interface única (`new PDO('mysql:...')`) e precisa de
um **driver por banco**:

| Driver | Banco | Observação |
|---|---|---|
| `pdo_mysql` | MySQL / MariaDB | **Necessário** (`DB_CONNECTION=mysql`) |
| `pdo_sqlite` | SQLite | usado pelos testes em memória |
| `pdo_pgsql` | PostgreSQL | não usado aqui |
| `mysqli` | MySQL (API antiga) | o Laravel **não** usa por padrão |

`mysqlnd` (MySQL Native Driver) é a implementação interna que o `pdo_mysql`
usa — normalmente já vem junto com o PHP.

**"could not find driver"** = o PHP foi solicitado a usar o driver `mysql` do
PDO, mas a extensão `pdo_mysql` não está carregada.

Outras extensões relevantes para o Laravel: `mbstring`, `openssl`, `tokenizer`,
`xml`, `ctype`, `json`, `fileinfo`, `curl`, `dom`, `bcmath`, `intl` (opcional).

## 3. Como habilitar uma extensão

Há três formas:

**a) Global (precisa de root/admin)** — no diretório de scan do sistema:

```
/etc/php/conf.d/20-pdo_mysql.ini  →  extension=pdo_mysql.so
```

**b) Por usuário (sem root)** — via `PHP_INI_SCAN_DIR`:

```bash
mkdir -p ~/.php/conf.d
echo 'extension=pdo_mysql.so' > ~/.php/conf.d/20-pdo_mysql.ini
export PHP_INI_SCAN_DIR=":$HOME/.php/conf.d"
```

Para valer em todo terminal, coloque o `export` no `~/.zshrc` (ou `~/.bashrc`).

**c) Por comando** — sem persistir nada:

```bash
php -d extension=pdo_mysql artisan migrate
```

Neste repositório há o wrapper `scripts/artisan`, que aplica a opção (b)
automaticamente:

```bash
scripts/artisan serve
scripts/artisan migrate
```

> Detalhe: `php artisan serve` cria um processo PHP filho. Ele **herda** as
> variáveis de ambiente, então `PHP_INI_SCAN_DIR` funciona; já `-d` não é
> repassado ao filho.

## 4. Rodar localmente

```bash
# 1. Banco (MySQL 8 via Podman)
podman compose -f podman-compose.yml up -d
#    (sem nftables/netavark: podman-compose.host.yml)

# 2. Dependências e configuração
composer install
cp deploy/env.hostgator.example .env    # ajuste DB_* para 127.0.0.1/red_fem/red_fem
php artisan key:generate

# 3. Garanta o driver (se necessário)
php -m | grep -i pdo_mysql               # precisa aparecer "pdo_mysql"
#    senão: ver seção 3 (b)

# 4. Esquema e servidor
php artisan migrate
php artisan serve                        # http://127.0.0.1:8000
#    ou scripts/artisan serve se o driver não estiver no php.ini global

# 5. Teste rápido
curl -X POST localhost:8000/register -H 'Content-Type: application/json' \
  -d '{"nome":"Teste","email":"t@t.local","senha":"Senha@123","cargo":"ACADEMICO"}'
```

Valores da base local: `127.0.0.1:3306`, base `red_fem`, usuário/senha
`red_fem`/`red_fem` (root/`root`).

## 5. HostGator — o que atualizar

### PHP (cPanel → *Select PHP Version* / *MultiPHP Manager*)

- [ ] Selecionar **PHP ≥ 8.2** para o domínio.
- [ ] Habilitar as extensões — em especial **`pdo_mysql`** — e também
      `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`,
      `curl`, `dom`, `bcmath`, `intl`.
- [ ] Confirmar que a extensão vale para a versão de PHP escolhida **do site**
      (não só do CLI).
- [ ] Se o painel não oferecer `pdo_mysql`, abrir chamado com o suporte.

Como conferir o PHP que o **site** usa (não o do SSH):

```bash
# temporário, apague depois
# public/phpinfo.php:  <?php phpinfo();
# procure por "pdo_mysql" em "Loaded Modules"
```

### MySQL

- [ ] Criar banco e usuário em cPanel → *MySQL Databases* e anotar host,
      nome, usuário e senha.
- [ ] Confirmar versão **≥ 5.7** (colunas JSON) ou MariaDB ≥ 10.2.
- [ ] Atualizar `.env`: `DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`,
      `DB_USERNAME`, `DB_PASSWORD`.

### Aplicação

- [ ] Document root do domínio apontando para **`public/`** (ou upload do
      conteúdo de `public/` + ajuste de caminhos via `.htaccess`).
- [ ] `.env` de produção: `APP_ENV=production`, `APP_DEBUG=false`,
      `APP_KEY` (gerar), `APP_URL`, `FRONTEND_RESET_URL`,
      `CORS_ALLOWED_ORIGINS`, `MAIL_*` (Gmail com senha de app).
- [ ] `composer install --no-dev --optimize-autoloader`.
- [ ] `php artisan migrate --force`.
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- [ ] Permissão de escrita em `storage/` e `bootstrap/cache/`.
- [ ] Cache/sessão/fila em arquivo/sync: `CACHE_STORE=file`,
      `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`.

### Cron (tarefas agendadas)

- [ ] Um cron chamando o agendador:
      `* * * * * cd /caminho && php artisan schedule:run >> /dev/null 2>&1`

## 6. Diagnóstico rápido

| Sintoma | Causa provável |
|---|---|
| `could not find driver` | `pdo_mysql` não carregado no PHP do site |
| `Access denied for user` | credenciais/`DB_*` errados ou usuário sem permissão na base |
| `Unknown database` | banco não criado ou `DB_DATABASE` errado |
| `php -m` mostra, site falha | CLI e site usam PHP diferentes |
| 500 sem detalhe | normal (mascarado); procure `X-Request-Id` em `storage/logs/laravel.log` |
