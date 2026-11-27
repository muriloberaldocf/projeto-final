<?php
/**
 * API DE TRILHA DE APRENDIZADO (ROADMAP) - SENAI PREP
 * Todos os temas 100% desbloqueados por padrão.
 * Tópicos concluídos desbloqueiam o Modo Desafio Avançado (Questões mais difíceis).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$subjectSlug = $_GET['subject'] ?? 'matematica';

// Busca dados da matéria selecionada
$stmtSub = $pdo->prepare("SELECT * FROM subjects WHERE slug = ?");
$stmtSub->execute([$subjectSlug]);
$subject = $stmtSub->fetch();

if (!$subject) {
    $stmtSub->execute(['matematica']);
    $subject = $stmtSub->fetch();
}

// Buscar todas as matérias para as abas
$allSubjects = $pdo->query("SELECT id, name, slug, color_hex, icon FROM subjects ORDER BY order_index ASC, id ASC")->fetchAll();

// Buscar unidades e lições da matéria atual
$stmtUnits = $pdo->prepare("SELECT * FROM units WHERE subject_id = ? ORDER BY order_index ASC, id ASC");
$stmtUnits->execute([$subject['id']]);
$units = $stmtUnits->fetchAll();

// Buscar progresso do usuário (com suporte a 4 etapas por lição)
$stmtProg = $pdo->prepare("SELECT lesson_id, score_percent, stage, max_stage FROM user_progress WHERE user_id = ?");
$stmtProg->execute([$userId]);
$completedLessonsRaw = $stmtProg->fetchAll();
$completedLessonsMap = [];
foreach ($completedLessonsRaw as $row) {
    $completedLessonsMap[$row['lesson_id']] = [
        'score' => (int)$row['score_percent'],
        'stage' => (int)($row['stage'] ?? 1),
        'max_stage' => (int)($row['max_stage'] ?? 1)
    ];
}

$tree = [];
$accumulatedLessons = [];

// Identificar quais lições possuem exercícios interativos de fórmula (formula_builder)
$lessonsWithFormulas = [];
try {
    $stmtFMap = $pdo->query("SELECT DISTINCT lesson_id FROM questions WHERE question_type = 'formula_builder'");
    foreach ($stmtFMap->fetchAll(PDO::FETCH_COLUMN) as $fid) {
        $lessonsWithFormulas[(int)$fid] = true;
    }
} catch (Exception $e) {}

foreach ($units as $unit) {
    $stmtLessons = $pdo->prepare("SELECT * FROM lessons WHERE unit_id = ? ORDER BY order_index ASC");
    $stmtLessons->execute([$unit['id']]);
    $lessons = $stmtLessons->fetchAll();

    $unitLessons = [];
    foreach ($lessons as $lesson) {
        $progInfo = $completedLessonsMap[$lesson['id']] ?? null;
        $currentStage = $progInfo ? $progInfo['stage'] : 1;
        $maxStage = $progInfo ? $progInfo['max_stage'] : 1;
        $isCompleted = ($maxStage >= 4 && $currentStage >= 4 && $progInfo && $progInfo['score'] >= 60);

        // Calcular se existem lições anteriores pendentes antes desta
        $pendingPrevious = array_filter($accumulatedLessons, function($item) {
            return !$item['is_completed'];
        });
        $pendingCount = count($pendingPrevious);

        // Copiar array de assuntos acumulados até esta lição (incluindo ela)
        $topicsUpToHere = array_map(function($item) {
            return [
                'id' => $item['id'],
                'title' => $item['title']
            ];
        }, $accumulatedLessons);
        $topicsUpToHere[] = [
            'id' => $lesson['id'],
            'title' => $lesson['title']
        ];

        // TODOS OS TEMAS 100% DESBLOQUEADOS!
        $lessonData = [
            'id' => $lesson['id'],
            'title' => $lesson['title'],
            'intro_text' => $lesson['intro_text'] ?? null,
            'video_url' => $lesson['video_url'] ?? null,
            'video_title' => $lesson['video_title'] ?? null,
            'xp_reward' => $isCompleted ? 35 : $lesson['xp_reward'],
            'is_completed' => $isCompleted,
            'is_unlocked' => true, // Livre acesso para qualquer tópico!
            'advanced_unlocked' => $isCompleted, // Modo Desafio ativado se já concluiu
            'score' => $progInfo ? $progInfo['score'] : 0,
            'stage' => $currentStage,
            'max_stage' => $maxStage,
            'total_stages' => 4,
            'pending_previous_count' => $pendingCount,
            'can_skip_ahead' => (!$isCompleted && $pendingCount > 0),
            'has_formulas' => isset($lessonsWithFormulas[(int)$lesson['id']]),
            'cumulative_topics' => $topicsUpToHere
        ];

        $unitLessons[] = $lessonData;
        $accumulatedLessons[] = [
            'id' => $lesson['id'],
            'title' => $lesson['title'],
            'is_completed' => $isCompleted
        ];
    }

    $tree[] = [
        'id' => $unit['id'],
        'title' => $unit['title'],
        'description' => $unit['description'],
        'lessons' => $unitLessons
    ];
}

// Buscar estatísticas do usuário
$stmtUser = $pdo->prepare("SELECT name, avatar, xp, level, streak_days, hearts FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$userData = $stmtUser->fetch();

// Caderno de Erros: erros pendentes (última tentativa is_correct = 0) por trilha
$errorsSummary = getPendingErrorsSummaryBySubject($pdo, $userId);
$currentSubjectSlug = $subject['slug'] ?? 'matematica';
$currentSubjectErrors = $errorsSummary['by_subject'][$currentSubjectSlug]['count'] ?? 0;

echo json_encode([
    'success' => true,
    'user' => $userData,
    'subjects' => $allSubjects,
    'current_subject' => $subject,
    'units' => $tree,
    'current_subject_errors' => $currentSubjectErrors,
    'errors_by_subject' => array_values($errorsSummary['by_subject']),
    'total_pending_errors' => $errorsSummary['total']
]);
