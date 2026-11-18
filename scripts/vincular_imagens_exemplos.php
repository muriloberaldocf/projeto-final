<?php
require_once __DIR__ . '/../config/db.php';

$map = [
    41 => '![Diagrama das camadas eletrônicas do Ferro (Z=26) e cátion Fe2+](uploads/examples/modelos_atomicos_fe.svg)',
    14 => '![Triângulo retângulo e razões trigonométricas](uploads/examples/trigonometria_triangulo.svg)',
    127 => '![Triângulo retângulo e razões trigonométricas](uploads/examples/trigonometria_triangulo.svg)',
    37 => '![Esquema de resistores em série e paralelo](uploads/examples/circuito_serie_paralelo.svg)',
    134 => '![Esquema de resistores em série e paralelo](uploads/examples/circuito_serie_paralelo.svg)',
    71 => '![Quadro de Punnett do cruzamento Aa x Aa](uploads/examples/genetica_punnett.svg)',
    146 => '![Quadro de Punnett do cruzamento Aa x Aa](uploads/examples/genetica_punnett.svg)',
    2 => '![Gráfico comparativo de Juros Simples vs Compostos](uploads/examples/juros_grafico.svg)',
];

$upd = $pdo->prepare('UPDATE lessons SET intro_text = ? WHERE id = ?');
$sel = $pdo->prepare('SELECT intro_text FROM lessons WHERE id = ?');
$n = 0;

foreach ($map as $id => $img) {
    $sel->execute([$id]);
    $txt = $sel->fetchColumn();
    if ($txt && !str_contains($txt, 'uploads/examples/')) {
        $newTxt = preg_replace('/(\*\*Exemplo[^\n*]*\*\*[^\n]*\n)/u', '$1' . $img . "\n", $txt, 1);
        if ($newTxt && $newTxt !== $txt) {
            $upd->execute([$newTxt, $id]);
            $n++;
        }
    }
}

echo "Imagens vinculadas em {$n} lições." . PHP_EOL;
