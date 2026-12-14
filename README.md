# Micro Diagnosis

Micro Diagnosis é uma aplicação web composta por:

- uma API Laravel 13 em PHP 8.3+, organizada em módulos;
- uma interface Vue 3 com Vite e TypeScript;
- PostgreSQL 17 para o ambiente da aplicação;
- SQLite em memória nos testes do backend.

O frontend e o backend são processos independentes. Eles se comunicam
exclusivamente por HTTP e podem ser executados ou validados separadamente.

## Início rápido com Docker

Pré-requisitos: Docker e Docker Compose.

Na raiz do projeto:

```sh
cp backend/.env.example .env
docker compose up -d --build
docker compose run --rm backend php artisan key:generate
docker compose run --rm backend php artisan migrate --seed
docker compose restart backend
```

O primeiro `docker compose up` pode criar o banco antes do backend gerar a chave.
Os comandos seguintes completam a configuração inicial.

| Serviço | Endereço local |
| --- | --- |
| Frontend | <http://localhost:5173> |
| Backend/API | <http://localhost:8000> |
| Saúde da API | <http://localhost:8000/api/v1/health> |
| Documentação Scramble | <http://localhost:8000/docs/api> |
| OpenAPI JSON | <http://localhost:8000/docs/api.json> |

O PostgreSQL não é publicado diretamente no host. Os dados ficam no volume
`postgres_data`. Dependências PHP e npm são preservadas nos volumes
`backend_vendor` e `frontend_modules`.

```sh
docker compose ps
docker compose logs -f backend frontend
docker compose down
docker compose down -v  # Remove também os dados e volumes de dependências
```

Após editar lockfiles, sincronize as dependências:

```sh
docker compose run --rm backend composer install
docker compose run --rm frontend npm ci
```

## Configuração

O arquivo `.env` da raiz contém as configurações compartilhadas pelo Compose e
não deve ser enviado ao repositório. `backend/.env.example` é o modelo.

- `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`: banco PostgreSQL;
- `APP_KEY`: chave criptográfica gerada pelo Laravel;
- `APP_URL`: URL pública ou local da API;
- `FRONTEND_ORIGINS`: origens exatas do frontend, separadas por vírgula;
- `VITE_API_BASE_URL`: URL opcional da API no frontend. Inclua `/api/v1`
  quando estiver configurada.

O CORS aceita somente as origens configuradas em `FRONTEND_ORIGINS`. Reinicie
o backend depois de alterar a configuração. A configuração do Compose é voltada
ao desenvolvimento, não à produção.

## Estrutura do repositório

```text
.
├── backend/           API Laravel e testes PHP
├── frontend/          Interface Vue, testes e ferramentas de qualidade
├── .devcontainer/     Ambiente VS Code sobre o Compose
├── compose.yaml       Orquestração dos serviços locais
├── Dockerfile.backend Imagem de desenvolvimento da API
└── Dockerfile.frontend Imagem de desenvolvimento da interface
```

- [`backend/`](backend/) contém os módulos, migrations, seeders e documentação
  da API.
- [`frontend/`](frontend/) contém componentes Vue, estilos, testes e regras de
  qualidade.
- [`backend/routes/api.php`](backend/routes/api.php) registra os recursos
  públicos sob o prefixo versionado `/api/v1`.
- [`backend/app/Modules/`](backend/app/Modules/) agrupa funcionalidades por
  capacidade.
- [`compose.yaml`](compose.yaml) declara PostgreSQL, backend e frontend.

O backend é uma aplicação modular implantável como um único processo. Funcionalidades
devem ficar em seus próprios módulos, mantendo separação entre entrada HTTP,
regras de aplicação/domínio e infraestrutura. Novas rotas públicas devem
preservar os contratos das versões existentes.

## API v1

| Método | Caminho | Resposta |
| --- | --- | --- |
| `GET` | `/api/v1/health` | `200`, `{"status":"ok"}` |
| `GET` | `/api/v1/pacients` | `200`, lista de pacientes |
| `POST` | `/api/v1/pacients` | `201`, paciente cadastrado |
| `GET` | `/api/v1/pacients/{id}` | `200`, paciente |
| `PUT`/`PATCH` | `/api/v1/pacients/{id}` | `200`, paciente atualizado |
| `DELETE` | `/api/v1/pacients/{id}` | `204`, sem conteúdo |

```sh
curl http://localhost:8000/api/v1/health
curl http://localhost:8000/api/v1/pacients
```

O endpoint de saúde é uma verificação de liveness: confirma que o processo
HTTP responde, mas não testa o banco nem outras dependências. Os contratos,
campos e exemplos completos do recurso Paciente estão em
[`backend/docs/pacient.md`](backend/docs/pacient.md).

Novas rotas e operações devem seguir as convenções de
[`backend/AGENTS.md`](backend/AGENTS.md) e ser cobertas por testes HTTP.

## Testes e validação

Com Docker Compose:

```sh
docker compose run --rm backend php artisan test
docker compose run --rm backend composer format:test
docker compose run --rm backend composer analyse
docker compose run --rm frontend npm run check
docker compose run --rm frontend npm run build
```

As suítes locais também podem ser executadas diretamente:

```sh
cd backend && composer test
cd frontend && npm test
```

## Dev container

Crie o `.env` da raiz, abra o repositório no VS Code e selecione
**Dev Containers: Rebuild and Reopen in Container**. O terminal do dev container
abre na raiz do workspace e pode controlar o backend e o frontend.

```sh
cd backend
php artisan --version
php artisan test
```
