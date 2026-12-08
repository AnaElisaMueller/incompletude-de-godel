<?php

const ARQUIVO_DADOS = __DIR__ . '/dados.json';

function carregarDados(): array {
    if (!file_exists(ARQUIVO_DADOS)) {
        return ["casos" => [], "modelos" => []];
    }

    $conteudo = file_get_contents(ARQUIVO_DADOS);
    $dados = json_decode($conteudo, true);

    if (!is_array($dados)) {
        echo "Erro: dados.json esta invalido.\n";
        return ["casos" => [], "modelos" => []];
    }

    $dados["casos"] = $dados["casos"] ?? [];
    $dados["modelos"] = $dados["modelos"] ?? [];
    return $dados;
}

function salvarDados(array $dados): void {
    $json = json_encode(
        $dados,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if (file_put_contents(ARQUIVO_DADOS, $json . PHP_EOL, LOCK_EX) === false) {
        echo "Erro ao salvar dados.json.\n";
    }
}

function perguntar(string $mensagem, string $padrao = ""): string {
    echo $mensagem;
    if ($padrao !== "") {
        echo " [$padrao]";
    }
    echo ": ";

    $linha = fgets(STDIN);
    if ($linha === false) {
        echo "\nEntrada encerrada.\n";
        exit;
    }

    $entrada = trim($linha);
    return $entrada === "" ? $padrao : $entrada;
}

function lerLista(string $mensagem, array $padrao = []): array {
    $textoPadrao = implode(", ", $padrao);
    $entrada = perguntar($mensagem . " (separados por virgula, - para nenhum)", $textoPadrao);

    if ($entrada === "" || $entrada === "-") return [];
    return array_values(array_filter(
        array_map("trim", explode(",", $entrada)),
        fn($item) => $item !== ""
    ));
}

function proximoId(array $casos): int {
    $maior = 0;
    foreach ($casos as $caso) {
        $maior = max($maior, (int)($caso["id"] ?? 0));
    }
    return $maior + 1;
}

function indicePorId(array $casos, int $id): ?int {
    foreach ($casos as $i => $caso) {
        if ((int)$caso["id"] === $id) return $i;
    }
    return null;
}

function lerFormula(string $texto): array {
    preg_match_all('/\s*(->|&|\(|\)|[A-Za-z][A-Za-z0-9]*|\S)/', $texto, $partes);
    $simbolos = $partes[1];
    $posicao = 0;

    try {
        $formula = lerImplicacao($simbolos, $posicao);
        if ($posicao < count($simbolos)) {
            throw new InvalidArgumentException("simbolo inesperado '{$simbolos[$posicao]}'");
        }
    } catch (InvalidArgumentException $erro) {
        throw new InvalidArgumentException("\"$texto\": " . $erro->getMessage());
    }
    return $formula;
}

function lerImplicacao(array $simbolos, int &$posicao): array {
    $esquerda = lerConjuncao($simbolos, $posicao);

    if (($simbolos[$posicao] ?? null) === '->') {
        $posicao++;
        return ['->', $esquerda, lerImplicacao($simbolos, $posicao)];
    }
    return $esquerda;
}

function lerConjuncao(array $simbolos, int &$posicao): array {
    $esquerda = lerTermo($simbolos, $posicao);

    while (($simbolos[$posicao] ?? null) === '&') {
        $posicao++;
        $esquerda = ['&', $esquerda, lerTermo($simbolos, $posicao)];
    }
    return $esquerda;
}

function lerTermo(array $simbolos, int &$posicao): array {
    $simbolo = $simbolos[$posicao++] ?? null;

    if ($simbolo === '(') {
        $formula = lerImplicacao($simbolos, $posicao);
        if (($simbolos[$posicao++] ?? null) !== ')') {
            throw new InvalidArgumentException("falta fechar parentese");
        }
        return $formula;
    }

    if ($simbolo !== null && preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $simbolo)) {
        return [$simbolo];
    }

    throw new InvalidArgumentException(
        $simbolo === null ? "formula incompleta" : "simbolo inesperado '$simbolo'"
    );
}

function lerFormulas(array $textos): array {
    return array_map('lerFormula', $textos);
}

function escreverFormula(array $formula, bool $externa = true): string {
    if (count($formula) === 1) return $formula[0];

    $texto = escreverFormula($formula[1], false) . $formula[0] . escreverFormula($formula[2], false);
    return $externa ? $texto : "($texto)";
}

function escreverFormulas(array $formulas): string {
    return implode(", ", array_map('escreverFormula', $formulas));
}

function usaOperador(array $formula, string $operador): bool {
    return count($formula) === 3 && $formula[0] === $operador;
}

function semRepetidas(array $formulas): array {
    $unicas = [];
    foreach ($formulas as $formula) {
        $unicas[escreverFormula($formula)] = $formula;
    }
    return array_values($unicas);
}

function gerarNovasFormulas(array $conhecidas): array {
    $novas = [];

    foreach ($conhecidas as $a) {
        if (usaOperador($a, '&')) {
            $novas[] = ["formula" => $a[1], "regra" => "Eliminacao da conjuncao", "origens" => [$a]];
            $novas[] = ["formula" => $a[2], "regra" => "Eliminacao da conjuncao", "origens" => [$a]];
        }

        foreach ($conhecidas as $implicacao) {
            if (usaOperador($implicacao, '->') && $implicacao[1] === $a) {
                $novas[] = [
                    "formula" => $implicacao[2],
                    "regra" => "Modus Ponens",
                    "origens" => [$a, $implicacao]
                ];
            }
        }
    }

    foreach ($conhecidas as $a) {
        foreach ($conhecidas as $b) {
            if ($a === $b) continue;
            $novas[] = [
                "formula" => ['&', $a, $b],
                "regra" => "Introducao da conjuncao",
                "origens" => [$a, $b]
            ];
        }
    }

    $unicas = [];
    foreach ($novas as $nova) {
        $unicas[escreverFormula($nova["formula"])] ??= $nova;
    }
    return array_values($unicas);
}

function verificarDemonstracao(array $sequencia, array $axiomas, array $objetivo, bool $mostrar = true): bool {
    $conhecidas = semRepetidas($axiomas);

    foreach ($sequencia as $i => $passo) {
        $texto = escreverFormula($passo);

        if (in_array($passo, $conhecidas, true)) {
            if ($mostrar) {
                echo "Etapa " . ($i + 1) . ": $texto - ja era um axioma ou resultado conhecido.\n";
            }
            continue;
        }

        $encontrada = null;
        foreach (gerarNovasFormulas($conhecidas) as $candidata) {
            if ($candidata["formula"] === $passo) {
                $encontrada = $candidata;
                break;
            }
        }

        if ($encontrada === null) {
            if ($mostrar) {
                echo "Etapa " . ($i + 1) . ": $texto - INVALIDA (nenhuma regra permite concluir essa formula).\n";
            }
            return false;
        }

        $conhecidas[] = $passo;

        if ($mostrar) {
            echo "Etapa " . ($i + 1) . ": $texto - valida por " .
                 $encontrada["regra"] . " (origens: " .
                 escreverFormulas($encontrada["origens"]) . ").\n";
        }
    }

    if (end($sequencia) !== $objetivo) {
        if ($mostrar) {
            echo "A sequencia nao termina no objetivo " . escreverFormula($objetivo) . ".\n";
        }
        return false;
    }
    return true;
}

function buscarDemonstracao(
    array $objetivo,
    array $axiomas,
    int $limiteEtapas,
    int $limiteEstados
): array {
    $iniciais = semRepetidas($axiomas);

    if (in_array($objetivo, $iniciais, true)) {
        return [
            "encontrado" => true,
            "passos" => [],
            "estados" => 1,
            "motivo" => "O objetivo ja consta entre os axiomas."
        ];
    }

    $fila = [[
        "conhecidas" => $iniciais,
        "passos" => []
    ]];
    $inicio = 0;

    $visitados = [chaveDoEstado($iniciais) => true];
    $examinados = 0;
    $cortadoPorEtapas = false;

    while ($inicio < count($fila) && $examinados < $limiteEstados) {
        $estado = $fila[$inicio++];
        $examinados++;

        if (count($estado["passos"]) >= $limiteEtapas) {
            $cortadoPorEtapas = true;
            continue;
        }

        foreach (gerarNovasFormulas($estado["conhecidas"]) as $nova) {
            $formula = $nova["formula"];

            if (in_array($formula, $estado["conhecidas"], true)) {
                continue;
            }

            $novasConhecidas = $estado["conhecidas"];
            $novasConhecidas[] = $formula;

            $novoPasso = $nova;
            $novoPasso["etapa"] = count($estado["passos"]) + 1;

            $novosPassos = $estado["passos"];
            $novosPassos[] = $novoPasso;

            if ($formula === $objetivo) {
                return [
                    "encontrado" => true,
                    "passos" => $novosPassos,
                    "estados" => $examinados,
                    "motivo" => "Objetivo encontrado."
                ];
            }

            $chave = chaveDoEstado($novasConhecidas);
            if (isset($visitados[$chave])) continue;

            $visitados[$chave] = true;
            $fila[] = [
                "conhecidas" => $novasConhecidas,
                "passos" => $novosPassos
            ];
        }
    }

    if ($inicio < count($fila)) {
        $motivo = "O limite maximo de estados foi atingido.";
    } elseif ($cortadoPorEtapas) {
        $motivo = "O limite de etapas foi atingido. Pode existir uma demonstracao mais longa.";
    } else {
        $motivo = "Todas as combinacoes possiveis foram examinadas.";
    }

    return [
        "encontrado" => false,
        "passos" => [],
        "estados" => $examinados,
        "motivo" => $motivo
    ];
}

function chaveDoEstado(array $formulas): string {
    $textos = array_map('escreverFormula', $formulas);
    sort($textos, SORT_STRING);
    return implode(",", array_unique($textos));
}

function erroNasFormulas(array $caso): ?string {
    try {
        lerFormulas($caso["axiomas"]);
        lerFormula($caso["objetivo"]);
        lerFormulas($caso["sequencia"] ?? []);
        return null;
    } catch (InvalidArgumentException $erro) {
        return $erro->getMessage();
    }
}

function executarCaso(array $caso): void {
    echo "\n----------------------------------------\n";
    echo "Caso: " . $caso["nome"] . "\n";
    echo "Descricao: " . ($caso["descricao"] ?? "-") . "\n";
    echo "Axiomas: " . implode(", ", $caso["axiomas"]) . "\n";
    echo "Objetivo: " . $caso["objetivo"] . "\n";
    echo "----------------------------------------\n";

    $erro = erroNasFormulas($caso);
    if ($erro !== null) {
        echo "Formula invalida: $erro\n";
        return;
    }

    $axiomas = lerFormulas($caso["axiomas"]);
    $objetivo = lerFormula($caso["objetivo"]);
    $sequencia = lerFormulas($caso["sequencia"] ?? []);

    if (!empty($sequencia)) {
        echo "\nVerificacao da sequencia cadastrada:\n";
        $valida = verificarDemonstracao($sequencia, $axiomas, $objetivo, true);
        echo $valida ? "Resultado: DEMONSTRACAO VALIDA\n" : "Resultado: DEMONSTRACAO INVALIDA\n";
    }

    echo "\nBusca automatica:\n";
    $resultado = buscarDemonstracao(
        $objetivo,
        $axiomas,
        (int)$caso["limite_etapas"],
        (int)$caso["limite_estados"]
    );

    if ($resultado["encontrado"]) {
        echo "Demonstracao encontrada!\n";
        if (empty($resultado["passos"])) {
            echo "O objetivo ja era um axioma.\n";
        }

        foreach ($resultado["passos"] as $passo) {
            echo "Etapa " . $passo["etapa"] . ": " .
                 escreverFormula($passo["formula"]) . " | Regra: " .
                 $passo["regra"] . " | Premissas: " .
                 escreverFormulas($passo["origens"]) . "\n";
        }
    } else {
        echo "Nenhuma demonstracao encontrada dentro da busca realizada.\n";
    }

    echo "Estados examinados: " . $resultado["estados"] . "\n";
    echo "Encerramento: " . $resultado["motivo"] . "\n";
}

function cadastrarCaso(array &$dados): void {
    echo "\n--- CADASTRAR CASO DE TESTE ---\n";
    $caso = [
        "id" => proximoId($dados["casos"]),
        "nome" => perguntar("Nome do caso"),
        "descricao" => perguntar("Descricao"),
        "axiomas" => lerLista("Axiomas (ex.: P, P->Q)", ["P", "P->Q"]),
        "objetivo" => perguntar("Proposicao objetivo"),
        "limite_etapas" => max(1, (int)perguntar("Limite de etapas", "5")),
        "limite_estados" => max(1, (int)perguntar("Limite de estados", "5000")),
        "sequencia" => lerLista("Sequencia a verificar (ex.: Q)")
    ];

    if ($caso["nome"] === "" || $caso["objetivo"] === "") {
        echo "Nome e objetivo sao obrigatorios. Cadastro cancelado.\n";
        return;
    }

    $erro = erroNasFormulas($caso);
    if ($erro !== null) {
        echo "Formula invalida: $erro. Cadastro cancelado.\n";
        return;
    }

    $dados["casos"][] = $caso;
    salvarDados($dados);
    echo "Caso cadastrado com sucesso! ID: " . $caso["id"] . "\n";
}

function listarCasos(array $casos): void {
    echo "\n--- CASOS CADASTRADOS ---\n";
    if (empty($casos)) {
        echo "Nenhum caso cadastrado.\n";
        return;
    }

    foreach ($casos as $caso) {
        echo "ID: " . $caso["id"] . " | " . $caso["nome"] .
             " | Objetivo: " . $caso["objetivo"] . "\n";
    }
}

function editarCaso(array &$dados): void {
    listarCasos($dados["casos"]);
    $id = (int)perguntar("Informe o ID que deseja editar");
    $indice = indicePorId($dados["casos"], $id);

    if ($indice === null) {
        echo "ID nao encontrado.\n";
        return;
    }

    $caso = $dados["casos"][$indice];

    echo "\n1 - Mudar nome\n";
    echo "2 - Mudar descricao\n";
    echo "3 - Mudar axiomas\n";
    echo "4 - Mudar objetivo\n";
    echo "5 - Mudar limite de etapas\n";
    echo "6 - Mudar limite de estados\n";
    echo "7 - Mudar sequencia a verificar\n";
    echo "0 - Voltar\n";

    $opcao = perguntar("Campo que deseja alterar");

    switch ($opcao) {
        case "1": $caso["nome"] = perguntar("Novo nome", $caso["nome"]); break;
        case "2": $caso["descricao"] = perguntar("Nova descricao", $caso["descricao"]); break;
        case "3": $caso["axiomas"] = lerLista("Novos axiomas", $caso["axiomas"]); break;
        case "4": $caso["objetivo"] = perguntar("Novo objetivo", $caso["objetivo"]); break;
        case "5": $caso["limite_etapas"] = max(1, (int)perguntar("Novo limite", (string)$caso["limite_etapas"])); break;
        case "6": $caso["limite_estados"] = max(1, (int)perguntar("Novo limite", (string)$caso["limite_estados"])); break;
        case "7": $caso["sequencia"] = lerLista("Nova sequencia", $caso["sequencia"] ?? []); break;
        case "0": return;
        default: echo "Opcao invalida.\n"; return;
    }

    $erro = erroNasFormulas($caso);
    if ($erro !== null) {
        echo "Formula invalida: $erro. Alteracao descartada.\n";
        return;
    }

    $dados["casos"][$indice] = $caso;
    salvarDados($dados);
    echo "Caso atualizado com sucesso!\n";
}

function removerCaso(array &$dados): void {
    listarCasos($dados["casos"]);
    $id = (int)perguntar("Informe o ID que deseja remover");
    $indice = indicePorId($dados["casos"], $id);

    if ($indice === null) {
        echo "ID nao encontrado.\n";
        return;
    }

    $confirmacao = strtoupper(perguntar(
        "Confirma a remocao de '" . $dados["casos"][$indice]["nome"] . "'? (S/N)"
    ));

    if ($confirmacao === "S") {
        array_splice($dados["casos"], $indice, 1);
        salvarDados($dados);
        echo "Caso removido.\n";
    } else {
        echo "Remocao cancelada.\n";
    }
}

function executarModelos(array $dados): void {
    echo "\n--- MODELOS DE TESTE ---\n";

    foreach ($dados["modelos"] as $i => $modelo) {
        echo ($i + 1) . " - " . $modelo["nome"] . "\n";
    }
    echo "0 - Voltar\n";

    $opcao = (int)perguntar("Escolha um modelo");
    if ($opcao === 0) return;

    $indice = $opcao - 1;
    if (!isset($dados["modelos"][$indice])) {
        echo "Modelo invalido.\n";
        return;
    }

    executarCaso($dados["modelos"][$indice]);
}

function executarTodos(array $dados): void {
    if (empty($dados["casos"])) {
        echo "Nao existem casos cadastrados.\n";
        return;
    }

    foreach ($dados["casos"] as $caso) {
        executarCaso($caso);
    }
}

while (true) {
    $dados = carregarDados();

    echo "\n\n\n\n\n\n";
    echo "\n========================================\n";
    echo " SISTEMA DE DEMONSTRACOES FORMAIS\n";
    echo "========================================\n";
    echo "1 - Cadastrar caso de teste\n";
    echo "2 - Editar caso de teste\n";
    echo "3 - Remover caso de teste\n";
    echo "4 - Listar casos cadastrados\n";
    echo "5 - Modelos de teste\n";
    echo "6 - Executar todos os testes\n";
    echo "0 - Sair\n";

    $opcao = perguntar("Escolha uma opcao");

    switch ($opcao) {
        case "1": cadastrarCaso($dados); break;
        case "2": editarCaso($dados); break;
        case "3": removerCaso($dados); break;
        case "4": listarCasos($dados["casos"]); break;
        case "5": executarModelos($dados); break;
        case "6": executarTodos($dados); break;
        case "0":
            echo "Encerrando o sistema.\n";
            exit;
        default:
            echo "Opcao invalida. Tente novamente.\n";
    }
}
