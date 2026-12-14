# Contexto do backend

Este diretório contém a API HTTP do Micro Diagnosis. É uma aplicação Laravel 13
em PHP 8.3+, executada separadamente do frontend. O PostgreSQL é o banco usado
no ambiente da aplicação; os testes de backend usam SQLite em memória.

## Estrutura

- `app/Modules/`: funcionalidades organizadas por módulo/capacidade.
- `app/Modules/Health/Http/HealthController.php`: implementação atual do
  endpoint de saúde.
- `app/Http/Controllers/`: controller base compartilhado.
- `routes/api.php`: rotas HTTP; o prefixo `/api` do Laravel combinado com `v1`
  expõe `GET /api/v1/health`.
- `config/`: configuração Laravel, incluindo banco de dados e CORS.
- `database/migrations/`, `database/factories/` e `database/seeders/`:
  estrutura e dados do banco.
- `tests/Feature/`: testes de integração da API.

## Orientações

- Mantenha cada funcionalidade nova em seu próprio diretório dentro de
  `app/Modules/`; deixe código de HTTP, aplicação/domínio e infraestrutura
  separados quando necessário.
- Módulos devem colaborar por contratos explícitos, sem depender de detalhes
  internos de outros módulos.
- Preserve as versões existentes da API. Novas rotas públicas devem ficar sob
  a versão correspondente em `routes/api.php`.
- O endpoint `/api/v1/health` é um teste de liveness; não verifica banco de
  dados nem disponibilidade de dependências.
- O CORS é configurado por origens explícitas; `FRONTEND_ORIGINS` aceita uma
  lista separada por vírgulas. Não introduza credenciais ou origens permissivas
  por padrão.

## Desenvolvimento e validação

Na raiz do repositório, o Compose fornece backend, frontend e PostgreSQL. Os
comandos abaixo também podem ser executados localmente a partir deste
diretório, com as dependências e o banco configurados:

```sh
composer install
php artisan test
vendor/bin/pint --test
```

O README deste diretório documenta requisitos, configuração local e execução
do serviço. O README da raiz documenta a API e o ambiente Docker compartilhado.
