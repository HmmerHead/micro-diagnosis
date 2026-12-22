# Contexto do frontend

Este diretório contém a aplicação web do Micro Diagnosis, construída com Vue 3
e Vite. Ela é independente do Laravel e roda em seu próprio servidor de
desenvolvimento; o navegador conversa com o backend exclusivamente por HTTP.

## Estrutura

- `src/main.ts`: inicializa e monta a aplicação Vue.
- `src/App.vue`: componente principal que compõe a aplicação.
- `src/components/`: componentes da interface, incluindo a tela de login.
- `src/styles/`: estilos globais e específicos de componentes.
- `docs/estilos.md`: regras de variáveis visuais e temas.
- `src/tests/`: testes dos componentes.
- `src/env.d.ts`: tipos do ambiente Vite.
- `index.html`: documento HTML de entrada do Vite.
- `vite.config.ts`: configuração do Vite, Vitest e integração com Vue.
- `tsconfig.json`: regras TypeScript do projeto.
- `biome.json`, `.oxlintrc.json`, `.stylelintrc.json`: configuração de
  formatação e lint.
- `knip.json`, `.dependency-cruiser.cjs`: configuração de dependências mortas
  e arquitetura.
- `package.json` e `package-lock.json`: scripts e dependências do frontend.

## Orientações

- Mantenha a aplicação desacoplada dos detalhes internos do backend: integração
  e contratos são feitos pela API HTTP, não por classes ou acesso direto ao
  banco.
- A aplicação possui login e logout por sessão e, autenticado, o médico usa o
  dashboard (`DashboardPanel.vue`, ranking por tipo) e o cadastro de pacientes
  (`PacientManager.vue`). Chamadas à API ficam em `src/api.ts`; o token CSRF vem
  do evento `session-change` do `LoginForm.vue`.
- A API usa a mesma origem: o Nginx encaminha `/api` ao PHP-FPM em todas as
  implantações Compose.
- Siga as regras de variáveis visuais e temas em `docs/estilos.md`.

## Desenvolvimento e validação

Use Node.js e npm. A partir deste diretório:

```sh
npm ci
npm run dev
npm test
npm run build
```

## Padrão de código

- Use TypeScript para código novo. Preserve `<script setup lang="ts">` nos
  componentes Vue e declare tipos nas interfaces públicas e estados locais.
- Use Biome como formatador padrão; não mantenha outra configuração de
  formatação concorrente.
- Use Oxlint para JavaScript/TypeScript, Stylelint para CSS e `vue-tsc` para
  templates e tipos Vue.
- Use Vitest com Vue Test Utils para testes de componentes. Teste o comportamento
  observável e o contrato público; evite testar detalhes internos.
- Não adicione dependências sem necessidade. Use `npm run knip` para detectar
  arquivos, exports e pacotes não utilizados.
- Não introduza dependências circulares ou violações de arquitetura. Execute
  `npm run deps:check` após mudanças de módulos.

Antes de concluir uma alteração, execute `npm run check` e `npm run build`.
Corrija a causa da falha em vez de desativar regras ou aceitar exceções amplas.

O servidor Vite usa a porta 5173 por padrão. O README deste diretório contém
detalhes de versão do Node e configuração da URL da API; o README da raiz
documenta como executar o frontend e o backend juntos com Docker Compose.
