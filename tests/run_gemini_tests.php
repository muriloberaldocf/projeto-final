<?php
/**
 * TESTES REAIS DOS 4 CTs PENDENTES DE REDAÇÃO / GEMINI API
 * Cobre: CT-RN08-01, CT-RN14-01, CT-RN15-01, CT-RN16-01
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../config/db.php';

$baseUrl = $argv[1] ?? 'http://localhost/2025/projeto-final';
$cookie = tempnam(sys_get_temp_dir(), 'hipo_gem_');
$ts = time() . '_' . random_int(100, 999);
$email = "gem_qa_{$ts}@hipo.test";
$pass = 'SenhaGem123';
$userId = null;
$tmpImg = null;

function req(string $url, string $method = 'GET', $body = null, ?string $cookieFile = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_CUSTOMREQUEST  => $method,
    ]);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $bodyStr = $raw !== false ? substr($raw, $hSize) : '';
    return ['status' => $status, 'body' => $bodyStr, 'json' => json_decode($bodyStr, true), 'error' => $err];
}

function postWithRetry(string $url, array $body, string $cookieFile): array {
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $res = req($url, 'POST', $body, $cookieFile);
        $msg = (string)($res['json']['message'] ?? '');
        if (($res['json']['success'] ?? false) === true || stripos($msg, '503') === false) {
            return $res;
        }
        echo "  (503 temporário na tentativa $attempt, aguardando 4s...)\n";
        sleep(4);
    }
    return $res;
}

try {
    // 1. Registrar usuário temporário
    req("$baseUrl/api/auth.php?action=register", 'POST', http_build_query([
        'name' => 'QA Gemini', 'email' => $email, 'password' => $pass
    ]), $cookie);
    $userId = (int)$pdo->query("SELECT id FROM users WHERE email = " . $pdo->quote($email))->fetchColumn();

    // 2. Obter CSRF token da página redacao.php
    $rPage = req("$baseUrl/redacao.php", 'GET', null, $cookie);
    $csrf = '';
    if (preg_match('/csrf_token["\']?\s*[:=]\s*["\']([a-f0-9]{32,})["\']/i', $rPage['body'], $m)) {
        $csrf = $m[1];
    } elseif (preg_match('/name=["\']csrf_token["\'][^>]*value=["\']([^"\']+)["\']/i', $rPage['body'], $m)) {
        $csrf = $m[1];
    }
    echo "User ID: $userId | CSRF: " . ($csrf ? substr($csrf, 0, 12) . '...' : 'MISSING') . "\n\n";

    // =========================================================================
    // TESTE A: CT-RN08-01 (XP para nota >= 900) & CT-RN16-01 (Detecção de IA)
    // =========================================================================
    $aiEssay = <<<TXT
Na contemporaneidade, observa-se que os desafios para a democratização do acesso à educação digital no Brasil representam um entrave significativo para o pleno exercício da cidadania. Nesse contexto, a Constituição Federal de 1988 assegura o direito fundamental à educação de qualidade a todos os cidadãos; todavia, na prática social, a desigualdade socioeconômica e a insuficiência de infraestrutura tecnológica nas escolas públicas impedem a efetivação dessa garantia constitucional. Diante desse cenário, torna-se imperativo analisar as causas estruturais desse problema e propor caminhos concretos para sua superação.

Em primeira análise, é indubitável que a negligência histórica na distribuição equitativa de recursos digitais acentua a exclusão escolar. Conforme o filósofo Zygmunt Bauman, em sua obra "Modernidade Líquida", as instituições frequentemente falham em acompanhar a velocidade das transformações sociais, gerando vulnerabilidade para os grupos menos favorecidos. Analogamente, milhões de estudantes da rede pública carecem de internet banda larga e dispositivos adequados, o que amplia o abismo educacional em relação ao ensino privado e perpetua ciclos de desigualdade de oportunidades no mercado de trabalho.

Outrossim, a ausência de formação continuada dos docentes para o uso pedagógico das novas tecnologias agrava a problemática. Segundo o educador Paulo Freire, a educação não transforma o mundo diretamente, mas transforma as pessoas que vão mudar o mundo. Sob essa ótica, mesmo quando equipamentos chegam às salas de aula, a falta de capacitação técnica impede que professores integrem ferramentas digitais de forma crítica e inclusiva, reduzindo o potencial emancipador do ensino contemporâneo.

Portanto, medidas urgentes são necessárias para reverter esse quadro. Cabe ao Ministério da Educação, em parceria com as Secretarias Estaduais e Municipais de Ensino, ampliar o programa de conectividade escolar e distribuir equipamentos eletrônicos aos estudantes de baixa renda, por meio do redirecionamento de verbas do Fundo Nacional de Desenvolvimento da Educação (FNDE) e da oferta de cursos gratuitos de letramento digital para professores, com o fito de garantir a inclusão tecnológica equitativa e efetivar o direito constitucional à educação de qualidade em todo o território nacional.
TXT;

    echo "--- Executando CT-RN08-01 & CT-RN16-01 (Redação completa estilo IA) ---\n";
    $xpBefore = (int)$pdo->query("SELECT xp FROM users WHERE id = $userId")->fetchColumn();
    $r1 = postWithRetry("$baseUrl/api/corrigir_redacao.php", [
        'csrf_token'    => $csrf,
        'banca'         => 'ENEM',
        'tema_custom'   => 'Desafios para a democratização do acesso à educação digital no Brasil',
        'tipo_envio'    => 'texto',
        'texto_redacao' => $aiEssay,
    ], $cookie);
    $xpAfter = (int)$pdo->query("SELECT xp FROM users WHERE id = $userId")->fetchColumn();
    $xpDiff = $xpAfter - $xpBefore;
    echo "HTTP={$r1['status']} | success=" . json_encode($r1['json']['success'] ?? null) . "\n";
    if (!($r1['json']['success'] ?? false)) {
        echo "ERRO: " . ($r1['json']['message'] ?? substr($r1['body'], 0, 300)) . "\n";
    } else {
        $rid = (int)($r1['json']['redacao_id'] ?? 0);
        $row = $pdo->query("SELECT * FROM redacoes WHERE id = $rid")->fetch(PDO::FETCH_ASSOC) ?: [];
        echo "JSON keys: " . implode(',', array_keys($r1['json'])) . "\n";
        echo "Redação ID=$rid | Nota=" . ($row['nota_final'] ?? $row['nota_total'] ?? $r1['json']['nota_final'] ?? 'N/A')
           . " | C1=" . ($row['nota_c1'] ?? $row['c1'] ?? '?')
           . " C2=" . ($row['nota_c2'] ?? $row['c2'] ?? '?')
           . " C3=" . ($row['nota_c3'] ?? $row['c3'] ?? '?')
           . " C4=" . ($row['nota_c4'] ?? $row['c4'] ?? '?')
           . " C5=" . ($row['nota_c5'] ?? $row['c5'] ?? '?') . "\n";
        $fb = json_decode((string)($row['feedback_json'] ?? '{}'), true) ?: [];
        $probIa = $row['probabilidade_ia'] ?? ($fb['probabilidade_ia'] ?? ($fb['detector_ia']['probabilidade'] ?? 'N/A'));
        echo "Probabilidade IA={$probIa} | XP ganho real=$xpDiff | DB cols: " . implode(',', array_keys($row)) . "\n";
    }

    // =========================================================================
    // TESTE B: CT-RN15-01 (ENEM sem Proposta de Intervenção -> C5 penalizada)
    // =========================================================================
    $noIntervEssay = <<<TXT
A questão da mobilidade urbana nas grandes metrópoles brasileiras é um tema amplamente debatido há décadas. O crescimento desordenado das cidades, aliado ao incentivo histórico ao transporte individual motorizado, resultou em congestionamentos constantes, poluição atmosférica e perda significativa na qualidade de vida dos trabalhadores que gastam horas no trânsito diariamente.

Além disso, o transporte público coletivo apresenta diversas falhas estruturais, como frotas antigas, superlotação nos horários de pico e tarifas elevadas que pesam no orçamento das famílias de baixa renda. Essa realidade desestimula o uso de ônibus, trens e metrôs, reforçando a dependência dos automóveis particulares e agravando os problemas ambientais e econômicos dos centros urbanos.

Em síntese, percebe-se que o trânsito caótico nas cidades brasileiras é fruto de escolhas históricas equivocadas e da falta de planejamento urbano eficiente. O problema continua afetando milhões de pessoas todos os dias e demonstra o quanto o país ainda precisa evoluir nesse aspecto.
TXT;

    echo "\n--- Executando CT-RN15-01 (ENEM sem Proposta de Intervenção) ---\n";
    $r2 = postWithRetry("$baseUrl/api/corrigir_redacao.php", [
        'csrf_token'    => $csrf,
        'banca'         => 'ENEM',
        'tema_custom'   => 'Desafios da mobilidade urbana no Brasil',
        'tipo_envio'    => 'texto',
        'texto_redacao' => $noIntervEssay,
    ], $cookie);
    echo "HTTP={$r2['status']} | success=" . json_encode($r2['json']['success'] ?? null) . "\n";
    if (!($r2['json']['success'] ?? false)) {
        echo "ERRO: " . ($r2['json']['message'] ?? substr($r2['body'], 0, 300)) . "\n";
    } else {
        $rid2 = (int)($r2['json']['redacao_id'] ?? 0);
        $row2 = $pdo->query("SELECT * FROM redacoes WHERE id = $rid2")->fetch(PDO::FETCH_ASSOC) ?: [];
        echo "Redação ID=$rid2 | Nota=" . ($row2['nota_final'] ?? $row2['nota_total'] ?? 'N/A')
           . " | C1=" . ($row2['nota_c1'] ?? $row2['c1'] ?? '?')
           . " C2=" . ($row2['nota_c2'] ?? $row2['c2'] ?? '?')
           . " C3=" . ($row2['nota_c3'] ?? $row2['c3'] ?? '?')
           . " C4=" . ($row2['nota_c4'] ?? $row2['c4'] ?? '?')
           . " C5=" . ($row2['nota_c5'] ?? $row2['c5'] ?? '?') . "\n";
    }

    // =========================================================================
    // TESTE C: CT-RN14-01 (OCR de imagem de redação -> transcrição + 5 competências)
    // =========================================================================
    echo "\n--- Executando CT-RN14-01 (OCR de imagem via arquivo_redacao) ---\n";
    $tmpImg = tempnam(sys_get_temp_dir(), 'hipo_ocr_') . '.png';
    $im = imagecreatetruecolor(900, 360);
    $white = imagecolorallocate($im, 255, 255, 255);
    $black = imagecolorallocate($im, 20, 20, 20);
    imagefilledrectangle($im, 0, 0, 900, 360, $white);
    $lines = [
        "A leitura na formacao critica dos jovens brasileiros",
        "",
        "O habito da leitura e fundamental para o desenvolvimento intelectual e social",
        "dos estudantes no Brasil. Contudo, o alto preco dos livros e a falta de",
        "bibliotecas publicas equipadas dificultam o acesso da populacao de baixa renda.",
        "",
        "Alem disso, o uso excessivo de redes sociais reduz o tempo dedicado a leitura",
        "profunda, prejudicando a interpretacao de textos e o repertorio sociocultural.",
        "",
        "Portanto, o Ministerio da Educacao deve ampliar bibliotecas escolares por meio",
        "de verbas publicas, a fim de formar leitores criticos em todo o pais."
    ];
    $y = 25;
    foreach ($lines as $ln) {
        imagestring($im, 5, 25, $y, $ln, $black);
        $y += 28;
    }
    imagepng($im, $tmpImg);
    imagedestroy($im);

    $r3 = postWithRetry("$baseUrl/api/corrigir_redacao.php", [
        'csrf_token'      => $csrf,
        'banca'           => 'ENEM',
        'tema_custom'     => 'A importância da leitura na formação dos jovens',
        'tipo_envio'      => 'arquivo',
        'arquivo_redacao' => new CURLFile($tmpImg, 'image/png', 'folha_redacao.png'),
    ], $cookie);
    echo "HTTP={$r3['status']} | success=" . json_encode($r3['json']['success'] ?? null) . "\n";
    if (!($r3['json']['success'] ?? false)) {
        echo "ERRO: " . ($r3['json']['message'] ?? substr($r3['body'], 0, 300)) . "\n";
    } else {
        $rid3 = (int)($r3['json']['redacao_id'] ?? 0);
        $row3 = $pdo->query("SELECT * FROM redacoes WHERE id = $rid3")->fetch(PDO::FETCH_ASSOC) ?: [];
        echo "Redação ID=$rid3 | Nota=" . ($row3['nota_final'] ?? $row3['nota_total'] ?? 'N/A')
           . " | C1=" . ($row3['nota_c1'] ?? $row3['c1'] ?? '?')
           . " C2=" . ($row3['nota_c2'] ?? $row3['c2'] ?? '?')
           . " C3=" . ($row3['nota_c3'] ?? $row3['c3'] ?? '?')
           . " C4=" . ($row3['nota_c4'] ?? $row3['c4'] ?? '?')
           . " C5=" . ($row3['nota_c5'] ?? $row3['c5'] ?? '?') . "\n";
        $ocrTxt = substr((string)($row3['texto_transcrito'] ?? $row3['texto_original'] ?? ''), 0, 140);
        echo "OCR Transcrito: {$ocrTxt}...\n";
    }

} finally {
    if ($userId) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
    }
    if ($tmpImg) @unlink($tmpImg);
    @unlink($cookie);
}
