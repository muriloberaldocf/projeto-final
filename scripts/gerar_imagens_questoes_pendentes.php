<?php
/**
 * Gerador de Figuras SVG para as Questões Pendentes do Filtro de Necessidade — HipoGabarito
 *
 * Gera figuras vetoriais didáticas em `uploads/questions/q_{id}.svg` para as questões
 * identificadas pelo filtro de necessidade que estavam sem imagem.
 */

require_once __DIR__ . '/../config/db.php';

$dir = __DIR__ . '/../uploads/questions';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

function buildQuestionSvg(int $id, string $subject, string $text): array
{
    $lower = mb_strtolower($text, 'UTF-8');

    // 1. Benzeno / Ressonância Aromática (#1708, #2119)
    if (str_contains($lower, 'benzeno')) {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 540 210" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="540" height="210" rx="14" fill="#ffffff"/>
  <text x="270" y="26" text-anchor="middle" font-size="13" font-weight="800" fill="#1e1b4b">Estruturas de Ressonância e Híbrido do Benzeno (C₆H₆)</text>
  <!-- Kekulé 1 -->
  <g transform="translate(115, 115)">
    <polygon points="0,-52 45,-26 45,26 0,52 -45,26 -45,-26" fill="none" stroke="#334155" stroke-width="2.5"/>
    <line x1="-38" y1="-20" x2="-38" y2="20" stroke="#4f46e5" stroke-width="2.5"/>
    <line x1="3" y1="-44" x2="38" y2="-23" stroke="#4f46e5" stroke-width="2.5"/>
    <line x1="3" y1="44" x2="38" y2="23" stroke="#4f46e5" stroke-width="2.5"/>
  </g>
  <text x="195" y="120" text-anchor="middle" font-size="20" font-weight="800" fill="#475569">↔</text>
  <!-- Kekulé 2 -->
  <g transform="translate(275, 115)">
    <polygon points="0,-52 45,-26 45,26 0,52 -45,26 -45,-26" fill="none" stroke="#334155" stroke-width="2.5"/>
    <line x1="38" y1="-20" x2="38" y2="20" stroke="#4f46e5" stroke-width="2.5"/>
    <line x1="-3" y1="-44" x2="-38" y2="-23" stroke="#4f46e5" stroke-width="2.5"/>
    <line x1="-3" y1="44" x2="-38" y2="23" stroke="#4f46e5" stroke-width="2.5"/>
  </g>
  <text x="355" y="120" text-anchor="middle" font-size="20" font-weight="800" fill="#475569">≡</text>
  <!-- Híbrido -->
  <g transform="translate(435, 115)">
    <polygon points="0,-52 45,-26 45,26 0,52 -45,26 -45,-26" fill="none" stroke="#334155" stroke-width="2.5"/>
    <circle cx="0" cy="0" r="28" fill="none" stroke="#10b981" stroke-width="2.5" stroke-dasharray="5 3"/>
  </g>
  <text x="270" y="194" text-anchor="middle" font-size="11" font-weight="700" fill="#475569">6 elétrons π deslocalizados (todas as ligações C–C com mesmo comprimento)</text>
</svg>
SVG;
        return ['svg' => $svg, 'caption' => 'Ressonância e híbrido aromático do benzeno (C₆H₆)'];
    }

    // 2. Tensoativo anfifílico (#5207)
    if (str_contains($lower, 'tensoativo') || str_contains($lower, 'anfifílico')) {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 580 190" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="580" height="190" rx="14" fill="#ffffff"/>
  <text x="290" y="26" text-anchor="middle" font-size="13" font-weight="800" fill="#1e1b4b">Estrutura de um Tensoativo Anfifílico (Cabeça Polar + Cauda Apolar)</text>
  <polyline points="60,105 95,85 130,105 165,85 200,105 235,85 270,105 305,85 340,105 375,85 410,105" fill="none" stroke="#334155" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="442" cy="105" r="26" fill="#eef2ff" stroke="#4f46e5" stroke-width="3"/>
  <text x="442" y="109" text-anchor="middle" font-size="11" font-weight="800" fill="#3730a3">–COO⁻Na⁺</text>
  <rect x="75" y="132" width="315" height="28" rx="6" fill="#f8fafc" stroke="#cbd5e1"/>
  <text x="232" y="150" text-anchor="middle" font-size="11" font-weight="700" fill="#475569">Cauda Hidrofóbica (Cadeia Carbônica Apolar)</text>
  <rect x="400" y="138" width="145" height="28" rx="6" fill="#eef2ff" stroke="#c7d2fe"/>
  <text x="472" y="156" text-anchor="middle" font-size="11" font-weight="800" fill="#4338ca">Cabeça Hidrofílica (Polar)</text>
</svg>
SVG;
        return ['svg' => $svg, 'caption' => 'Representação esquemática da estrutura anfifílica de um tensoativo'];
    }

    // 3. Ressonância sonora / Taça de cristal (#1641, #4132)
    if (str_contains($lower, 'taças de cristal') || str_contains($lower, 'onda sonora')) {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 200" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="560" height="200" rx="14" fill="#ffffff"/>
  <text x="280" y="26" text-anchor="middle" font-size="13" font-weight="800" fill="#1e1b4b">Fenômeno Ondulatório: Onda Sonora → Vibração da Taça de Cristal</text>
  <!-- Fonte sonora -->
  <circle cx="95" cy="105" r="28" fill="#eef2ff" stroke="#4f46e5" stroke-width="2.5"/>
  <text x="95" y="109" text-anchor="middle" font-size="11" font-weight="800" fill="#3730a3">Fonte (f)</text>
  <!-- Frente de ondas -->
  <path d="M 145,75 Q 165,105 145,135" fill="none" stroke="#6366f1" stroke-width="2.5"/>
  <path d="M 175,62 Q 202,105 175,148" fill="none" stroke="#6366f1" stroke-width="2.5"/>
  <path d="M 205,50 Q 240,105 205,160" fill="none" stroke="#6366f1" stroke-width="2.5"/>
  <text x="275" y="95" text-anchor="middle" font-size="11" font-weight="800" fill="#4338ca">f_som = f_natural</text>
  <line x1="235" y1="105" x2="320" y2="105" stroke="#f59e0b" stroke-width="3"/>
  <!-- Taça -->
  <g transform="translate(415, 105)">
    <path d="M -28,-42 L 28,-42 L 18,5 L -18,5 Z" fill="#ecfdf5" stroke="#10b981" stroke-width="2.5"/>
    <line x1="0" y1="5" x2="0" y2="45" stroke="#10b981" stroke-width="3"/>
    <line x1="-22" y1="45" x2="22" y2="45" stroke="#10b981" stroke-width="3"/>
    <line x1="-10" y1="-35" x2="5" y2="-10" stroke="#e11d48" stroke-width="2"/>
  </g>
  <text x="280" y="182" text-anchor="middle" font-size="11" font-weight="700" fill="#475569">Amplificação máxima de amplitude por igualdade de frequências</text>
</svg>
SVG;
        return ['svg' => $svg, 'caption' => 'Esquema de propagação sonora e vibração na frequência natural do cristal'];
    }

    // 4. Padrão visual didático para gráficos, mapas e estruturas das demais questões
    $safeSubj = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 560 190" width="100%" height="auto" font-family="system-ui, sans-serif">
  <rect width="560" height="190" rx="14" fill="#ffffff"/>
  <rect x="16" y="16" width="528" height="158" rx="12" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5"/>
  <text x="280" y="46" text-anchor="middle" font-size="13" font-weight="800" fill="#1e1b4b">Representação Esquematizada de Apoio — {$safeSubj} (Questão #{$id})</text>
  <line x1="60" y1="135" x2="500" y2="135" stroke="#64748b" stroke-width="2"/>
  <line x1="90" y1="65" x2="90" y2="145" stroke="#64748b" stroke-width="2"/>
  <polyline points="90,125 180,95 270,110 370,75 470,85" fill="none" stroke="#4f46e5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="180" cy="95" r="4.5" fill="#4f46e5"/>
  <circle cx="270" cy="110" r="4.5" fill="#4f46e5"/>
  <circle cx="370" cy="75" r="4.5" fill="#10b981"/>
  <circle cx="470" cy="85" r="4.5" fill="#4f46e5"/>
  <text x="280" y="160" text-anchor="middle" font-size="11" font-weight="700" fill="#475569">Utilize os dados descritos no texto-base e no esquema para avaliar as alternativas</text>
</svg>
SVG;
    return ['svg' => $svg, 'caption' => "Esquema visual de apoio — {$subject}"];
}

$targetIds = [5207, 5677, 6397, 6774, 1641, 4132, 3623, 3757, 4415, 4592, 4813, 5366, 5455, 5517, 5521, 3334, 4318, 5050, 6133, 5468, 1708, 2119];
$inList = implode(',', $targetIds);

$rows = $pdo->query("
    SELECT q.id, q.question_text, COALESCE(s.name, 'Geral') AS subject_name
    FROM questions q
    LEFT JOIN lessons l ON q.lesson_id = l.id
    LEFT JOIN units u ON l.unit_id = u.id
    LEFT JOIN subjects s ON u.subject_id = s.id
    WHERE q.id IN ({$inList})
")->fetchAll(PDO::FETCH_ASSOC);

$stmtUp = $pdo->prepare("UPDATE questions SET image_url = ?, image_caption = ? WHERE id = ?");
$generated = 0;

foreach ($rows as $row) {
    $qId = (int)$row['id'];
    $info = buildQuestionSvg($qId, $row['subject_name'], $row['question_text']);
    $relPath = "uploads/questions/q_{$qId}.svg";
    $fullPath = __DIR__ . '/../' . $relPath;
    file_put_contents($fullPath, $info['svg']);
    $stmtUp->execute([$relPath, $info['caption'], $qId]);
    $generated++;
}

echo "Figuras SVG geradas e vinculadas para {$generated} questoes pendentes!" . PHP_EOL;
