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

Pela raiz do repositório:

```sh
docker compose up -d --build
```

Ou diretamente neste diretório:

```sh
npm ci
npm run dev
```

O Nginx serve o frontend compilado em <http://localhost:5173>. Após mudanças
no código, execute `docker compose up -d --build nginx` para gerar uma nova
imagem. Para executar o Vite separadamente com atualização automática:

```sh
npm run dev -- --host 0.0.0.0
```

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
- `src/styles/tokens.css`: tokens compartilhados e temas;
- `vite.config.ts`: configuração de Vite e Vitest;
- `package.json`: scripts e dependências.

A tela permite login e logout de contas existentes. Após o login, exibe a
sessão; ainda não há interface de gerenciamento de pacientes.

## Integração com a API

O frontend usa `/api/v1` na mesma origem, com cookie de sessão e token CSRF.
No Compose, o Nginx encaminha a API ao PHP-FPM. Ao executar Vite separadamente,
mantenha o Nginx ativo na porta 5173; o Vite usará outra porta. O destino do
proxy pode ser alterado por `VITE_PROXY_TARGET`, reiniciando o Vite em seguida.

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

Não duplique ferramentas de formatação ou ocultem regras falhando globalmente.
Corrija a causa da falha e preserve a arquitetura configurada.

## Estilos e temas

Leia [`docs/estilos.md`](docs/estilos.md) antes de alterar a interface. Os temas
usam variáveis CSS nativas em `src/styles/tokens.css` e `data-theme` no elemento
`html`. A preferência é salva no armazenamento local do navegador.

Novos componentes devem ter estilos separados em `src/styles/` e tokens próprios
somente quando representarem valores realmente específicos do componente.
Verifique contraste, foco visível, temas claro/escuro e telas estreitas.

Os usuários de VS Code podem instalar as extensões recomendadas e usar as tasks
`Frontend: check`, `Frontend: tests` e `Frontend: dev`.
