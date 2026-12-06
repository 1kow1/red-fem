# Runbook — como rodar

Guia operacional do projeto: local, testes, banco e agendador.
Para publicar em produção, veja `docs/CHECKLIST_HOSTGATOR.md`.

## 1. Requisitos

- **PHP ≥ 8.2** com: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`,
  `ctype`, `json`, `fileinfo`, `curl`, `dom`, `bcmath`, `intl`.
- **Composer**
- **MySQL 8** (local via Podman) ou MySQL/MariaDB da hospedagem
- Opcional: `podman` + `podman-compose` (ou `podman compose`)

Verificar:

```bash
php -v
php -m | grep -Ei 'pdo_mysql|mbstring|openssl|tokenizer|xml|fileinfo|curl|bcmath|intl'
composer --version
podman --version
```

## 2. Início rápido (Makefile)

```bash
make install     # composer install
make env         # cria .env a partir do exemplo (não sobrescreve)
make key         # gera APP_KEY
make db-up       # sobe MySQL 8 no Podman
make migrate     # roda as migrations
make seed        # admin inicial (idempotente)
make serve       # http://127.0.0.1:8000
make test        # suíte de testes
```

Se `podman compose` falhar com erro de **nftables/netavark**, use:

```bash
make db-up-host  # variante com network_mode=host
```

## 3. Manual (sem Makefile)

```bash
composer install
cp deploy/env.local.example .env
php artisan key:generate
podman compose -f podman-compose.yml up -d
php artisan migrate
php artisan db:seed
php artisan serve
```

### `.env` local

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=red_fem
DB_USERNAME=red_fem
DB_PASSWORD=red_fem

CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync

CORS_ALLOWED_ORIGINS=http://localhost:5173,http://localhost:5174,http://localhost:3000
FRONTEND_RESET_URL=http://localhost:5173/resetarSenha
```

### `pdo_mysql` desabilitado?

```bash
php -m | grep -i pdo_mysql
```

Se vazio e existir `/usr/lib/php/modules/pdo_mysql.so`, habilite por usuário:

```bash
mkdir -p ~/.php/conf.d
echo 'extension=pdo_mysql.so' > ~/.php/conf.d/20-pdo_mysql.ini
export PHP_INI_SCAN_DIR=":$HOME/.php/conf.d"    # ou coloque no ~/.zshrc
```

Ou use o wrapper do projeto (faz isso automaticamente):

```bash
scripts/artisan migrate
scripts/artisan serve
```

Detalhes: `docs/AMBIENTE_PHP.md`.

## 4. Banco local (Podman)

```bash
# subir
podman compose -f podman-compose.yml up -d
# sem nftables/netavark:
podman compose -f podman-compose.host.yml up -d

# status/health
podman ps
podman inspect --format '{{.State.Health.Status}}' red_fem_mysql

# logs
podman logs -f red_fem_mysql

# parar (mantém dados)
podman compose -f podman-compose.yml down

# parar e apagar dados
podman compose -f podman-compose.yml down -v
```

- Host: `127.0.0.1:3306`
- Base: `red_fem`
- Usuário/senha: `red_fem` / `red_fem`
- Root: `root` / `root`
- Volume: `red_fem_mysql_data`

## 5. Migrations e seeders

```bash
php artisan migrate                 # aplica pendentes
php artisan migrate:status          # verifica
php artisan migrate:fresh           # recria tudo (APAGA DADOS)
php artisan migrate:fresh --seed    # recria + seed padrão

php artisan db:seed                                   # admin (idempotente)
php artisan db:seed --class=AnamneseGinecologicaSeeder # formulário ginecológico
php artisan app:seed-users 10                         # usuários fake (senha 123456)
php artisan app:seed-patients 10                      # pacientes fake
```

> O seeder de anamnese exige um **médico ativo de GINECOLOGIA** no banco.

## 6. Servidor

```bash
php artisan serve                 # 127.0.0.1:8000
php artisan serve --host=0.0.0.0 --port=8000
scripts/artisan serve             # com pdo_mysql garantido
```

O front deve apontar para a URL do servidor. CORS configurado em
`config/cors.php` (`CORS_ALLOWED_ORIGINS`).

## 7. Testes

```bash
php artisan test                  # ou scripts/artisan test
php artisan test --filter=Paciente
```

- Por padrão os testes usam **SQLite em memória** (`phpunit.xml`).
- Para rodar contra o MySQL local:

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
DB_DATABASE=red_fem DB_USERNAME=red_fem DB_PASSWORD=red_fem \
php artisan test
```

> A suíte usa `RefreshDatabase`: **recria as tabelas** do banco informado.

## 8. Agendador (tarefas)

```bash
php artisan schedule:list
php artisan schedule:run        # executa as tarefas devidas (normalmente via cron)
```

Tarefas:
- `liberar-execucoes-formulario` — diária à meia-noite (`America/Sao_Paulo`)
- `limpar-tokens-reset` — de hora em hora

Em produção, o cron chama `schedule:run` (ver checklist).

## 9. Smoke test manual (API)

```bash
# health
curl -i http://127.0.0.1:8000/up

# registrar (retorna token e cookie auth_token)
curl -i -X POST http://127.0.0.1:8000/register \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria","email":"maria@teste.local","senha":"Senha@123","cargo":"ACADEMICO"}'

# login
curl -i -X POST http://127.0.0.1:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"maria@teste.local","senha":"Senha@123"}'

# rota autenticada (Bearer)
curl -i http://127.0.0.1:8000/login/me -H "Authorization: Bearer <TOKEN>"
```

## 10. Diagnóstico rápido

| Sintoma | Causa provável / ação |
|---|---|
| `could not find driver` | `pdo_mysql` não carregado → seção 3 |
| `Connection refused` | MySQL não está rodando → `make db-up` |
| `Access denied for user` | `DB_*` errados / usuário sem permissão |
| `Unknown database` | banco não criado / `DB_DATABASE` errado |
| 500 genérico | normal; pegue `X-Request-Id` e busque em `storage/logs/laravel.log` |
| CORS bloqueado | `CORS_ALLOWED_ORIGINS` não inclui a origem do front |
| `php -m` tem, site não | CLI e site usam PHP diferentes |
| `route:cache` falha | existe rota com closure (hoje não há) |

Logs:

```bash
tail -f storage/logs/laravel.log
grep "<X-Request-Id>" storage/logs/laravel.log
```

## 11. Limpeza

```bash
php artisan optimize:clear     # limpa config/route/view cache
php artisan cache:clear
podman compose -f podman-compose.yml down       # mantém dados
podman compose -f podman-compose.yml down -v    # apaga dados
```
