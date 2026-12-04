<?php
/**
 * SUÍTE ESTENDIDA DE CASOS DE TESTE — HIPOGABARITO
 * Valida CTs pendentes/divergentes da planilha oficial + novos casos de teste (CT-NEW-01 a CT-NEW-12).
 * Execução: C:\xampp\php\php.exe tests\run_extended_tests.php
 * Seguro: usa usuários temporários isolados e limpa tudo ao final.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execução permitida apenas via CLI.');
}

require_once __DIR__ . '/../config/db.php';

$baseUrl = $argv[1] ?? 'http://localhost/2025/projeto-final';
$passed = 0;
$failed = 0;

function rec(string $id, string $cat, string $name, bool $ok, string $detail = ''): void {
    global $passed, $failed;
    if ($ok) $passed++; else $failed++;
    $tag = $ok ? '[PASS]' : '[FAIL]';
    echo sprintf("%s %s | %s — %s%s\n", $tag, $id, $cat, $name, $detail ? " ($detail)" : '');
}

function req(string $url, string $method = 'GET', $body = null, ?string $cookieFile = null, array $headers = []): array {
    $t0 = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CUSTOMREQUEST  => $method,
    ]);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $elapsed = round(microtime(true) - $t0, 3);

    $respBody = $raw !== false ? substr($raw, $headerSize) : '';
    return [
        'status' => $status,
        'body'   => $respBody,
        'json'   => json_decode($respBody, true),
        'time'   => $elapsed,
        'error'  => $err,
    ];
}

$cookieA = tempnam(sys_get_temp_dir(), 'hipo_ext_a_');
$cookieB = tempnam(sys_get_temp_dir(), 'hipo_ext_b_');
$ts = time() . '_' . random_int(100, 999);
$emailA = "ext_a_{$ts}@hipo.test";
$emailB = "ext_b_{$ts}@hipo.test";
$pass = 'SenhaExt123';
$userIdA = null;
$userIdB = null;
$fakeRateIp = '198.51.100.88';

try {
    // Criar usuários A (com payload XSS no nome para testar CT-RNF02-01 / CT-NEW-12) e B
    $xssName = "Aluno <script>alert(1)</script> QA";
    $rRegA = req("$baseUrl/api/auth.php?action=register", 'POST', http_build_query([
        'name' => $xssName, 'email' => $emailA, 'password' => $pass
    ]), $cookieA);
    $userIdA = (int)($pdo->query("SELECT id FROM users WHERE email = " . $pdo->quote($emailA))->fetchColumn() ?: 0);

    $rRegB = req("$baseUrl/api/auth.php?action=register", 'POST', http_build_query([
        'name' => 'Aluno B QA', 'email' => $emailB, 'password' => $pass
    ]), $cookieB);
    $userIdB = (int)($pdo->query("SELECT id FROM users WHERE email = " . $pdo->quote($emailB))->fetchColumn() ?: 0);

    // =========================================================================
    // PARTE 1: VALIDAÇÃO DE CTs PENDENTES / DIVERGENTES DA PLANILHA OFICIAL
    // =========================================================================

    // CT-RN01-02: Rota /admin/gerenciar_questoes.php (Planilha espera 403)
    $rAdmin = req("$baseUrl/admin/gerenciar_questoes.php", 'GET', null, $cookieA);
    rec('CT-RN01-02', 'Planilha/RBAC', 'Rota /admin/gerenciar_questoes.php retorna 403 para student',
        $rAdmin['status'] === 403, "HTTP real={$rAdmin['status']} (rota inexistente no projeto)");

    // CT-RN03-01: Rate Limit retorna HTTP 429 na 6ª tentativa
    $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$fakeRateIp]);
    $status6th = 0;
    $msg6th = '';
    for ($i = 1; $i <= 6; $i++) {
        $rl = req("$baseUrl/api/auth.php?action=login", 'POST', http_build_query([
            'email' => $emailA, 'password' => 'Errada999'
        ]), null, ["X-Forwarded-For: $fakeRateIp"]);
        if ($i === 6) {
            $status6th = $rl['status'];
            $msg6th = $rl['json']['message'] ?? '';
        }
    }
    $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$fakeRateIp]);
    rec('CT-RN03-01', 'Planilha/RateLimit', '6ª tentativa de login falha retorna HTTP 429',
        $status6th === 429, "HTTP real={$status6th}, msg={$msg6th}");

    // CT-RN06-01: XP exato da Lição Normal 100% (Planilha espera +60 XP = 35+25)
    $lessonId = (int)$pdo->query("SELECT id FROM lessons ORDER BY id ASC LIMIT 1")->fetchColumn();
    $rSub100 = req("$baseUrl/api/submit_lesson.php", 'POST', json_encode([
        'lesson_id' => $lessonId, 'stage' => 1, 'score_percent' => 100
    ]), $cookieA, ['Content-Type: application/json']);
    $xpEarned100 = (int)($rSub100['json']['xp_gained'] ?? $rSub100['json']['xp_earned'] ?? -1);
    rec('CT-RN06-01', 'Planilha/XP', 'Lição normal 100% concede +60 XP conforme planilha (35+25)',
        $xpEarned100 === 60, "XP real={$xpEarned100}");

    // CT-RN22-01: Painel admin rejeita questão com apenas 4 alternativas (HTTP 400)
    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$userIdB]);
    // Re-login B para atualizar $_SESSION['role'] = 'admin'
    req("$baseUrl/api/auth.php?action=login", 'POST', http_build_query(['email' => $emailB, 'password' => $pass]), $cookieB);
    $rQ4 = req("$baseUrl/admin/gerenciar_questoes.php", 'POST', json_encode([
        'lesson_id' => $lessonId,
        'question_text' => 'Quanto é 2 + 2?',
        'option_a' => '3', 'option_b' => '4', 'option_c' => '5', 'option_d' => '6', 'option_e' => '',
        'correct_option' => 'b'
    ]), $cookieB, ['Content-Type: application/json']);
    rec('CT-RN22-01', 'Planilha/Questões', 'Painel admin rejeita questão com apenas 4 alternativas (HTTP 400)',
        $rQ4['status'] === 400 && ($rQ4['json']['success'] ?? true) === false,
        "HTTP={$rQ4['status']}, msg=" . ($rQ4['json']['message'] ?? ''));

    // CT-RN12-01: Filtro anti-repetição de 5 dias civis em api/get_lesson.php
    $qIds = $pdo->query("SELECT id FROM questions WHERE lesson_id = $lessonId ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    if (count($qIds) >= 2) {
        $qAnswered = (int)$qIds[0];
        $pdo->prepare("INSERT INTO user_answers (user_id, question_id, is_correct, answered_at) VALUES (?, ?, 1, NOW())")
            ->execute([$userIdA, $qAnswered]);
        $rLes = req("$baseUrl/api/get_lesson.php?id=$lessonId", 'GET', null, $cookieA);
        $returnedIds = array_map(fn($q) => (int)$q['id'], $rLes['json']['questions'] ?? []);
        $excluded = !in_array($qAnswered, $returnedIds, true);
        rec('CT-RN12-01', 'Planilha/AntiRep', 'Questão acertada hoje é filtrada por 5 dias em get_lesson.php',
            $excluded, "q_acertada=$qAnswered, retornadas=" . implode(',', $returnedIds));
    } else {
        rec('CT-RN12-01', 'Planilha/AntiRep', 'Questão acertada hoje é filtrada por 5 dias', false, 'Lição sem questões suficientes');
    }

    // CT-RN13-01: Rejeitar anexo > 15 MB em api/corrigir_redacao.php
    // Primeiro obter CSRF token da página redacao.php
    $rRedPage = req("$baseUrl/redacao.php", 'GET', null, $cookieA);
    $csrf = '';
    if (preg_match('/csrf_token["\']?\s*[:=]\s*["\']([a-f0-9]{32,})["\']/i', $rRedPage['body'], $m)) {
        $csrf = $m[1];
    } elseif (preg_match('/name=["\']csrf_token["\'][^>]*value=["\']([^"\']+)["\']/i', $rRedPage['body'], $m)) {
        $csrf = $m[1];
    }
    $bigFile = tempnam(sys_get_temp_dir(), 'hipo_big_') . '.pdf';
    $fp = fopen($bigFile, 'wb');
    fwrite($fp, "%PDF-1.4\n" . str_repeat('A', 16 * 1024 * 1024));
    fclose($fp);
    $cfile = new CURLFile($bigFile, 'application/pdf', 'grande.pdf');
    $rBig = req("$baseUrl/api/corrigir_redacao.php", 'POST', [
        'csrf_token' => $csrf,
        'banca' => 'ENEM',
        'tema' => 'Teste tamanho',
        'arquivo' => $cfile,
    ], $cookieA);
    @unlink($bigFile);
    $bigRejected = ($rBig['status'] >= 400 || (($rBig['json']['success'] ?? true) === false));
    rec('CT-RN13-01', 'Planilha/Upload', 'Rejeita anexo de redação > 15 MB',
        $bigRejected, "HTTP={$rBig['status']}, msg=" . ($rBig['json']['message'] ?? substr($rBig['body'], 0, 80)));

    // CT-RN18-01: Equipar avatar sem XP suficiente retorna HTTP 400 (Planilha espera 400)
    $lockedAvatar = null;
    foreach (getAvatarBadgesCatalog() as $k => $v) {
        if (($v['xp'] ?? 0) >= 200) { $lockedAvatar = $k; break; }
    }
    $rAvLock = req("$baseUrl/api/update_avatar.php", 'POST', json_encode(['avatar_icon' => $lockedAvatar]), $cookieA, ['Content-Type: application/json']);
    rec('CT-RN18-01', 'Planilha/Cosméticos', 'Equipar avatar bloqueado por XP retorna HTTP 400',
        $rAvLock['status'] === 400 && ($rAvLock['json']['success'] ?? true) === false,
        "HTTP real={$rAvLock['status']}, success=" . json_encode($rAvLock['json']['success'] ?? null) . ", msg=" . ($rAvLock['json']['message'] ?? ''));

    // CT-RNF02-01: Higienização XSS no nome do usuário em dashboard.php e profile.php
    $rDash = req("$baseUrl/dashboard.php", 'GET', null, $cookieA);
    $rProf = req("$baseUrl/profile.php", 'GET', null, $cookieA);
    $xssEscaped = (strpos($rDash['body'], '<script>alert(1)</script>') === false)
               && (strpos($rProf['body'], '<script>alert(1)</script>') === false);
    rec('CT-RNF02-01', 'Planilha/XSS', 'Payload <script> no nome é escapado em dashboard.php e profile.php',
        $xssEscaped, $xssEscaped ? 'Nenhum <script> bruto renderizado' : 'XSS não escapado!');

    // CT-RNF04-01: Desempenho < 1,5s para Dashboard e APIs principais
    $rPerfRoad = req("$baseUrl/api/get_roadmap.php", 'GET', null, $cookieA);
    $rPerfMet  = req("$baseUrl/api/get_metrics.php", 'GET', null, $cookieA);
    $maxTime = max($rDash['time'], $rPerfRoad['time'], $rPerfMet['time']);
    rec('CT-RNF04-01', 'Planilha/Perf', 'Tempo de resposta Dashboard e APIs < 1,5s',
        $maxTime < 1.5, "dash={$rDash['time']}s, roadmap={$rPerfRoad['time']}s, metrics={$rPerfMet['time']}s");

    // =========================================================================
    // PARTE 2: NOVOS CASOS DE TESTE COMPLEMENTARES (CT-NEW-01 a CT-NEW-11)
    // =========================================================================

    // CT-NEW-01: Onboarding (401 anônimo, 405 GET, 200 POST + persiste no BD)
    $rOnbAnon = req("$baseUrl/api/complete_onboarding.php", 'POST');
    $rOnbGet  = req("$baseUrl/api/complete_onboarding.php", 'GET', null, $cookieA);
    $rOnbPost = req("$baseUrl/api/complete_onboarding.php", 'POST', null, $cookieA);
    $onbVal = (int)$pdo->query("SELECT onboarding_completed FROM users WHERE id = $userIdA")->fetchColumn();
    rec('CT-NEW-01', 'Onboarding', 'complete_onboarding valida auth (401), método (405) e persiste no BD',
        $rOnbAnon['status'] === 401 && $rOnbGet['status'] === 405 && ($rOnbPost['json']['success'] ?? false) === true && $onbVal === 1,
        "anon={$rOnbAnon['status']}, get={$rOnbGet['status']}, db=$onbVal");

    // CT-NEW-02: save_gemini_key.php rejeita anônimo e chave vazia
    $rGemAnon = req("$baseUrl/api/save_gemini_key.php", 'POST', http_build_query(['api_key' => 'abc']));
    $rGemEmpty = req("$baseUrl/api/save_gemini_key.php", 'POST', http_build_query(['api_key' => '']), $cookieA);
    rec('CT-NEW-02', 'Gemini/Segurança', 'save_gemini_key rejeita anônimo e api_key vazia',
        ($rGemAnon['json']['success'] ?? true) === false && ($rGemEmpty['json']['success'] ?? true) === false,
        "anon_http={$rGemAnon['status']}, empty_ok=" . json_encode($rGemEmpty['json']['success'] ?? null));

    // CT-NEW-03: Faixas de bônus de XP no Simulado (<75% = 0 bônus, 75-89% = +30 bônus)
    $rSimGen = req("$baseUrl/api/simulado.php?action=generate&banca=ENEM&count=10", 'GET', null, $cookieA);
    $simQs = $rSimGen['json']['questions'] ?? [];
    if (count($simQs) >= 10) {
        // 50% (5/10) -> esperado 5*3 = 15 XP (0 bônus)
        $ans50 = [];
        foreach (array_slice($simQs, 0, 10) as $idx => $q) {
            $correct = $pdo->query("SELECT correct_option FROM questions WHERE id = " . (int)$q['id'])->fetchColumn();
            $wrong = ($correct === 'a') ? 'b' : 'a';
            $ans50[(string)$q['id']] = ($idx < 5) ? $correct : $wrong;
        }
        $rSim50 = req("$baseUrl/api/simulado.php?action=submit", 'POST', json_encode([
            'banca' => 'ENEM', 'answers' => $ans50, 'time_spent' => 120
        ]), $cookieA, ['Content-Type: application/json']);
        $xp50 = (int)($rSim50['json']['xp_gained'] ?? $rSim50['json']['xp_earned'] ?? -1);

        // 80% (8/10) -> esperado 8*3 + 30 = 54 XP
        $ans80 = [];
        foreach (array_slice($simQs, 0, 10) as $idx => $q) {
            $correct = $pdo->query("SELECT correct_option FROM questions WHERE id = " . (int)$q['id'])->fetchColumn();
            $wrong = ($correct === 'a') ? 'b' : 'a';
            $ans80[(string)$q['id']] = ($idx < 8) ? $correct : $wrong;
        }
        $rSim80 = req("$baseUrl/api/simulado.php?action=submit", 'POST', json_encode([
            'banca' => 'ENEM', 'answers' => $ans80, 'time_spent' => 120
        ]), $cookieA, ['Content-Type: application/json']);
        $xp80 = (int)($rSim80['json']['xp_gained'] ?? $rSim80['json']['xp_earned'] ?? -1);

        rec('CT-NEW-03', 'Simulado/XP', 'Faixas de XP do simulado: 50% sem bônus (15 XP) e 80% com +30 bônus (54 XP)',
            $xp50 === 15 && $xp80 === 54, "xp50=$xp50, xp80=$xp80");
    } else {
        rec('CT-NEW-03', 'Simulado/XP', 'Faixas de XP do simulado', false, 'Menos de 10 questões geradas');
    }

    // CT-NEW-04: Simulado com parâmetros inválidos não retorna HTTP 500
    $rSimBad = req("$baseUrl/api/simulado.php?action=generate&banca=INVALIDA&count=9999", 'GET', null, $cookieA);
    rec('CT-NEW-04', 'Simulado/Validação', 'Simulado com banca inválida e count=9999 não gera HTTP 500',
        $rSimBad['status'] !== 500, "HTTP={$rSimBad['status']}");

    // CT-NEW-05: Não-regressão de nível e XP ao reprovar lição (RN-05)
    $before = $pdo->query("SELECT xp, level FROM users WHERE id = $userIdA")->fetch(PDO::FETCH_ASSOC);
    req("$baseUrl/api/submit_lesson.php", 'POST', json_encode([
        'lesson_id' => $lessonId, 'correct' => 1, 'total' => 5, 'mode' => 'normal'
    ]), $cookieA, ['Content-Type: application/json']);
    $after = $pdo->query("SELECT xp, level FROM users WHERE id = $userIdA")->fetch(PDO::FETCH_ASSOC);
    rec('CT-NEW-05', 'Leveling/RN-05', 'Reprovar lição nunca reduz XP nem nível do aluno',
        (int)$after['xp'] === (int)$before['xp'] && (int)$after['level'] === (int)$before['level'],
        "antes={$before['xp']}xp/lv{$before['level']}, depois={$after['xp']}xp/lv{$after['level']}");

    // CT-NEW-06: Upload de avatar > 2MB é rejeitado
    $bigImg = tempnam(sys_get_temp_dir(), 'hipo_av_') . '.png';
    $pngHeader = "\x89PNG\r\n\x1a\n";
    file_put_contents($bigImg, $pngHeader . str_repeat("\0", 3 * 1024 * 1024));
    $rBigAv = req("$baseUrl/api/upload_avatar.php", 'POST', [
        'avatar' => new CURLFile($bigImg, 'image/png', 'huge.png')
    ], $cookieA);
    @unlink($bigImg);
    rec('CT-NEW-06', 'Upload/Avatar', 'upload_avatar.php rejeita imagem acima do limite (> 2 MB)',
        ($rBigAv['json']['success'] ?? true) === false, "HTTP={$rBigAv['status']}, msg=" . ($rBigAv['json']['message'] ?? ''));

    // CT-NEW-07: PWA assets (manifest.json, sw.js, offline.html)
    $rMan = req("$baseUrl/manifest.json");
    $rSw  = req("$baseUrl/sw.js");
    $rOff = req("$baseUrl/offline.html");
    $manOk = $rMan['status'] === 200 && is_array($rMan['json']) && !empty($rMan['json']['name']);
    rec('CT-NEW-07', 'PWA', 'manifest.json (JSON válido), sw.js e offline.html retornam HTTP 200',
        $manOk && $rSw['status'] === 200 && $rOff['status'] === 200,
        "manifest={$rMan['status']}, sw={$rSw['status']}, offline={$rOff['status']}");

    // CT-NEW-08: Provas Oficiais e Formulário autenticados retornam HTTP 200
    $rProvas = req("$baseUrl/provas_oficiais.php", 'GET', null, $cookieA);
    $rForm   = req("$baseUrl/formulario.php", 'GET', null, $cookieA);
    rec('CT-NEW-08', 'Páginas', 'provas_oficiais.php e formulario.php carregam com HTTP 200 autenticados',
        $rProvas['status'] === 200 && $rForm['status'] === 200,
        "provas={$rProvas['status']}, formulario={$rForm['status']}");

    // CT-NEW-09: IDOR em amizades — usuário B não pode aceitar convite inexistente ou forjado
    $rIdor = req("$baseUrl/api/friends.php?action=accept", 'POST', json_encode(['friendship_id' => 999999]), $cookieB, ['Content-Type: application/json']);
    rec('CT-NEW-09', 'Segurança/IDOR', 'Aceitar friendship_id inexistente é bloqueado com segurança',
        ($rIdor['json']['success'] ?? true) === false, "HTTP={$rIdor['status']}, msg=" . ($rIdor['json']['message'] ?? ''));

    // CT-RNF07-01: Integridade referencial CASCADE ao excluir usuário
    $pdo->prepare("INSERT IGNORE INTO user_daily_activity (user_id, activity_date, xp_earned, lessons_completed) VALUES (?, CURDATE(), 50, 1)")
        ->execute([$userIdA]);
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userIdA]);
    $remDaily = (int)$pdo->query("SELECT COUNT(*) FROM user_daily_activity WHERE user_id = $userIdA")->fetchColumn();
    $remAns   = (int)$pdo->query("SELECT COUNT(*) FROM user_answers WHERE user_id = $userIdA")->fetchColumn();
    rec('CT-RNF07-01', 'Planilha/BD-ACID', 'Exclusão de usuário remove registros vinculados via ON DELETE CASCADE',
        $remDaily === 0 && $remAns === 0, "daily_restantes=$remDaily, answers_restantes=$remAns");
    $userIdA = null; // já removido

} finally {
    if ($userIdA) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userIdA]);
    }
    if ($userIdB) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userIdB]);
    }
    @unlink($cookieA);
    @unlink($cookieB);
}

echo "\n========================================\n";
echo "RESUMO ESTENDIDO: PASS=$passed | FAIL=$failed | TOTAL=" . ($passed + $failed) . "\n";
echo "========================================\n";
exit($failed > 0 ? 1 : 0);
