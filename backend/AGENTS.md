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
- Rotas públicas são documentadas com Dedoc Scramble. Adicione
  `Dedoc\Scramble\Attributes\Group` na classe do controller com o nome da
  capacidade; use `Endpoint` em cada método com `operationId`, título e
  descrição quando o comportamento não estiver claro. Use `Response` para
  códigos ou conteúdos que não possam ser inferidos pelo tipo de retorno.
- Regras de entrada devem continuar em Form Requests dedicadas. Descreva os
  campos e suas regras por meio de PHPDoc/Form Request; não duplique o
  contrato em comentários de controller. Preserve nomes estáveis de
  `operationId` e não reutilize um identificador em outra operação.
- A documentação pública fica limitada a `/api/v1` pela configuração
  `config/scramble.php`. Em produção ela é protegida pelo gate
  `viewApiDocs`; no ambiente local a rota e a especificação ficam disponíveis
  em `/docs/api` e `/docs/api.json`.
- Ao criar ou alterar rotas, adicione ou atualize testes que verifiquem o
  contrato HTTP e a presença dos novos caminhos/códigos na especificação
  OpenAPI. Execute `php artisan test` e `php artisan scramble:analyze`.
- O endpoint `/api/v1/health` é um teste de liveness; não verifica banco de
  dados nem disponibilidade de dependências.
- O CORS é configurado por origens explícitas; `FRONTEND_ORIGINS` aceita uma
  lista separada por vírgulas. Não introduza credenciais ou origens permissivas
  por padrão.

## Desenvolvimento e validação

Na raiz do repositório, `make dev` fornece backend, frontend e PostgreSQL. O
código PHP fica montado no container e é lido sem rebuild. Execute
`make backend-rebuild` ao alterar dependências, Dockerfile ou configuração, e
`make backend-check` antes de concluir. Para uma alteração que também afeta o
frontend, use `make check`; `make dev-status` confirma o estado do stack e
`make db-seed` reexecuta os seeders idempotentes. Os comandos abaixo também podem ser
executados localmente a partir deste diretório:

```sh
composer install
php artisan test
composer format:test
composer analyse
composer phpmd
php artisan scramble:analyze
```

## Qualidade de código

O backend usa três verificações versionadas:

- **Laravel Pint** usa `pint.json` e o preset `laravel` para aplicar o estilo
  PHP do projeto. Execute `composer format` para corrigir e
  `composer format:test` para verificar sem alterar arquivos.
- **Larastan/PHPStan** usa `phpstan.neon`, nível 6 e cobre `app/`, `routes/`
  e `database/`. Execute `composer analyse`. Não use suppressões ou baselines
  para esconder erros; corrija o tipo ou a implementação. Use tipos genéricos
  explícitos em factories, coleções e contratos Laravel quando o PHPStan exigir.
- **PHPMD** usa `phpmd.xml` com regras de tamanho/código complexo, design,
  nomeação e código não utilizado. Execute `composer phpmd`. Mantenha métodos
  pequenos e coesos, removendo parâmetros ou código morto em vez de
  suprimir findings. Exceções às regras só devem ser justificadas no arquivo
  de configuração ou por convenções legítimas do framework.
- Antes de entregar uma alteração no backend, execute os testes e as quatro
  verificações acima. Não altere os resultados de qualidade apenas para
  passar a validação; o objetivo é preservar tipos, previsibilidade e baixo
  acoplamento.

O README deste diretório documenta requisitos, configuração local e execução
do serviço. O README da raiz documenta a API e o ambiente Docker compartilhado.
