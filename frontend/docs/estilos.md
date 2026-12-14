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

As propriedades CSS personalizadas não podem ser usadas como limite de uma
condição `@media`. Mantenha esse limite explícito e, quando necessário, altere
o valor da variável do componente dentro da própria media query.

## Acessibilidade e verificação

Confira contraste, foco visível e legibilidade em ambos os temas e em telas
estreitas. Não indique estado apenas com cor. Após alterar estilos ou temas,
execute `npm run check` e `npm run build`.
