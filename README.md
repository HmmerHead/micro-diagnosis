# Micro Diagnosis

Micro Diagnosis é uma aplicação web composta por:

- uma API Laravel 13 em PHP 8.3+, organizada em módulos;
- uma interface Vue 3 com Vite e TypeScript;
- PostgreSQL 17 para o ambiente da aplicação;
- SQLite em memória nos testes do backend.

O Nginx serve o frontend compilado e encaminha a API ao Laravel via PHP-FPM;
o backend acessa o PostgreSQL pela rede interna do Compose.

## Desenvolvimento diário

Após a primeira configuração, este é o único comando necessário:

```sh
make dev
```

Abra <http://localhost:5173>. O frontend tem hot reload e o backend lê as
alterações PHP diretamente. Use `make dev-logs` para acompanhar e
`make dev-stop` para parar. Consulte a seção de
[desenvolvimento e recompilação](#desenvolvimento-e-recompilação) para os
atalhos restantes.

## Primeira instalação com Docker

Pré-requisitos: Docker e Docker Compose.

Na raiz do projeto, para uma instalação nova:

```sh
cp backend/.env.example .env
docker compose build
docker compose run --rm --no-deps backend php artisan key:generate --show
```

Copie a chave gerada para `APP_KEY` no `.env`, restrinja o arquivo com
`chmod 600 .env` e configure as credenciais do banco. Em seguida:

```sh
docker compose up -d db backend
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan user:manage admin@example.com
docker compose up -d nginx
```

O comando de usuário solicita nome e senha interativamente e cria uma conta
vinculada a um médico. Nos ambientes `local` e `testing`, o seeder cria também
a conta ativa `medico@example.com` com a senha `senha-para-testes`; essa conta
recebe 50 pacientes de demonstração, com todos os tipos contemplados. Os dados
de demonstração são idempotentes, mas suas idades, observações e distribuição
entre tipos podem variar a cada execução. Essa conta e esses pacientes não são
criados em `production`. Não execute seeders de demonstração em produção. Não
gere outra chave para uma instalação
existente: mantenha a chave original e faça backup.

Para atualizar um ambiente já existente, faça backup e revise os usuários antes
de aplicar migrations: cada conta existente receberá um médico vinculado; os
pacientes existentes permanecerão sem vínculo. A coluna de perfis será removida:
seus valores só poderão ser restaurados a partir de backup. A migration antiga
de acesso desativa a conta de exemplo ao ser aplicada. A configuração mantém o volume
`postgres_data` existente. Arquivos anteriormente guardados em
`backend/storage/app` não são copiados automaticamente para o novo volume
`backend_storage`: faça backup e migre-os antes de remover o ambiente antigo.
O código e as migrations são copiados para as imagens durante o build; alterar
um arquivo local não atualiza os containers existentes. Após o backup, atualize
as imagens e aplique as migrations durante uma janela de manutenção:

```sh
docker compose build backend nginx
docker compose up -d db
docker compose run --rm --no-deps backend php artisan migrate --force
docker compose up -d backend nginx
docker compose exec backend php artisan migrate:status
```

Ao substituir a pilha antiga, revise os containers órfãos do projeto e use
`docker compose up -d --build --remove-orphans` para remover o antigo serviço
frontend que ocupava a porta 5173.

Se houver arquivos a migrar, após iniciar o novo backend e verificar o backup:

```sh
docker cp backend/storage/app/. "$(docker compose ps -q backend):/app/storage/app/"
docker compose exec --user root backend chown -R www-data:www-data /app/storage/app
```

O comando de cópia pode sobrescrever arquivos já existentes no volume: revise
o destino antes de executá-lo.

| Serviço | Endereço local |
| --- | --- |
| Aplicação | <http://localhost:5173> |
| Backend/API | <http://localhost:5173/api/v1> |
| Saúde da API | <http://localhost:5173/api/v1/health> |
| Documentação Scramble | <http://localhost:5173/docs/api> |
| OpenAPI JSON | <http://localhost:5173/docs/api.json> |

O Nginx e o PostgreSQL ficam acessíveis apenas no loopback do host; PHP-FPM não
publica porta no host. Os dados persistem nos volumes `postgres_data` e
`backend_storage`.

```sh
docker compose ps
docker compose logs -f backend nginx db
docker compose down
```

`docker compose down -v` também remove os volumes de dados: não o execute sem
backup e uma decisão consciente. Após alterações no código ou lockfiles:

```sh
docker compose up -d --build
```

## Desenvolvimento e recompilação

Use um único comando para iniciar o ambiente de desenvolvimento:

```sh
make dev
```

Abra <http://localhost:5173>. O Nginx encaminha a interface ao Vite e a API ao
Laravel na mesma origem. Alterações em `frontend/` aparecem no navegador por
hot reload, enquanto alterações no código de `backend/` são lidas diretamente
pelo container nas próximas requisições. Não é necessário reconstruir imagens
nem lembrar outra porta.

Os atalhos principais são:

| Comando | Resultado |
| --- | --- |
| `make dev` | Inicia/recria o ambiente com hot reload |
| `make dev-status` | Mostra o estado dos serviços locais |
| `make dev-logs` | Acompanha os logs da aplicação |
| `make dev-stop` | Para o ambiente sem remover os volumes |
| `make db-seed` | Executa novamente os seeders locais idempotentes |
| `make frontend-rebuild` | Recompila o frontend e publica o build pelo Nginx |
| `make backend-rebuild` | Recompila somente o backend |
| `make nginx-rebuild` | Recompila e recria o Nginx |
| `make app-rebuild` | Recompila backend e frontend/Nginx |
| `make frontend-check` | Executa validação e testes do frontend |
| `make backend-check-fast` | Executa testes e formatação do backend |
| `make backend-check` | Executa validação e testes do backend |
| `make check` | Executa as validações completas de backend e frontend |

Os comandos de rebuild publicam a versão compilada, sem hot reload, e iniciam
as dependências necessárias se o stack estiver parado. Para voltar ao
desenvolvimento automático depois de uma validação, execute `make dev`.

Depois de alterar o frontend, execute primeiro `make frontend-check`. Com a
validação aprovada, publique novamente os arquivos no Nginx com
`make nginx-rebuild` para que as mudanças apareçam no navegador:

```sh
make frontend-check
make nginx-rebuild
```

Também reconstrua quando mudar dependências, Dockerfiles, configuração do Nginx
ou o ambiente. Para mudanças apenas no código PHP, deixe `make dev` executando.
Para consultar todos os atalhos, use `make help`.

## Configuração

O arquivo `.env` da raiz contém as configurações compartilhadas pelo Compose e
não deve ser enviado ao repositório. `backend/.env.example` é o modelo.

- `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`: banco PostgreSQL;
- `APP_KEY`: chave criptográfica gerada pelo Laravel;
- `APP_URL`: URL pública ou local da API;
- `FRONTEND_ORIGINS`: origens exatas do frontend, separadas por vírgula;
- `WEB_PORT`: porta local do Nginx, padrão `5173`;
- `DB_EXPOSE_PORT`: porta local do PostgreSQL, padrão `5432`.

O CORS aceita somente as origens configuradas em `FRONTEND_ORIGINS`. Recrie o
backend com `docker compose up -d backend` após alterar o `.env`.

## Implantação

O mesmo `compose.yaml` e as mesmas imagens são usados localmente e na
implantação; cada instalação configura seu próprio `.env` e seus próprios
volumes. Para produção, use `APP_ENV=production`, `APP_DEBUG=false`, uma
`APP_KEY` persistente, credenciais fortes e `SESSION_SECURE_COOKIE=true`.

O Nginx escuta apenas no loopback e **não configura HTTPS por si só**. Antes de
qualquer publicação, defina hospedagem, domínio, terminação e renovação TLS,
proxies confiáveis no Laravel, segredos, backup e restauração, monitoramento,
política de acesso, recuperação de senha, MFA e avaliação de segurança e
privacidade apropriada aos dados de pacientes. Não exponha a configuração HTTP
atual diretamente na internet.

## Autenticação

O login usa cookie de sessão e token CSRF na mesma origem. A API de pacientes
requer uma conta médica ativa. Cada médico consulta, cria, altera e exclui
somente os próprios pacientes; não há perfis de acesso. Requisições sem sessão retornam `401`; contas inativas ou
sem médico vinculado recebem `403` em sessões existentes.

O cadastro vincula o paciente ao médico autenticado; pacientes antigos sem
médico não aparecem na API. Nos ambientes `local` e
`testing`, o seeder cria uma conta médica ativa somente para desenvolvimento.

Para administrar usuários existentes, execute novamente `php artisan
user:manage email@exemplo.com` no serviço backend e escolha a ação interativa.
Redefinir a senha ativa a conta; desativação e redefinição encerram sessões
armazenadas no banco. O endpoint `GET /api/v1/auth/csrf` fornece o token para
requisições de alteração no cabeçalho `X-CSRF-TOKEN`; clientes devem manter o
cookie de sessão e usar o `csrf_token` retornado após o login, pois o token é
renovado. O frontend e a API usam a mesma origem do Nginx.

## Estrutura do repositório

```text
.
├── backend/           API Laravel e testes PHP
├── frontend/          Interface Vue, testes e ferramentas de qualidade
├── .devcontainer/     Ambiente VS Code sobre o Compose
├── compose.yaml       Orquestração de produção/local compilado
├── compose.dev.yaml   Override do ambiente com hot reload
├── Makefile           Atalhos de desenvolvimento, rebuild e validação
├── Dockerfile.backend Imagem PHP-FPM da API
└── Dockerfile.frontend Build da interface e imagem Nginx
```

- [`backend/`](backend/) contém os módulos, migrations, seeders e documentação
  da API.
- [`frontend/`](frontend/) contém componentes Vue, estilos, testes e regras de
  qualidade.
- [`Makefile`](Makefile) reúne os comandos curtos para desenvolver, recompilar
  e validar.
- [`backend/routes/api.php`](backend/routes/api.php) registra os recursos
  públicos sob o prefixo versionado `/api/v1`.
- [`backend/app/Modules/`](backend/app/Modules/) agrupa funcionalidades por
  capacidade.
- [`compose.yaml`](compose.yaml) declara PostgreSQL, backend e Nginx.

O backend é uma aplicação modular implantável como um único processo. Funcionalidades
devem ficar em seus próprios módulos, mantendo separação entre entrada HTTP,
regras de aplicação/domínio e infraestrutura. Novas rotas públicas devem
preservar os contratos das versões existentes.

## API v1

| Método | Caminho | Resposta |
| --- | --- | --- |
| `GET` | `/api/v1/health` | `200`, `{"status":"ok"}` |
| `GET` | `/api/v1/pacients` | `200`, pacientes paginados |
| `POST` | `/api/v1/pacients` | `201`, paciente cadastrado |
| `GET` | `/api/v1/pacients/{id}` | `200`, paciente |
| `PUT`/`PATCH` | `/api/v1/pacients/{id}` | `200`, paciente atualizado |
| `DELETE` | `/api/v1/pacients/{id}` | `204`, sem conteúdo |
| `GET` | `/api/v1/pacient-tipos` | `200`, categorias e opções ativas |
| `GET`/`POST` | `/api/v1/patients/{id}/tipo-avaliacoes` | `200`/`201`, histórico ou nova avaliação |
| `POST` | `/api/v1/patients/{id}/tipo-avaliacoes/{avaliacao}/correcoes` | `200`, nova revisão |
| `GET` | `/api/v1/dashboard` | `200`, total, ranking por tipo e pacientes paginados |

```sh
curl http://localhost:5173/api/v1/health
```

O endpoint de saúde é uma verificação de liveness: confirma que o processo
HTTP responde, mas não testa o banco nem outras dependências. Os contratos,
campos e exemplos completos do recurso Paciente estão em
[`backend/docs/pacient.md`](backend/docs/pacient.md).

O dashboard consulta somente os pacientes do médico autenticado e é organizado
em distribuições por categoria de tipo, ranking de opções e lista de pacientes.
Somente a combinação vigente de cada paciente entra nas métricas; correções
permanecem no histórico sem duplicar a evolução.

As listagens de pacientes aceitam os parâmetros `page`, `per_page` e filtros
estruturados por categoria de tipo. A página inicial é 1, o tamanho padrão é 20 e o máximo é 100 itens por página. A
resposta inclui os pacientes em `data` e os metadados do paginator, como
`current_page`, `per_page`, `total` e `last_page`. O dashboard não retorna uma
listagem paginada: aplica os filtros diretamente a `total` e
`ranking_por_tipo`.

Novas rotas e operações devem seguir as convenções de
[`backend/AGENTS.md`](backend/AGENTS.md) e ser cobertas por testes HTTP.

## Testes e validação

Para validar todo o projeto sem instalar PHP ou Node no host:

```sh
make check
```

As verificações podem ser executadas separadamente com `make backend-check` e
`make frontend-check`. Com as ferramentas locais e dependências instaladas:

```sh
cd backend && composer test
cd ../frontend && npm run check && npm run build
```

Para executar somente o backend em uma imagem isolada com SQLite:

```sh
make backend-check
```

Com `make dev` ativo, as verificações reaproveitam o container e as dependências
do backend. Sem o ambiente ativo, o mesmo comando cria automaticamente um
container descartável. Durante uma alteração iterativa, use o caminho mais
rápido:

```sh
make backend-check-fast
```

Antes de concluir a alteração, execute `make backend-check` para incluir
análise estática, PHP Mess Detector e validação da documentação OpenAPI. Os
checks geram uma chave e um banco SQLite descartáveis, sem usar o banco da
aplicação.

Pull requests executam automaticamente a pipeline `.github/workflows/pr-quality.yml`.
Ela roda em paralelo os testes e validadores de qualidade do backend, além do
check completo e do build de produção do frontend.

## Dev container

Crie o `.env` da raiz, abra o repositório no VS Code e selecione
**Dev Containers: Rebuild and Reopen in Container**. O terminal do dev container
abre na raiz do workspace e pode controlar o backend e o frontend. Nesse
terminal, use `make dev` para iniciar o stack de hot reload.

```sh
cd backend
php artisan --version
php artisan test
```
