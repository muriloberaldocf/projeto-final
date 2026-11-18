<?php
/**
 * Adição de Questões de Análise de Gráficos em Matemática — HipoGabarito
 *
 * Gera 5 gráficos vetoriais SVG detalhados em `uploads/questions/` e cadastra
 * 5 questões inéditas de análise gráfica nas lições de Matemática:
 *  - Lição #6  (Equações e Inequações do 1º Grau — Interseção de Retas)
 *  - Lição #7  (Função Quadrática e Ponto de Vértice — Parábola de Lucro Máximo)
 *  - Lição #9  (Funções Exponenciais — Curva de Crescimento Exponencial)
 *  - Lição #15 (Geometria Analítica — Reta e Área no Plano Cartesiano)
 *  - Lição #17 (Estatística: Média, Moda e Mediana — Gráfico de Colunas)
 */

require_once __DIR__ . '/../config/db.php';

$qDir = __DIR__ . '/../uploads/questions';
if (!is_dir($qDir)) {
    mkdir($qDir, 0755, true);
}

$svgs = [];

// 1. Parábola de Lucro Máximo
$svgs['mat_grafico_parabola_lucro.svg'] = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 300" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="600" height="300" rx="16" fill="#ffffff"/>
  <text x="300" y="26" text-anchor="middle" font-size="14" font-weight="800" fill="#1e1b4b">Lucro Mensal L(x) em função da Quantidade Produzida x</text>

  <!-- Grade pontilhada -->
  <line x1="90" y1="70" x2="315" y2="70" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="5 4"/>
  <line x1="315" y1="70" x2="315" y2="215" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="5 4"/>

  <!-- Eixos -->
  <line x1="60" y1="215" x2="540" y2="215" stroke="#1e293b" stroke-width="2.2"/>
  <polygon points="540,210 552,215 540,220" fill="#1e293b"/>
  <line x1="90" y1="265" x2="90" y2="40" stroke="#1e293b" stroke-width="2.2"/>
  <polygon points="85,40 90,28 95,40" fill="#1e293b"/>

  <text x="530" y="242" text-anchor="end" font-size="12" font-weight="700" fill="#334155">x (milhares de unidades)</text>
  <text x="38" y="45" font-size="12" font-weight="700" fill="#334155">L(x) (R$ mil)</text>

  <!-- Parábola: raízes em x=2 (px=180) e x=8 (px=450), vértice em x=5 (px=315, py=70) -->
  <path d="M 135,260 Q 315,-105 495,260" fill="none" stroke="#4f46e5" stroke-width="3.5"/>

  <!-- Pontos notáveis -->
  <circle cx="180" cy="215" r="5.5" fill="#e11d48"/>
  <text x="172" y="236" text-anchor="middle" font-size="12" font-weight="800" fill="#be123c">2</text>

  <circle cx="450" cy="215" r="5.5" fill="#e11d48"/>
  <text x="458" y="236" text-anchor="middle" font-size="12" font-weight="800" fill="#be123c">8</text>

  <circle cx="315" cy="70" r="6" fill="#10b981"/>
  <text x="315" y="56" text-anchor="middle" font-size="12" font-weight="800" fill="#047857">V(Xᵥ, 9)</text>

  <text x="315" y="236" text-anchor="middle" font-size="12" font-weight="800" fill="#047857">Xᵥ</text>
  <text x="76" y="74" text-anchor="end" font-size="12" font-weight="800" fill="#047857">9</text>
  <text x="78" y="232" text-anchor="end" font-size="11" font-weight="700" fill="#64748b">0</text>
</svg>
SVG;

// 2. Interseção de Retas (Comparação de Planos)
$svgs['mat_grafico_retas_planos.svg'] = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 290" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="600" height="290" rx="16" fill="#ffffff"/>
  <text x="300" y="26" text-anchor="middle" font-size="14" font-weight="800" fill="#1e1b4b">Custo Total Mensal (R$) × Consumo de Dados (GB)</text>

  <!-- Guias do ponto de interseção (10, 60) -> px=280, py=135 -->
  <line x1="90" y1="135" x2="280" y2="135" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="5 4"/>
  <line x1="280" y1="135" x2="280" y2="235" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="5 4"/>

  <!-- Eixos -->
  <line x1="70" y1="235" x2="530" y2="235" stroke="#1e293b" stroke-width="2.2"/>
  <line x1="90" y1="255" x2="90" y2="40" stroke="#1e293b" stroke-width="2.2"/>

  <text x="520" y="260" text-anchor="end" font-size="12" font-weight="700" fill="#334155">Consumo x (GB)</text>
  <text x="40" y="42" font-size="12" font-weight="700" fill="#334155">Custo (R$)</text>

  <!-- Reta Plano A: começa em y=40 (py=168), passa por (10,60) (280,135), vai até (470, 102) -->
  <line x1="90" y1="168" x2="470" y2="102" stroke="#4f46e5" stroke-width="3.5"/>
  <text x="475" y="100" font-size="12" font-weight="800" fill="#4338ca">Plano A</text>

  <!-- Reta Plano B: começa em y=10 (py=218), passa por (10,60) (280,135), vai até (470, 52) -->
  <line x1="90" y1="218" x2="470" y2="52" stroke="#f59e0b" stroke-width="3.5"/>
  <text x="475" y="54" font-size="12" font-weight="800" fill="#b45309">Plano B</text>

  <!-- Rótulos nos eixos -->
  <circle cx="90" cy="168" r="4.5" fill="#4f46e5"/>
  <text x="78" y="172" text-anchor="end" font-size="12" font-weight="800" fill="#4338ca">40</text>

  <circle cx="90" cy="218" r="4.5" fill="#f59e0b"/>
  <text x="78" y="222" text-anchor="end" font-size="12" font-weight="800" fill="#b45309">10</text>

  <text x="78" y="139" text-anchor="end" font-size="12" font-weight="800" fill="#047857">60</text>
  <text x="280" y="255" text-anchor="middle" font-size="12" font-weight="800" fill="#047857">10</text>

  <circle cx="280" cy="135" r="6" fill="#10b981"/>
  <text x="280" y="120" text-anchor="middle" font-size="11.5" font-weight="800" fill="#047857">P(10, 60)</text>
</svg>
SVG;

// 3. Estatística: Gráfico de Colunas
$svgs['mat_grafico_estatistica_barras.svg'] = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 290" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="600" height="290" rx="16" fill="#ffffff"/>
  <text x="300" y="26" text-anchor="middle" font-size="14" font-weight="800" fill="#1e1b4b">Geração Mensal de Energia Solar (em MWh) — 1º Semestre</text>

  <!-- Linhas horizontais de grade -->
  <line x1="80" y1="190" x2="530" y2="190" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="80" y1="150" x2="530" y2="150" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="80" y1="110" x2="530" y2="110" stroke="#e2e8f0" stroke-width="1"/>
  <line x1="80" y1="70" x2="530" y2="70" stroke="#e2e8f0" stroke-width="1"/>

  <!-- Eixos -->
  <line x1="80" y1="230" x2="540" y2="230" stroke="#1e293b" stroke-width="2"/>
  <line x1="80" y1="230" x2="80" y2="45" stroke="#1e293b" stroke-width="2"/>

  <!-- Colunas: valores 40, 55, 55, 70, 80 (escala: 1 MWh = 2px a partir de y=230) -->
  <!-- Jan: 40 -> h=80, y=150 -->
  <rect x="115" y="150" width="48" height="80" rx="6" fill="#6366f1"/>
  <text x="139" y="142" text-anchor="middle" font-size="12" font-weight="800" fill="#3730a3">40</text>
  <text x="139" y="250" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Jan</text>

  <!-- Fev: 55 -> h=110, y=120 -->
  <rect x="195" y="120" width="48" height="110" rx="6" fill="#4f46e5"/>
  <text x="219" y="112" text-anchor="middle" font-size="12" font-weight="800" fill="#3730a3">55</text>
  <text x="219" y="250" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Fev</text>

  <!-- Mar: 55 -> h=110, y=120 -->
  <rect x="275" y="120" width="48" height="110" rx="6" fill="#4f46e5"/>
  <text x="299" y="112" text-anchor="middle" font-size="12" font-weight="800" fill="#3730a3">55</text>
  <text x="299" y="250" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Mar</text>

  <!-- Abr: 70 -> h=140, y=90 -->
  <rect x="355" y="90" width="48" height="140" rx="6" fill="#10b981"/>
  <text x="379" y="82" text-anchor="middle" font-size="12" font-weight="800" fill="#047857">70</text>
  <text x="379" y="250" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Abr</text>

  <!-- Mai: 80 -> h=160, y=70 -->
  <rect x="435" y="70" width="48" height="160" rx="6" fill="#059669"/>
  <text x="459" y="62" text-anchor="middle" font-size="12" font-weight="800" fill="#065f46">80</text>
  <text x="459" y="250" text-anchor="middle" font-size="12" font-weight="700" fill="#334155">Mai</text>
</svg>
SVG;

// 4. Curva Exponencial
$svgs['mat_grafico_exponencial.svg'] = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 290" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="600" height="290" rx="16" fill="#ffffff"/>
  <text x="300" y="26" text-anchor="middle" font-size="14" font-weight="800" fill="#1e1b4b">Crescimento de Cultura Bacteriana N(t) = N₀ · 2ᵗ</text>

  <!-- Guias -->
  <line x1="90" y1="185" x2="185" y2="185" stroke="#cbd5e1" stroke-dasharray="4 4"/>
  <line x1="185" y1="185" x2="185" y2="235" stroke="#cbd5e1" stroke-dasharray="4 4"/>
  <line x1="90" y1="145" x2="280" y2="145" stroke="#cbd5e1" stroke-dasharray="4 4"/>
  <line x1="280" y1="145" x2="280" y2="235" stroke="#cbd5e1" stroke-dasharray="4 4"/>
  <line x1="90" y1="75" x2="375" y2="75" stroke="#cbd5e1" stroke-dasharray="4 4"/>
  <line x1="375" y1="75" x2="375" y2="235" stroke="#cbd5e1" stroke-dasharray="4 4"/>

  <!-- Eixos -->
  <line x1="70" y1="235" x2="520" y2="235" stroke="#1e293b" stroke-width="2.2"/>
  <line x1="90" y1="255" x2="90" y2="40" stroke="#1e293b" stroke-width="2.2"/>
  <text x="515" y="260" text-anchor="end" font-size="12" font-weight="700" fill="#334155">Tempo t (horas)</text>
  <text x="35" y="44" font-size="12" font-weight="700" fill="#334155">N(t)</text>

  <!-- Curva -->
  <path d="M 90,205 Q 255,175 375,75 T 435,35" fill="none" stroke="#10b981" stroke-width="3.5"/>

  <!-- Pontos: (0,100), (1,200), (2,400), (3,800) -->
  <circle cx="90" cy="205" r="5" fill="#059669"/>
  <text x="78" y="209" text-anchor="end" font-size="11.5" font-weight="800" fill="#047857">100</text>

  <circle cx="185" cy="185" r="5" fill="#059669"/>
  <text x="78" y="189" text-anchor="end" font-size="11.5" font-weight="800" fill="#047857">200</text>
  <text x="185" y="253" text-anchor="middle" font-size="12" font-weight="800" fill="#334155">1</text>

  <circle cx="280" cy="145" r="5" fill="#059669"/>
  <text x="78" y="149" text-anchor="end" font-size="11.5" font-weight="800" fill="#047857">400</text>
  <text x="280" y="253" text-anchor="middle" font-size="12" font-weight="800" fill="#334155">2</text>

  <circle cx="375" cy="75" r="5.5" fill="#4f46e5"/>
  <text x="78" y="79" text-anchor="end" font-size="11.5" font-weight="800" fill="#4338ca">800</text>
  <text x="375" y="253" text-anchor="middle" font-size="12" font-weight="800" fill="#334155">3</text>
</svg>
SVG;

// 5. Geometria Analítica: Reta e Área do Triângulo
$svgs['mat_grafico_analitica_reta.svg'] = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 290" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="600" height="290" rx="16" fill="#ffffff"/>
  <text x="300" y="26" text-anchor="middle" font-size="14" font-weight="800" fill="#1e1b4b">Região Triangular Delimitada pela Reta r e pelos Eixos</text>

  <!-- Triângulo sombreado O(110,225), A(110,75), B(410,225) -->
  <polygon points="110,225 110,75 410,225" fill="#eef2ff" stroke="none"/>

  <!-- Eixos -->
  <line x1="70" y1="225" x2="520" y2="225" stroke="#1e293b" stroke-width="2.2"/>
  <line x1="110" y1="260" x2="110" y2="38" stroke="#1e293b" stroke-width="2.2"/>
  <text x="515" y="248" text-anchor="end" font-size="12" font-weight="800" fill="#334155">x</text>
  <text x="95" y="45" font-size="12" font-weight="800" fill="#334155">y</text>

  <!-- Reta r passando por A(0,6) e B(8,0) -->
  <line x1="70" y1="55" x2="460" y2="250" stroke="#4f46e5" stroke-width="3.5"/>
  <text x="455" y="235" font-size="13" font-weight="800" fill="#4338ca">reta r</text>

  <!-- Pontos A(0,6) e B(8,0) -->
  <circle cx="110" cy="75" r="5.5" fill="#e11d48"/>
  <text x="122" y="73" font-size="12.5" font-weight="800" fill="#be123c">A(0, 6)</text>

  <circle cx="410" cy="225" r="5.5" fill="#e11d48"/>
  <text x="410" y="246" text-anchor="middle" font-size="12.5" font-weight="800" fill="#be123c">B(8, 0)</text>

  <text x="96" y="242" font-size="12" font-weight="700" fill="#64748b">O(0,0)</text>
  <text x="215" y="185" font-size="13" font-weight="800" fill="#4338ca">Área = ?</text>
</svg>
SVG;

foreach ($svgs as $filename => $content) {
    file_put_contents($qDir . '/' . $filename, $content);
}

$newQuestions = [
    [
        'lesson_id'        => 7,
        'exam_source'      => 'ENEM — Análise Gráfica',
        'image_url'        => 'uploads/questions/mat_grafico_parabola_lucro.svg',
        'image_caption'    => 'Gráfico parabólico do lucro mensal L(x) em função da produção x',
        'question_text'    => "O departamento financeiro de uma fábrica modelou o lucro mensal \$L(x)\$, em milhares de reais, em função da quantidade \$x\$ de peças produzidas (em milhares de unidades) por meio da parábola representada no gráfico.\n\nSabendo que o gráfico intercepta o eixo horizontal nos pontos \$x = 2\$ e \$x = 8\$ e atinge seu valor máximo de \$9\$ mil reais no vértice \$V\$, a quantidade de peças que deve ser produzida para obter o lucro máximo é:",
        'option_a'         => '3.000 unidades',
        'option_b'         => '4.000 unidades',
        'option_c'         => '5.000 unidades',
        'option_d'         => '6.000 unidades',
        'option_e'         => '9.000 unidades',
        'correct_option'   => 'c',
        'explanation_text' => 'Pela simetria da parábola, a abscissa do vértice ($X_v$) é a média aritmética das raízes ($x_1 = 2$ e $x_2 = 8$): $X_v = (2 + 8) / 2 = 5$ milhares de unidades, ou seja, 5.000 unidades.',
        'difficulty'       => 'médio',
        'is_boss'          => 0,
    ],
    [
        'lesson_id'        => 6,
        'exam_source'      => 'ENEM — Análise Gráfica',
        'image_url'        => 'uploads/questions/mat_grafico_retas_planos.svg',
        'image_caption'    => 'Comparativo gráfico entre o custo mensal do Plano A e do Plano B',
        'question_text'    => "Uma operadora oferece dois planos de internet móvel, cujos custos mensais (em R$) variam linearmente de acordo com o consumo \$x\$ (em GB), conforme representado no gráfico.\n\nAnalisando o ponto de interseção \$P(10, 60)\$ e a inclinação das duas retas, é correto afirmar que:",
        'option_a'         => 'O Plano A é mais barato que o Plano B para qualquer consumo abaixo de 10 GB.',
        'option_b'         => 'Para um consumo exato de 10 GB, o Plano A custa R$ 40,00 e o Plano B custa R$ 60,00.',
        'option_c'         => 'Acima de 10 GB de consumo, o Plano A passa a ser mais econômico (menor custo) do que o Plano B.',
        'option_d'         => 'A taxa cobrada por GB adicional no Plano A (R$ 5,00/GB) é maior que a do Plano B (R$ 2,00/GB).',
        'option_e'         => 'O custo fixo inicial (para 0 GB) do Plano B é de R$ 40,00.',
        'correct_option'   => 'c',
        'explanation_text' => 'No gráfico, para $x > 10$ GB, a reta azul (Plano A, $C_A = 40 + 2x$) fica abaixo da reta laranja (Plano B, $C_B = 10 + 5x$), indicando menor custo total para quem consome mais de 10 GB.',
        'difficulty'       => 'fácil',
        'is_boss'          => 0,
    ],
    [
        'lesson_id'        => 17,
        'exam_source'      => 'ENEM — Análise Gráfica',
        'image_url'        => 'uploads/questions/mat_grafico_estatistica_barras.svg',
        'image_caption'    => 'Geração mensal de energia solar de Janeiro a Maio (em MWh)',
        'question_text'    => "O gráfico de colunas apresenta a geração mensal de energia solar (em MWh) de uma usina nos cinco primeiros meses do ano.\n\nCom base nos valores exibidos no gráfico (40, 55, 55, 70 e 80 MWh), os valores da **média aritmética**, da **mediana** e da **moda** dessa produção mensal são, respectivamente:",
        'option_a'         => '55 MWh, 55 MWh e 60 MWh',
        'option_b'         => '60 MWh, 55 MWh e 55 MWh',
        'option_c'         => '60 MWh, 60 MWh e 55 MWh',
        'option_d'         => '58 MWh, 55 MWh e 70 MWh',
        'option_e'         => '60 MWh, 55 MWh e 80 MWh',
        'correct_option'   => 'b',
        'explanation_text' => '1) Média = $(40 + 55 + 55 + 70 + 80) / 5 = 300 / 5 = 60$ MWh. 2) Mediana (termo central do rol ordenado $40, 55, 55, 70, 80$) = $55$ MWh. 3) Moda (valor mais frequente) = $55$ MWh.',
        'difficulty'       => 'fácil',
        'is_boss'          => 0,
    ],
    [
        'lesson_id'        => 9,
        'exam_source'      => 'FUVEST — Análise Gráfica',
        'image_url'        => 'uploads/questions/mat_grafico_exponencial.svg',
        'image_caption'    => 'Curva de crescimento exponencial da população bacteriana N(t)',
        'question_text'    => "O gráfico representa o crescimento do número de bactérias \$N(t)\$ em uma cultura em função do tempo \$t\$, medido em horas, segundo a lei exponencial \$N(t) = N_0 \\cdot 2^t\$.\n\nObservando os pontos destacados no gráfico, em quantas horas após o início do experimento (\$t = 0\$) a população atingirá **3.200 bactérias**?",
        'option_a'         => '4 horas',
        'option_b'         => '5 horas',
        'option_c'         => '6 horas',
        'option_d'         => '7 horas',
        'option_e'         => '8 horas',
        'correct_option'   => 'b',
        'explanation_text' => 'Pelo gráfico, em $t = 0$ temos $N_0 = 100$. Assim, $N(t) = 100 \cdot 2^t$. Igualando a 3.200: $100 \cdot 2^t = 3200 \Rightarrow 2^t = 32 \Rightarrow 2^t = 2^5 \Rightarrow t = 5$ horas.',
        'difficulty'       => 'médio',
        'is_boss'          => 0,
    ],
    [
        'lesson_id'        => 15,
        'exam_source'      => 'UNICAMP — Análise Gráfica',
        'image_url'        => 'uploads/questions/mat_grafico_analitica_reta.svg',
        'image_caption'    => 'Reta r interceptando os eixos cartesianos em A(0, 6) e B(8, 0)',
        'question_text'    => "No plano cartesiano da figura, a reta \$r\$ intercepta o eixo \$y\$ no ponto \$A(0, 6)\$ e o eixo \$x\$ no ponto \$B(8, 0)\$, delimitando com a origem \$O(0, 0)\$ um triângulo retângulo sombreado.\n\nA área dessa região triangular sombreada e o coeficiente angular \$m\$ da reta \$r\$ valem, respectivamente:",
        'option_a'         => 'Área = 48 e $m = -3/4$',
        'option_b'         => 'Área = 24 e $m = -3/4$',
        'option_c'         => 'Área = 24 e $m = 3/4$',
        'option_d'         => 'Área = 14 e $m = -4/3$',
        'option_e'         => 'Área = 48 e $m = -4/3$',
        'correct_option'   => 'b',
        'explanation_text' => '1) Área do triângulo retângulo de base $b = 8$ e altura $h = 6$: $A = (8 \cdot 6)/2 = 24$. 2) Coeficiente angular $m = \Delta y / \Delta x = (0 - 6)/(8 - 0) = -6/8 = -3/4$.',
        'difficulty'       => 'médio',
        'is_boss'          => 0,
    ],
];

$stmtCheck = $pdo->prepare("SELECT id FROM questions WHERE image_url = ? LIMIT 1");
$stmtIns = $pdo->prepare("
    INSERT INTO questions (
        lesson_id, exam_source, question_text, image_url, image_caption,
        option_a, option_b, option_c, option_d, option_e,
        correct_option, explanation_text, difficulty, is_boss
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$inserted = 0;
foreach ($newQuestions as $q) {
    $stmtCheck->execute([$q['image_url']]);
    if ($stmtCheck->fetchColumn()) {
        continue;
    }
    $stmtIns->execute([
        $q['lesson_id'],
        $q['exam_source'],
        $q['question_text'],
        $q['image_url'],
        $q['image_caption'],
        $q['option_a'],
        $q['option_b'],
        $q['option_c'],
        $q['option_d'],
        $q['option_e'],
        $q['correct_option'],
        $q['explanation_text'],
        $q['difficulty'],
        $q['is_boss'],
    ]);
    $inserted++;
}

// Vincular também os gráficos nos Exemplos Práticos das Lições #6, #7, #9, #15 e #17
$lessonImgs = [
    6  => '![Gráfico comparativo de duas funções do 1º grau](uploads/questions/mat_grafico_retas_planos.svg)',
    7  => '![Gráfico da parábola com raízes e Ponto de Vértice](uploads/questions/mat_grafico_parabola_lucro.svg)',
    9  => '![Gráfico da curva de crescimento exponencial](uploads/questions/mat_grafico_exponencial.svg)',
    15 => '![Gráfico da reta no plano cartesiano](uploads/questions/mat_grafico_analitica_reta.svg)',
    17 => '![Gráfico estatístico de colunas para Média, Moda e Mediana](uploads/questions/mat_grafico_estatistica_barras.svg)',
];

$stmtSelL = $pdo->prepare("SELECT intro_text FROM lessons WHERE id = ?");
$stmtUpdL = $pdo->prepare("UPDATE lessons SET intro_text = ? WHERE id = ?");
$linkedLessons = 0;

foreach ($lessonImgs as $lId => $mdImg) {
    $stmtSelL->execute([$lId]);
    $txt = $stmtSelL->fetchColumn();
    if ($txt && !str_contains($txt, 'mat_grafico_')) {
        $newTxt = preg_replace('/(\*\*Exemplo[^\n*]*\*\*[^\n]*\n)/u', '$1' . $mdImg . "\n", $txt, 1);
        if ($newTxt && $newTxt !== $txt) {
            $stmtUpdL->execute([$newTxt, $lId]);
            $linkedLessons++;
        }
    }
}

echo "Questoes de analise de graficos inseridas : {$inserted}" . PHP_EOL;
echo "Licoes de Matematica com grafico no exemplo: {$linkedLessons}" . PHP_EOL;
