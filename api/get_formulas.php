<?php
/**
 * API DO "MEU FORMULÁRIO" — HIPOGABARITO
 * Lista todas as fórmulas interativas (Matemática, Física e Química) com status real de domínio
 * baseado na última tentativa do usuário em user_answers.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT q.id, q.lesson_id, q.question_text, q.explanation_text, q.formula_data, q.difficulty,
               l.title AS lesson_title,
               u.title AS unit_title,
               s.slug AS subject_slug,
               s.name AS subject_name,
               s.color_hex AS subject_color,
               ua.is_correct AS last_is_correct,
               ua.answered_at AS last_answered_at
        FROM questions q
        JOIN lessons l ON q.lesson_id = l.id
        JOIN units u ON l.unit_id = u.id
        JOIN subjects s ON u.subject_id = s.id
        LEFT JOIN (
            SELECT question_id, MAX(id) AS last_id
            FROM user_answers
            WHERE user_id = ?
            GROUP BY question_id
        ) latest ON latest.question_id = q.id
        LEFT JOIN user_answers ua ON ua.id = latest.last_id
        WHERE q.question_type = 'formula_builder'
        ORDER BY s.order_index ASC, u.order_index ASC, l.order_index ASC, q.id ASC
    ");
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formulas = [];
    $stats = [
        'total' => 0,
        'mastered' => 0,
        'needs_review' => 0,
        'unseen' => 0
    ];
    $bySubject = [];

    foreach ($rows as $row) {
        $fData = json_decode($row['formula_data'] ?? '', true) ?: [];
        $status = 'unseen';
        if ($row['last_is_correct'] !== null) {
            $status = ((int)$row['last_is_correct'] === 1) ? 'mastered' : 'needs_review';
        }

        $stats['total']++;
        $stats[$status]++;

        $slug = $row['subject_slug'];
        if (!isset($bySubject[$slug])) {
            $bySubject[$slug] = [
                'slug' => $slug,
                'name' => $row['subject_name'],
                'color' => $row['subject_color'] ?? '#6842c2',
                'total' => 0,
                'mastered' => 0,
                'needs_review' => 0
            ];
        }
        $bySubject[$slug]['total']++;
        if ($status === 'mastered') $bySubject[$slug]['mastered']++;
        if ($status === 'needs_review') $bySubject[$slug]['needs_review']++;

        $formulas[] = [
            'id' => (int)$row['id'],
            'lesson_id' => (int)$row['lesson_id'],
            'lesson_title' => $row['lesson_title'],
            'unit_title' => $row['unit_title'],
            'subject_slug' => $slug,
            'subject_name' => $row['subject_name'],
            'display_formula' => $fData['display_formula'] ?? '',
            'legend' => $fData['legend'] ?? '',
            'prompt' => $row['question_text'],
            'explanation' => $row['explanation_text'],
            'difficulty' => $row['difficulty'],
            'status' => $status
        ];
    }

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'subjects' => array_values($bySubject),
        'formulas' => $formulas
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao carregar formulário.']);
}
