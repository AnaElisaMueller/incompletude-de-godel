# Sistema de Demonstrações Formais — Teorema da Incompletude de Gödel

Projeto desenvolvido em PHP para representar um sistema formal simplificado, verificar demonstrações lógicas e realizar buscas automáticas por fórmulas a partir de axiomas e regras de inferência.

A aplicação permite cadastrar, editar, remover e executar casos de teste, além de disponibilizar modelos prontos para demonstrar situações de provas válidas, inválidas e limitações da busca automática.

## Objetivo

Demonstrar, de forma prática, como um sistema computacional pode trabalhar com proposições lógicas, aplicar regras de inferência e procurar demonstrações.

O projeto também explora os limites de uma busca automática, relacionando esses conceitos ao estudo dos sistemas formais e ao Teorema da Incompletude de Gödel.

## Tecnologias utilizadas

- **PHP:** implementação da lógica, processamento das fórmulas e interação pelo terminal.
- **JSON:** armazenamento dos casos de teste e modelos de demonstração.

## Estrutura do projeto

```text
/
├── main.php       # Código principal e funcionalidades do sistema
└── dados.json     # Casos de teste e modelos de demonstração
```

### `main.php`

Contém as funções responsáveis pela leitura e interpretação das fórmulas, aplicação das regras de inferência, verificação de demonstrações, busca automática e gerenciamento dos casos de teste.

### `dados.json`

Armazena os dados utilizados pelo sistema, separados da implementação. Cada caso possui informações como:

- Identificador e nome;
- Descrição;
- Axiomas disponíveis;
- Proposição objetivo;
- Limite de etapas;
- Limite de estados examinados;
- Sequência de demonstração para verificação, quando aplicável.

Essa separação permite adicionar e modificar exemplos sem precisar alterar o código principal.

## Como funciona o sistema?

O funcionamento pode ser dividido em quatro etapas principais:

### 1. Leitura e interpretação das fórmulas

O sistema recebe fórmulas em formato textual e transforma sua estrutura em uma representação interna, permitindo identificar proposições, operadores e agrupamentos.

Operadores utilizados:

| Símbolo | Significado |
|---|---|
| `->` | Implicação |
| `&` | Conjunção |
| `()` | Agrupamento de expressões |

Exemplos:

```text
P
P->Q
(P&Q)
Q->R
```

As funções `lerFormula()`, `lerImplicacao()`, `lerConjuncao()` e `lerTermo()` realizam essa interpretação.

### 2. Aplicação das regras de inferência

A função `gerarNovasFormulas()` utiliza as fórmulas já conhecidas para produzir novas conclusões, aplicando três regras:

**Modus Ponens**

A partir de uma proposição e uma implicação, é possível concluir o consequente.

```text
P
P->Q
-----
Q
```

**Introdução da conjunção**

A partir de duas proposições conhecidas, é possível formar uma conjunção.

```text
P
Q
-----
(P&Q)
```

**Eliminação da conjunção**

A partir de uma conjunção, é possível obter individualmente seus componentes.

```text
(P&Q)
-----
P
Q
```

### 3. Verificação de demonstrações

A função `verificarDemonstracao()` analisa uma sequência de fórmulas fornecida no caso de teste.

Para cada etapa, o sistema verifica se a fórmula:

- Já está disponível entre os axiomas ou resultados anteriores;
- Pode ser obtida pela aplicação de alguma regra de inferência;
- Está corretamente justificada.

Ao final, também verifica se a sequência alcançou a proposição objetivo.

O resultado indica se a demonstração apresentada é válida ou inválida.

### 4. Busca automática de demonstrações

A função `buscarDemonstracao()` procura automaticamente uma sequência de inferências capaz de alcançar a proposição objetivo.

O algoritmo utiliza **Busca em Largura (Breadth-First Search — BFS)**, explorando os estados possíveis a partir dos axiomas iniciais.

Funcionamento:

1. Inicia com os axiomas disponíveis.
2. Aplica as regras de inferência para gerar novas fórmulas.
3. Cria novos estados com as fórmulas encontradas.
4. Verifica se alguma fórmula corresponde ao objetivo.
5. Continua a busca enquanto existirem possibilidades e os limites permitirem.

Para controlar o processamento, são utilizados dois limites:

- **Limite de etapas:** quantidade máxima de inferências em uma demonstração.
- **Limite de estados:** quantidade máxima de estados examinados durante a busca.

Se o objetivo não for encontrado, o sistema informa o motivo do encerramento da busca.

## Funcionalidades

O sistema possui um menu interativo pelo terminal:

| Opção | Funcionalidade |
|---|---|
| 1 | Cadastrar caso de teste |
| 2 | Editar caso de teste |
| 3 | Remover caso de teste |
| 4 | Listar casos cadastrados |
| 5 | Consultar e executar modelos de teste |
| 6 | Executar todos os casos cadastrados |
| 0 | Encerrar o sistema |

Os casos cadastrados são armazenados no arquivo `dados.json`, permitindo manter os dados entre as execuções.

## Modelos de teste

O arquivo JSON disponibiliza exemplos para testar diferentes comportamentos do sistema:

| Modelo | Cenário |
|---|---|
| 1 | Modus Ponens direto |
| 2 | Modus Ponens encadeado |
| 3 | Introdução da conjunção |
| 4 | Eliminação da conjunção e Modus Ponens |
| 5 | Demonstração inválida: afirmação do consequente |
| 6 | Etapas válidas que não alcançam o objetivo |
| 7 | Demonstração limitada pela quantidade de etapas |
| 8 | Busca por uma proposição não derivável no sistema |

Esses exemplos permitem observar tanto o funcionamento das regras quanto as situações em que a busca não consegue alcançar o objetivo.

## Como executar

**Pré-requisito:** PHP instalado na máquina.

1. Clone o repositório:

```bash
git clone URL_DO_REPOSITORIO
```

2. Acesse a pasta do projeto:

```bash
cd NOME_DO_REPOSITORIO
```

3. Execute o sistema:

```bash
php main.php
```

O arquivo `dados.json` deve permanecer na mesma pasta que `main.php`.

## Relação com o Teorema da Incompletude de Gödel

O projeto utiliza um sistema formal simplificado para demonstrar como axiomas e regras de inferência podem ser representados e processados por um programa.

A busca automática representa um procedimento efetivo de procura por demonstrações dentro das regras implementadas. Entretanto, a existência de limites computacionais evidencia que não encontrar uma demonstração durante uma busca limitada não significa necessariamente que ela seja impossível.

É importante destacar que a aplicação utiliza um fragmento de lógica proposicional para fins didáticos. Ela não implementa um sistema formal com todas as características necessárias para a aplicação direta dos teoremas da incompletude de Gödel.

## Considerações finais

O desenvolvimento permitiu explorar a representação computacional de fórmulas lógicas, a aplicação de regras de inferência, a verificação de demonstrações e a busca automática por provas.

Além disso, possibilitou compreender melhor a relação entre lógica matemática, procedimentos computacionais e os limites dos sistemas formais.
