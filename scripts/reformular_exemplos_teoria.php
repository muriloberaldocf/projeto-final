<?php
/**
 * Reformulação dos Exemplos Práticos — HipoGabarito
 *
 * Padroniza o bloco **Exemplo Prático** de todas as 164 lições no banco `lessons`
 * para a Ficha de Resolução em 4 Blocos:
 *   🎯 Problema: ...
 *   📋 Dados: ...
 *   ⚙️ Passo 1: ...
 *   ✅ Resultado: ...
 *
 * Uso CLI:
 *   php scripts/reformular_exemplos_teoria.php
 */

require_once __DIR__ . '/../config/db.php';

function reformularBlocoExemplo(string $body, string $lessonTitle): string
{
    $body = trim($body);
    if ($body === '') {
        return $body;
    }

    // Se já foi reformulado com 🎯 Problema:, não duplicar
    if (str_contains($body, '🎯 Problema:')) {
        return $body;
    }

    // Quebrar cadeias de "=>" ou "->" em linhas separadas para evitar fórmulas encavaladas
    $normalized = str_replace(["\r\n", "\r"], "\n", $body);
    $normalized = preg_replace('/\s*=>\s*/u', "\n", $normalized);

    $rawLines = array_values(array_filter(array_map('trim', explode("\n", $normalized)), fn($l) => $l !== ''));

    // Expandir linhas longas em sentenças claras
    $sentences = [];
    foreach ($rawLines as $line) {
        // Preservar abreviações como "ex:" / "obs."
        $safe = preg_replace('/\b(ex|obs|p\.ex|prof|sr|sra)\./iu', '$1@@DOT@@', $line);
        $parts = preg_split('/(?<=[.!?])\s+(?=[A-ZÁÉÍÓÚÂÊÔÃÕÇ0-9])/u', $safe) ?: [$safe];
        foreach ($parts as $p) {
            $p = trim(str_replace('@@DOT@@', '.', $p));
            if ($p !== '') {
                $sentences[] = $p;
            }
        }
    }

    if (count($sentences) === 0) {
        return $body;
    }

    $problem = '';
    $data = '';
    $steps = [];
    $result = '';
    $warnings = [];

    // 1. Identificar Problema (primeira frase com "?" ou primeira frase de contexto)
    $first = array_shift($sentences);
    if (str_contains($first, '?')) {
        $problem = $first;
    } else {
        $problem = "Aplicação prática de {$lessonTitle}: {$first}";
    }

    // 2. Classificar as demais frases em Dados, Passos, Alertas ou Resultado
    foreach ($sentences as $idx => $s) {
        if (preg_match('/^(cuidado|atenção|importante|nota|observação)\s*[:\-]?/iu', $s)) {
            $warnings[] = preg_replace('/^(cuidado|atenção|importante|nota|observação)\s*[:\-]?\s*/iu', '⚠️ Cuidado: ', $s);
        } elseif (preg_match('/^(portanto|logo|conclusão|resultado|resposta|note que)\b/iu', $s) || ($idx === count($sentences) - 1 && count($sentences) >= 2 && $result === '')) {
            $result = preg_replace('/^(resultado|resposta|conclusão)\s*[:\-]\s*/iu', '', $s);
        } elseif ($data === '' && preg_match('/^(dados|grandezas|valores|temos|no átomo|capital)\b/iu', $s)) {
            $data = preg_replace('/^(dados|valores)\s*[:\-]\s*/iu', '', $s);
        } else {
            $cleanStep = preg_replace('/^(?:passo\s*\d+\s*[:\-]?|\d+[\.\)]\s*|[•\-\*]\s*)/iu', '', $s);
            if ($cleanStep !== '') {
                $steps[] = $cleanStep;
            }
        }
    }

    // Montar saída padronizada em 4 blocos
    $out = [];
    $out[] = "🎯 Problema: {$problem}";
    if ($data !== '') {
        $out[] = "📋 Dados: {$data}";
    }
    $stepCounter = 1;
    foreach ($steps as $st) {
        $out[] = "⚙️ Passo {$stepCounter}: {$st}";
        $stepCounter++;
    }
    foreach ($warnings as $w) {
        $out[] = $w;
    }
    if ($result !== '') {
        $out[] = "✅ Resultado: {$result}";
    }

    return implode("\n", $out);
}

$stmt = $pdo->query("SELECT id, title, intro_text FROM lessons ORDER BY id ASC");
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
$skipped = 0;

$updateStmt = $pdo->prepare("UPDATE lessons SET intro_text = ? WHERE id = ?");

foreach ($lessons as $lesson) {
    $text = $lesson['intro_text'] ?? '';
    if (trim($text) === '') {
        $skipped++;
        continue;
    }

    // Localizar a seção **Exemplo Prático...** até o próximo cabeçalho **...**
    $pattern = '/(\*\*Exemplo[^\n*]*\*\*[^\n]*\n)([\s\S]*?)(?=\n[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\s]*\*\*[^*\n]+\*\*|\z)/u';

    $newText = preg_replace_callback($pattern, function ($matches) use ($lesson) {
        $header = $matches[1];
        $body = $matches[2];
        $reformatted = reformularBlocoExemplo($body, $lesson['title']);
        return $header . $reformatted . "\n";
    }, $text, 1, $count);

    if ($count > 0 && $newText !== null && $newText !== $text) {
        $updateStmt->execute([$newText, $lesson['id']]);
        $updated++;
    } else {
        $skipped++;
    }
}

echo "Reformulação concluída!" . PHP_EOL;
echo "Lições atualizadas : {$updated}" . PHP_EOL;
echo "Lições mantidas    : {$skipped}" . PHP_EOL;
