SHELL := /bin/bash
ARTISAN := scripts/artisan
COMPOSE ?= podman compose -f podman-compose.yml

.PHONY: help install env key db-up db-up-host db-down serve test migrate fresh seed seed-anamnese status logs

help:
	@echo "Alvos disponíveis:"
	@echo "  install        composer install"
	@echo "  env            cria .env a partir de deploy/env.local.example"
	@echo "  key            gera APP_KEY"
	@echo "  db-up          sobe MySQL via podman-compose.yml"
	@echo "  db-up-host     sobe MySQL via podman-compose.host.yml (sem nftables)"
	@echo "  db-down        para o MySQL (mantém dados)"
	@echo "  migrate        aplica migrations"
	@echo "  fresh          migrate:fresh --seed (APAGA DADOS)"
	@echo "  seed           admin inicial (idempotente)"
	@echo "  seed-anamnese  formulário ginecológico de exemplo"
	@echo "  serve          inicia o servidor em http://127.0.0.1:8000"
	@echo "  test           roda a suíte de testes"
	@echo "  status         migrate:status"
	@echo "  logs           acompanha storage/logs/laravel.log"

install:
	composer install

env:
	@test -f .env || cp deploy/env.local.example .env
	@echo "Arquivo .env pronto (edite se necessário)."

key:
	$(ARTISAN) key:generate

db-up:
	$(COMPOSE) up -d

db-up-host:
	podman compose -f podman-compose.host.yml up -d

db-down:
	$(COMPOSE) down

serve:
	$(ARTISAN) serve

test:
	$(ARTISAN) test

migrate:
	$(ARTISAN) migrate

fresh:
	$(ARTISAN) migrate:fresh --seed

seed:
	$(ARTISAN) db:seed

seed-anamnese:
	$(ARTISAN) db:seed --class=AnamneseGinecologicaSeeder

status:
	$(ARTISAN) migrate:status

logs:
	tail -f storage/logs/laravel.log
