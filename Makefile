COMPOSE := docker compose
DEV_COMPOSE := docker compose -f compose.yaml -f compose.dev.yaml
BACKEND_TEST_IMAGE := micro-diagnosis-backend-test
BACKEND_TEST_DB := /tmp/micro-diagnosis.sqlite

.DEFAULT_GOAL := help
.PHONY: help dev dev-status dev-stop dev-restart dev-logs db-seed stop-dev-frontend frontend-rebuild nginx-rebuild backend-rebuild app-rebuild frontend-check backend-check check

help: ## Lista os comandos disponíveis
	@awk 'BEGIN {FS = ":.*## "; printf "Uso: make <comando>\n\n"} /^[a-zA-Z_-]+:.*## / {printf "  %-20s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

dev: ## Inicia a aplicação com hot reload na porta 5173
	$(DEV_COMPOSE) up -d --build

dev-status: ## Mostra o estado dos serviços de desenvolvimento
	$(DEV_COMPOSE) ps

dev-stop: ## Para a aplicação de desenvolvimento (mantém os dados)
	$(DEV_COMPOSE) down

dev-restart: ## Reinicia frontend, backend e Nginx no modo desenvolvimento
	$(DEV_COMPOSE) restart frontend backend nginx

dev-logs: ## Acompanha os logs de frontend, backend e Nginx
	$(DEV_COMPOSE) logs -f frontend backend nginx

db-seed: ## Executa os seeders locais idempotentemente
	$(DEV_COMPOSE) exec backend php artisan db:seed

stop-dev-frontend:
	$(DEV_COMPOSE) rm -sf frontend

frontend-rebuild: stop-dev-frontend ## Recompila o frontend e publica o build pelo Nginx
	$(COMPOSE) up -d --build nginx

nginx-rebuild: frontend-rebuild ## Recompila e recria o Nginx

backend-rebuild: ## Recompila e recria somente o backend
	$(DEV_COMPOSE) up -d --build backend

app-rebuild: stop-dev-frontend ## Recompila backend e frontend/Nginx em modo produção
	$(COMPOSE) up -d --build backend nginx

frontend-check: ## Executa validação e testes completos do frontend
	$(DEV_COMPOSE) run --rm --build --no-deps frontend npm run check

backend-check: ## Executa validação e testes completos do backend
	docker build --target test -f Dockerfile.backend -t $(BACKEND_TEST_IMAGE) .
	docker run --rm \
		-e DB_CONNECTION=sqlite \
		-e DB_DATABASE=$(BACKEND_TEST_DB) \
		$(BACKEND_TEST_IMAGE) \
		sh -eu -c 'export APP_KEY="$$(php artisan key:generate --show)"; touch "$$DB_DATABASE"; php artisan migrate:fresh --force && composer test && composer format:test && composer analyse && composer phpmd && php artisan scramble:analyze'

check: ## Executa todas as validações do backend e frontend
	$(MAKE) backend-check
	$(MAKE) frontend-check
