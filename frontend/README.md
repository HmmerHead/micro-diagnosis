# Frontend

Este diretório contém a interface web do Micro Diagnosis. A aplicação usa Vue 3,
TypeScript e Vite e é executada independentemente da API Laravel.

## Requisitos

Use npm e Node.js compatível com a versão configurada pelo projeto. A imagem
Docker usa Node 24 Alpine. O Vite aceita os seguintes modos principais:

- 22.22.2 ou superior na linha 22;
- 24.15.0 ou superior na linha 24;
- Node 26 ou superior.

## Instalação e execução

Pela raiz do projeto, execute:

```sh
make dev
```

Abra <http://localhost:5173> e mantenha os containers em execução. A URL é única
para frontend e API:

- o Nginx encaminha as páginas ao serviço Vite;
- o Vite observa os arquivos de `frontend/` e aplica HMR ao salvar;
- o Nginx encaminha `/api` diretamente ao backend Laravel.

Não execute outro servidor Vite nem use outra porta. As dependências são
instaladas dentro do container ao iniciar o serviço.

Para acompanhar o processo:

```sh
make dev-logs
```

Para parar a pilha sem apagar banco ou uploads:

```sh
make dev-stop
```

### Rebuild de validação

Depois de qualquer alteração no frontend, valide-a antes de publicar novamente
os arquivos:

```sh
make frontend-check
make nginx-rebuild
```

O segundo comando recompila o frontend e recria o Nginx com o bundle de
produção em <http://localhost:5173>. Ele deve ser executado mesmo para mudanças
em componentes e estilos de `src/`, pois apenas salvar ou validar os arquivos
não atualiza os arquivos servidos pelo Nginx. Execute `make dev` novamente para
reativar o hot reload.

## Estrutura

```text
src/
├── App.vue          Composição principal da aplicação
├── main.ts          Inicialização e montagem do Vue
├── components/      Componentes de interface
├── styles/          Tokens globais e estilos por componente
├── tests/           Testes unitários e de componente
└── env.d.ts         Tipos do ambiente Vite
docs/
└── estilos.md       Convenções visuais e temas
```

- `src/components/LoginForm.vue`: interface visual de login;
- `src/components/ThemeSelector.vue`: seletor de tema claro/escuro;
- `src/components/DashboardPanel.vue`: orquestra os estados e os cartões do dashboard;
- `src/components/DashboardTypeDistribution.vue`: distribuições por categoria de tipo;
- `src/components/DashboardRanking.vue`: ranking agrupado de opções;
- `src/components/EvaluationHistoryList.vue`: histórico de avaliações e ações de correção e versões;
- `src/components/EvaluationRevision.vue`: apresentação compartilhada das versões de avaliação;
- `src/components/PaginationControls.vue`: navegação entre páginas;
- `src/components/PaginationFeedback.vue`: carregamento, falhas e repetição de paginação;
- `src/components/DonutChart.vue`: gráfico circular genérico com legenda acessível;
- `src/styles/tokens.css`: tokens compartilhados e temas;
- `vite.config.ts`: configuração de Vite e Vitest;
- `package.json`: scripts e dependências.

A tela permite login e logout de contas existentes. Após o login, oferece
dashboard e gerenciamento de pacientes. O dashboard apresenta filtros acima dos
cartões independentes de ranking e distribuição, responsivos e compatíveis com
os temas claro e escuro.

As listagens paginadas da gestão de pacientes mantêm a página atual visível
enquanto buscam outra. Falhas de paginação exibem um aviso acessível com ação
para repetir a mesma página, sem limpar os dados já carregados.

O cadastro busca tipos e opções da API e monta as combinações dinamicamente.
A observação geral do paciente é separada da observação de cada avaliação. A
interface também permite registrar novas avaliações, corrigir uma avaliação
com motivo e consultar sua linha do tempo sem duplicar eventos clínicos.

A área de pacientes tem telas internas para listagem, cadastro, central do
paciente, edição, avaliação e histórico. A lista mantém os filtros e a página
ao voltar; a central reúne as ações do paciente. A exclusão está disponível
na lista e na central, sempre com confirmação. As telas não alteram a URL.

`DashboardSection` fornece a estrutura reutilizável de um cartão. `DonutChart`
aceita uma lista de segmentos com rótulo, valor e cor, normaliza valores
negativos para zero e apresenta o mesmo conteúdo em uma legenda textual para
não depender apenas da percepção visual.

## Integração com a API

O frontend usa `/api/v1` na mesma origem, com cookie de sessão e token CSRF.
No modo de desenvolvimento, o Nginx recebe todas as chamadas. Ele encaminha
`/api` ao PHP-FPM e o restante ao Vite; o mesmo proxy também encaminha a conexão
WebSocket usada pelo HMR. No modo compilado, o Nginx serve diretamente os
arquivos de `dist/`.

## Comandos

| Comando                | Objetivo                                              |
| ---------------------- | ----------------------------------------------------- |
| `npm run dev`          | Inicia o servidor de desenvolvimento                  |
| `npm run preview`      | Serve localmente o build de produção                  |
| `npm run build`        | Executa typecheck e gera o build                      |
| `npm run typecheck`    | Verifica TypeScript e templates Vue                   |
| `npm run lint`         | Executa Oxlint                                        |
| `npm run lint:fix`     | Aplica correções disponíveis do Oxlint                |
| `npm run format`       | Formata o workspace com Biome                         |
| `npm run format:check` | Verifica formatação sem alterar arquivos              |
| `npm run stylelint`    | Valida CSS                                            |
| `npm run knip`         | Busca arquivos, exports e dependências não utilizados |
| `npm run deps:check`   | Valida limites arquiteturais e módulos circulares     |
| `npm run deps:graph`   | Gera `dependency-graph.dot`                           |
| `npm test`             | Executa os testes uma vez                             |
| `npm run test:watch`   | Executa os testes em modo interativo                  |
| `npm run check`        | Executa o gate completo de qualidade                  |

## Ferramentas de qualidade

- **vue-tsc**: TypeScript e templates Vue;
- **Oxlint**: JavaScript e TypeScript;
- **Biome**: formatação e organização de imports;
- **Stylelint**: CSS;
- **Knip**: código e dependências não utilizados;
- **Dependency Cruiser**: limites arquiteturais e dependências circulares;
- **Vitest + Vue Test Utils**: testes de componentes.

Antes de entregar uma alteração:

```sh
npm run check
npm run build
```

Ao usar o ambiente local do repositório, conclua com a validação e a publicação
pelo Nginx, executados a partir da raiz:

```sh
make frontend-check
make nginx-rebuild
```

Não duplique ferramentas de formatação ou ocultem regras falhando globalmente.
Corrija a causa da falha e preserve a arquitetura configurada.

## Estilos e temas

Leia [`docs/estilos.md`](docs/estilos.md) antes de alterar a interface. Os temas
usam variáveis CSS nativas em `src/styles/tokens.css` e `data-theme` no elemento
`html`. A preferência é salva no armazenamento local do navegador.

Novos componentes devem ter estilos separados em `src/styles/` e tokens próprios
somente quando representarem valores realmente específicos do componente.
Verifique contraste, foco visível, temas claro/escuro e telas estreitas.

Os usuários de VS Code podem usar **Tasks: Run Task**. As tasks versionadas na
raiz incluem `Dev: iniciar`, `Dev: parar`, `Dev: logs`, além das opções de
rebuild e validação de cada serviço.
