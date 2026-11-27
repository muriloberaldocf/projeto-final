<?php
/**
 * API: Marcar tutorial de boas-vindas (onboarding) do Hipo como concluído
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1 WHERE id = ?");
    $stmt->execute([$userId]);
    echo json_encode(['success' => true]);
} catch (\PDOException $e) {
    // Fallback caso a coluna ainda não exista em uma instalação limpa
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS onboarding_completed TINYINT(1) NOT NULL DEFAULT 0");
        $stmt = $pdo->prepare("UPDATE users SET onboarding_completed = 1 WHERE id = ?");
        $stmt->execute([$userId]);
        echo json_encode(['success' => true]);
    } catch (\Throwable $inner) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar status do tutorial.']);
    }
}
