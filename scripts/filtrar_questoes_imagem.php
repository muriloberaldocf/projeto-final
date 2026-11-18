<?php
/**
 * Filtro de Imagens Necessárias — HipoGabarito
 *
 * Varre o banco de questões e identifica quais questões realmente DEPENDEM de
 * uma imagem (esquema reacional, gráfico, figura geométrica, circuito, mapa,
 * charge/tirinha, etc.) para serem resolvidas, ignorando questões 100% textuais.
 *
 * Uso CLI:
 *   php scripts/filtrar_questoes_imagem.php           (resumo + amostra)
 *   php scripts/filtrar_questoes_imagem.php --all     (lista completa das necessárias)
 *   php scripts/filtrar_questoes_imagem.php --json    (saída JSON para automação)
 */

require_once __DIR__ . '/../config/db.php';

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    checkAuth();
    header('Content-Type: text/html; charset=utf-8');
}

/**
 * Regras ponderadas para detectar dependência visual real (Regra de Ouro):
 * Peso >= 3 indica alta probabilidade de imagem NECESSÁRIA.
 */
function avaliarNecessidadeImagem(string $text, ?string $imageUrl = null): array
{
    $normalized = mb_strtolower($text, 'UTF-8');
    $score = 0;
    $reasons = [];

    $strongPatterns = [
        '/\b(na figura|da figura|a figura\s+(?:abaixo|acima|a seguir|mostra|representa|ilustra)|figura\s+\d)/u' => ['label' => 'Referência direta a figura', 'weight' => 4],
        '/\b(no gr[aá]fico|do gr[aá]fico|o gr[aá]fico\s+(?:abaixo|acima|a seguir|mostra|representa)|gr[aá]fico\s+\d)/u' => ['label' => 'Referência direta a gráfico', 'weight' => 4],
        '/\b(esquema\s+(?:reacional|abaixo|acima|a seguir|representado)|esquemas?\s+reacionais)/u' => ['label' => 'Esquema/Diagrama visual', 'weight' => 4],
        '/\b(estrutura\s+(?:molecular|qu[ií]mica|abaixo|a seguir|representada)|f[oó]rmula\s+estrutural)/u' => ['label' => 'Estrutura molecular/química', 'weight' => 4],
        '/\b(circuito\s+(?:el[eé]trico|abaixo|a seguir|representado|mostrado))/u' => ['label' => 'Circuito elétrico', 'weight' => 4],
        '/\b(charge|tirinha|quadrinho|cartum|infogr[aá]fico)\b/u' => ['label' => 'Charge/Tirinha/Infográfico', 'weight' => 4],
        '/\b(no mapa|do mapa|o mapa\s+(?:abaixo|acima|a seguir|mostra)|cartograma)/u' => ['label' => 'Mapa geográfico/histórico', 'weight' => 4],
        '/\b(observe\s+(?:a\s+imagem|a\s+figura|o\s+gr[aá]fico|o\s+esquema|o\s+mapa|a\s+tabela|a\s+charge|a\s+tirinha))/u' => ['label' => 'Comando "Observe..." visual', 'weight' => 4],
        '/\b(representad[oa]s?\s+(?:a seguir|abaixo|na imagem|na figura|no esquema))/u' => ['label' => 'Elemento representado visualmente', 'weight' => 3],
        '/\b(tri[aâ]ngulo|quadril[aá]tero|circunfer[eê]ncia|pol[ií]gono|plano cartesiano|cladograma|hereditograma)\b/u' => ['label' => 'Geometria/Biologia visual', 'weight' => 2],
        '/\b(a seguir|abaixo)\b/u' => ['label' => 'Referência posicional ("a seguir/abaixo")', 'weight' => 1],
    ];

    foreach ($strongPatterns as $regex => $meta) {
        if (preg_match($regex, $normalized)) {
            $score += $meta['weight'];
            $reasons[] = $meta['label'];
        }
    }

    // Se já tem imagem markdown embutida no texto ou image_url cadastrado
    $hasMarkdownImg = (bool)preg_match('/!\[.*?\]\(https?:\/\/[^\s\)]+\)/i', $text);
    $hasImage = !empty(trim((string)$imageUrl)) || $hasMarkdownImg;

    $isNecessary = ($score >= 3);

    return [
        'necessary' => $isNecessary,
        'score' => $score,
        'reasons' => array_values(array_unique($reasons)),
        'has_image' => $hasImage,
    ];
}

$sql = "
    SELECT
        q.id,
        q.exam_source,
        q.question_text,
        q.image_url,
        COALESCE(s.name, 'Geral') AS subject_name,
        COALESCE(l.title, 'Sem lição') AS lesson_title
    FROM questions q
    LEFT JOIN lessons l ON q.lesson_id = l.id
    LEFT JOIN units u ON l.unit_id = u.id
    LEFT JOIN subjects s ON u.subject_id = s.id
    ORDER BY s.name ASC, q.id ASC
";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$total = count($rows);
$necessaryMissing = [];
$necessaryWithImage = 0;
$textOnly = 0;
$bySubject = [];

foreach ($rows as $row) {
    $eval = avaliarNecessidadeImagem($row['question_text'], $row['image_url']);
    $subj = $row['subject_name'];
    if (!isset($bySubject[$subj])) {
        $bySubject[$subj] = ['total' => 0, 'necessary' => 0, 'missing' => 0, 'has_image' => 0];
    }
    $bySubject[$subj]['total']++;

    if ($eval['necessary']) {
        $bySubject[$subj]['necessary']++;
        if ($eval['has_image']) {
            $necessaryWithImage++;
            $bySubject[$subj]['has_image']++;
        } else {
            $bySubject[$subj]['missing']++;
            $necessaryMissing[] = [
                'id' => (int)$row['id'],
                'subject' => $subj,
                'lesson' => $row['lesson_title'],
                'exam_source' => $row['exam_source'],
                'score' => $eval['score'],
                'reasons' => $eval['reasons'],
                'preview' => mb_substr(preg_replace('/\s+/', ' ', trim($row['question_text'])), 0, 140, 'UTF-8') . '...',
            ];
        }
    } else {
        $textOnly++;
    }
}

if ($isCli) {
    $args = $argv ?? [];
    if (in_array('--json', $args, true)) {
        echo json_encode([
            'total_questions' => $total,
            'text_only' => $textOnly,
            'necessary_with_image' => $necessaryWithImage,
            'necessary_missing_count' => count($necessaryMissing),
            'by_subject' => $bySubject,
            'missing_questions' => $necessaryMissing,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
        exit(0);
    }

    echo "=== FILTRO DE IMAGENS NECESSARIAS (HIPOGABARITO) ===" . PHP_EOL;
    echo "Total de questoes analisadas : {$total}" . PHP_EOL;
    echo "100% textuais (sem imagem)   : {$textOnly}" . PHP_EOL;
    echo "Necessarias ja com imagem    : {$necessaryWithImage}" . PHP_EOL;
    echo "Necessarias SEM imagem       : " . count($necessaryMissing) . PHP_EOL . PHP_EOL;

    echo "--- Por Materia ---" . PHP_EOL;
    foreach ($bySubject as $subj => $st) {
        echo sprintf(
            "%-20s | Total: %4d | Necessarias: %3d | Com img: %3d | Faltando: %3d",
            $subj,
            $st['total'],
            $st['necessary'],
            $st['has_image'],
            $st['missing']
        ) . PHP_EOL;
    }

    $showAll = in_array('--all', $args, true);
    $limit = $showAll ? count($necessaryMissing) : min(15, count($necessaryMissing));
    if ($limit > 0) {
        echo PHP_EOL . "--- Amostra de Questoes que PRECISAM de Imagem ({$limit} de " . count($necessaryMissing) . ") ---" . PHP_EOL;
        for ($i = 0; $i < $limit; $i++) {
            $item = $necessaryMissing[$i];
            echo sprintf(
                "#%d [%s | %s] (score=%d: %s)\n   %s\n",
                $item['id'],
                $item['subject'],
                $item['exam_source'],
                $item['score'],
                implode(', ', $item['reasons']),
                $item['preview']
            );
        }
    }
    exit(0);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Filtro de Imagens Necessárias — HipoGabarito</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 p-6 font-sans">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900">Filtro de Imagens Necessárias</h1>
            <p class="text-sm text-slate-500 mt-1">Triagem automática de questões que dependem de figuras, gráficos, esquemas reacionais ou mapas (ignorando questões 100% textuais).</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-4">
                <div class="p-4 rounded-xl bg-slate-100"><div class="text-xs font-bold text-slate-500">TOTAL ANALISADAS</div><div class="text-2xl font-black"><?= $total ?></div></div>
                <div class="p-4 rounded-xl bg-emerald-50 text-emerald-800"><div class="text-xs font-bold">100% TEXTUAIS</div><div class="text-2xl font-black"><?= $textOnly ?></div></div>
                <div class="p-4 rounded-xl bg-indigo-50 text-indigo-800"><div class="text-xs font-bold">JÁ COM IMAGEM</div><div class="text-2xl font-black"><?= $necessaryWithImage ?></div></div>
                <div class="p-4 rounded-xl bg-amber-50 text-amber-800"><div class="text-xs font-bold">PRECISAM DE IMAGEM</div><div class="text-2xl font-black"><?= count($necessaryMissing) ?></div></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
            <h2 class="text-lg font-bold mb-3">Resumo por Matéria</h2>
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase bg-slate-100 text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Matéria</th>
                        <th class="px-3 py-2">Total</th>
                        <th class="px-3 py-2">Necessárias</th>
                        <th class="px-3 py-2">Com Imagem</th>
                        <th class="px-3 py-2">Faltando</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($bySubject as $subj => $st): ?>
                        <tr>
                            <td class="px-3 py-2 font-bold"><?= htmlspecialchars($subj) ?></td>
                            <td class="px-3 py-2"><?= $st['total'] ?></td>
                            <td class="px-3 py-2"><?= $st['necessary'] ?></td>
                            <td class="px-3 py-2 text-emerald-600 font-bold"><?= $st['has_image'] ?></td>
                            <td class="px-3 py-2 text-amber-600 font-bold"><?= $st['missing'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-lg font-bold mb-3">Questões Filtradas que Precisam de Imagem (<?= count($necessaryMissing) ?>)</h2>
            <div class="space-y-3">
                <?php foreach ($necessaryMissing as $item): ?>
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                            <span class="text-xs font-extrabold text-indigo-700">#<?= $item['id'] ?> • <?= htmlspecialchars($item['subject']) ?> (<?= htmlspecialchars($item['exam_source']) ?>)</span>
                            <span class="text-[11px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">Score <?= $item['score'] ?>: <?= htmlspecialchars(implode(', ', $item['reasons'])) ?></span>
                        </div>
                        <p class="text-xs text-slate-600"><?= htmlspecialchars($item['preview']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>
