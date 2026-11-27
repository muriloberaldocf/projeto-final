<?php
/**
 * MIGRAÇÃO & SEED: MINI-JOGOS INTERATIVOS (COMBINAR PARES & V/F RELÂMPAGO) + STREAK FREEZE
 * - Expande questions.question_type para suportar 'match_pairs' e 'true_false'
 * - Adiciona users.streak_freezes e users.last_freeze_used_date
 * - Popula exercícios interativos em Português, Biologia, Humanas, Química, Física e Matemática
 * Idempotente: pode ser executado múltiplas vezes sem duplicar registros.
 */
if (php_sapi_name() !== 'cli') {
    require_once __DIR__ . '/_guard.php';
}
require_once __DIR__ . '/../config/db.php';

// 1. Expandir ENUM question_type em questions
$pdo->exec("ALTER TABLE questions MODIFY COLUMN question_type ENUM('multiple_choice', 'formula_builder', 'match_pairs', 'true_false') NOT NULL DEFAULT 'multiple_choice'");
echo "[OK] ENUM questions.question_type atualizado.\n";

// 2. Garantir colunas de Streak Freeze em users
$uCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('streak_freezes', $uCols, true)) {
    $pdo->exec("ALTER TABLE users ADD COLUMN streak_freezes INT NOT NULL DEFAULT 1 AFTER streak_days");
    echo "[OK] Coluna users.streak_freezes criada.\n";
}
if (!in_array('last_freeze_used_date', $uCols, true)) {
    $pdo->exec("ALTER TABLE users ADD COLUMN last_freeze_used_date DATE NULL DEFAULT NULL AFTER streak_freezes");
    echo "[OK] Coluna users.last_freeze_used_date criada.\n";
}

function makeMatchPairs($lessonId, $difficulty, $prompt, $pairs, $explanation) {
    return [
        'lesson_id' => $lessonId,
        'difficulty' => $difficulty,
        'question_type' => 'match_pairs',
        'exam_source' => 'COMBINAR PARES',
        'question_text' => $prompt,
        'explanation_text' => $explanation,
        'payload' => [
            'pairs' => $pairs // [['left' => ..., 'right' => ...], ...]
        ]
    ];
}

function makeTrueFalse($lessonId, $difficulty, $statement, $isTrue, $explanation) {
    return [
        'lesson_id' => $lessonId,
        'difficulty' => $difficulty,
        'question_type' => 'true_false',
        'exam_source' => 'PEGADINHA V OU F',
        'question_text' => $statement,
        'explanation_text' => $explanation,
        'payload' => [
            'correct_bool' => (bool)$isTrue
        ]
    ];
}

$catalog = [
    // =========================================================================
    // PORTUGUÊS & LITERATURA (MATCH PAIRS + TRUE/FALSE)
    // =========================================================================
    makeMatchPairs(91, 'fácil',
        'Combine cada Figura de Linguagem com o seu exemplo clássico:',
        [
            ['left' => 'Metáfora', 'right' => 'Aquele jovem é um leão nos estudos'],
            ['left' => 'Hipérbole', 'right' => 'Chorei um rio de lágrimas hoje'],
            ['left' => 'Eufemismo', 'right' => 'Ele partiu desta para melhor'],
            ['left' => 'Metonímia', 'right' => 'Li Machado de Assis nas férias']
        ],
        'Metáfora faz comparação implícita; Hipérbole exagera; Eufemismo suaviza; Metonímia substitui o autor pela obra.'
    ),
    makeMatchPairs(92, 'fácil',
        'Relacione cada Função da Linguagem ao elemento central da comunicação:',
        [
            ['left' => 'Referencial', 'right' => 'Foco na informação objetiva (contexto)'],
            ['left' => 'Emotiva', 'right' => 'Foco nos sentimentos do emissor (1ª pessoa)'],
            ['left' => 'Conativa / Apelativa', 'right' => 'Foco em convencer o receptor (imperativo)'],
            ['left' => 'Metalinguística', 'right' => 'O código explicando o próprio código']
        ],
        'Cada função privilegia um elemento do esquema de Jakobson: Referencial (contexto), Emotiva (emissor), Conativa (receptor) e Metalinguística (código).'
    ),
    makeMatchPairs(98, 'fácil',
        'Ligue cada Escola Literária brasileira à sua característica marcante:',
        [
            ['left' => 'Barroco', 'right' => 'Conflito entre o sagrado e o profano (antíteses)'],
            ['left' => 'Arcadismo', 'right' => 'Idealização da natureza e Carpe Diem'],
            ['left' => 'Romantismo', 'right' => 'Subjetivismo, nacionalismo e indianismo'],
            ['left' => 'Realismo', 'right' => 'Crítica social e análise psicológica (Machado)']
        ],
        'O Barroco trabalha contrastes; o Arcadismo busca simplicidade pastoral; o Romantismo exalta o eu e a pátria; o Realismo critica a burguesia.'
    ),
    makeMatchPairs(86, 'fácil',
        'Combine cada Classe Gramatical à sua função principal na frase:',
        [
            ['left' => 'Substantivo', 'right' => 'Nomeia seres, lugares e sentimentos'],
            ['left' => 'Adjetivo', 'right' => 'Caracteriza ou qualifica o substantivo'],
            ['left' => 'Advérbio', 'right' => 'Modifica verbo, adjetivo ou outro advérbio'],
            ['left' => 'Conjunção', 'right' => 'Liga orações estabelecendo sentido lógico']
        ],
        'Substantivos nomeiam, adjetivos qualificam, advérbios indicam circunstâncias (tempo, modo, lugar) e conjunções conectam orações.'
    ),
    makeTrueFalse(88, 'fácil',
        'Afirmação: Deve-se usar crase antes de verbos no infinitivo, como em "Estou disposto à estudar".',
        false,
        'FALSO! Nunca existe crase antes de verbo, pois verbos não admitem artigo feminino "a". O correto é "disposto a estudar".'
    ),
    makeTrueFalse(89, 'médio',
        'Afirmação: O verbo "haver" no sentido de existir é impessoal e deve ficar sempre na 3ª pessoa do singular (ex.: "Havia muitas pessoas").',
        true,
        'VERDADEIRO! "Haver" com sentido de existir não tem sujeito e não vai para o plural ("Havia muitas pessoas", nunca "Haviam").'
    ),
    makeTrueFalse(90, 'fácil',
        'Afirmação: É gramaticalmente correto separar o sujeito do verbo com uma vírgula quando o sujeito for longo.',
        false,
        'FALSO! Nunca se separa o sujeito do seu verbo com uma única vírgula, por mais longo que seja o sujeito.'
    ),

    // =========================================================================
    // BIOLOGIA (MATCH PAIRS + TRUE/FALSE)
    // =========================================================================
    makeMatchPairs(61, 'fácil',
        'Combine cada Organela Celular à sua função vital:',
        [
            ['left' => 'Mitocôndria', 'right' => 'Respiração celular e produção de ATP'],
            ['left' => 'Ribossomo', 'right' => 'Síntese de proteínas'],
            ['left' => 'Lisossomo', 'right' => 'Digestão intracelular'],
            ['left' => 'Complexo de Golgi', 'right' => 'Empacotamento e secreção celular']
        ],
        'Mitocôndrias geram energia (ATP), ribossomos sintetizam proteínas, lisossomos fazem digestão e o Golgi empacota/secreta substâncias.'
    ),
    makeMatchPairs(67, 'fácil',
        'Relacione cada Relação Ecológica ao seu exemplo clássico:',
        [
            ['left' => 'Mutualismo', 'right' => 'Líquens (algas + fungos, ambos se beneficiam)'],
            ['left' => 'Comensalismo', 'right' => 'Rêmora pegando carona no tubarão'],
            ['left' => 'Parasitismo', 'right' => 'Carrapato sugando sangue do cachorro'],
            ['left' => 'Amensalismo', 'right' => 'Fungo Penicillium liberando antibiótico']
        ],
        'Mutualismo (+/+), Comensalismo (+/0), Parasitismo (+/-) e Amensalismo (0/-) são as relações mais cobradas no ENEM.'
    ),
    makeMatchPairs(69, 'fácil',
        'Combine cada Bioma Brasileiro à sua característica marcante:',
        [
            ['left' => 'Cerrado', 'right' => 'Árvores de troncos retorcidos e casca grossa'],
            ['left' => 'Caatinga', 'right' => 'Clima semiárido e plantas xerófitas (cactos)'],
            ['left' => 'Amazônia', 'right' => 'Floresta latifoliada, úmida e de alta biodiversidade'],
            ['left' => 'Pantanal', 'right' => 'Maior planície alagável do mundo']
        ],
        'O Cerrado tem solo ácido e adaptação ao fogo; a Caatinga é exclusivamente brasileira e semiárida; a Amazônia é equatorial úmida.'
    ),
    makeMatchPairs(78, 'fácil',
        'Diferencie Vacina e Soro relacionando os conceitos corretos:',
        [
            ['left' => 'Vacina', 'right' => 'Imunização ativa preventiva (contém antígenos)'],
            ['left' => 'Soro', 'right' => 'Imunização passiva curativa (anticorpos prontos)'],
            ['left' => 'Memória Imunológica', 'right' => 'Garantida pela vacina a longo prazo'],
            ['left' => 'Picada de Cobra', 'right' => 'Exige ação imediata com soro antiofídico']
        ],
        'Vacina previne (estimula o corpo a criar anticorpos e memória). Soro cura em emergências (entrega anticorpos já prontos).'
    ),
    makeTrueFalse(62, 'fácil',
        'Afirmação: Na osmose, a água se movimenta espontaneamente do meio hipertônico (mais concentrado) para o meio hipotônico (menos concentrado).',
        false,
        'FALSO! Na osmose, a água sempre vai do meio HIPOTÔNICO (menos soluto) para o meio HIPERTÔNICO (mais soluto), buscando equilibrar as concentrações.'
    ),
    makeTrueFalse(65, 'médio',
        'Afirmação: A meiose produz 4 células-filhas haploides (n) geneticamente diferentes entre si, sendo essencial para a formação de gametas.',
        true,
        'VERDADEIRO! A meiose reduz o número cromossômico pela metade (2n → n) e gera variabilidade genética via crossing-over e segregação independente.'
    ),
    makeTrueFalse(75, 'fácil',
        'Afirmação: Segundo Darwin, o pescoço da girafa cresceu porque ela se esforçava para alcançar folhas altas e passou essa característica aos filhos.',
        false,
        'FALSO! Essa explicação é de LAMARCK (Lei do Uso e Desuso). Para Darwin, já existiam girafas com pescoços maiores e menores, e a seleção natural favoreceu as de pescoço maior.'
    ),

    // =========================================================================
    // HISTÓRIA & GEOGRAFIA (MATCH PAIRS + TRUE/FALSE)
    // =========================================================================
    makeMatchPairs(104, 'fácil',
        'Combine cada período da História do Brasil ao seu marco principal:',
        [
            ['left' => 'República Velha', 'right' => 'Política do Café com Leite e Coronelismo'],
            ['left' => 'Era Vargas', 'right' => 'Criação da CLT e Estado Novo'],
            ['left' => 'Governo JK', 'right' => 'Plano de Metas (50 anos em 5) e Brasília'],
            ['left' => 'Redemocratização', 'right' => 'Diretas Já e Constituição Cidadã de 1988']
        ],
        'Linha do tempo essencial do ENEM: República Velha (1889–1930) → Era Vargas (1930–1945) → JK (1956–1961) → Nova República (1985–atual).'
    ),
    makeMatchPairs(108, 'fácil',
        'Relacione cada pensador Iluminista à sua ideia central:',
        [
            ['left' => 'Montesquieu', 'right' => 'Divisão dos Três Poderes (Exec., Leg., Jud.)'],
            ['left' => 'John Locke', 'right' => 'Direitos naturais: vida, liberdade e propriedade'],
            ['left' => 'Rousseau', 'right' => 'Contrato Social e soberania popular'],
            ['left' => 'Voltaire', 'right' => 'Crítica à intolerância religiosa e defesa da expressão']
        ],
        'O Iluminismo fundamentou as revoluções burguesas e os Estados democráticos modernos.'
    ),
    makeMatchPairs(117, 'fácil',
        'Combine cada Bloco Econômico ao seu nível de integração ou região:',
        [
            ['left' => 'União Europeia', 'right' => 'União Econômica e Monetária (Euro)'],
            ['left' => 'Mercosul', 'right' => 'União Aduaneira na América do Sul'],
            ['left' => 'USMCA (ex-NAFTA)', 'right' => 'Zona de Livre Comércio da América do Norte'],
            ['left' => 'BRICS', 'right' => 'Grupo de cooperação de economias emergentes']
        ],
        'A União Europeia possui o maior grau de integração (moeda única e livre circulação); o Mercosul é uma união aduaneira com TEC.'
    ),
    makeMatchPairs(118, 'fácil',
        'Relacione cada Fonte de Energia à sua classificação:',
        [
            ['left' => 'Solar e Eólica', 'right' => 'Renováveis e limpas (intermitentes)'],
            ['left' => 'Hidrelétrica', 'right' => 'Renovável, base da matriz elétrica brasileira'],
            ['left' => 'Petróleo e Carvão', 'right' => 'Não renováveis (combustíveis fósseis)'],
            ['left' => 'Biomassa (Etanol)', 'right' => 'Renovável derivada de matéria orgânica']
        ],
        'A matriz elétrica do Brasil destaca-se pela alta participação de fontes renováveis, especialmente hidrelétrica, eólica e biomassa.'
    ),
    makeTrueFalse(101, 'fácil',
        'Afirmação: O Pacto Colonial permitia que o Brasil comercializasse livremente seus produtos com qualquer nação europeia durante o período colonial.',
        false,
        'FALSO! O Pacto Colonial (Exclusivo Metropolitano) obrigava a colônia a comercializar exclusivamente com a metrópole (Portugal).'
    ),
    makeTrueFalse(112, 'fácil',
        'Afirmação: O fenômeno do El Niño caracteriza-se pelo aquecimento anormal das águas do Oceano Pacífico Equatorial, alterando o regime de chuvas no Brasil.',
        true,
        'VERDADEIRO! O El Niño aquece o Pacífico Equatorial e costuma provocar secas no Norte/Nordeste e excesso de chuvas no Sul do Brasil.'
    ),

    // =========================================================================
    // QUÍMICA GERAL & ORGÂNICA (MATCH PAIRS + TRUE/FALSE)
    // =========================================================================
    makeMatchPairs(41, 'fácil',
        'Combine cada Modelo Atômico ao seu apelido ou conceito-chave:',
        [
            ['left' => 'Dalton', 'right' => 'Esfera maciça e indivisível (Bola de Bilhar)'],
            ['left' => 'Thomson', 'right' => 'Descoberta do elétron (Pudim de Passas)'],
            ['left' => 'Rutherford', 'right' => 'Núcleo pequeno e denso + eletrosfera vazia'],
            ['left' => 'Bohr', 'right' => 'Órbitas quantizadas e salto quântico']
        ],
        'Evolução clássica dos modelos atômicos: Dalton (1808) → Thomson (1897) → Rutherford (1911) → Bohr (1913).'
    ),
    makeMatchPairs(57, 'fácil',
        'Combine cada Função Orgânica Oxigenada ao seu grupo funcional:',
        [
            ['left' => 'Álcool', 'right' => '-OH ligado a carbono saturado'],
            ['left' => 'Aldeído', 'right' => 'Carbonila (C=O) na ponta da cadeia (-CHO)'],
            ['left' => 'Cetona', 'right' => 'Carbonila (C=O) entre dois carbonos'],
            ['left' => 'Ácido Carboxílico', 'right' => 'Grupo carboxila (-COOH) na ponta']
        ],
        'Identificar o grupo funcional é a habilidade mais cobrada em Química Orgânica no ENEM e vestibulares.'
    ),
    makeMatchPairs(58, 'fácil',
        'Combine cada Função Nitrogenada ou Composto à sua estrutura:',
        [
            ['left' => 'Amina', 'right' => 'Nitrogênio ligado a carbonos sem carbonila'],
            ['left' => 'Amida', 'right' => 'Nitrogênio ligado diretamente à carbonila (C=O)'],
            ['left' => 'Nitrila', 'right' => 'Grupo funcional -C≡N (cianeto)'],
            ['left' => 'Nitrocomposto', 'right' => 'Grupo nitro (-NO₂), comum em explosivos']
        ],
        'Macete clássico: olhou para o Nitrogênio, olhe ao lado — tem C=O colado? É Amida. Não tem? É Amina!'
    ),
    makeTrueFalse(43, 'fácil',
        'Afirmação: O sal de cozinha sólido (NaCl) é um excelente condutor de corrente elétrica em temperatura ambiente.',
        false,
        'FALSO! Compostos iônicos sólidos têm íons presos no retículo cristalino. Eles só conduzem eletricidade fundidos (derretidos) ou dissolvidos em água.'
    ),
    makeTrueFalse(52, 'médio',
        'Afirmação: Um catalisador aumenta a velocidade da reação porque diminui a Energia de Ativação, sem alterar o ΔH nem o rendimento final.',
        true,
        'VERDADEIRO! O catalisador cria um caminho alternativo com menor energia de ativação, não é consumido e não muda o ΔH.'
    ),

    // =========================================================================
    // PEGADINHAS V OU F EM MATEMÁTICA E FÍSICA
    // =========================================================================
    makeTrueFalse(1, 'fácil',
        'Afirmação: Se um produto sofre um aumento de 20% e depois um desconto de 20%, seu preço volta exatamente ao valor original.',
        false,
        'FALSO! 1,20 × 0,80 = 0,96 — ou seja, há uma redução líquida de 4% em relação ao preço original!'
    ),
    makeTrueFalse(24, 'fácil',
        'Afirmação: A Força Normal é o par de ação e reação da Força Peso em um bloco apoiado sobre uma mesa.',
        false,
        'FALSO! Pares de ação e reação atuam em corpos DIFERENTES. A reação do Peso está no centro da Terra; a Normal é força de contato com a mesa.'
    ),
    makeTrueFalse(30, 'fácil',
        'Afirmação: As estações do ano ocorrem principalmente porque a Terra fica mais perto do Sol no verão e mais longe no inverno.',
        false,
        'FALSO! As estações do ano ocorrem devido à INCLINAÇÃO do eixo de rotação da Terra (23,5°), e não pela distância ao Sol.'
    ),
    makeTrueFalse(35, 'médio',
        'Afirmação: Quando a luz passa do ar para a água (refração), sua velocidade e seu comprimento de onda mudam, mas sua frequência permanece constante.',
        true,
        'VERDADEIRO! A frequência depende apenas da fonte emissora; na refração, apenas velocidade (v) e comprimento de onda (λ) se alteram.'
    ),
];

$stmtExists = $pdo->prepare("SELECT id FROM questions WHERE lesson_id = ? AND question_type = ? AND question_text = ? LIMIT 1");
$stmtInsert = $pdo->prepare("
    INSERT INTO questions (
        lesson_id, exam_source, question_text,
        option_a, option_b, option_c, option_d, option_e,
        correct_option, explanation_text, difficulty, is_boss,
        question_type, formula_data
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'a', ?, ?, 0, ?, ?)
");

$inserted = 0;
$skipped = 0;

foreach ($catalog as $item) {
    $stmtExists->execute([$item['lesson_id'], $item['question_type'], $item['question_text']]);
    if ($stmtExists->fetch()) {
        $skipped++;
        continue;
    }

    $jsonPayload = json_encode($item['payload'], JSON_UNESCAPED_UNICODE);
    $stmtInsert->execute([
        $item['lesson_id'],
        $item['exam_source'],
        $item['question_text'],
        'Interativo',
        '-',
        '-',
        '-',
        '-',
        $item['explanation_text'],
        $item['difficulty'],
        $item['question_type'],
        $jsonPayload
    ]);
    $inserted++;
}

echo "[DONE] Migração concluída: {$inserted} mini-jogos inseridos, {$skipped} já existentes (Total: " . count($catalog) . ").\n";
