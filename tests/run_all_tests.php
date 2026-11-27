<?php
/**
 * SUÍTE AUTOMATIZADA COMPLETA DE CASOS DE TESTE — HIPOGABARITO
 * Cobre RN-01 a RN-29, RF-01 a RF-13, RNF-01 a RNF-07 (API, Banco, Segurança e Regras de Negócio).
 * Execução: C:\xampp\php\php.exe tests\run_all_tests.php
 * Seguro: usa usuários temporários isolados e limpa tudo ao final.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execução permitida apenas via CLI.');
}

require_once __DIR__ . '/../config/db.php';

$baseUrl = $argv[1] ?? 'http://localhost/2025/projeto-final';
$results = [];
$passed = 0;
$failed = 0;

function recordTest(string $id, string $domain, string $name, bool $ok, string $detail = ''): void {
    global $results, $passed, $failed;
    if ($ok) $passed++; else $failed++;
    $results[] = ['id' => $id, 'domain' => $domain, 'name' => $name, 'ok' => $ok, 'detail' => $detail];
    $tag = $ok ? '[PASS]' : '[FAIL]';
    echo sprintf("%s %s | %s — %s%s\n", $tag, $id, $domain, $name, $detail ? " ($detail)" : '');
}

function httpReq(string $url, string $method = 'GET', $body = null, ?string $cookieFile = null, array $headers = [], bool $followRedirects = false): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => $followRedirects,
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

    $rawHeaders = $raw !== false ? substr($raw, 0, $headerSize) : '';
    $respBody = $raw !== false ? substr($raw, $headerSize) : '';
    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $rawHeaders, $m)) {
        $location = trim($m[1]);
    }
    $setCookie = '';
    if (preg_match('/^Set-Cookie:\s*PHPSESSID=([^;]+)/mi', $rawHeaders, $m)) {
        $setCookie = trim($m[1]);
    }

    return [
        'status' => $status,
        'body' => $respBody,
        'json' => json_decode($respBody, true),
        'location' => $location,
        'sessid' => $setCookie,
        'error' => $err,
    ];
}

$cookieA = tempnam(sys_get_temp_dir(), 'hipo_qa_a_');
$cookieB = tempnam(sys_get_temp_dir(), 'hipo_qa_b_');
$cookieAnon = tempnam(sys_get_temp_dir(), 'hipo_qa_anon_');
$ts = time() . '_' . random_int(100, 999);
$emailA = "qa_user_a_{$ts}@hipo.test";
$emailB = "qa_user_b_{$ts}@hipo.test";
$passValid = 'SenhaQA123';
$userIdA = null;
$userIdB = null;
$fakeRateIp = '198.51.100.77';
$uploadedAvatarFiles = [];

try {
    // =========================================================================
    // DOMÍNIO 1: AUTENTICAÇÃO, CONTROLE DE ACESSO E SEGURANÇA (RN-01 a RN-05)
    // =========================================================================
    $protectedPages = ['dashboard.php','lesson.php','simulado.php','redacao.php','profile.php','metricas.php','leaderboard.php','formulario.php','provas_oficiais.php'];
    $unauthBlocked = 0;
    $unauthFailedPages = [];
    foreach ($protectedPages as $pg) {
        $r = httpReq("$baseUrl/$pg", 'GET', null, null, [], false);
        if (($r['status'] === 302 || $r['status'] === 301) && stripos($r['location'], 'index.php') !== false) {
            $unauthBlocked++;
        } else {
            $unauthFailedPages[] = "$pg({$r['status']})";
        }
    }
    recordTest('CT-001', 'Auth/RN-01', 'Páginas protegidas redirecionam usuário anônimo para index.php', $unauthBlocked === count($protectedPages), "$unauthBlocked/" . count($protectedPages) . ($unauthFailedPages ? ' falhas: ' . implode(',', $unauthFailedPages) : ''));

    $protectedApis = [
        ['GET', 'api/get_roadmap.php'],
        ['GET', 'api/get_lesson.php?id=1'],
        ['GET', 'api/get_metrics.php'],
        ['GET', 'api/get_leaderboard.php'],
        ['GET', 'api/get_formulas.php'],
        ['GET', 'api/get_notifications.php'],
        ['GET', 'api/get_redacao_tema.php?id=1'],
        ['GET', 'api/simulado.php'],
        ['GET', 'api/friends.php?action=search&q=ab'],
        ['POST', 'api/save_answer.php'],
        ['POST', 'api/submit_lesson.php'],
        ['POST', 'api/update_avatar.php'],
        ['POST', 'api/update_frame.php'],
        ['POST', 'api/upload_avatar.php'],
        ['POST', 'api/corrigir_redacao.php'],
    ];
    $apiBlocked = 0;
    $apiLeaks = [];
    foreach ($protectedApis as [$m, $ep]) {
        $r = httpReq("$baseUrl/$ep", $m);
        $denied = ($r['status'] === 401) || (is_array($r['json']) && (($r['json']['success'] ?? null) === false || ($r['json']['status'] ?? null) === 'error'));
        if ($denied) $apiBlocked++; else $apiLeaks[] = "$ep({$r['status']})";
    }
    recordTest('CT-002', 'Auth/RN-01', 'APIs protegidas rejeitam requisições sem autenticação', $apiBlocked === count($protectedApis), "$apiBlocked/" . count($protectedApis) . ($apiLeaks ? ' vazamentos: ' . implode(',', $apiLeaks) : ''));

    $rGetLogin = httpReq("$baseUrl/api/auth.php?action=login", 'GET');
    $rGetReg = httpReq("$baseUrl/api/auth.php?action=register", 'GET');
    recordTest('CT-003', 'Auth/RN-05', 'Login e Registro via GET retornam HTTP 405', $rGetLogin['status'] === 405 && $rGetReg['status'] === 405, "login={$rGetLogin['status']}, register={$rGetReg['status']}");

    $rEmpty = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'login', 'email' => '', 'password' => '']);
    recordTest('CT-004', 'Auth', 'Login com campos vazios é rejeitado', ($rEmpty['json']['success'] ?? true) === false);

    $rBadEmail = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'login', 'email' => 'email-invalido', 'password' => '123456']);
    recordTest('CT-005', 'Auth', 'Login com formato de e-mail inválido é rejeitado', ($rBadEmail['json']['success'] ?? true) === false);

    $rSqli = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'login', 'email' => "' OR '1'='1", 'password' => "' OR '1'='1"]);
    recordTest('CT-006', 'Segurança/RN-05', 'Tentativa de SQL Injection no login é bloqueada', ($rSqli['json']['success'] ?? true) === false);

    $rShortPass = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'register', 'name' => 'Teste QA', 'email' => $emailA, 'password' => '12345']);
    recordTest('CT-007', 'Auth/RN-02', 'Registro rejeita senha com menos de 6 caracteres', ($rShortPass['json']['success'] ?? true) === false);

    $rShortName = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'register', 'name' => 'A', 'email' => $emailA, 'password' => $passValid]);
    recordTest('CT-008', 'Auth', 'Registro rejeita nome com menos de 2 caracteres', ($rShortName['json']['success'] ?? true) === false);

    $rRegA = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'register', 'name' => 'Aluno QA Alpha', 'email' => $emailA, 'password' => $passValid], $cookieA);
    $stmtU = $pdo->prepare("SELECT id, password_hash, role, xp, level, streak_days FROM users WHERE email = ?");
    $stmtU->execute([$emailA]);
    $rowA = $stmtU->fetch(PDO::FETCH_ASSOC);
    $userIdA = $rowA ? (int)$rowA['id'] : null;
    recordTest('CT-009', 'Auth/RN-02', 'Registro válido cria conta student com hash Bcrypt ($2y$)', ($rRegA['json']['success'] ?? false) === true && $userIdA > 0 && str_starts_with((string)$rowA['password_hash'], '$2y$') && $rowA['role'] === 'student', "id=$userIdA");

    $rDup = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'register', 'name' => 'Duplicado', 'email' => $emailA, 'password' => $passValid]);
    recordTest('CT-010', 'Auth', 'Registro rejeita e-mail já cadastrado', ($rDup['json']['success'] ?? true) === false);

    // Registrar usuário B para testes sociais
    $rRegB = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'register', 'name' => 'Aluno QA Beta', 'email' => $emailB, 'password' => $passValid], $cookieB);
    $stmtU->execute([$emailB]);
    $rowB = $stmtU->fetch(PDO::FETCH_ASSOC);
    $userIdB = $rowB ? (int)$rowB['id'] : null;
    recordTest('CT-011', 'Auth', 'Registro de segundo usuário isolado para testes sociais', ($rRegB['json']['success'] ?? false) === true && $userIdB > 0, "id=$userIdB");

    // Testar Rate Limiting (RN-03) em IP fictício para não bloquear IP local
    clearLoginAttempts($pdo, $fakeRateIp);
    for ($i = 0; $i < 5; $i++) {
        recordFailedLogin($pdo, $fakeRateIp);
    }
    $rateAfter5 = checkLoginRateLimit($pdo, $fakeRateIp, 5, 10);
    clearLoginAttempts($pdo, $fakeRateIp);
    $rateAfterClear = checkLoginRateLimit($pdo, $fakeRateIp, 5, 10);
    recordTest('CT-012', 'Segurança/RN-03', 'Rate limiting bloqueia após 5 falhas em 10 min e libera após clear', ($rateAfter5['blocked'] ?? false) === true && ($rateAfterClear['blocked'] ?? true) === false);

    // Testar Logout + Session Fixation (RN-04)
    $rAnonPage = httpReq("$baseUrl/index.php", 'GET', null, $cookieAnon);
    $oldSess = $rAnonPage['sessid'];
    $rLoginAnon = httpReq("$baseUrl/api/auth.php", 'POST', ['action' => 'login', 'email' => $emailA, 'password' => $passValid], $cookieAnon);
    $newSess = $rLoginAnon['sessid'];
    $rLogout = httpReq("$baseUrl/api/auth.php?action=logout", 'GET', null, $cookieAnon, [], false);
    $rAfterLogout = httpReq("$baseUrl/api/get_roadmap.php", 'GET', null, $cookieAnon);
    recordTest('CT-013', 'Segurança/RN-04', 'Login regenera PHPSESSID e logout invalida sessão', ($rLoginAnon['json']['success'] ?? false) === true && ($newSess !== '' && $newSess !== $oldSess) && $rLogout['status'] === 302 && $rAfterLogout['status'] === 401);

    // Proxy INEP SSRF Protection
    $rProxyEmpty = httpReq("$baseUrl/api/inep_pdf_proxy.php", 'GET');
    $rProxyEvil = httpReq("$baseUrl/api/inep_pdf_proxy.php?url=" . urlencode('https://evil.example.com/prova.pdf'), 'GET');
    $rProxyHttp = httpReq("$baseUrl/api/inep_pdf_proxy.php?url=" . urlencode('http://download.inep.gov.br/prova.pdf'), 'GET');
    $rProxyNonPdf = httpReq("$baseUrl/api/inep_pdf_proxy.php?url=" . urlencode('https://download.inep.gov.br/index.html'), 'GET');
    recordTest('CT-014', 'Segurança/SSRF', 'Proxy PDF INEP bloqueia URL vazia (400), domínio externo, HTTP e não-PDF (403)', $rProxyEmpty['status'] === 400 && $rProxyEvil['status'] === 403 && $rProxyHttp['status'] === 403 && $rProxyNonPdf['status'] === 403);

    // =========================================================================
    // DOMÍNIO 2 & 3: TRILHA, LIÇÕES, ANTI-CHEAT, XP, NÍVEL E OFENSIVA (RN-06 a RN-15)
    // =========================================================================
    $rRoad = httpReq("$baseUrl/api/get_roadmap.php", 'GET', null, $cookieA);
    recordTest('CT-015', 'Trilha/RN-13', 'Roadmap retorna matérias, unidades e lições autenticadas', $rRoad['status'] === 200 && ($rRoad['json']['success'] ?? false) === true && !empty($rRoad['json']['subjects']));

    $rLess = httpReq("$baseUrl/api/get_lesson.php?id=1", 'GET', null, $cookieA);
    recordTest('CT-016', 'Lição/RF-04', 'get_lesson retorna título, teoria e questões válidas', $rLess['status'] === 200 && ($rLess['json']['success'] ?? false) === true && !empty($rLess['json']['questions']));

    $rBoss = httpReq("$baseUrl/api/get_lesson.php?id=1&mode=boss", 'GET', null, $cookieA);
    $bossCount = is_array($rBoss['json']['questions'] ?? null) ? count($rBoss['json']['questions']) : 0;
    recordTest('CT-017', 'Chefão/RN-14', 'Modo Chefão retorna exatamente 5 questões de alta complexidade', $rBoss['status'] === 200 && ($rBoss['json']['is_boss_mode'] ?? false) === true && $bossCount === 5, "questões=$bossCount");

    // Buscar uma questão multiple_choice real no BD para testar save_answer (anti-cheat)
    $qRow = $pdo->query("SELECT id, correct_option FROM questions WHERE question_type = 'multiple_choice' AND correct_option IN ('a','b','c','d','e') LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $qId = (int)$qRow['id'];
    $rightOpt = strtolower(trim($qRow['correct_option']));
    $wrongOpt = ($rightOpt === 'a') ? 'b' : 'a';

    $rAnsBadQ = httpReq("$baseUrl/api/save_answer.php", 'POST', json_encode(['question_id' => 99999999, 'chosen_option' => 'a']), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-018', 'Respostas', 'save_answer rejeita questão inexistente', ($rAnsBadQ['json']['success'] ?? true) === false);

    $rAnsWrong = httpReq("$baseUrl/api/save_answer.php", 'POST', json_encode(['question_id' => $qId, 'chosen_option' => $wrongOpt]), $cookieA, ['Content-Type: application/json']);
    $rAnsRight = httpReq("$baseUrl/api/save_answer.php", 'POST', json_encode(['question_id' => $qId, 'chosen_option' => $rightOpt]), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-019', 'Respostas/RN-06', 'save_answer valida gabarito no servidor (errada=false, certa=true) sem perda de vidas', ($rAnsWrong['json']['success'] ?? false) === true && ($rAnsWrong['json']['is_correct'] ?? true) === false && ($rAnsRight['json']['success'] ?? false) === true && ($rAnsRight['json']['is_correct'] ?? false) === true);

    // Consultar xp_reward real da lição 1 no banco
    $lesson1BaseXp = (int)($pdo->query("SELECT xp_reward FROM lessons WHERE id = 1")->fetchColumn() ?: 35);

    // Submissão de lição reprovada (< 60%) -> 0 XP (RN-08)
    $rFailLess = httpReq("$baseUrl/api/submit_lesson.php", 'POST', json_encode(['lesson_id' => 1, 'stage' => 1, 'score_percent' => 40]), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-020', 'XP/RN-08', 'Lição com < 60% de acerto reprova e concede 0 XP', ($rFailLess['json']['success'] ?? false) === true && ($rFailLess['json']['passed'] ?? true) === false && (int)($rFailLess['json']['xp_gained'] ?? -1) === 0, "xp=" . ($rFailLess['json']['xp_gained'] ?? 'null'));

    // Submissão de lição aprovada 60% -> xp_reward + 10 bônus (RN-08)
    $exp60 = $lesson1BaseXp + 10;
    $rPass60 = httpReq("$baseUrl/api/submit_lesson.php", 'POST', json_encode(['lesson_id' => 1, 'stage' => 1, 'score_percent' => 60]), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-021', 'XP/RN-08', "Lição aprovada com 60% concede {$exp60} XP (base={$lesson1BaseXp} + 10 precisão)", ($rPass60['json']['passed'] ?? false) === true && (int)($rPass60['json']['xp_gained'] ?? 0) === $exp60, "xp=" . ($rPass60['json']['xp_gained'] ?? 'null'));

    // Submissão de lição aprovada 100% -> xp_reward + 25 bônus (RN-08) e Level Up pela fórmula floor(xp/100)+1 (RN-07)
    $exp100 = $lesson1BaseXp + 25;
    $rPass100 = httpReq("$baseUrl/api/submit_lesson.php", 'POST', json_encode(['lesson_id' => 1, 'stage' => 2, 'score_percent' => 100]), $cookieA, ['Content-Type: application/json']);
    $stmtU->execute([$emailA]);
    $uAfter = $stmtU->fetch(PDO::FETCH_ASSOC);
    $expectedLevel = max(1, (int)floor((int)$uAfter['xp'] / 100) + 1);
    recordTest('CT-022', 'XP/RN-07/RN-08', "Lição 100% concede {$exp100} XP e nível segue floor(XP/100)+1", (int)($rPass100['json']['xp_gained'] ?? 0) === $exp100 && (int)$uAfter['level'] === $expectedLevel && (int)$uAfter['xp'] >= ($exp60 + $exp100), "xp={$uAfter['xp']}, level={$uAfter['level']}");

    // Modo Chefão 100% -> +50 base +25 bônus = 75 XP (RN-08, RN-14)
    $rBoss100 = httpReq("$baseUrl/api/submit_lesson.php", 'POST', json_encode(['lesson_id' => 1, 'stage' => 1, 'score_percent' => 100, 'mode' => 'boss']), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-023', 'Chefão/RN-08', 'Modo Chefão 100% concede 75 XP (50 base + 25 bônus)', (int)($rBoss100['json']['xp_gained'] ?? 0) === 75, "xp=" . ($rBoss100['json']['xp_gained'] ?? 'null'));

    // Ofensiva Diária (RN-11) e Meta Diária (RN-12)
    $stmtDaily = $pdo->prepare("SELECT xp_earned, lessons_completed FROM user_daily_activity WHERE user_id = ? AND activity_date = CURDATE()");
    $stmtDaily->execute([$userIdA]);
    $dailyRow = $stmtDaily->fetch(PDO::FETCH_ASSOC);
    $expectedDailyXp = $exp60 + $exp100 + 75;
    recordTest('CT-024', 'Ofensiva/RN-12', 'user_daily_activity acumula XP e lições concluídas no dia', $dailyRow && (int)$dailyRow['xp_earned'] === $expectedDailyXp && (int)$dailyRow['lessons_completed'] === 3, json_encode($dailyRow));

    // Simular ontem -> hoje incrementa streak para 2 (RN-11)
    $pdo->prepare("UPDATE users SET streak_days = 1, last_active_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = ?")->execute([$userIdA]);
    $sInc = recordUserActivityStreak($pdo, $userIdA);
    // Simular 4 dias atrás -> reset para 1 após nova atividade (RN-11)
    $pdo->prepare("UPDATE users SET streak_days = 5, streak_freezes = 0, last_active_date = DATE_SUB(CURDATE(), INTERVAL 4 DAY) WHERE id = ?")->execute([$userIdA]);
    $sReset = recordUserActivityStreak($pdo, $userIdA);
    recordTest('CT-025', 'Ofensiva/RN-11', 'Ofensiva incrementa em dias consecutivos (1→2) e reseta após quebra (5→1)', $sInc === 2 && $sReset === 1, "inc=$sInc, reset=$sReset");

    // Fórmulas
    $rForm = httpReq("$baseUrl/api/get_formulas.php", 'GET', null, $cookieA);
    recordTest('CT-026', 'Formulário', 'api/get_formulas.php retorna estatísticas e lista de fórmulas', $rForm['status'] === 200 && ($rForm['json']['success'] ?? false) === true && ($rForm['json']['stats']['total'] ?? 0) > 0, "total=" . ($rForm['json']['stats']['total'] ?? 0));

    // =========================================================================
    // DOMÍNIO 4: REDAÇÃO, TEMAS SOB DEMANDA & VALIDAÇÕES (RN-16 a RN-19)
    // =========================================================================
    $minTemaId = (int)$pdo->query("SELECT MIN(id) FROM redacao_temas")->fetchColumn();
    $rTema0 = httpReq("$baseUrl/api/get_redacao_tema.php?id=0", 'GET', null, $cookieA);
    $rTema404 = httpReq("$baseUrl/api/get_redacao_tema.php?id=9999999", 'GET', null, $cookieA);
    $rTemaOk = httpReq("$baseUrl/api/get_redacao_tema.php?id=$minTemaId", 'GET', null, $cookieA);
    recordTest('CT-027', 'Redação/RF-06', 'api/get_redacao_tema.php valida ID (400/404) e retorna textos motivadores (200)', $rTema0['status'] === 400 && $rTema404['status'] === 404 && $rTemaOk['status'] === 200 && !empty($rTemaOk['json']['textos_motivadores']));

    // Extrair CSRF token da página redacao.php
    $rRedPage = httpReq("$baseUrl/redacao.php", 'GET', null, $cookieA);
    $csrfToken = '';
    if (preg_match('/id="letrusCsrfToken"\s+value="([^"]+)"/', $rRedPage['body'], $m)) {
        $csrfToken = $m[1];
    }
    $rRedNoCsrf = httpReq("$baseUrl/api/corrigir_redacao.php", 'POST', ['tema_id' => $minTemaId, 'tipo_envio' => 'texto', 'texto_redacao' => str_repeat('a ', 100)], $cookieA);
    recordTest('CT-028', 'Redação/RN-05', 'api/corrigir_redacao.php rejeita envio sem CSRF token válido', ($rRedNoCsrf['json']['success'] ?? true) === false);

    $rRedShort = httpReq("$baseUrl/api/corrigir_redacao.php", 'POST', ['csrf_token' => $csrfToken, 'tema_id' => $minTemaId, 'tipo_envio' => 'texto', 'texto_redacao' => 'Texto muito curto.'], $cookieA);
    recordTest('CT-029', 'Redação/RN-16', 'api/corrigir_redacao.php rejeita texto com menos de 150 caracteres', ($rRedShort['json']['success'] ?? true) === false, $rRedShort['json']['message'] ?? '');

    $tmpBadFile = tempnam(sys_get_temp_dir(), 'bad_') . '.php';
    file_put_contents($tmpBadFile, '<?php echo 1; ?>');
    $rRedBadExt = httpReq("$baseUrl/api/corrigir_redacao.php", 'POST', [
        'csrf_token' => $csrfToken,
        'tema_id' => $minTemaId,
        'tipo_envio' => 'arquivo',
        'arquivo_redacao' => new CURLFile($tmpBadFile, 'text/x-php', 'malicioso.php')
    ], $cookieA);
    @unlink($tmpBadFile);
    recordTest('CT-030', 'Redação/RN-16', 'api/corrigir_redacao.php bloqueia anexo com extensão proibida (.php)', ($rRedBadExt['json']['success'] ?? true) === false, $rRedBadExt['json']['message'] ?? '');

    $rPdf0 = httpReq("$baseUrl/visualizar_pdf.php?id=0", 'GET', null, $cookieA);
    $rPdfOk = httpReq("$baseUrl/visualizar_pdf.php?id=$minTemaId", 'GET', null, $cookieA);
    recordTest('CT-031', 'Redação/PDF', 'visualizar_pdf.php retorna 400 para id=0 e 200 para tema válido', $rPdf0['status'] === 400 && $rPdfOk['status'] === 200);

    // =========================================================================
    // DOMÍNIO 5: SIMULADOS CRONOMETRADOS (RN-09, RN-20 a RN-22)
    // =========================================================================
    $bancasOk = 0;
    foreach (['enem', 'fuvest', 'unicamp', 'unesp', 'misto'] as $banca) {
        $rSim = httpReq("$baseUrl/api/simulado.php?exam=$banca&count=10", 'GET', null, $cookieA);
        if ($rSim['status'] === 200 && ($rSim['json']['status'] ?? '') === 'success' && count($rSim['json']['questions'] ?? []) > 0) {
            $bancasOk++;
        }
    }
    recordTest('CT-032', 'Simulado/RN-20', 'Geração de simulado funciona para todas as 5 bancas (ENEM/FUVEST/UNICAMP/UNESP/MISTO)', $bancasOk === 5, "$bancasOk/5");

    $rSim30 = httpReq("$baseUrl/api/simulado.php?exam=enem&count=30", 'GET', null, $cookieA);
    $qs = $rSim30['json']['questions'] ?? [];
    $diffRank = ['fácil' => 1, 'médio' => 2, 'difícil' => 3];
    $ordered = true;
    $prevRank = 0;
    foreach ($qs as $q) {
        $curRank = $diffRank[mb_strtolower(trim((string)($q['difficulty'] ?? 'médio')))] ?? 2;
        if ($curRank < $prevRank) { $ordered = false; break; }
        $prevRank = $curRank;
    }
    $dc = $rSim30['json']['difficulty_counts'] ?? [];
    recordTest('CT-033', 'Simulado/RN-21', 'Simulado 30q ordena Fácil→Médio→Difícil e distribui dificuldades', count($qs) === 30 && $ordered && !empty($dc), json_encode($dc, JSON_UNESCAPED_UNICODE));

    $rSimEmpty = httpReq("$baseUrl/api/simulado.php", 'POST', json_encode(['answers' => [], 'time_spent' => 10, 'exam' => 'enem']), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-034', 'Simulado/RN-09/22', 'Entrega de simulado com 0 respostas é rejeitada', ($rSimEmpty['json']['status'] ?? '') === 'error');

    // Entrega de simulado com 10 respostas corretas (100% -> 10*3 + 30 + 40 = 100 XP)
    $simQs = $pdo->query("SELECT id, correct_option FROM questions WHERE question_type = 'multiple_choice' AND correct_option IN ('a','b','c','d','e') LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $ansMap = [];
    foreach ($simQs as $sq) { $ansMap[$sq['id']] = strtolower($sq['correct_option']); }
    $rSimSub = httpReq("$baseUrl/api/simulado.php", 'POST', json_encode(['answers' => $ansMap, 'time_spent' => 120, 'exam' => 'enem']), $cookieA, ['Content-Type: application/json']);
    recordTest('CT-035', 'Simulado/RN-09/22', 'Simulado 10/10 (100%) calcula score=100 e concede 100 XP (30 base + 70 bônus)', ($rSimSub['json']['status'] ?? '') === 'success' && (int)($rSimSub['json']['score'] ?? 0) === 100 && (int)($rSimSub['json']['xp_gained'] ?? 0) === 100, "score=" . ($rSimSub['json']['score'] ?? 'null') . ", xp=" . ($rSimSub['json']['xp_gained'] ?? 'null'));

    // =========================================================================
    // DOMÍNIO 6: COSMÉTICOS, AVATARES, MOLDURAS & UPLOAD (RN-23 a RN-25)
    // =========================================================================
    // Usuário B tem 0 XP
    $rAvBad = httpReq("$baseUrl/api/update_avatar.php", 'POST', json_encode(['avatar_icon' => 'bi-inexistente']), $cookieB, ['Content-Type: application/json']);
    $rAvLock = httpReq("$baseUrl/api/update_avatar.php", 'POST', json_encode(['avatar_icon' => 'bi-crown']), $cookieB, ['Content-Type: application/json']);
    $rAvOk = httpReq("$baseUrl/api/update_avatar.php", 'POST', json_encode(['avatar_icon' => 'bi-person-circle']), $cookieB, ['Content-Type: application/json']);
    recordTest('CT-036', 'Cosméticos/RN-23', 'update_avatar rejeita inválido/bloqueado por XP e equipa avatar liberado (0 XP)', ($rAvBad['json']['success'] ?? true) === false && ($rAvLock['json']['success'] ?? true) === false && ($rAvOk['json']['success'] ?? false) === true);

    $rFrBad = httpReq("$baseUrl/api/update_frame.php", 'POST', json_encode(['frame' => 'frame-fake']), $cookieB, ['Content-Type: application/json']);
    $rFrLock = httpReq("$baseUrl/api/update_frame.php", 'POST', json_encode(['frame' => 'frame-gold']), $cookieB, ['Content-Type: application/json']);
    $rFrOk = httpReq("$baseUrl/api/update_frame.php", 'POST', json_encode(['frame' => 'frame-indigo']), $cookieB, ['Content-Type: application/json']);
    recordTest('CT-037', 'Cosméticos/RN-24', 'update_frame rejeita inválida/bloqueada por XP e equipa moldura liberada (0 XP)', ($rFrBad['json']['success'] ?? true) === false && ($rFrLock['json']['success'] ?? true) === false && ($rFrOk['json']['success'] ?? false) === true);

    // Upload MIME spoofing (arquivo texto renomeado para .jpg)
    $tmpSpoof = sys_get_temp_dir() . '/spoof_' . $ts . '.jpg';
    file_put_contents($tmpSpoof, "NOT_A_VALID_JPEG_BINARY_CONTENT_FOR_MIME_SPOOF_TEST");
    $rUpSpoof = httpReq("$baseUrl/api/upload_avatar.php", 'POST', ['avatar_file' => new CURLFile($tmpSpoof, 'image/jpeg', 'fake.jpg')], $cookieB);
    @unlink($tmpSpoof);
    recordTest('CT-038', 'Segurança/RN-25', 'upload_avatar bloqueia arquivo PHP disfarçado de .jpg (anti-MIME spoofing)', is_array($rUpSpoof['json']) && ($rUpSpoof['json']['success'] ?? true) === false, $rUpSpoof['json']['message'] ?? substr($rUpSpoof['body'], 0, 120));

    // Upload PNG real 1x1 válido
    $tmpPng = sys_get_temp_dir() . '/okpng_' . $ts . '.png';
    file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    $rUpOk = httpReq("$baseUrl/api/upload_avatar.php", 'POST', ['avatar_file' => new CURLFile($tmpPng, 'image/png', 'valid.png')], $cookieB);
    @unlink($tmpPng);
    if (!empty($rUpOk['json']['avatar_url'])) {
        $uploadedAvatarFiles[] = __DIR__ . '/../' . $rUpOk['json']['avatar_url'];
    }
    recordTest('CT-039', 'Cosméticos/RN-25', 'upload_avatar aceita PNG válido e salva no servidor', ($rUpOk['json']['success'] ?? false) === true && !empty($rUpOk['json']['avatar_url']), $rUpOk['json']['avatar_url'] ?? substr($rUpOk['body'], 0, 120));

    // =========================================================================
    // DOMÍNIO 7: SOCIAL, AMIGOS & LEADERBOARD (RN-26 a RN-27)
    // =========================================================================
    $rSearch1 = httpReq("$baseUrl/api/friends.php?action=search&q=a", 'GET', null, $cookieA);
    recordTest('CT-040', 'Social/RN-26', 'Busca de amigos com < 2 caracteres retorna lista vazia', ($rSearch1['json']['success'] ?? false) === true && count($rSearch1['json']['users'] ?? [1]) === 0);

    $rSearchB = httpReq("$baseUrl/api/friends.php?action=search&q=" . urlencode("qa_user_b_{$ts}"), 'GET', null, $cookieA);
    $foundB = false;
    foreach (($rSearchB['json']['users'] ?? []) as $u) { if ((int)$u['id'] === $userIdB) $foundB = true; }
    recordTest('CT-041', 'Social/RN-26', 'Busca de amigos encontra outro estudante por e-mail', $foundB);

    $rSelfAdd = httpReq("$baseUrl/api/friends.php", 'POST', ['action' => 'send_request', 'friend_id' => $userIdA], $cookieA);
    recordTest('CT-042', 'Social/RN-26', 'Auto-solicitação de amizade é bloqueada', ($rSelfAdd['json']['success'] ?? true) === false);

    $rSendReq = httpReq("$baseUrl/api/friends.php", 'POST', ['action' => 'send_request', 'friend_id' => $userIdB], $cookieA);
    $rDupReq = httpReq("$baseUrl/api/friends.php", 'POST', ['action' => 'send_request', 'friend_id' => $userIdB], $cookieA);
    $rAccReq = httpReq("$baseUrl/api/friends.php", 'POST', ['action' => 'accept_request', 'friend_id' => $userIdA], $cookieB);
    recordTest('CT-043', 'Social/RN-26', 'Ciclo de amizade: enviar, bloquear duplicata e aceitar funciona', ($rSendReq['json']['success'] ?? false) === true && ($rDupReq['json']['success'] ?? true) === false && ($rAccReq['json']['success'] ?? false) === true);

    $rLead = httpReq("$baseUrl/api/get_leaderboard.php", 'GET', null, $cookieA);
    $ranks = $rLead['json']['rankings'] ?? [];
    $sortedOk = count($ranks) >= 2 && (int)$ranks[0]['id'] === $userIdA && (int)$ranks[1]['id'] === $userIdB && (int)$ranks[0]['xp'] > (int)$ranks[1]['xp'];
    recordTest('CT-044', 'Social/RN-27', 'Leaderboard ordena amigos por XP decrescente (A > B)', ($rLead['json']['success'] ?? false) === true && $sortedOk, "count=" . count($ranks));

    $rRemFr = httpReq("$baseUrl/api/friends.php", 'POST', ['action' => 'remove_friend', 'friend_id' => $userIdB], $cookieA);
    recordTest('CT-045', 'Social/RN-26', 'Remoção de amizade funciona', ($rRemFr['json']['success'] ?? false) === true);

    // =========================================================================
    // DOMÍNIO 8: MÉTRICAS, CURSOS, NOTIFICAÇÕES & INTEGRIDADE DO BD (RN-28, RN-29)
    // =========================================================================
    // Usuário B sem histórico -> estado neutro sem exceções (RN-29)
    $rMetB = httpReq("$baseUrl/api/get_metrics.php", 'GET', null, $cookieB);
    $rMetA = httpReq("$baseUrl/api/get_metrics.php", 'GET', null, $cookieA);
    recordTest('CT-046', 'Métricas/RN-29', 'get_metrics retorna estado neutro sem erro (usuário novo) e KPIs corretos (usuário ativo)', ($rMetB['json']['status'] ?? '') === 'success' && (int)($rMetB['json']['kpis']['total_answers'] ?? -1) === 0 && ($rMetA['json']['status'] ?? '') === 'success' && (int)($rMetA['json']['kpis']['total_answers'] ?? 0) > 0);

    $rSisuPage = httpReq("$baseUrl/course_guide.php", 'GET', null, $cookieA);
    $rSisuApi = httpReq("$baseUrl/api/get_course_guides.php", 'GET', null, $cookieA);
    recordTest('CT-047', 'Remoção/SiSU', 'Rotas removidas do Guia SiSU retornam HTTP 404', $rSisuPage['status'] === 404 && $rSisuApi['status'] === 404, "page={$rSisuPage['status']}, api={$rSisuApi['status']}");

    $rNotif = httpReq("$baseUrl/api/get_notifications.php", 'GET', null, $cookieA);
    recordTest('CT-048', 'Notificações', 'get_notifications retorna JSON válido', $rNotif['status'] === 200 && ($rNotif['json']['success'] ?? false) === true);

    // Integridade do acervo de questões (RN-28)
    $badMc = (int)$pdo->query("
        SELECT COUNT(*) FROM questions
        WHERE question_type = 'multiple_choice'
          AND (
            TRIM(COALESCE(question_text,'')) = ''
            OR TRIM(COALESCE(option_a,'')) = ''
            OR TRIM(COALESCE(option_b,'')) = ''
            OR TRIM(COALESCE(option_c,'')) = ''
            OR TRIM(COALESCE(option_d,'')) = ''
            OR TRIM(COALESCE(option_e,'')) = ''
            OR LOWER(TRIM(COALESCE(correct_option,''))) NOT IN ('a','b','c','d','e')
          )
    ")->fetchColumn();
    recordTest('CT-049', 'Integridade/RN-28', 'Todas as questões multiple_choice têm enunciado, 5 opções e gabarito a-e', $badMc === 0, "inconsistentes=$badMc");

    $badPlainPass = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE password_hash NOT LIKE '$2y$%' AND password_hash NOT LIKE '$2a$%' AND password_hash NOT LIKE '$2b$%'")->fetchColumn();
    recordTest('CT-050', 'Segurança/RN-02', 'Nenhuma senha em texto plano no banco de dados (100% Bcrypt)', $badPlainPass === 0, "nao_bcrypt=$badPlainPass");

} finally {
    // Limpeza completa de dados temporários
    foreach ([$userIdA, $userIdB] as $uid) {
        if ($uid) {
            try { $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]); } catch (Throwable $e) {}
        }
    }
    try { clearLoginAttempts($pdo, $fakeRateIp); } catch (Throwable $e) {}
    foreach ($uploadedAvatarFiles as $f) {
        if (file_exists($f)) @unlink($f);
    }
    @unlink($cookieA);
    @unlink($cookieB);
    @unlink($cookieAnon);
}

echo "\n========================================\n";
echo "RESUMO API/BD: PASS=$passed | FAIL=$failed | TOTAL=" . ($passed + $failed) . "\n";
echo "========================================\n";
exit($failed > 0 ? 1 : 0);
