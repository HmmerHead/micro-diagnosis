COMPOSE := docker compose
DEV_COMPOSE := docker compose -f compose.yaml -f compose.dev.yaml

.DEFAULT_GOAL := help
.PHONY: help dev dev-stop dev-restart dev-logs stop-dev-frontend frontend-rebuild nginx-rebuild backend-rebuild app-rebuild frontend-check backend-check

help: ## Lista os comandos disponíveis
	@awk 'BEGIN {FS = ":.*## "; printf "Uso: make <comando>\n\n"} /^[a-zA-Z_-]+:.*## / {printf "  %-20s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

dev: ## Inicia a aplicação com hot reload na porta 5173
	$(DEV_COMPOSE) up -d --build

dev-stop: ## Para a aplicação de desenvolvimento (mantém os dados)
	$(DEV_COMPOSE) down

dev-restart: ## Reinicia frontend, backend e Nginx no modo desenvolvimento
	$(DEV_COMPOSE) restart frontend backend nginx

dev-logs: ## Acompanha os logs de frontend, backend e Nginx
	$(DEV_COMPOSE) logs -f frontend backend nginx

stop-dev-frontend:
	$(DEV_COMPOSE) rm -sf frontend

frontend-rebuild: stop-dev-frontend ## Recompila o frontend e publica o build pelo Nginx
	$(COMPOSE) up -d --build --no-deps nginx

nginx-rebuild: frontend-rebuild ## Recompila e recria o Nginx

backend-rebuild: ## Recompila e recria somente o backend
	$(DEV_COMPOSE) up -d --build --no-deps backend

app-rebuild: stop-dev-frontend ## Recompila backend e frontend/Nginx em modo produção
	$(COMPOSE) build backend nginx
	$(COMPOSE) up -d --no-deps backend nginx

frontend-check: ## Executa validação e testes completos do frontend
	$(DEV_COMPOSE) run --rm --build --no-deps frontend npm run check

backend-check: ## Executa validação e testes completos do backend
	docker build --target test -f Dockerfile.backend -t micro-diagnosis-backend-test .
	docker run --rm micro-diagnosis-backend-test sh -c 'export APP_KEY="$$(php artisan key:generate --show)"; export DB_CONNECTION=sqlite DB_DATABASE=/tmp/micro-diagnosis.sqlite; touch /tmp/micro-diagnosis.sqlite; php artisan migrate:fresh --force && composer test && composer format:test && composer analyse && composer phpmd && php artisan scramble:analyze'
