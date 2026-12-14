# Contexto do frontend

Este diretório contém a aplicação web do Micro Diagnosis, construída com Vue 3
e Vite. Ela é independente do Laravel e roda em seu próprio servidor de
desenvolvimento; o navegador conversa com o backend exclusivamente por HTTP.

## Estrutura

- `src/main.js`: inicializa e monta a aplicação Vue.
- `src/App.vue`: componente principal; consulta e exibe o estado do endpoint
  de saúde da API.
- `src/style.css`: estilos globais.
- `src/App.test.js`: testes do componente e dos estados da requisição.
- `index.html`: documento HTML de entrada do Vite.
- `vite.config.js`: configuração do Vite e integração com Vue.
- `package.json` e `package-lock.json`: scripts e dependências do frontend.

## Orientações

- Mantenha a aplicação desacoplada dos detalhes internos do backend: integração
  e contratos são feitos pela API HTTP, não por classes ou acesso direto ao
  banco.
- `VITE_API_BASE_URL` define a URL-base pública da API e, por padrão, vale
  `http://localhost:8000/api/v1`. O componente acrescenta `/health`.
- Quando a origem da API mudar, confirme também que ela permite a origem do
  frontend via CORS.
- A aplicação atual é uma página de diagnóstico que mostra carregamento,
  sucesso ou erro ao consultar `GET /health`; não presuma funcionalidades de
  produto que ainda não existem.

## Desenvolvimento e validação

Use Node.js e npm. A partir deste diretório:

```sh
npm ci
npm run dev
npm test
npm run build
```

O servidor Vite usa a porta 5173 por padrão. O README deste diretório contém
detalhes de versão do Node e configuração da URL da API; o README da raiz
documenta como executar o frontend e o backend juntos com Docker Compose.
