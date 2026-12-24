# Entidade Paciente

A funcionalidade Paciente pertence ao módulo `app/Modules/Pacient`. O controller e
as requisições validadas ficam na camada HTTP; o modelo Eloquent representa a
persistência por meio da classe `Pacient`. A rota é registrada em `routes/api.php`
sob a versão `v1`.

## Dados

| Campo | Tipo | Regras |
| --- | --- | --- |
| `id` | inteiro | Identificador gerado pelo banco |
| `name` | texto | Obrigatório no cadastro, até 255 caracteres |
| `age` | inteiro | Obrigatório no cadastro, de 0 a 150 anos |
| `observation` | texto ou nulo | Opcional |
| `tipo` | valor de entidade | Obrigatório no cadastro: `um`, `dois`, `tres` ou `quatro` (Um, Dois, Três, Quatro) |
| `created_at`, `updated_at` | data/hora | Gerenciados pelo Laravel |

A tabela `pacients` é criada pela migration
`database/migrations/2026_12_14_000000_create_pacients_table.php`. A migration
`2026_12_22_000000_create_pacient_tipos_and_link_pacients.php` cria a entidade
persistida `pacient_tipos` com valor, rótulo e peso, além da FK obrigatória
`pacient_tipo_id`. A API mantém o contrato string `tipo`; a FK e a entidade
relacionada não são expostas no JSON. O factory gera pacientes para testes, e
os seeders criam os quatro tipos e cinquenta pacientes idempotentemente.
Enquanto a aplicação não está em produção, aplique essa estrutura recriando o
banco com `php artisan migrate:fresh --seed`.

## Rotas da API v1

Todas as rotas abaixo usam JSON e exigem uma sessão autenticada de conta médica
ativa. Cada médico lista e gerencia somente os próprios pacientes: o cadastro
vincula o paciente ao médico autenticado (`doctor_id` não é aceito no payload)
e pacientes de outros médicos ou sem médico retornam `404`.
O prefixo `/api` é aplicado automaticamente pelo Laravel. Sem sessão a
resposta é `401`; para conta inativa ou sem médico, `403`. Operações de
alteração exigem token CSRF.

| Método | Caminho | Ação | Resposta |
| --- | --- | --- | --- |
| `GET` | `/api/v1/pacients` | Lista os pacientes em ordem de ID | `200 OK`, envelope paginado |
| `POST` | `/api/v1/pacients` | Cadastra um paciente | `201 Created`, objeto |
| `GET` | `/api/v1/pacients/{id}` | Consulta um paciente | `200 OK`, objeto |
| `PUT`, `PATCH` | `/api/v1/pacients/{id}` | Atualiza os campos enviados | `200 OK`, objeto atualizado |
| `DELETE` | `/api/v1/pacients/{id}` | Remove um paciente | `204 No Content` |

Após obter `GET /api/v1/auth/csrf`, envie o token no cabeçalho `X-CSRF-TOKEN`
ao iniciar a sessão por `POST /api/v1/auth/login` e nas alterações posteriores.
Após o login, use o novo `csrf_token` retornado na resposta. O cliente deve
conservar o cookie de sessão. Consulte o README da raiz para
criação de contas e configuração.

O objeto retornado contém `id`, `name`, `age`, `observation`, `tipo`, `created_at` e
`updated_at`. `observation` pode ser omitido ou enviado como `null`. Em
atualizações, somente os campos enviados são alterados; um campo `observation`
explicitamente `null` limpa a observação. Campos desconhecidos não são
persistidos.

Dados inválidos retornam `422 Unprocessable Entity` com detalhes por campo.
Um paciente inexistente retorna `404 Not Found`.

`GET /api/v1/pacients` aceita os parâmetros de query `page` (inteiro maior que
zero), `per_page` (inteiro entre 1 e 100), `name` (texto de até 255 caracteres)
e um ou mais parâmetros `tipo` (`um`, `dois`, `tres` ou `quatro`). O valor padrão é a página 1 com 10
itens; um `per_page` válido enviado pelo cliente prevalece sobre esse padrão.
`name` realiza uma busca parcial, sem diferenciar maiúsculas e minúsculas de
acordo com a collation do banco, e cada `tipo` realiza comparação exata.
Para selecionar vários tipos, use parâmetros de lista, por exemplo
`tipo[]=um&tipo[]=quatro`. Um único `tipo=um` continua aceito. Os filtros
podem ser combinados e são aplicados antes da paginação. Os pacientes ficam em
`data`; o envelope também informa `current_page`, `per_page`, `total`,
`last_page` e links de navegação.

## Dashboard

`GET /api/v1/dashboard` retorna, para o médico autenticado: `total` de pacientes,
`ranking_por_tipo` (os quatro tipos ordenados por quantidade de pacientes, com
desempate pelo tipo maior, cada item com `tipo`, `label`, `total` e `posicao`) e
`pacientes` (envelope paginado com os pacientes ordenados do tipo Quatro ao Um
e, em seguida, por nome). Os parâmetros `page`, `per_page`, `name` e um ou mais `tipo`
seguem as mesmas regras da listagem, com padrão de 20 itens por página. Quando
há filtros, `total`, `ranking_por_tipo` e `pacientes` consideram apenas os
pacientes que atendem aos filtros; paginação continua a afetar somente o
conteúdo de `pacientes.data`.

## Testes

Os testes de integração estão em `tests/Feature/PacientTest.php` e usam SQLite
em memória. Execute `php artisan test --filter=PacientTest`; o dashboard é coberto por
`tests/Feature/DashboardTest.php`.
