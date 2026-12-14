# Entidade Pessoa

A funcionalidade Pessoa pertence ao módulo `app/Modules/Person`. O controller e
as requisições validadas ficam na camada HTTP; o modelo Eloquent representa a
persistência. A rota é registrada em `routes/api.php` sob a versão `v1`.

## Dados

| Campo | Tipo | Regras |
| --- | --- | --- |
| `id` | inteiro | Identificador gerado pelo banco |
| `name` | texto | Obrigatório no cadastro, até 255 caracteres |
| `age` | inteiro | Obrigatório no cadastro, de 0 a 150 anos |
| `observation` | texto ou nulo | Opcional |
| `created_at`, `updated_at` | data/hora | Gerenciados pelo Laravel |

A tabela `people` é criada pela migration
`database/migrations/2026_12_14_000000_create_people_table.php`. O factory
gera pessoas para testes e o `PersonSeeder`, chamado pelo `DatabaseSeeder`,
inclui três exemplos. Execute `php artisan migrate --seed` para criar o esquema
e carregar os dados.

## Rotas da API v1

Todas as rotas abaixo são públicas e usam JSON. O prefixo `/api` é aplicado
automaticamente pelo Laravel.

| Método | Caminho | Ação | Resposta |
| --- | --- | --- | --- |
| `GET` | `/api/v1/people` | Lista as pessoas em ordem de ID | `200 OK`, array |
| `POST` | `/api/v1/people` | Cadastra uma pessoa | `201 Created`, objeto |
| `GET` | `/api/v1/people/{id}` | Consulta uma pessoa | `200 OK`, objeto |
| `PUT`, `PATCH` | `/api/v1/people/{id}` | Atualiza os campos enviados | `200 OK`, objeto atualizado |
| `DELETE` | `/api/v1/people/{id}` | Remove uma pessoa | `204 No Content` |

Exemplo de cadastro:

```sh
curl -X POST http://localhost:8000/api/v1/people \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d '{"name":"Ana Souza","age":34,"observation":"Retorno agendado."}'
```

O objeto retornado contém `id`, `name`, `age`, `observation`, `created_at` e
`updated_at`. `observation` pode ser omitido ou enviado como `null`. Em
atualizações, somente os campos enviados são alterados; um campo `observation`
explicitamente `null` limpa a observação. Campos desconhecidos não são
persistidos.

Dados inválidos retornam `422 Unprocessable Entity` com detalhes por campo.
Uma pessoa inexistente retorna `404 Not Found`.

## Testes

Os testes de integração estão em `tests/Feature/PersonTest.php` e usam SQLite
em memória. Execute `php artisan test --filter=PersonTest`.
