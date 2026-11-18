<?php
/**
 * Correção de Integridade do Banco (Auditoria Vestibulando) — HipoGabarito
 *
 * 1. Corrige `order_index` das 24 Unidades (especialmente Física, onde Mecânica aparecia por último).
 * 2. Migra questões e progresso das 44 lições duplicadas (IDs 121..164) para suas lições canônicas (IDs 1..120)
 *    e remove as duplicatas que poluíam a Unidade 1 de todas as matérias.
 * 3. Recalibra `order_index` (1..5) das lições dentro de cada unidade.
 * 4. Remove tags markdown quebradas (`broken-image.svg`) de `questions.question_text`.
 */

require_once __DIR__ . '/../config/db.php';

$dupToOriginalMap = [
    121 => 11,  // Geometria Plana: Áreas e Perímetros
    122 => 12,  // Geometria Espacial: Volume de Prismas e Cilindros
    123 => 6,   // Equações e Inequações do 1º Grau
    124 => 7,   // Função Quadrática e Ponto de Vértice
    125 => 16,  // Cálculo de Probabilidades
    126 => 17,  // Estatística: Média, Moda e Mediana
    127 => 14,  // Trigonometria no Triângulo Retângulo
    128 => 26,  // Trabalho, Energia e Conservação Mecânica
    129 => 28,  // Hidrostática: Pressão e Princípio de Arquimedes
    130 => 31,  // Termometria e Escalas de Temperatura
    131 => 32,  // Calorimetria: Calor Sensível e Latente
    132 => 34,  // Óptica Geométrica e Reflexão
    133 => 36,  // Eletrostática e Carga Elétrica
    134 => 37,  // Circuitos Elétricos e Leis de Ohm
    135 => 42,  // Tabela Periódica e Propriedades
    136 => 46,  // Geometria Molecular e Polaridade
    137 => 47,  // Concentração de Soluções e Molaridade
    138 => 49,  // Cálculo Estequiométrico
    139 => 51,  // Termoquímica e Enthalpia
    140 => 55,  // Eletroquímica: Pilhas e Eletrólise
    141 => 56,  // Química Orgânica: Cadeias Carbônicas
    142 => 57,  // Funções Orgânicas e Isomeria
    143 => 63,  // Respiração Celular e Fotossíntese
    144 => 66,  // Ecologia: Cadeias e Teias Alimentares
    145 => 67,  // Relações Ecológicas Harmoniosas e Desarmoniosas
    146 => 71,  // Genética: Primeira e Segunda Lei de Mendel
    147 => 72,  // Sistema ABO e Fator Rh
    148 => 74,  // Biotecnologia, Engenharia Genética e DNA
    149 => 76,  // Fisiologia Humana: Sistemas e Órgãos
    150 => 78,  // Imunologia, Vacinas e Soros
    151 => 86,  // Classes Gramaticais de Palavras
    152 => 87,  // Sintaxe: Sujeito, Predicado e Complementos
    153 => 88,  // Crase e Regência Verbal/Nominal
    154 => 91,  // Figuras de Linguagem
    155 => 92,  // Funções da Linguagem
    156 => 98,  // Romantismo e Realismo no Brasil
    157 => 100, // Modernismo Brasileiro e Vanguardas
    158 => 105, // Ditadura Militar no Brasil
    159 => 106, // Antiguidade Clássica: Grécia e Roma
    160 => 108, // Revoluções Industriais e Transformações
    161 => 109, // Primeira e Segunda Guerra Mundial
    162 => 111, // Geomorfologia e Climas do Brasil
    163 => 114, // Urbanização, Demografia e Migrações
    164 => 116, // Geopolítica e Globalização Contemporânea
];

$pdo->beginTransaction();

try {
    // 1. Corrigir order_index de todas as Unidades (1..4 por matéria)
    $subjects = $pdo->query("SELECT id FROM subjects ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    $stmtUpUnit = $pdo->prepare("UPDATE units SET order_index = ? WHERE id = ?");
    $unitsFixed = 0;

    foreach ($subjects as $subId) {
        $stmtU = $pdo->prepare("SELECT id FROM units WHERE subject_id = ? ORDER BY id ASC");
        $stmtU->execute([$subId]);
        $uIds = $stmtU->fetchAll(PDO::FETCH_COLUMN);
        $ord = 1;
        foreach ($uIds as $uId) {
            $stmtUpUnit->execute([$ord++, $uId]);
            $unitsFixed++;
        }
    }

    // 2. Migrar questões e user_progress das 44 lições duplicadas e removê-las
    $stmtMoveQ = $pdo->prepare("UPDATE questions SET lesson_id = ? WHERE lesson_id = ?");
    $stmtGetProg = $pdo->prepare("SELECT user_id, score_percent, stage, max_stage, completed_at FROM user_progress WHERE lesson_id = ?");
    $stmtMergeProg = $pdo->prepare("
        INSERT INTO user_progress (user_id, lesson_id, score_percent, stage, max_stage, completed_at)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            score_percent = GREATEST(score_percent, VALUES(score_percent)),
            stage = GREATEST(stage, VALUES(stage)),
            max_stage = GREATEST(max_stage, VALUES(max_stage))
    ");
    $stmtDelProg = $pdo->prepare("DELETE FROM user_progress WHERE lesson_id = ?");
    $stmtDelLesson = $pdo->prepare("DELETE FROM lessons WHERE id = ?");

    $questionsMoved = 0;
    $lessonsDeleted = 0;

    foreach ($dupToOriginalMap as $dupId => $origId) {
        $stmtMoveQ->execute([$origId, $dupId]);
        $questionsMoved += $stmtMoveQ->rowCount();

        $stmtGetProg->execute([$dupId]);
        $progs = $stmtGetProg->fetchAll(PDO::FETCH_ASSOC);
        foreach ($progs as $p) {
            $stmtMergeProg->execute([
                $p['user_id'],
                $origId,
                $p['score_percent'],
                $p['stage'] ?? 1,
                $p['max_stage'] ?? 1,
                $p['completed_at']
            ]);
        }
        $stmtDelProg->execute([$dupId]);

        $stmtDelLesson->execute([$dupId]);
        $lessonsDeleted += $stmtDelLesson->rowCount();
    }

    // 3. Recalibrar order_index das lições dentro de cada unidade (1..5)
    $allUnits = $pdo->query("SELECT id FROM units ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    $stmtUpLessonOrd = $pdo->prepare("UPDATE lessons SET order_index = ? WHERE id = ?");
    foreach ($allUnits as $uId) {
        $stmtL = $pdo->prepare("SELECT id FROM lessons WHERE unit_id = ? ORDER BY id ASC");
        $stmtL->execute([$uId]);
        $lIds = $stmtL->fetchAll(PDO::FETCH_COLUMN);
        $lOrd = 1;
        foreach ($lIds as $lId) {
            $stmtUpLessonOrd->execute([$lOrd++, $lId]);
        }
    }

    // 4. Limpar broken-image.svg das questões afetadas
    $brokenRows = $pdo->query("SELECT id, question_text FROM questions WHERE question_text LIKE '%broken-image.svg%'")->fetchAll(PDO::FETCH_ASSOC);
    $stmtCleanBroken = $pdo->prepare("UPDATE questions SET question_text = ? WHERE id = ?");
    $brokenCleaned = 0;
    foreach ($brokenRows as $r) {
        $cleaned = trim(preg_replace('/!\[.*?\]\([^\)]*broken-image\.svg[^\)]*\)/i', '', $r['question_text']));
        $stmtCleanBroken->execute([$cleaned, $r['id']]);
        $brokenCleaned++;
    }

    $pdo->commit();

    echo "=== AUDITORIA DE BANCO APLICADA COM SUCESSO ===" . PHP_EOL;
    echo "Unidades reordenadas           : {$unitsFixed}" . PHP_EOL;
    echo "Licoes duplicadas mescladas    : {$lessonsDeleted}" . PHP_EOL;
    echo "Questoes migradas p/ canonicas : {$questionsMoved}" . PHP_EOL;
    echo "Links broken-image removidos   : {$brokenCleaned}" . PHP_EOL;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ERRO: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
