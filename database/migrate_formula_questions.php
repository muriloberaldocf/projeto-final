<?php
/**
 * MIGRAÇÃO & SEED: CONSTRUTOR DE FÓRMULAS (ESTILO DUOLINGO) — HIPOGABARITO
 * - Adiciona colunas question_type e formula_data em `questions`
 * - Adiciona coluna chosen_formula em `user_answers`
 * - Popula exercícios interativos de completar fórmulas em:
 *   • Matemática (17 lições)
 *   • Física (20 lições)
 *   • Química — Físico-Química & Cálculos (9 lições)
 * Idempotente: pode ser executado múltiplas vezes sem duplicar registros.
 */
if (php_sapi_name() !== 'cli') {
    require_once __DIR__ . '/_guard.php';
}
require_once __DIR__ . '/../config/db.php';

// 1. Garantir colunas no banco
$qCols = $pdo->query("SHOW COLUMNS FROM questions")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('question_type', $qCols, true)) {
    $pdo->exec("ALTER TABLE questions ADD COLUMN question_type ENUM('multiple_choice', 'formula_builder') NOT NULL DEFAULT 'multiple_choice' AFTER is_boss");
    echo "[OK] Coluna questions.question_type criada.\n";
}
if (!in_array('formula_data', $qCols, true)) {
    $pdo->exec("ALTER TABLE questions ADD COLUMN formula_data TEXT NULL DEFAULT NULL AFTER question_type");
    echo "[OK] Coluna questions.formula_data criada.\n";
}

$uaCols = $pdo->query("SHOW COLUMNS FROM user_answers")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('chosen_formula', $uaCols, true)) {
    $pdo->exec("ALTER TABLE user_answers ADD COLUMN chosen_formula VARCHAR(255) NULL DEFAULT NULL AFTER chosen_option");
    echo "[OK] Coluna user_answers.chosen_formula criada.\n";
}

// Helpers compactos para montar segmentos da fórmula
function t($val) { return ['type' => 'text', 'value' => $val]; }
function s($idx) { return ['type' => 'slot', 'index' => $idx]; }
function frac($num, $den) { return ['type' => 'fraction', 'num' => $num, 'den' => $den]; }

/**
 * Cria um item de formula_builder
 */
function makeFormulaItem($lessonId, $difficulty, $prompt, $displayFormula, $segments, $tokens, $acceptedAnswers, $legend, $explanation) {
    return [
        'lesson_id' => $lessonId,
        'difficulty' => $difficulty,
        'exam_source' => 'FÓRMULA INTERATIVA',
        'question_text' => $prompt,
        'explanation_text' => $explanation,
        'formula_data' => [
            'display_formula' => $displayFormula,
            'segments' => $segments,
            'tokens' => $tokens,
            'accepted_answers' => $acceptedAnswers,
            'legend' => $legend
        ]
    ];
}

$catalog = [
    // =========================================================================
    // MATEMÁTICA (17 LIÇÕES COM FÓRMULAS)
    // =========================================================================
    // L1: Porcentagem e Descontos Sucessivos
    makeFormulaItem(1, 'fácil',
        'Complete a fórmula do Fator de Aumento Percentual para uma taxa i (em decimal):',
        'F = 1 + i',
        [t('F = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['1', '+', 'i', '-', '100', '×'],
        [['1', '+', 'i']],
        'F = fator multiplicador • i = taxa em decimal',
        'Para aumentar um valor em uma taxa i, multiplicamos pelo fator F = 1 + i. Em descontos, usamos 1 - i.'
    ),
    makeFormulaItem(1, 'médio',
        'Complete a fórmula do Valor Final após um desconto percentual de taxa i:',
        'V_f = V_0 · (1 - i)',
        [t('V_f = '), s(0), t(' · (1 '), s(1), t(' '), s(2), t(')')],
        ['V₀', '-', 'i', '+', '100', 'V_f'],
        [['V₀', '-', 'i']],
        'V_f = valor final • V₀ = valor inicial • i = taxa decimal',
        'Em descontos, o fator multiplicador é (1 - i). Assim, V_f = V₀ · (1 - i).'
    ),

    // L2: Juros Simples e Compostos
    makeFormulaItem(2, 'fácil',
        'Monte a fórmula dos Juros Simples (Capital, Taxa e Tempo):',
        'J = C · i · t',
        [t('J = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['C', 'i', 't', 'M', '100', '2'],
        [['C','i','t'], ['C','t','i'], ['i','C','t'], ['i','t','C'], ['t','C','i'], ['t','i','C']],
        'J = juros • C = capital • i = taxa • t = tempo',
        'Nos juros simples, a taxa incide sempre sobre o capital inicial: J = C · i · t.'
    ),
    makeFormulaItem(2, 'médio',
        'Complete a fórmula do Montante nos Juros Compostos:',
        'M = C · (1 + i)^t',
        [t('M = '), s(0), t(' · (1 + '), s(1), t(')^'), s(2)],
        ['C', 'i', 't', 'J', 'n', '2'],
        [['C', 'i', 't'], ['C', 'i', 'n']],
        'M = montante • C = capital • i = taxa • t = tempo',
        'Nos juros compostos, o capital cresce exponencialmente: M = C · (1 + i)^t.'
    ),

    // L4: Razão, Proporção e Escalas
    makeFormulaItem(4, 'fácil',
        'Complete a fórmula da Escala Cartográfica (medida no desenho e medida real):',
        'E = d / D',
        [t('E = '), frac([s(0)], [s(1)])],
        ['d', 'D', '100', 'E²', 'A'],
        [['d', 'D']],
        'E = escala • d = medida no desenho • D = medida real',
        'A escala é a razão entre o tamanho no desenho (d) e o tamanho real (D), ambos na mesma unidade.'
    ),
    makeFormulaItem(4, 'médio',
        'Para converter uma escala linear E em escala de Volume (3D), complete:',
        'E_vol = E³',
        [t('E_vol = '), s(0)],
        ['E³', 'E²', '3·E', 'E/3', '√E'],
        [['E³']],
        'E = escala linear • E_vol = escala volumétrica',
        'Áreas escalam com E² e volumes (3 dimensões) escalam com o cubo da escala linear: E³.'
    ),

    // L6: Equações do 1º Grau
    makeFormulaItem(6, 'fácil',
        'Dada a equação do 1º grau ax + b = 0, complete a fórmula da raiz x:',
        'x = -b / a',
        [t('x = '), frac([s(0)], [s(1)])],
        ['-b', 'a', 'b', '-a', '2a'],
        [['-b', 'a']],
        'a = coeficiente angular • b = termo independente',
        'Isolando x em ax + b = 0: ax = -b, logo x = -b / a.'
    ),

    // L7: Função Quadrática e Vértice
    makeFormulaItem(7, 'fácil',
        'Complete a fórmula do Discriminante (Delta) da equação do 2º grau:',
        'Δ = b² - 4 · a · c',
        [t('Δ = '), s(0), t(' - '), s(1), t(' · '), s(2), t(' · c')],
        ['b²', '4', 'a', '2', 'b', '+'],
        [['b²', '4', 'a']],
        'Δ = discriminante • a, b, c = coeficientes da quadrática',
        'O discriminante é dado por Δ = b² - 4ac. Ele determina quantas raízes reais a parábola possui.'
    ),
    makeFormulaItem(7, 'médio',
        'Complete a fórmula da abscissa do vértice (X_v) da parábola:',
        'X_v = -b / 2a',
        [t('X_v = '), frac([s(0)], [s(1)])],
        ['-b', '2a', '-Δ', '4a', 'b'],
        [['-b', '2a']],
        'X_v = coordenada x do ponto de máximo ou mínimo',
        'O X do vértice fica no ponto médio das raízes: X_v = -b / (2a). Já o Y_v é -Δ / (4a).'
    ),

    // L8: Logaritmos e Propriedades
    makeFormulaItem(8, 'fácil',
        'Complete a propriedade do Logaritmo do Produto:',
        'log(a · c) = log(a) + log(c)',
        [t('log(a · c) = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['log(a)', '+', 'log(c)', '-', '×', 'a·c'],
        [['log(a)', '+', 'log(c)'], ['log(c)', '+', 'log(a)']],
        'Produto dentro do log vira soma de logaritmos',
        'Pela propriedade fundamental, o logaritmo de um produto é a soma dos logaritmos: log(a·c) = log(a) + log(c).'
    ),
    makeFormulaItem(8, 'médio',
        'Complete a Regra do Tombo (Logaritmo da Potência):',
        'log(a^n) = n · log(a)',
        [t('log(a^n) = '), s(0), t(' · '), s(1)],
        ['n', 'log(a)', 'a', 'log(n)', '1/n'],
        [['n', 'log(a)'], ['log(a)', 'n']],
        'O expoente n "tomba" multiplicando o logaritmo',
        'Na regra do tombo, o expoente do logaritmando passa multiplicando: log(a^n) = n · log(a).'
    ),

    // L9: Funções Exponenciais
    makeFormulaItem(9, 'fácil',
        'Complete a propriedade da Multiplicação de Potências de Mesma Base:',
        'a^m · a^n = a^(m + n)',
        [t('a^m · a^n = a^('), s(0), t(' '), s(1), t(' '), s(2), t(')')],
        ['m', '+', 'n', '-', '×', 'a'],
        [['m', '+', 'n'], ['n', '+', 'm']],
        'Mantém a base e soma os expoentes',
        'Na multiplicação de potências de mesma base, conserva-se a base e somam-se os expoentes: a^(m+n).'
    ),

    // L10: PA e PG
    makeFormulaItem(10, 'fácil',
        'Complete a fórmula do Termo Geral da Progressão Aritmética (PA):',
        'a_n = a_1 + (n - 1) · r',
        [t('a_n = '), s(0), t(' + ('), s(1), t(') · '), s(2)],
        ['a₁', 'n - 1', 'r', 'q', 'n', 'a_n'],
        [['a₁', 'n - 1', 'r']],
        'a₁ = primeiro termo • n = posição • r = razão da PA',
        'Na PA, cada passo soma a razão r. Do 1º ao n-ésimo termo há (n - 1) saltos: a_n = a₁ + (n - 1)·r.'
    ),
    makeFormulaItem(10, 'médio',
        'Complete a fórmula da Soma Infinita de uma PG convergente (-1 < q < 1):',
        'S_∞ = a_1 / (1 - q)',
        [t('S_∞ = '), frac([s(0)], [t('1 - '), s(1)])],
        ['a₁', 'q', 'r', 'n', 'a_n'],
        [['a₁', 'q']],
        'a₁ = primeiro termo • q = razão da PG',
        'Quando -1 < q < 1, a soma dos infinitos termos converge para S_∞ = a₁ / (1 - q).'
    ),

    // L11: Geometria Plana: Áreas e Perímetros
    makeFormulaItem(11, 'fácil',
        'Complete a fórmula da Área do Círculo de raio R:',
        'A = π · R²',
        [t('A = '), s(0), t(' · '), s(1)],
        ['π', 'R²', '2R', 'R³', '2π'],
        [['π', 'R²'], ['R²', 'π']],
        'π ≈ 3,14 • R = raio do círculo',
        'A área do círculo é A = π · R² (unidade ao quadrado). Atenção: 2·π·R é o comprimento/perímetro!'
    ),
    makeFormulaItem(11, 'médio',
        'Complete a fórmula da Área do Trapézio (bases B e b, altura h):',
        'A = (B + b) · h / 2',
        [t('A = '), frac([t('('), s(0), t(') · '), s(1)], [s(2)])],
        ['B + b', 'h', '2', 'B · b', '3', '4'],
        [['B + b', 'h', '2']],
        'B = base maior • b = base menor • h = altura',
        'A área do trapézio é a média das bases multiplicada pela altura: A = [(B + b) · h] / 2.'
    ),

    // L12: Geometria Espacial: Prismas e Cilindros
    makeFormulaItem(12, 'fácil',
        'Complete a fórmula do Volume do Cilindro reto (raio R e altura h):',
        'V = π · R² · h',
        [t('V = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['π', 'R²', 'h', '2R', '3', 'R³'],
        [['π','R²','h'], ['π','h','R²'], ['R²','π','h'], ['R²','h','π'], ['h','π','R²'], ['h','R²','π']],
        'Volume = Área da base circular (πR²) × altura (h)',
        'Todo prisma ou cilindro tem volume igual à área da base vezes a altura: V = π · R² · h.'
    ),

    // L13: Esferas, Cones e Pirâmides
    makeFormulaItem(13, 'fácil',
        'Complete a fórmula do Volume de um Cone ou Pirâmide (sólido com ponta):',
        'V = (A_b · h) / 3',
        [t('V = '), frac([s(0), t(' · '), s(1)], [s(2)])],
        ['A_b', 'h', '3', '2', '4', 'g'],
        [['A_b', 'h', '3'], ['h', 'A_b', '3']],
        'A_b = área da base • h = altura',
        'Sólidos que afinam em ponta (cones e pirâmides) têm volume igual a 1/3 do prisma correspondente: (A_b · h) / 3.'
    ),
    makeFormulaItem(13, 'médio',
        'Complete a fórmula do Volume da Esfera de raio R:',
        'V = (4/3) · π · R³',
        [t('V = '), frac([s(0)], [s(1)]), t(' · π · '), s(2)],
        ['4', '3', 'R³', 'R²', '2', '1'],
        [['4', '3', 'R³']],
        'R = raio da esfera (volume usa R³)',
        'O volume da esfera é V = (4/3) · π · R³. Já a área da superfície esférica é 4·π·R².'
    ),

    // L14: Trigonometria no Triângulo Retângulo
    makeFormulaItem(14, 'fácil',
        'Complete a razão trigonométrica do Seno de um ângulo θ (SOH-CAH-TOA):',
        'sen(θ) = CO / H',
        [t('sen(θ) = '), frac([s(0)], [s(1)])],
        ['CO', 'H', 'CA', 'tg', '1'],
        [['CO', 'H']],
        'CO = cateto oposto • CA = cateto adjacente • H = hipotenusa',
        'Pelo macete SOH-CAH-TOA: Seno = Cateto Oposto / Hipotenusa (CO / H).'
    ),
    makeFormulaItem(14, 'médio',
        'Complete a Relação Fundamental da Trigonometria:',
        'sen²(θ) + cos²(θ) = 1',
        [s(0), t(' + '), s(1), t(' = '), s(2)],
        ['sen²(θ)', 'cos²(θ)', '1', 'tg(θ)', '0', '2'],
        [['sen²(θ)', 'cos²(θ)', '1'], ['cos²(θ)', 'sen²(θ)', '1']],
        'Válida para qualquer ângulo θ',
        'Derivada do Teorema de Pitágoras no ciclo trigonométrico: sen²(θ) + cos²(θ) = 1.'
    ),

    // L15: Geometria Analítica: Distância e Reta
    makeFormulaItem(15, 'fácil',
        'Complete a fórmula do Coeficiente Angular (m) da reta que passa por A e B:',
        'm = Δy / Δx',
        [t('m = '), frac([s(0)], [s(1)])],
        ['Δy', 'Δx', 'x₀', 'y₀', '2'],
        [['Δy', 'Δx']],
        'Δy = y_B - y_A • Δx = x_B - x_A',
        'O coeficiente angular mede a inclinação da reta: m = (y_B - y_A) / (x_B - x_A) = Δy / Δx.'
    ),

    // L16: Probabilidades
    makeFormulaItem(16, 'fácil',
        'Complete a fórmula da Probabilidade do Evento Complementar ("Não A"):',
        'P(Não A) = 1 - P(A)',
        [t('P(Não A) = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['1', '-', 'P(A)', '+', '100', 'P(B)'],
        [['1', '-', 'P(A)']],
        'A soma de um evento com seu complementar é sempre 1 (100%)',
        'P(Não A) = 1 - P(A). Muito útil em questões que pedem "pelo menos um".'
    ),

    // L17: Estatística: Média, Moda e Mediana
    makeFormulaItem(17, 'fácil',
        'Complete a fórmula da Média Aritmética Simples de n valores:',
        'x̄ = Σx / n',
        [t('x̄ = '), frac([s(0)], [s(1)])],
        ['Σx', 'n', '2', 'Mo', 'Md'],
        [['Σx', 'n']],
        'Σx = soma de todos os valores • n = quantidade de valores',
        'A média aritmética simples é a soma de todos os dados dividida pela quantidade n de elementos.'
    ),

    // L18: Desvio Padrão e Variância
    makeFormulaItem(18, 'fácil',
        'Complete a relação entre o Desvio Padrão (DP) e a Variância (V):',
        'DP = √V',
        [t('DP = '), s(0)],
        ['√V', 'V²', 'V / 2', '2 · V', '1 / V'],
        [['√V']],
        'DP = desvio padrão • V = variância',
        'O desvio padrão é sempre a raiz quadrada da variância: DP = √V.'
    ),

    // L19: Análise Combinatória
    makeFormulaItem(19, 'médio',
        'Complete a fórmula da Combinação Simples C(n, p) (quando a ordem NÃO importa):',
        'C(n, p) = n! / (p! · (n - p)!)',
        [t('C(n, p) = '), frac([s(0)], [s(1), t(' · '), s(2)])],
        ['n!', 'p!', '(n - p)!', 'p', 'n', '2!'],
        [['n!', 'p!', '(n - p)!'], ['n!', '(n - p)!', 'p!']],
        'n = total de elementos • p = tamanho do grupo',
        'Na combinação, dividimos o arranjo por p! para eliminar repetições de ordem: n! / [p! · (n - p)!].'
    ),

    // L20: Matrizes e Determinantes
    makeFormulaItem(20, 'fácil',
        'Complete a fórmula do Determinante de uma matriz 2×2 [[a, b], [c, d]]:',
        'det = a·d - b·c',
        [t('det = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['a·d', '-', 'b·c', '+', 'a·b', 'c·d'],
        [['a·d', '-', 'b·c']],
        'Diagonal principal (a·d) menos diagonal secundária (b·c)',
        'O determinante 2×2 é o produto da diagonal principal menos o produto da diagonal secundária: a·d - b·c.'
    ),

    // =========================================================================
    // FÍSICA (TODAS AS 20 LIÇÕES — L21 A L40)
    // =========================================================================
    // L21: Cinemática: Velocidade Média e MRU
    makeFormulaItem(21, 'fácil',
        'Complete a fórmula da Velocidade Média escalar:',
        'v_m = ΔS / Δt',
        [t('v_m = '), frac([s(0)], [s(1)])],
        ['ΔS', 'Δt', 'a', 'v₀', '2'],
        [['ΔS', 'Δt']],
        'ΔS = deslocamento • Δt = intervalo de tempo',
        'A velocidade média é a razão entre o deslocamento (ΔS) e o intervalo de tempo gasto (Δt).'
    ),
    makeFormulaItem(21, 'médio',
        'Complete a Equação Horária da Posição no MRU ("Sorvete"):',
        'S = S₀ + v · t',
        [t('S = '), s(0), t(' + '), s(1), t(' · '), s(2)],
        ['S₀', 'v', 't', 'a', 't²', '2'],
        [['S₀', 'v', 't'], ['S₀', 't', 'v']],
        'S = posição final • S₀ = posição inicial • v = velocidade • t = tempo',
        'No MRU a aceleração é zero e a posição varia linearmente com o tempo: S = S₀ + v·t.'
    ),

    // L22: MUV
    makeFormulaItem(22, 'fácil',
        'Complete a Equação de Torricelli (usada quando NÃO temos o tempo t):',
        'v² = v₀² + 2 · a · ΔS',
        [t('v² = '), s(0), t(' + 2 · '), s(1), t(' · '), s(2)],
        ['v₀²', 'a', 'ΔS', 't', 'v₀', 'Δt'],
        [['v₀²', 'a', 'ΔS'], ['v₀²', 'ΔS', 'a']],
        'v = vel. final • v₀ = vel. inicial • a = aceleração • ΔS = deslocamento',
        'A Equação de Torricelli relaciona velocidades, aceleração e deslocamento sem precisar do tempo: v² = v₀² + 2·a·ΔS.'
    ),
    makeFormulaItem(22, 'médio',
        'Complete a função horária da velocidade no MUV ("Vovô Ateu"):',
        'v = v₀ + a · t',
        [t('v = '), s(0), t(' + '), s(1), t(' · '), s(2)],
        ['v₀', 'a', 't', 'S₀', 'ΔS', 't²'],
        [['v₀', 'a', 't'], ['v₀', 't', 'a']],
        'v = velocidade final • v₀ = inicial • a = aceleração • t = tempo',
        'No MUV a velocidade varia uniformemente com o tempo: v = v₀ + a·t.'
    ),

    // L23: Queda Livre e Lançamento
    makeFormulaItem(23, 'fácil',
        'Complete a fórmula da altura de Queda Livre (corpo abandonado, v₀ = 0):',
        'h = (g · t²) / 2',
        [t('h = '), frac([s(0), t(' · '), s(1)], [s(2)])],
        ['g', 't²', '2', 't', 'm', 'v'],
        [['g', 't²', '2'], ['t²', 'g', '2']],
        'h = altura • g = gravidade • t = tempo de queda',
        'Partindo do repouso sob ação exclusiva da gravidade, a altura percorrida é h = (g·t²)/2.'
    ),

    // L24: Dinâmica: Leis de Newton
    makeFormulaItem(24, 'fácil',
        'Complete a 2ª Lei de Newton (Princípio Fundamental da Dinâmica):',
        'F_R = m · a',
        [t('F_R = '), s(0), t(' · '), s(1)],
        ['m', 'a', 'v', 'Δt', 'g'],
        [['m', 'a'], ['a', 'm']],
        'F_R = força resultante • m = massa • a = aceleração',
        'A 2ª Lei de Newton estabelece que a força resultante é o produto da massa pela aceleração: F_R = m · a.'
    ),
    makeFormulaItem(24, 'médio',
        'Complete a fórmula da Força Peso de um corpo:',
        'P = m · g',
        [t('P = '), s(0), t(' · '), s(1)],
        ['m', 'g', 'v', 'a', 'N'],
        [['m', 'g'], ['g', 'm']],
        'P = peso (em Newtons) • m = massa (kg) • g = gravidade',
        'A força peso é a atração gravitacional sobre a massa do corpo: P = m · g.'
    ),

    // L25: Atrito e Força Centrípeta
    makeFormulaItem(25, 'fácil',
        'Complete a fórmula da Força de Atrito (usando o coeficiente de atrito μ):',
        'f_at = μ · N',
        [t('f_at = '), s(0), t(' · '), s(1)],
        ['μ', 'N', 'λ', 'm', 'v'],
        [['μ', 'N'], ['N', 'μ']],
        'μ = coeficiente de atrito • N = força normal',
        'A força de atrito depende da rugosidade (μ) e da força normal de contato (N): f_at = μ · N.'
    ),
    makeFormulaItem(25, 'médio',
        'Complete a fórmula da Força Centrípeta em uma curva de raio R:',
        'F_cp = (m · v²) / R',
        [t('F_cp = '), frac([s(0), t(' · '), s(1)], [s(2)])],
        ['m', 'v²', 'R', 'v', '2', 'g'],
        [['m', 'v²', 'R'], ['v²', 'm', 'R']],
        'm = massa • v = velocidade • R = raio da curva',
        'A aceleração centrípeta é v²/R, logo a força centrípeta é F_cp = (m · v²) / R.'
    ),

    // L26: Trabalho, Energia e Conservação
    makeFormulaItem(26, 'fácil',
        'Complete a fórmula da Energia Cinética de um corpo em movimento:',
        'E_c = (m · v²) / 2',
        [t('E_c = '), frac([s(0), t(' · '), s(1)], [s(2)])],
        ['m', 'v²', '2', 'v', 'g', 'h'],
        [['m', 'v²', '2'], ['v²', 'm', '2']],
        'm = massa • v = velocidade',
        'A energia cinética depende da massa e do quadrado da velocidade: E_c = (m · v²) / 2.'
    ),
    makeFormulaItem(26, 'médio',
        'Complete a fórmula do Trabalho de uma força constante inclinada de ângulo θ:',
        'W = F · d · cos(θ)',
        [t('W = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['F', 'd', 'cos(θ)', 'sen(θ)', 't', 'm'],
        [['F','d','cos(θ)'], ['d','F','cos(θ)']],
        'F = força • d = deslocamento • θ = ângulo entre F e d',
        'O trabalho mecânico usa a componente da força na direção do deslocamento: W = F · d · cos(θ).'
    ),

    // L27: Impulso e Quantidade de Movimento
    makeFormulaItem(27, 'fácil',
        'Complete a fórmula do Impulso de uma força constante:',
        'I = F · Δt',
        [t('I = '), s(0), t(' · '), s(1)],
        ['F', 'Δt', 'ΔS', 'm', 'v'],
        [['F', 'Δt'], ['Δt', 'F']],
        'I = impulso • F = força • Δt = tempo de atuação',
        'O impulso é dado por I = F · Δt e, pelo Teorema do Impulso, é igual à variação da quantidade de movimento (ΔQ).'
    ),

    // L28: Hidrostática: Pressão e Empuxo
    makeFormulaItem(28, 'fácil',
        'Complete a fórmula da Pressão exercida por uma força F sobre uma área A:',
        'p = F / A',
        [t('p = '), frac([s(0)], [s(1)])],
        ['F', 'A', 'V', 'm', 'g'],
        [['F', 'A']],
        'p = pressão • F = força perpendicular • A = área',
        'Quanto menor a área de contato, maior a pressão para a mesma força: p = F / A.'
    ),
    makeFormulaItem(28, 'médio',
        'Complete a fórmula do Empuxo (Princípio de Arquimedes):',
        'E = d_líq · V_sub · g',
        [t('E = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['d_líq', 'V_sub', 'g', 'm_obj', 'A', 'h'],
        [['d_líq','V_sub','g'], ['d_líq','g','V_sub'], ['V_sub','d_líq','g'], ['V_sub','g','d_líq'], ['g','d_líq','V_sub'], ['g','V_sub','d_líq']],
        'd_líq = densidade do líquido • V_sub = volume submerso • g = gravidade',
        'O empuxo é igual ao peso do fluido deslocado: E = d_líq · V_sub · g.'
    ),

    // L29: Princípio de Pascal
    makeFormulaItem(29, 'fácil',
        'Complete a relação da Prensa Hidráulica (Princípio de Pascal):',
        'F₁ / A₁ = F₂ / A₂',
        [frac([s(0)], [s(1)]), t(' = '), frac([t('F₂')], [s(2)])],
        ['F₁', 'A₁', 'A₂', 'V₁', 'h₂'],
        [['F₁', 'A₁', 'A₂']],
        'F₁, F₂ = forças nos pistões • A₁, A₂ = áreas dos pistões',
        'A variação de pressão se transmite integralmente pelo fluido: F₁/A₁ = F₂/A₂.'
    ),

    // L30: Gravitação Universal e Kepler
    makeFormulaItem(30, 'fácil',
        'Complete a Lei da Gravitação Universal de Newton:',
        'F = G · (M · m) / d²',
        [t('F = G · '), frac([s(0), t(' · '), s(1)], [s(2)])],
        ['M', 'm', 'd²', 'd', 'R³', 'k₀'],
        [['M', 'm', 'd²'], ['m', 'M', 'd²']],
        'G = constante gravitacional • M, m = massas • d = distância',
        'A força gravitacional é proporcional ao produto das massas e inversamente proporcional ao quadrado da distância: F = G·M·m/d².'
    ),

    // L31: Termometria e Escalas
    makeFormulaItem(31, 'fácil',
        'Complete a conversão de temperatura de Celsius (T_C) para Kelvin (T_K):',
        'T_K = T_C + 273',
        [t('T_K = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['T_C', '+', '273', '-', '32', '100'],
        [['T_C', '+', '273'], ['273', '+', 'T_C']],
        'Escala Kelvin (absoluta) usada em Termodinâmica e Gases',
        'Para passar de Celsius para Kelvin, soma-se 273: T_K = T_C + 273.'
    ),

    // L32: Calorimetria: Calor Sensível e Latente
    makeFormulaItem(32, 'fácil',
        'Complete a Equação Fundamental da Calorimetria — Calor Sensível ("Que Macete"):',
        'Q = m · c · Δθ',
        [t('Q = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['m', 'c', 'Δθ', 'L', 'Δt', 'α'],
        [['m','c','Δθ'], ['m','Δθ','c'], ['c','m','Δθ'], ['c','Δθ','m'], ['Δθ','m','c'], ['Δθ','c','m']],
        'Q = calor • m = massa • c = calor específico • Δθ = variação de temperatura',
        'Quando há mudança de temperatura sem mudar o estado físico, usamos Q = m · c · Δθ ("Que Macete").'
    ),
    makeFormulaItem(32, 'médio',
        'Complete a fórmula do Calor Latente (mudança de estado físico, "Que Moleza"):',
        'Q = m · L',
        [t('Q = '), s(0), t(' · '), s(1)],
        ['m', 'L', 'c', 'Δθ', 'α'],
        [['m', 'L'], ['L', 'm']],
        'm = massa • L = calor latente da substância',
        'Na mudança de fase (fusão/ebulição) a temperatura fica constante e usamos Q = m · L.'
    ),

    // L33: Leis da Termodinâmica
    makeFormulaItem(33, 'fácil',
        'Complete a 1ª Lei da Termodinâmica (Conservação de Energia nos gases):',
        'ΔU = Q - W',
        [t('ΔU = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['Q', '-', 'W', '+', 'p', 'T'],
        [['Q', '-', 'W']],
        'ΔU = variação de energia interna • Q = calor • W = trabalho',
        'Pela 1ª Lei da Termodinâmica, a variação da energia interna é o calor recebido menos o trabalho realizado: ΔU = Q - W.'
    ),

    // L34: Óptica Geométrica e Reflexão
    makeFormulaItem(34, 'fácil',
        'Complete a Equação de Gauss para Espelhos Esféricos ("Fimose"):',
        '1/f = 1/p + 1/p\'',
        [frac([t('1')], [s(0)]), t(' = '), frac([t('1')], [s(1)]), t(' + '), frac([t('1')], [s(2)])],
        ['f', 'p', "p'", 'R', 'i', 'o'],
        [['f', 'p', "p'"], ['f', "p'", 'p']],
        'f = distância focal • p = distância do objeto • p\' = distância da imagem',
        'A Equação de Gauss relaciona foco, objeto e imagem: 1/f = 1/p + 1/p\'.'
    ),

    // L35: Lentes Esféricas e Refração
    makeFormulaItem(35, 'fácil',
        'Complete a Lei de Snell-Descartes para a Refração da luz:',
        'n₁ · sen(i) = n₂ · sen(r)',
        [s(0), t(' · '), s(1), t(' = n₂ · '), s(2)],
        ['n₁', 'sen(i)', 'sen(r)', 'cos(i)', 'cos(r)', 'λ'],
        [['n₁', 'sen(i)', 'sen(r)']],
        'n₁, n₂ = índices de refração • i = ângulo de incidência • r = ângulo de refração',
        'Na refração, o produto do índice de refração pelo seno do ângulo se conserva: n₁ · sen(i) = n₂ · sen(r).'
    ),

    // L36: Eletrostática e Carga Elétrica
    makeFormulaItem(36, 'fácil',
        'Complete a Lei de Coulomb para a Força Elétrica entre duas cargas:',
        'F = k₀ · (|Q₁ · Q₂|) / d²',
        [t('F = '), s(0), t(' · '), frac([s(1)], [s(2)])],
        ['k₀', '|Q₁ · Q₂|', 'd²', 'd', 'G', 'R'],
        [['k₀', '|Q₁ · Q₂|', 'd²']],
        'k₀ = constante eletrostática • Q₁, Q₂ = cargas • d = distância',
        'A força elétrica cresce com o produto das cargas e cai com o quadrado da distância: F = k₀ · |Q₁·Q₂| / d².'
    ),

    // L37: Circuitos Elétricos e Leis de Ohm
    makeFormulaItem(37, 'fácil',
        'Complete a 1ª Lei de Ohm (tensão, resistência e corrente):',
        'U = R · i',
        [t('U = '), s(0), t(' · '), s(1)],
        ['R', 'i', 'P', 'ρ', 'L'],
        [['R', 'i'], ['i', 'R']],
        'U = tensão (Volts) • R = resistência (Ω) • i = corrente (A)',
        'A 1ª Lei de Ohm relaciona ddp, resistência e corrente: U = R · i ("Você Ri").'
    ),
    makeFormulaItem(37, 'médio',
        'Complete a 2ª Lei de Ohm (resistência de um fio condutor):',
        'R = ρ · (L / A)',
        [t('R = '), s(0), t(' · '), frac([s(1)], [s(2)])],
        ['ρ', 'L', 'A', 'λ', 'μ', 'i'],
        [['ρ', 'L', 'A']],
        'ρ = resistividade do material • L = comprimento • A = área da seção',
        'Quanto mais longo o fio (L), maior a resistência; quanto mais grosso (A), menor a resistência: R = ρ · L / A.'
    ),

    // L38: Geradores, Receptores e Potência Elétrica
    makeFormulaItem(38, 'fácil',
        'Complete a fórmula principal da Potência Elétrica ("Piu"):',
        'P = U · i',
        [t('P = '), s(0), t(' · '), s(1)],
        ['U', 'i', 'R', 'Δt', 'E'],
        [['U', 'i'], ['i', 'U']],
        'P = potência (Watts) • U = tensão (V) • i = corrente (A)',
        'A potência elétrica é o produto da tensão pela corrente: P = U · i.'
    ),
    makeFormulaItem(38, 'médio',
        'Complete a Equação do Gerador Elétrico real (com resistência interna r):',
        'U = E - r · i',
        [t('U = '), s(0), t(' '), s(1), t(' '), s(2), t(' · i')],
        ['E', '-', 'r', '+', 'R', 'P'],
        [['E', '-', 'r']],
        'U = tensão útil • E = força eletromotriz (f.e.m.) • r = resistência interna',
        'O gerador perde tensão em sua resistência interna (r·i), entregando ao circuito U = E - r·i.'
    ),

    // L39: Ondulatória: Frequência e Comprimento de Onda
    makeFormulaItem(39, 'fácil',
        'Complete a Equação Fundamental da Ondulatória ("Vamos Lamber Ferida"):',
        'v = λ · f',
        [t('v = '), s(0), t(' · '), s(1)],
        ['λ', 'f', 'T', 'μ', 'ρ'],
        [['λ', 'f'], ['f', 'λ']],
        'v = velocidade da onda • λ = comprimento de onda • f = frequência',
        'A velocidade de propagação de qualquer onda é dada por v = λ · f (comprimento de onda vezes frequência).'
    ),
    makeFormulaItem(39, 'médio',
        'Isolando o comprimento de onda (λ) na Equação Fundamental da Ondulatória, complete:',
        'λ = v / f',
        [t('λ = '), frac([s(0)], [s(1)])],
        ['v', 'f', 'T', 'λ', '2'],
        [['v', 'f']],
        'v = velocidade • f = frequência • λ = comprimento de onda',
        'Como v = λ · f, isolando o comprimento de onda obtemos λ = v / f.'
    ),

    // L40: Acústica e Efeito Doppler
    makeFormulaItem(40, 'fácil',
        'Complete a relação inversa entre Período (T) e Frequência (f) de uma onda sonora:',
        'T = 1 / f',
        [t('T = '), frac([s(0)], [s(1)])],
        ['1', 'f', 'λ', 'v', '2π'],
        [['1', 'f']],
        'T = período (s) • f = frequência (Hz)',
        'O período é o tempo de uma oscilação completa, sendo o inverso da frequência: T = 1 / f.'
    ),

    // =========================================================================
    // QUÍMICA — FÍSICO-QUÍMICA & CÁLCULOS (9 LIÇÕES ESSENCIAIS)
    // =========================================================================
    // L45: Radioatividade e Decaimento
    makeFormulaItem(45, 'fácil',
        'Complete a fórmula da massa restante após x períodos de Meia-Vida:',
        'M_f = M_i / 2^x',
        [t('M_f = '), frac([s(0)], [s(1)])],
        ['M_i', '2^x', '2·x', 'x²', 't'],
        [['M_i', '2^x']],
        'M_f = massa final • M_i = massa inicial • x = número de meias-vidas',
        'A cada meia-vida a massa cai pela metade, logo após x meias-vidas: M_f = M_i / 2^x.'
    ),

    // L47: Concentração de Soluções e Molaridade
    makeFormulaItem(47, 'fácil',
        'Complete a fórmula da Concentração Molar (Molaridade):',
        'M = n₁ / V',
        [t('M = '), frac([s(0)], [s(1)])],
        ['n₁', 'V', 'm₁', 'MM', 'd'],
        [['n₁', 'V']],
        'M = molaridade (mol/L) • n₁ = mols do soluto • V = volume da solução (L)',
        'A molaridade relaciona o número de mols do soluto (n₁) pelo volume total da solução em litros (V).'
    ),
    makeFormulaItem(47, 'médio',
        'Complete a relação entre Concentração Comum (C), Densidade (d) e Título (τ):',
        'C = 1000 · d · τ',
        [t('C = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['1000', 'd', 'τ', '100', 'V', 'M'],
        [['1000','d','τ'], ['1000','τ','d']],
        'C em g/L • d = densidade (g/mL) • τ = título em massa',
        'A relação mágica de soluções que economiza tempo no vestibular é C = 1000 · d · τ.'
    ),

    // L48: Titulação e Diluição de Soluções
    makeFormulaItem(48, 'fácil',
        'Complete a equação fundamental da Diluição de Soluções:',
        'C_i · V_i = C_f · V_f',
        [s(0), t(' · '), s(1), t(' = C_f · '), s(2)],
        ['C_i', 'V_i', 'V_f', 'n', 'd'],
        [['C_i', 'V_i', 'V_f'], ['V_i', 'C_i', 'V_f']],
        'C_i, V_i = concentração e volume iniciais • C_f, V_f = finais',
        'Na diluição, a quantidade de soluto não muda quando adicionamos solvente: C_i · V_i = C_f · V_f.'
    ),

    // L50: Gases Ideais e Equação de Clapeyron
    makeFormulaItem(50, 'fácil',
        'Complete a Equação de Clapeyron dos Gases Ideais ("Por Você Nunca Rezei Tanto"):',
        'P · V = n · R · T',
        [t('P · V = '), s(0), t(' · '), s(1), t(' · '), s(2)],
        ['n', 'R', 'T', 'm', 'Q', 'ΔV'],
        [['n','R','T'], ['n','T','R'], ['R','n','T'], ['R','T','n'], ['T','n','R'], ['T','R','n']],
        'P = pressão • V = volume • n = mols • R = constante dos gases • T = temperatura (K)',
        'A Equação de Clapeyron relaciona pressão, volume, mols e temperatura absoluta (Kelvin): P·V = n·R·T.'
    ),

    // L51: Termoquímica e Entalpia
    makeFormulaItem(51, 'fácil',
        'Complete a fórmula da Variação de Entalpia (ΔH) de uma reação química:',
        'ΔH = H_prod - H_reag',
        [t('ΔH = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['H_prod', '-', 'H_reag', '+', 'E_a', 'Q'],
        [['H_prod', '-', 'H_reag']],
        'H_prod = entalpia dos produtos • H_reag = entalpia dos reagentes',
        'Variação é sempre final menos inicial: ΔH = H_produtos - H_reagentes. Se ΔH < 0 é exotérmica; se ΔH > 0 é endotérmica.'
    ),

    // L52: Cinética Química
    makeFormulaItem(52, 'fácil',
        'Complete a fórmula da Velocidade Média de uma reação química:',
        'v_m = |ΔQ| / Δt',
        [t('v_m = '), frac([s(0)], [s(1)])],
        ['|ΔQ|', 'Δt', 'k', 'E_a', 'ΔH'],
        [['|ΔQ|', 'Δt']],
        '|ΔQ| = variação da quantidade (mol, massa ou conc.) • Δt = intervalo de tempo',
        'A velocidade média mede quão rápido um reagente é consumido ou produto é formado no tempo: v_m = |ΔQ| / Δt.'
    ),

    // L53: Equilíbrio Químico
    makeFormulaItem(53, 'fácil',
        'Complete a estrutura da Constante de Equilíbrio (K_c):',
        'K_c = [Produtos] / [Reagentes]',
        [t('K_c = '), frac([s(0)], [s(1)])],
        ['[Produtos]', '[Reagentes]', 'ΔH', 'k', 'V'],
        [['[Produtos]', '[Reagentes]']],
        'Sólidos e líquidos puros não entram no K_c',
        'A constante K_c é sempre a razão das concentrações dos Produtos sobre os Reagentes elevados aos coeficientes.'
    ),

    // L54: pH e pOH
    makeFormulaItem(54, 'fácil',
        'Complete a relação entre pH e pOH em solução aquosa a 25 °C:',
        'pH + pOH = 14',
        [s(0), t(' + '), s(1), t(' = '), s(2)],
        ['pH', 'pOH', '14', '7', '10', 'K_w'],
        [['pH', 'pOH', '14'], ['pOH', 'pH', '14']],
        'A 25 °C, o produto iônico da água é 10⁻¹⁴',
        'A soma do pH com o pOH a 25 °C é sempre igual a 14: pH + pOH = 14.'
    ),

    // L55: Eletroquímica: Pilhas e Eletrólise
    makeFormulaItem(55, 'fácil',
        'Complete a fórmula da ddp (ΔE°) de uma Pilha usando os potenciais de redução:',
        'ΔE° = E°_maior - E°_menor',
        [t('ΔE° = '), s(0), t(' '), s(1), t(' '), s(2)],
        ['E°_maior', '-', 'E°_menor', '+', 'i', 'R'],
        [['E°_maior', '-', 'E°_menor']],
        'Na pilha espontânea, a ddp (ΔE°) é sempre positiva',
        'Para calcular a diferença de potencial da pilha: ΔE° = E°_red(maior) - E°_red(menor).'
    ),
];

$stmtExists = $pdo->prepare("SELECT id FROM questions WHERE lesson_id = ? AND question_type = 'formula_builder' AND question_text = ? LIMIT 1");
$stmtInsert = $pdo->prepare("
    INSERT INTO questions (
        lesson_id, exam_source, question_text,
        option_a, option_b, option_c, option_d, option_e,
        correct_option, explanation_text, difficulty, is_boss,
        question_type, formula_data
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'a', ?, ?, 0, 'formula_builder', ?)
");

$inserted = 0;
$skipped = 0;

foreach ($catalog as $item) {
    $stmtExists->execute([$item['lesson_id'], $item['question_text']]);
    if ($stmtExists->fetch()) {
        $skipped++;
        continue;
    }

    $formulaJson = json_encode($item['formula_data'], JSON_UNESCAPED_UNICODE);
    $display = $item['formula_data']['display_formula'];

    $stmtInsert->execute([
        $item['lesson_id'],
        $item['exam_source'],
        $item['question_text'],
        $display,
        '-',
        '-',
        '-',
        '-',
        $item['explanation_text'],
        $item['difficulty'],
        $formulaJson
    ]);
    $inserted++;
}

echo "[DONE] Migração concluída: {$inserted} fórmulas inseridas, {$skipped} já existentes (Total no catálogo: " . count($catalog) . ").\n";
