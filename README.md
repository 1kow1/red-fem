<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# Rede Fem — Backend (Laravel)

Backend migrado de **Java/Spring Boot + MongoDB** para **PHP/Laravel + MySQL**,
preservando regras de negócio e contratos da API.

## Documentação

- [Status da migração (handoff)](docs/STATUS_MIGRACAO.md) — o que já foi feito, o que falta e como retomar em outro PC.
- [Decisões de arquitetura (ADR)](docs/DECISOES.md) — contexto e consequências de cada escolha.
- [Runbook](docs/RUNBOOK.md) — como rodar localmente, testes, banco e agendador.
- [Checklist de go-live](docs/CHECKLIST_HOSTGATOR.md) — passo a passo de publicação.
- [Contrato da API](docs/CONTRATO_API.md) — endpoints, status e adaptações.
- [Deploy na HostGator](docs/DEPLOY_HOSTGATOR.md) — publicação, cron e pendências.
- [PHP, php.ini e drivers](docs/AMBIENTE_PHP.md) — ambiente local e extensões na hospedagem.

## Desenvolvimento

### Banco de dados local (Podman)

```bash
podman compose -f podman-compose.yml up -d

# Ambientes sem nftables/netavark (sandboxes/containers restritos):
# podman compose -f podman-compose.host.yml up -d
```

- MySQL 8 em `127.0.0.1:3306`
- Base `red_fem`, usuário/senha `red_fem` / `red_fem` (root/`root`)
- Volume persistente `red_fem_mysql_data`

Para parar: `podman compose -f podman-compose.yml down`
(adicionando `-v` remove também o volume/dados).

### Aplicação

```bash
composer install
cp deploy/env.local.example .env        # local
# produção: cp deploy/env.hostgator.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed                     # admin inicial (idempotente)
php artisan serve
```

Ou use os atalhos do `Makefile`:

```bash
make help
make install env key db-up migrate seed serve
```

Requisitos locais de PHP: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
`xml`, `ctype`, `json`, `fileinfo`, `bcmath`, `curl`, `dom`.

#### Se `pdo_mysql` estiver instalado mas desabilitado

Sintoma: `could not find driver` na resposta/log. Verifique:

```bash
php -m | grep -i pdo_mysql          # vazio = desabilitado
ls /usr/lib/php/modules/pdo_mysql.so # confirma que o .so existe
```

Habilite por usuário (não exige root):

```bash
mkdir -p ~/.php/conf.d
echo 'extension=pdo_mysql.so' > ~/.php/conf.d/20-pdo_mysql.ini
```

Depois use o wrapper do projeto, que exporta `PHP_INI_SCAN_DIR`:

```bash
scripts/artisan serve
scripts/artisan migrate
scripts/artisan test
```

Alternativa: `export PHP_INI_SCAN_DIR=":$HOME/.php/conf.d"` no seu shell.
Na HostGator, habilite `pdo_mysql` no painel (cPanel → *Select PHP Version*).

Autenticação via **Laravel Sanctum**: `POST /login` retorna o token no corpo e
também grava o cookie httpOnly `auth_token`. Use `Authorization: Bearer <token>`
ou o cookie nas rotas protegidas.

## Testes

```bash
php artisan test
```

