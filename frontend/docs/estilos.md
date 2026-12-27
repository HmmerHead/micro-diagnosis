# Padrões visuais

Os estilos usam propriedades CSS nativas. Não é necessário instalar ferramentas
ou bibliotecas para alterar os valores visuais.

## Valores globais e temas

Em `src/styles/tokens.css`, `:root` define os valores compartilhados e as cores
do tema claro. `:root[data-theme='dark']` substitui as cores para o tema escuro.
Os nomes descrevem o uso, como `--color-surface`, `--color-text-muted`,
`--font-size-small` e `--space-large`. Ao mudar um valor global, verifique todos
os elementos que o utilizam nos dois temas.

Use um valor global quando ele representar uma regra compartilhada. Acrescente
variáveis apenas quando houver uma necessidade real; prefira reutilizar as
existentes a criar valores muito parecidos.

O seletor manual aplica `data-theme` ao elemento `html` e salva a escolha no
armazenamento local do navegador. O tema inicial é claro. Se a preferência não
puder ser lida ou salva, a seleção continua disponível na sessão e a interface
exibe um aviso.

## Valores por componente

Cada componente com valores próprios pode ter um arquivo
`src/styles/<componente>.tokens.css` e um arquivo
`src/styles/<componente>.css`. Declare as variáveis no seletor raiz do
componente, com o prefixo do componente, e importe o arquivo de variáveis antes
do arquivo visual. Por exemplo:

```css
.login {
  --login-background: var(--color-surface);
}
```

O estilo do componente usa `var(--login-background)`; para mudar somente o
login, altere essa variável. Para mudar todas as superfícies que usam o valor
global, altere `--color-surface` em cada tema. Mantenha nomes em kebab-case e
prefira nomes que expliquem a finalidade em vez de descrever apenas a cor.

## Responsividade padronizada

As propriedades CSS personalizadas não podem ser usadas como limite de uma
condição `@media`. Por isso, os pontos de quebra ficam concentrados em
`src/styles/tokens.css` e alteram tokens globais consumidos pelos componentes.
Há três níveis:

| Padrão        | Condição           | Uso principal                                  |
| ------------- | ------------------ | ---------------------------------------------- |
| Amplo         | acima de `73.6rem` | colunas e espaçamento máximos                  |
| Intermediário | até `73.6rem`      | listas mais compactas e menos espaçamento      |
| Compacto      | até `46rem`        | uma coluna, controles alinhados e menor margem |

Os tokens incluem `--layout-page-padding`, `--layout-panel-padding`,
`--layout-dashboard-columns`, `--layout-pacient-list-columns` e
`--layout-session-actions-width`. Componentes novos devem consumir esses valores
com `var(...)`, em vez de repetir `@media` e criar novos pontos de quebra. Uma
mudança nesses dois blocos centrais de `tokens.css` atualiza todos os componentes
que seguem o padrão.

A listagem de pacientes usa `--layout-list-filter-columns` para posicionar o
filtro à esquerda e a lista à direita, em uma coluna no nível compacto.

Um breakpoint específico de componente só é permitido quando existe uma
necessidade de conteúdo que não possa ser expressa pelos tokens globais.

## Dashboard e gráfico circular

O dashboard usa `dashboard.tokens.css` para a largura máxima, a superfície dos
cartões e os separadores da grade. `DashboardSection.vue` mantém a estrutura
comum e os componentes de distribuição, ranking e pacientes ocupam cartões
independentes. A lista final ocupa toda a largura disponível e contém o total
como indicador, sem criar um cartão separado. A grade e a lista de pacientes
consomem os tokens responsivos globais.

Para identificar o componente responsável por cada regra visual, a raiz deve
receber o nome do componente em kebab-case (`dashboard-panel`,
`dashboard-ranking`, `dashboard-type-distribution`). Descendentes seguem o
mesmo prefixo e descrevem a função, como `dashboard-ranking-list` e
`dashboard-panel-grid`. Novos componentes devem seguir esse padrão em vez de
classes genéricas ou de nome ambíguo.

`DonutChart.vue` usa `conic-gradient` apenas como representação visual. O
componente também renderiza legenda, valores, percentuais e uma descrição em
`aria-label`, portanto a informação não depende somente de cor. Para novas
visualizações, reutilize o componente passando segmentos com `label`, `value` e
`color`; não replique o CSS do gráfico. Os tokens de tamanho e cor da área
interna ficam em `donut-chart.tokens.css`.

## Acessibilidade e verificação

Confira contraste, foco visível e legibilidade em ambos os temas e em telas
estreitas. Não indique estado apenas com cor. Após alterar estilos ou temas,
execute `npm run check` e `npm run build`.
