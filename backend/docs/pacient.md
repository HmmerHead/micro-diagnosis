# Pacientes e avaliações

As funcionalidades pertencem ao módulo `app/Modules/Pacient`. O cadastro do
paciente, a configuração de tipos, as avaliações e suas correções usam
controllers, Form Requests e serviços próprios. As rotas ficam em
`routes/api.php` sob `/api/v1`.

## Paciente

| Campo | Tipo | Regra |
| --- | --- | --- |
| `id` | inteiro | Identificador do banco |
| `name` | texto | Obrigatório, até 255 caracteres |
| `age` | inteiro | Obrigatório, de 0 a 150 |
| `observation` | texto ou nulo | Observação geral do paciente |
| `tipo_avaliacao_atual` | objeto ou nulo | Última avaliação vigente |
| `created_at`, `updated_at` | data/hora | Gerenciados pelo Laravel |

Ao criar um paciente, o payload também inclui uma avaliação inicial. Atualizar
o paciente altera somente os dados cadastrais e a observação geral; não cria uma
avaliação.

## Tipos e opções

`PacientTipo` representa uma categoria e `PacientTipoOpcao` representa uma
escolha. Os valores não são enums no PHP ou no banco. Cada avaliação exige uma
opção para cada tipo ativo.

Dados iniciais:

- Flora: `1`, `2`, `3`;
- Candidiase: `Sim`, `Não`;
- Célula: `Superficial`, `Intermediária`, `Profunda`.

O frontend obtém essa configuração por `GET /api/v1/pacient-tipos`. Códigos são
estáveis (`tipo_a`, `sim`, `superficial`) e rótulos podem mudar futuramente.

## Avaliações e correções

Uma avaliação representa um evento distinto. Cada avaliação possui revisões
imutáveis:

- a primeira revisão é criada junto com a avaliação;
- uma correção cria a próxima revisão da mesma avaliação;
- a revisão anterior não é editada nem removida;
- a linha do tempo usa a revisão mais recente;
- as revisões anteriores continuam disponíveis para auditoria.

Cada revisão contém data, observação específica, autor, combinação completa e
snapshots de códigos/rótulos. Portanto, alterar uma definição de tipo ou opção
não muda o que foi registrado anteriormente.

`POST /patients/{id}/tipo-avaliacoes` exige:

```json
{
  "evaluated_at": "2026-01-10",
  "observation": "Observação desta avaliação",
  "tipos": [
    { "tipo": "tipo_a", "opcao": "1" },
    { "tipo": "tipo_b", "opcao": "sim" },
    { "tipo": "tipo_c", "opcao": "superficial" }
  ]
}
```

Uma correção usa
`POST /patients/{id}/tipo-avaliacoes/{avaliacao}/correcoes`, recebe a
combinação completa e exige `correction_reason`. Uma correção sem alteração é
rejeitada com `422`; ela não cria outra avaliação na evolução.

## Rotas

| Método | Caminho | Ação |
| --- | --- | --- |
| `GET` | `/api/v1/pacient-tipos` | Lista categorias/opções ativas |
| `GET` | `/api/v1/pacients` | Lista pacientes paginados |
| `POST` | `/api/v1/pacients` | Cria paciente e avaliação inicial |
| `GET` | `/api/v1/pacients/{id}` | Consulta paciente |
| `PATCH` | `/api/v1/pacients/{id}` | Altera cadastro/observação geral |
| `DELETE` | `/api/v1/pacients/{id}` | Remove paciente |
| `GET` | `/api/v1/patients/{id}/tipo-avaliacoes` | Lista avaliações |
| `POST` | `/api/v1/patients/{id}/tipo-avaliacoes` | Cria avaliação |
| `GET` | `/api/v1/patients/{id}/tipo-avaliacoes/{avaliacao}` | Detalha avaliação e revisões |
| `POST` | `/api/v1/patients/{id}/tipo-avaliacoes/{avaliacao}/correcoes` | Corrige avaliação |
| `GET` | `/api/v1/dashboard` | Métricas da combinação vigente |

Todas exigem sessão autenticada e respeitam o vínculo do médico. Recursos de
outro médico retornam `404`.

## Filtros e dashboard

A listagem de pacientes aceita `page`, `per_page`, `name` e filtros estruturados
por tipo. O dashboard aceita `name` e filtros estruturados, sem paginação, por
exemplo:

```text
tipos[tipo_a][]=1&tipos[tipo_a][]=2
```

Filtros são aplicados à revisão vigente da última avaliação de cada paciente.
O dashboard retorna somente `total` e `ranking_por_tipo`, agrupado por categoria,
com a distribuição de opções. Correções e avaliações antigas não são contadas
mais de uma vez.

## Banco e seed

A migration
`2026_12_22_000000_create_pacient_tipos_and_link_pacients.php` cria toda a
estrutura de tipos, opções, avaliações, revisões e snapshots. Como a aplicação
ainda não está em produção, aplique com:

```sh
php artisan migrate:fresh --seed
```

O seeder cria três tipos, oito opções e 50 pacientes com uma avaliação inicial,
sem duplicá-los ao repetir a execução.

## Testes

Execute:

```sh
php artisan test
make backend-check
```

Os testes cobrem paciente, configuração dinâmica, avaliações, correções,
snapshots, filtros, dashboard, seeders, autorização e OpenAPI.
