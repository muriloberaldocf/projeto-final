<?php
/**
 * PAINEL ADMINISTRATIVO — GERENCIAMENTO DE QUESTÕES (RBAC + RN-22)
 * Acesso restrito exclusivamente a usuários com perfil 'admin'.
 */
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmtRole->execute([$userId]);
$role = (string)($stmtRole->fetchColumn() ?: ($_SESSION['role'] ?? 'student'));
if ($role !== 'admin') {
    http_response_code(403);
    error_log(sprintf(
        '[RBAC 403] Tentativa de acesso indevido a /admin/gerenciar_questoes.php por user_id=%d (role=%s)',
        (int)($_SESSION['user_id'] ?? 0),
        $role
    ));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Acesso negado (403 Forbidden). Área restrita a administradores.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Tratamento de cadastro de questão (POST) — RN-22: 5 alternativas obrigatórias (A a E)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $input = $_POST;
    if (empty($input)) {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $input = $json;
        }
    }

    $lessonId = (int)($input['lesson_id'] ?? 0);
    $questionText = trim((string)($input['question_text'] ?? ''));
    $optA = trim((string)($input['option_a'] ?? ''));
    $optB = trim((string)($input['option_b'] ?? ''));
    $optC = trim((string)($input['option_c'] ?? ''));
    $optD = trim((string)($input['option_d'] ?? ''));
    $optE = trim((string)($input['option_e'] ?? ''));
    $correct = strtolower(trim((string)($input['correct_option'] ?? '')));

    if ($questionText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '' || $optE === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'É obrigatório preencher o enunciado e todas as 5 alternativas completas (A a E).'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!in_array($correct, ['a', 'b', 'c', 'd', 'e'], true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Alternativa correta inválida. Informe uma letra entre A e E.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($lessonId <= 0) {
        $lessonId = (int)$pdo->query("SELECT id FROM lessons ORDER BY id ASC LIMIT 1")->fetchColumn();
    }

    $stmt = $pdo->prepare("
        INSERT INTO questions (lesson_id, type, question_text, option_a, option_b, option_c, option_d, option_e, correct_option)
        VALUES (?, 'multiple_choice', ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$lessonId, $questionText, $optA, $optB, $optC, $optD, $optE, $correct]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'question_id' => (int)$pdo->lastInsertId(),
        'message' => 'Questão cadastrada com sucesso.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Questões — HipoGabarito Admin</title>
</head>
<body>
    <h1>Painel Administrativo — Gestão de Questões</h1>
    <p>Envie questões com enunciado e 5 alternativas obrigatórias (A a E).</p>
</body>
</html>
