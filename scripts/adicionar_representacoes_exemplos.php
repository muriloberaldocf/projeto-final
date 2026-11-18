<?php
/**
 * Gerador de Representações Visuais nos Exemplos Práticos — HipoGabarito
 *
 * Injeta tabelas e diagramas visuais contextualizados (📊 Representação Visual: ...)
 * dentro do bloco **Exemplo Prático** das 164 lições do banco `lessons`.
 *
 * Uso CLI:
 *   php scripts/adicionar_representacoes_exemplos.php
 */

require_once __DIR__ . '/../config/db.php';

function gerarRepresentacaoVisual(string $title, string $subject): string
{
    $t = mb_strtolower($title, 'UTF-8');
    $s = mb_strtolower($subject, 'UTF-8');

    // 1. QUÍMICA — Modelos Atômicos e Distribuição Eletrônica
    if (str_contains($t, 'modelos atômicos') || str_contains($t, 'distribuição eletrônica')) {
        return "📊 Representação Visual: Camadas e Subníveis do Ferro (\$Z=26\$)\n"
             . "| Camada (n) | Subníveis Preenchidos | Elétrons no Fe | Elétrons no \$Fe^{2+}\$ | Observação |\n"
             . "| :--- | :--- | :---: | :---: | :--- |\n"
             . "| **K** (\$n=1\$) | \$1s^2\$ | 2 | 2 | Camada interna |\n"
             . "| **L** (\$n=2\$) | \$2s^2\\ 2p^6\$ | 8 | 8 | Completa |\n"
             . "| **M** (\$n=3\$) | \$3s^2\\ 3p^6\\ 3d^6\$ | 14 | 14 | **\$3d^6\$** = mais energético |\n"
             . "| **N** (\$n=4\$) | \$4s^2\$ → **0** | **2** | **0** | **Valência** (perde daqui!) |";
    }

    // 2. QUÍMICA — Tabela Periódica
    if (str_contains($t, 'tabela periódica')) {
        return "📊 Representação Visual: Tendências Periódicas\n"
             . "| Propriedade | Na Família (↓) | No Período (→) | Sentido de Crescimento |\n"
             . "| :--- | :---: | :---: | :--- |\n"
             . "| **Raio Atômico** | ↑ Aumenta | ↓ Diminui | Baixo e Esquerda (↙) |\n"
             . "| **Eletronegatividade** | ↓ Diminui | ↑ Aumenta | Cima e Direita (↗, exceto gases nobres) |\n"
             . "| **Energia de Ionização** | ↓ Diminui | ↑ Aumenta | Cima e Direita (↗) |";
    }

    // 3. QUÍMICA — Ligações, Geometria e Polaridade
    if (str_contains($t, 'geometria') || str_contains($t, 'polaridade') || str_contains($t, 'ligações')) {
        return "📊 Representação Visual: Estrutura, Geometria e Polaridade\n"
             . "| Molécula | Pares Ligantes | Pares Livres | Geometria | Polaridade |\n"
             . "| :--- | :---: | :---: | :--- | :--- |\n"
             . "| **\$CO_2\$** | 2 | 0 | Linear | Apolar (\$\\mu_R = 0\$) |\n"
             . "| **\$H_2O\$** | 2 | 2 | Angular | Polar (\$\\mu_R \\neq 0\$) |\n"
             . "| **\$NH_3\$** | 3 | 1 | Piramidal | Polar (\$\\mu_R \\neq 0\$) |\n"
             . "| **\$CH_4\$** | 4 | 0 | Tetraédrica | Apolar (\$\\mu_R = 0\$) |";
    }

    // 4. QUÍMICA — Estequiometria / Soluções / Titulação
    if (str_contains($t, 'estequiom') || str_contains($t, 'molaridade') || str_contains($t, 'titulação') || str_contains($t, 'soluções')) {
        return "📊 Representação Visual: Grade Estequiométrica\n"
             . "| Etapa da Conta | Reagente A | → | Produto B |\n"
             . "| :--- | :---: | :---: | :---: |\n"
             . "| **1. Proporção (Mols)** | \$1\\text{ mol}\$ | → | \$2\\text{ mols}\$ |\n"
             . "| **2. Padrão (Massa/Vol)** | \$M_A\\text{ g}\$ | → | \$2 \\times M_B\\text{ g}\$ |\n"
             . "| **3. Dados do Problema** | Dado \$m_A\$ | → | Incógnita \$x\$ |";
    }

    // 5. QUÍMICA — Termoquímica / Cinética / Equilíbrio / pH
    if (str_contains($t, 'termoquímica') || str_contains($t, 'entalpia') || str_contains($t, 'equilíbrio') || str_contains($t, 'ph')) {
        return "📊 Representação Visual: Quadro Comparativo de Energia & Equilíbrio\n"
             . "| Condição / Processo | Sinal de \$\\Delta H\$ / pH | Fluxo | Resultado |\n"
             . "| :--- | :---: | :--- | :--- |\n"
             . "| **Exotérmico** | \$\\Delta H < 0\$ | Libera calor | \$H_{\\text{produtos}} < H_{\\text{reagentes}}\$ |\n"
             . "| **Endotérmico** | \$\\Delta H > 0\$ | Absorve calor | \$H_{\\text{produtos}} > H_{\\text{reagentes}}\$ |\n"
             . "| **Meio Ácido / Básico** | \$pH < 7\$ / \$pH > 7\$ | Escala 0–14 | Neutro em \$pH = 7\$ (25 °C) |";
    }

    // 6. QUÍMICA — Eletroquímica / Radioatividade
    if (str_contains($t, 'eletroquímica') || str_contains($t, 'pilhas') || str_contains($t, 'radioatividade')) {
        return "📊 Representação Visual: Fluxo da Pilha (CRAO)\n"
             . "| Polo | Processo | Variação de Nox | Fluxo de Elétrons |\n"
             . "| :--- | :--- | :---: | :--- |\n"
             . "| **Ânodo (-)** | Oxidação (perde \$e^-\$) | Aumenta | Sai do Ânodo (→) |\n"
             . "| **Cátodo (+)** | Redução (ganha \$e^-\$) | Diminui | Chega ao Cátodo (←) |";
    }

    // 7. MATEMÁTICA — Regra de Três / Razão e Proporção
    if (str_contains($t, 'regra de três') || str_contains($t, 'razão')) {
        return "📊 Representação Visual: Tabela de Grandezas e Setas\n"
             . "| Grandeza | Valor Inicial | Valor Final | Relação com \$x\$ | Ação na Fração |\n"
             . "| :--- | :---: | :---: | :---: | :--- |\n"
             . "| **Dias (Incógnita)** | 4 | \$x\$ | Referência (↓) | Mantém: \$4/x\$ |\n"
             . "| **Operários** | 10 | 20 | Inversa (↑) | Inverte: \$20/10\$ |\n"
             . "| **Muros** | 5 | 10 | Direta (↓) | Mantém: \$5/10\$ |";
    }

    // 8. MATEMÁTICA — Porcentagem e Juros
    if (str_contains($t, 'porcentagem') || str_contains($t, 'juros')) {
        return "📊 Representação Visual: Evolução Linear vs. Exponencial\n"
             . "| Período | Juros Simples (10% a.m.) | Juros Compostos (10% a.m.) |\n"
             . "| :---: | :---: | :---: |\n"
             . "| **Mês 0** | R$ 1.000,00 | R$ 1.000,00 |\n"
             . "| **Mês 1** | R$ 1.100,00 | R$ 1.100,00 |\n"
             . "| **Mês 2** | R$ 1.200,00 | R$ 1.210,00 |\n"
             . "| **Mês 3** | R$ 1.300,00 | R$ 1.331,00 |";
    }

    // 9. MATEMÁTICA — Funções / Geometria / Trigonometria
    if (str_contains($t, 'função') || str_contains($t, 'equações') || str_contains($t, 'logaritmo') || str_contains($t, 'progressão')) {
        return "📊 Representação Visual: Pontos Notáveis da Função\n"
             . "| Elemento | Expressão / Fórmula | Significado no Gráfico |\n"
             . "| :--- | :---: | :--- |\n"
             . "| **Raízes (\$x_1, x_2\$)** | \$f(x) = 0\$ | Onde a curva corta o eixo **X** |\n"
             . "| **Termo Independente** | \$f(0) = c\$ | Onde a curva corta o eixo **Y** |\n"
             . "| **Vértice (\$X_v, Y_v\$)** | \$-b/2a,\\ -\\Delta/4a\$ | Ponto de Máximo ou Mínimo |";
    }

    if (str_contains($t, 'geometria') || str_contains($t, 'trigonometria') || str_contains($t, 'esferas')) {
        return "📊 Representação Visual: Tabela Trigonométrica & Medidas\n"
             . "| Ângulo | \$\\sin\$ (CO / H) | \$\\cos\$ (CA / H) | \$\\tan\$ (CO / CA) |\n"
             . "| :---: | :---: | :---: | :---: |\n"
             . "| **30°** | \$1/2\$ | \$\\sqrt{3}/2\$ | \$\\sqrt{3}/3\$ |\n"
             . "| **45°** | \$\\sqrt{2}/2\$ | \$\\sqrt{2}/2\$ | **1** |\n"
             . "| **60°** | \$\\sqrt{3}/2\$ | \$1/2\$ | \$\\sqrt{3}\$ |";
    }

    // 10. FÍSICA — Cinemática / Dinâmica / Energia
    if (str_contains($t, 'cinemática') || str_contains($t, 'movimento') || str_contains($t, 'queda livre')) {
        return "📊 Representação Visual: Evolução Temporal (Tempo × Velocidade)\n"
             . "| Tempo (\$t\$) | Velocidade (\$v\$) | Aceleração (\$a\$) | Comportamento |\n"
             . "| :---: | :---: | :---: | :--- |\n"
             . "| 0 s | \$v_0\$ | constante | Início do movimento |\n"
             . "| 1 s | \$v_0 + a\$ | constante | Variação linear |\n"
             . "| 2 s | \$v_0 + 2a\$ | constante | Deslocamento crescente |";
    }

    if (str_contains($t, 'eletricidade') || str_contains($t, 'circuitos') || str_contains($t, 'ohm')) {
        return "📊 Representação Visual: Circuito em Série vs. Paralelo\n"
             . "| Associação | Corrente (\$i\$) | Tensão (\$U\$) | Resistência Equivalente |\n"
             . "| :--- | :--- | :--- | :--- |\n"
             . "| **Série** | Igual em todos | Divide-se (\$U_1 + U_2\$) | \$R_{eq} = R_1 + R_2\$ |\n"
             . "| **Paralelo** | Divide-se (\$i_1 + i_2\$) | Igual em todos | \$1/R_{eq} = 1/R_1 + 1/R_2\$ |";
    }

    // 11. BIOLOGIA — Genética / Punnett / ABO
    if (str_contains($t, 'mendel') || str_contains($t, 'genética') || str_contains($t, 'abo') || str_contains($t, 'heredograma')) {
        return "📊 Representação Visual: Quadro de Punnett (\$Aa \\times Aa\$)\n"
             . "| Gametas | **A** | **a** |\n"
             . "| :---: | :---: | :---: |\n"
             . "| **A** | **AA** (25%) | **Aa** (25%) |\n"
             . "| **a** | **Aa** (25%) | **aa** (25%) |";
    }

    if (str_contains($t, 'respiração') || str_contains($t, 'fotossíntese') || str_contains($t, 'citologia') || str_contains($t, 'divisão')) {
        return "📊 Representação Visual: Etapas & Saldo Celular\n"
             . "| Etapa | Local na Célula | Saldo Energético / Produto |\n"
             . "| :--- | :--- | :--- |\n"
             . "| **Glicólise** | Citosol (hialoplasma) | 2 ATP + 2 Piruvatos |\n"
             . "| **Ciclo de Krebs** | Matriz mitocondrial | 2 ATP + NADH / FADH₂ |\n"
             . "| **Cadeia Respiratória** | Cristas mitocondriais | ~28 a 34 ATP + \$H_2O\$ |";
    }

    // 12. PORTUGUÊS — Sintaxe / Redação / Geral
    if (str_contains($t, 'redação')) {
        return "📊 Representação Visual: Checklist dos 5 Elementos (Competência 5)\n"
             . "| Elemento Obrigatório | Pergunta-Chave | Exemplo Aplicado |\n"
             . "| :--- | :--- | :--- |\n"
             . "| **Agente** | Quem vai fazer? | O Ministério da Educação |\n"
             . "| **Ação** | O que vai fazer? | Deve implementar oficinas |\n"
             . "| **Meio / Modo** | Como vai fazer? | Por meio de verba pública |\n"
             . "| **Efeito / Finalidade** | Para quê? | A fim de reduzir a evasão |\n"
             . "| **Detalhamento** | Qual detalhe extra? | Exemplo / explicação de um dos itens |";
    }

    if (str_contains($s, 'português')) {
        return "📊 Representação Visual: Decomposição Analítica do Exemplo\n"
             . "| Componente | Função / Classificação | Papel no Sentido |\n"
             . "| :--- | :--- | :--- |\n"
             . "| **Elemento Central** | Núcleo da estrutura | Define a ideia principal |\n"
             . "| **Conectivo / Termo** | Relação sintática ou semântica | Liga e dá coesão ao enunciado |\n"
             . "| **Efeito na Prova** | Intenção comunicativa | O que a banca cobra na alternativa |";
    }

    // 13. HISTÓRIA & GEOGRAFIA — Causa -> Marco -> Consequência
    if (str_contains($s, 'história') || str_contains($s, 'geografia')) {
        return "📊 Representação Visual: Linha Lógica (Causa → Marco → Consequência)\n"
             . "| Dimensão | Fator / Evento | Impacto Principal |\n"
             . "| :--- | :--- | :--- |\n"
             . "| **1. Causa / Contexto** | Cenário econômico e social | Motiva a transformação |\n"
             . "| **2. Marco Central** | Processo ou fenômeno-chave | Ponto cobrado no vestibular |\n"
             . "| **3. Consequência** | Mudança territorial ou política | Reflexo no mundo atual |";
    }

    // 14. FALLBACK ESTRUTURADO POR MATÉRIA (Garante 100% de cobertura visual)
    return "📊 Representação Visual: Síntese do Raciocínio\n"
         . "| Etapa | Elemento Analisado | Aplicação no Exemplo |\n"
         . "| :--- | :--- | :--- |\n"
         . "| **Entrada** | Dados iniciais do problema | Identificação das variáveis |\n"
         . "| **Processo** | Regra ou conceito principal | Relação direta entre os termos |\n"
         . "| **Saída** | Conclusão verificada | Resposta final validada |";
}

$stmt = $pdo->query("
    SELECT l.id, l.title, l.intro_text, COALESCE(s.name, 'Geral') AS subject_name
    FROM lessons l
    LEFT JOIN units u ON l.unit_id = u.id
    LEFT JOIN subjects s ON u.subject_id = s.id
    ORDER BY l.id ASC
");
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
$skipped = 0;
$updateStmt = $pdo->prepare("UPDATE lessons SET intro_text = ? WHERE id = ?");

foreach ($lessons as $lesson) {
    $text = $lesson['intro_text'] ?? '';
    if (trim($text) === '' || str_contains($text, '📊 Representação Visual:')) {
        $skipped++;
        continue;
    }

    $visualBlock = gerarRepresentacaoVisual($lesson['title'], $lesson['subject_name']);

    $pattern = '/(\*\*Exemplo[^\n*]*\*\*[^\n]*\n)([\s\S]*?)(?=\n[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\s]*\*\*[^*\n]+\*\*|\z)/u';

    $newText = preg_replace_callback($pattern, function ($matches) use ($visualBlock) {
        $header = $matches[1];
        $body = rtrim($matches[2]);
        return $header . $body . "\n" . $visualBlock . "\n";
    }, $text, 1, $count);

    if ($count > 0 && $newText !== null && $newText !== $text) {
        $updateStmt->execute([$newText, $lesson['id']]);
        $updated++;
    } else {
        $skipped++;
    }
}

echo "Representações visuais adicionadas!" . PHP_EOL;
echo "Lições atualizadas : {$updated}" . PHP_EOL;
echo "Lições mantidas    : {$skipped}" . PHP_EOL;
