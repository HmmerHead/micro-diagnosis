# Micro Diagnosis

Base de aplicação com Laravel 13 (PHP 8.3+), Vue 3 e PostgreSQL. O backend expõe uma API HTTP versionada; o frontend é uma aplicação independente e não é servido pelo Laravel.

## Executar com Docker

Requisitos: Docker e Docker Compose. Na raiz do projeto:

```sh
cp backend/.env.example .env
docker compose build
docker compose run --rm backend php artisan key:generate
docker compose run --rm backend php artisan migrate
docker compose up -d
```

O arquivo `.env` é local e não deve ser versionado. A senha de exemplo é apenas para desenvolvimento. Acesse o frontend em <http://localhost:5173> e a API em <http://localhost:8000/api/v1/health>. O banco não é exposto ao host; seus dados persistem no volume `postgres_data`. Para parar os serviços, execute `docker compose down`; para apagar também os dados e os volumes de dependências, use `docker compose down -v`.

O frontend já tem um container próprio, definido por `Dockerfile.frontend` e pelo serviço `frontend` em `compose.yaml`; não é necessário criar outro Compose dentro de `frontend/`. Para iniciar apenas esse serviço, use `docker compose up -d --build frontend`. Para o frontend consultar a API, inicie também o backend e o banco com `docker compose up -d`.

O navegador acessa a API diretamente. Para usar outro endereço, defina `VITE_API_BASE_URL` em `frontend/.env` (incluindo `/api/v1`) e reinicie o frontend. Configure `FRONTEND_ORIGINS` no `.env` da raiz com as origens permitidas, separadas por vírgula. Reinicie o backend após alterar suas variáveis. A configuração Docker e os servidores integrados são para desenvolvimento, não produção: em produção use credenciais próprias, `APP_DEBUG=false`, HTTPS, origens restritas e servidores apropriados.

Os volumes `backend_vendor` e `frontend_modules` preservam as dependências. Após alterar os lockfiles, atualize-os com `docker compose run --rm backend composer install` e/ou `docker compose run --rm frontend npm ci`.

### Dev container

Após criar o `.env` da raiz, abra o projeto no VS Code e selecione **Dev Containers: Rebuild and Reopen in Container**. O workspace e `/app` compartilham o volume de dependências e o mesmo `.env`. No terminal do dev container:

```sh
cd backend
php artisan --version
```

## Testes

```sh
docker compose run --rm backend php artisan test
docker compose run --rm frontend npm test
docker compose run --rm frontend npm run build
```

Os testes do backend usam SQLite em memória para isolamento; a aplicação executada pelo Compose usa PostgreSQL.

## API v1

| Método | Caminho | Resposta | Autenticação |
| --- | --- | --- | --- |
| GET | `/api/v1/health` | `200 OK`, `{"status":"ok"}` | Nenhuma |
| GET | `/api/v1/people` | `200 OK`, lista de pessoas | Nenhuma |
| POST | `/api/v1/people` | `201 Created`, pessoa cadastrada | Nenhuma |
| GET | `/api/v1/people/{id}` | `200 OK`, pessoa | Nenhuma |
| PUT/PATCH | `/api/v1/people/{id}` | `200 OK`, pessoa atualizada | Nenhuma |
| DELETE | `/api/v1/people/{id}` | `204 No Content` | Nenhuma |

```sh
curl http://localhost:8000/api/v1/health
```

Este endpoint verifica que a aplicação responde; não verifica a conexão com o banco ou outros serviços.

A documentação dos campos, validações, exemplos e respostas da entidade está
em [`backend/docs/person.md`](backend/docs/person.md).

No ambiente local, a documentação interativa das rotas públicas é gerada pelo
Dedoc Scramble em <http://localhost:8000/docs/api>. A especificação OpenAPI
fica em <http://localhost:8000/docs/api.json>. Novas classes e rotas da API
devem seguir o padrão registrado em [`backend/AGENTS.md`](backend/AGENTS.md).

## Estrutura e arquitetura

- `backend/`: aplicação Laravel, com dependências e testes próprios.
- `backend/routes/api.php`: fronteira HTTP da API, com prefixo de versão `v1` (além do prefixo `/api` do Laravel).
- `backend/app/Modules/Health/`: primeiro módulo do monólito, responsável pelo endpoint de saúde.
- `backend/config/`, `backend/database/`: configuração, migrations e infraestrutura compartilhada.
- `frontend/`: aplicação Vue/Vite, dependências e testes próprios; consome a API por HTTP.
- `compose.yaml` e `Dockerfile.*`: ambiente de desenvolvimento e banco PostgreSQL.

O backend é um único processo implantável, organizado por módulos de capacidade. Novas funcionalidades devem ficar em seus próprios diretórios em `app/Modules`, separando a entrada HTTP das regras de aplicação/domínio e das implementações de infraestrutura conforme necessário. Módulos devem colaborar por contratos explícitos, sem depender de detalhes internos uns dos outros. Novas rotas públicas devem ser adicionadas sob a versão correspondente, mantendo o contrato de versões existentes. O frontend conhece apenas o contrato HTTP, não classes ou banco do backend.
