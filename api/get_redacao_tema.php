<?php
/**
 * API: Buscar textos motivadores de um tema de redação sob demanda
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID inválido.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, textos_motivadores FROM redacao_temas WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $tema = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tema) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Tema não encontrado.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'id' => (int)$tema['id'],
        'textos_motivadores' => $tema['textos_motivadores'] ?? ''
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao buscar textos do tema.']);
}
