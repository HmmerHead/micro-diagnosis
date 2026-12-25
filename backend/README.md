# Backend

Este diretório contém a API HTTP do Micro Diagnosis. A aplicação usa Laravel 13,
PHP 8.3+ e PostgreSQL em execução. As funcionalidades são organizadas em módulos
dentro de `app/Modules`.

## Responsabilidades

- `routes/api.php`: expõe a API pública sob `/api/v1`;
- `app/Modules/Health/`: endpoint de liveness;
- `app/Modules/Pacient/`: CRUD de pacientes;
- `database/migrations/`: estrutura do banco;
- `database/factories/` e `database/seeders/`: dados de teste e exemplos;
- `tests/Feature/`: testes de integração HTTP;
- `docs/pacient.md`: contrato detalhado do recurso Paciente.

Em `local` e `testing`, `DatabaseSeeder` cria a conta
`medico@example.com` antes de executar o seeder de pacientes. O médico recebe
50 registros de demonstração vinculados pelo `doctor_id`, três categorias
(`Flora`, `Candidiase` e `Célula`), oito opções e uma avaliação inicial por
paciente. A execução repetida
atualiza os mesmos nomes de exemplo, sem duplicá-los; pacientes reais
vinculados ao médico não são removidos. Os seeders de demonstração não
executam em `production`.

## Requisitos

- PHP 8.3 ou superior;
- Composer 2;
- extensões PHP exigidas pelo Laravel;
- `pdo_pgsql` para PostgreSQL;
- `pdo_sqlite` para os testes;
- PostgreSQL acessível pela configuração da aplicação.

## Execução local

Na raiz do repositório, a forma recomendada é usar Docker Compose:

```sh
make dev
```

A configuração inicial da chave, banco e conta está no README da raiz.
O backend fica disponível através do Nginx em <http://localhost:5173/api/v1>.
O modo de desenvolvimento monta `backend/` no container, portanto mudanças PHP
são lidas nas próximas requisições sem rebuild. Recompile a imagem somente após
alterar dependências, o Dockerfile ou o ambiente:

```sh
make backend-rebuild
```

Para validar o backend sem instalar PHP ou Composer no host:

```sh
make backend-check
```

Para verificar o estado dos serviços, executar os seeders locais ou validar
backend e frontend em conjunto:

```sh
make dev-status
make db-seed
make check
```

Para executar sem Compose, instale as dependências e configure o banco diretamente:

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

Quando executado fora do Compose, altere `DB_HOST` para o endereço do PostgreSQL
alcançável pelo host. Não reutilize em produção a senha do arquivo de exemplo.

## Endpoints principais

| Método | Caminho | Comportamento |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Retorna `200` e `{"status":"ok"}` |
| `GET` | `/api/v1/pacients` | Lista pacientes |
| `POST` | `/api/v1/pacients` | Cria paciente |
| `GET` | `/api/v1/pacients/{id}` | Consulta paciente |
| `PUT`/`PATCH` | `/api/v1/pacients/{id}` | Atualiza paciente |
| `DELETE` | `/api/v1/pacients/{id}` | Remove paciente |
| `GET` | `/api/v1/pacient-tipos` | Configuração dinâmica de tipos/opções |
| `GET`/`POST` | `/api/v1/patients/{id}/tipo-avaliacoes` | Lista ou cria avaliações |
| `POST` | `/api/v1/patients/{id}/tipo-avaliacoes/{avaliacao}/correcoes` | Corrige uma avaliação |
| `GET` | `/api/v1/dashboard` | Resumo das combinações vigentes |

Os endpoints de pacientes exigem sessão de conta médica ativa e cada médico
acessa somente os próprios pacientes (o cadastro os vincula ao médico logado).
`GET /api/v1/dashboard` retorna o total, o ranking dos tipos e uma lista
paginada de pacientes, agrupando opções pela categoria vigente. As listagens
de pacientes aceitam `page` e `per_page`, com valores padrão 1 e 20,
respectivamente, e máximo de 100 itens por página. O login e o logout utilizam
token CSRF e cookie na mesma origem. Consulte o README da raiz para
configuração, gestão de contas e cuidados de implantação.

O health check é um teste de liveness e não verifica PostgreSQL ou outras
dependências. Consulte [`docs/pacient.md`](docs/pacient.md) para validações,
respostas e exemplos completos.

## Documentação da API

A documentação pública é gerada pelo Dedoc Scramble:

- interface: <http://localhost:5173/docs/api>;
- especificação: <http://localhost:5173/docs/api.json>.

A configuração em `config/scramble.php` limita a documentação a `/api/v1`.
Mantenha `operationId` estáveis e use os grupos existentes ao adicionar rotas.

## Configuração e CORS

As configurações vêm do `.env`. O arquivo `.env.example` inclui PostgreSQL,
cache, sessão, fila e origens permitidas.

`FRONTEND_ORIGINS` aceita uma lista separada por vírgulas de origens exatas,
incluindo esquema e porta:

```dotenv
FRONTEND_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
```

O CORS não aceita credenciais entre origens por padrão. Reinicie o backend após
alterar o ambiente. Para produção, use `APP_ENV=production`, `APP_DEBUG=false`,
`APP_KEY` seguro, `APP_URL` público, credenciais próprias e origens restritas.

## Testes

```sh
php artisan test
php artisan test --filter=HealthTest
php artisan test --filter=PacientTest
```

Os testes são isolados com SQLite em memória, independentemente do PostgreSQL
configurado para a aplicação.

## Qualidade

```sh
composer test
composer format:test
composer analyse
composer phpmd
php artisan scramble:analyze
```

- Laravel Pint aplica o estilo PHP configurado em `pint.json`;
- Larastan/PHPStan verifica tipos em `app/`, `routes/` e `database/`;
- PHPMD verifica tamanho, complexidade, design e código não utilizado;
- Scramble valida a geração da documentação OpenAPI.

Para corrigir o formato:

```sh
composer format
```

Não desative regras ou baselines para esconder falhas. Corrija a causa do
diagnóstico e mantenha os módulos coerentes e pouco acoplados.

## Arquitetura e convenções

Leia [`AGENTS.md`](AGENTS.md) antes de criar módulos ou endpoints. Em geral:

- mantenha cada capacidade em seu próprio diretório em `app/Modules`;
- use Form Requests para regras de entrada;
- preserve os contratos das versões existentes;
- cubra rotas novas ou alteradas com testes;
- documente operações e grupos na API;
- faça módulos colaborarem por contratos explícitos, não por detalhes internos;
- não coloque regras de negócio em controllers ou classes utilitárias genéricas.
