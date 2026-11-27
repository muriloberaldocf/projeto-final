<?php
require_once __DIR__ . '/config/db.php';
checkAuth();

$userId = $_SESSION['user_id'];

// Buscar histórico de simulados finalizados do usuário
$stmtHistory = $pdo->prepare("
    SELECT * FROM simulados 
    WHERE user_id = ? AND finished_at IS NOT NULL AND total_questions > 0
    ORDER BY finished_at DESC
    LIMIT 20
");
$stmtHistory->execute([$userId]);
$simuladosHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Simulado Cronometrado — HipoGabarito';
require_once __DIR__ . '/includes/header.php';
?>
    <link rel="stylesheet" href="assets/css/simulado.css?v=<?= time() ?>">

    <!-- LAYOUT PRINCIPAL DO SITE -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 transition-all">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- SIDEBAR MODULAR COM DESTAQUE EM ROXO -->
            <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

            <!-- CONTEÚDO PRINCIPAL DOS SIMULADOS -->
            <?php
            $desktopOnlyTitle = 'Simulados disponíveis no computador';
            $desktopOnlyDesc = 'Os simulados cronometrados e cadernos oficiais do INEP foram otimizados para telas maiores. Acesse pelo computador para realizar sua prova com conforto.';
            $desktopOnlyIcon = 'bi-stopwatch-fill';
            require __DIR__ . '/includes/desktop_only_notice.php';
            ?>
            <section id="simuladoSection" class="hidden lg:block lg:col-span-9 space-y-6 transition-all duration-300">

                <!-- STATE 1: Configuração do Simulado & Histórico -->
                <div id="screenSelect" class="space-y-6">
                    <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 sm:p-8 shadow-[0_4px_0_0_#e2e8f0] space-y-8">
                        <!-- Banner de Título -->
                        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white p-6 rounded-2xl shadow-md flex items-center justify-between gap-4">
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-white/20 text-amber-200 uppercase tracking-wider mb-2">
                                    <i class="bi bi-clock-history"></i> PROVA SIMULADA CONTEXTUAL
                                </span>
                                <h1 class="text-2xl sm:text-3xl font-extrabold font-outfit text-white mb-1">Simulado Cronometrado</h1>
                                <p class="text-xs sm:text-sm text-indigo-100 font-medium mb-0">Treine com tempo real de prova (média de 3 min por questão) e aprovação oficial (75%+).</p>
                            </div>
                            <div class="w-14 h-14 rounded-2xl bg-white/10 text-amber-300 flex items-center justify-center text-3xl shrink-0 hidden sm:flex">
                                <i class="bi bi-stopwatch"></i>
                            </div>
                        </div>

                        <!-- Escolha do Tipo de Prova -->
                        <div>
                            <h2 class="text-lg font-extrabold font-outfit mb-4 text-slate-800 flex items-center gap-2">
                                <i class="bi bi-1-circle-fill text-indigo-600"></i> Escolha a Banca ou Formato
                            </h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                <div class="exam-card selected cursor-pointer p-4 rounded-2xl border-2 border-indigo-600 bg-indigo-50/50 hover:border-indigo-600 transition-all" onclick="selectExamType('enem', this)">
                                    <div class="exam-icon w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-xl mb-3"><i class="bi bi-journal-text"></i></div>
                                    <h3 class="font-outfit font-extrabold text-base text-slate-900 mb-1">ENEM</h3>
                                    <p class="text-xs text-slate-500 mb-0">Questões contextualizadas no modelo oficial do ENEM</p>
                                </div>
                                <div class="exam-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 hover:border-indigo-400 transition-all" onclick="selectExamType('fuvest', this)">
                                    <div class="exam-icon w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3"><i class="bi bi-building"></i></div>
                                    <h3 class="font-outfit font-extrabold text-base text-slate-900 mb-1">FUVEST / USP</h3>
                                    <p class="text-xs text-slate-500 mb-0">Questões analíticas e conteudistas da USP</p>
                                </div>
                                <div class="exam-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 hover:border-indigo-400 transition-all" onclick="selectExamType('unicamp', this)">
                                    <div class="exam-icon w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3"><i class="bi bi-mortarboard"></i></div>
                                    <h3 class="font-outfit font-extrabold text-base text-slate-900 mb-1">UNICAMP</h3>
                                    <p class="text-xs text-slate-500 mb-0">Foco em interpretação de texto e interdisciplinaridade</p>
                                </div>
                                <div class="exam-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 hover:border-indigo-400 transition-all" onclick="selectExamType('unesp', this)">
                                    <div class="exam-icon w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3"><i class="bi bi-book"></i></div>
                                    <h3 class="font-outfit font-extrabold text-base text-slate-900 mb-1">UNESP</h3>
                                    <p class="text-xs text-slate-500 mb-0">Questões clássicas da Fundação Vunesp</p>
                                </div>
                                <div class="exam-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 hover:border-indigo-400 transition-all sm:col-span-2 md:col-span-2" onclick="selectExamType('misto', this)">
                                    <div class="exam-icon w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3"><i class="bi bi-shuffle"></i></div>
                                    <h3 class="font-outfit font-extrabold text-base text-slate-900 mb-1">Misto Nacional</h3>
                                    <p class="text-xs text-slate-500 mb-0">Mistura surpresa dos maiores vestibulares do Brasil (ENEM, USP, UNICAMP, UNESP, etc.)</p>
                                </div>
                            </div>
                        </div>

                        <!-- Painel de Filtros Avançados do ENEM (Edição por Ano, Área do Conhecimento e Cadernos Oficiais INEP) -->
                        <div id="panelEnemFiltros" class="bg-indigo-50/70 dark:bg-indigo-950/30 p-5 rounded-2xl border-2 border-indigo-200 dark:border-indigo-800 space-y-5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm font-bold shadow-xs">
                                        <i class="bi bi-sliders"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-outfit font-black text-xs sm:text-sm text-indigo-950 dark:text-indigo-200 mb-0">Provas Específicas do ENEM & Cadernos Oficiais (INEP)</h3>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-0">Selecione uma edição específica (incluindo ENEM 2025 e 2024) ou escolha os cadernos oficiais do INEP abaixo.</p>
                                    </div>
                                </div>
                                <a href="https://www.gov.br/inep/pt-br/areas-de-atuacao/avaliacao-e-exames-educacionais/enem/provas-e-gabaritos" target="_blank" rel="noopener noreferrer" class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-extrabold bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-700 hover:border-indigo-400 shadow-xs transition">
                                    <i class="bi bi-patch-check-fill text-indigo-500"></i> Portal INEP Oficial <i class="bi bi-box-arrow-up-right text-[9px] ml-0.5"></i>
                                </a>
                            </div>

                            <!-- 1. Atalhos de Provas Específicas do INEP (Cards de Seleção Rápida + PDFs Oficiais) -->
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-outfit font-extrabold uppercase tracking-wider text-indigo-900 dark:text-indigo-300 flex items-center gap-1.5">
                                        <i class="bi bi-journal-bookmark-fill text-indigo-600"></i> Selecione uma Prova Específica do ENEM (Portal INEP):
                                    </span>
                                    <a href="provas_oficiais.php?banca=enem" class="text-[11px] font-outfit font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                                        <span>Ver todos os cadernos</span> <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" id="inepExamsQuickGrid">
                                    <!-- ENEM 2025 - 1º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2025" data-day="1">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">ENEM 2025 • NOVO</span>
                                                <span class="text-[10px] font-bold text-slate-500">1º Dia • Caderno 1 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2025 — 1º Dia (Linguagens e Humanas)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 01 a 90) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2025', '1')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2025', '1', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-Sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2025_PV_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2025_GB_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ENEM 2025 - 2º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2025" data-day="2">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">ENEM 2025 • NOVO</span>
                                                <span class="text-[10px] font-bold text-slate-500">2º Dia • Caderno 7 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2025 — 2º Dia (Natureza e Matemática)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 91 a 180) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2025', '2')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2025', '2', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2025_PV_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2025_GB_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ENEM 2024 - 1º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2024" data-day="1">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-indigo-100 text-indigo-800 border border-indigo-200">ENEM 2024</span>
                                                <span class="text-[10px] font-bold text-slate-500">1º Dia • Caderno 1 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2024 — 1º Dia (Linguagens e Humanas)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 01 a 90) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2024', '1')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2024', '1', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2024_PV_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2024_GB_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ENEM 2024 - 2º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2024" data-day="2">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-indigo-100 text-indigo-800 border border-indigo-200">ENEM 2024</span>
                                                <span class="text-[10px] font-bold text-slate-500">2º Dia • Caderno 7 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2024 — 2º Dia (Natureza e Matemática)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 91 a 180) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2024', '2')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2024', '2', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2024_PV_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2024_GB_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ENEM 2023 - 1º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2023" data-day="1">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-300">ENEM 2023</span>
                                                <span class="text-[10px] font-bold text-slate-500">1º Dia • Caderno 1 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2023 — 1º Dia (Linguagens e Humanas)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 01 a 90) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2023', '1')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2023', '1', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2023_PV_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2023_GB_impresso_D1_CD1.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ENEM 2023 - 2º DIA -->
                                    <div class="inep-exam-card bg-white dark:bg-slate-800 rounded-2xl p-3.5 border-2 border-slate-200 dark:border-slate-700 hover:border-indigo-500 transition-all flex flex-col justify-between gap-3 shadow-xs" data-year="2023" data-day="2">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-300">ENEM 2023</span>
                                                <span class="text-[10px] font-bold text-slate-500">2º Dia • Caderno 7 Azul</span>
                                            </div>
                                            <h4 class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white mb-0.5">ENEM 2023 — 2º Dia (Natureza e Matemática)</h4>
                                            <p class="text-[11px] text-slate-500 mb-0 leading-snug">Caderno oficial INEP (Q. 91 a 180) com Cartão-Resposta e correção automática.</p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-100 dark:border-slate-700 flex flex-col gap-1.5">
                                            <button type="button" onclick="openOfficialInepExamMode('2023', '2')" class="w-full py-2 px-3 rounded-xl font-outfit font-black text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                                                <i class="bi bi-pencil-square"></i> <span>Responder Dentro da Prova (INEP)</span>
                                            </button>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="selectSpecificInepExam('2023', '2', '0', 45, 135, this)" class="btn-inep-select flex-1 py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition flex items-center justify-center gap-1">
                                                    <i class="bi bi-sliders"></i> <span>Modo Questões</span>
                                                </button>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2023_PV_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-indigo-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Abrir PDF em nova aba">
                                                    <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> <span>PDF</span>
                                                </a>
                                                <a href="https://download.inep.gov.br/enem/provas_e_gabaritos/2023_GB_impresso_D2_CD7.pdf" target="_blank" rel="noopener noreferrer" class="py-1.5 px-2 rounded-xl font-outfit font-bold text-[10px] bg-slate-100 hover:bg-emerald-50 text-slate-700 border border-slate-200 transition flex items-center gap-1" title="Gabarito Oficial INEP">
                                                    <i class="bi bi-patch-check-fill text-emerald-600"></i> <span>Gab</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Seletores Customizados (Edição por Ano, Dia de Aplicação e Área do Conhecimento) -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-2 border-t border-indigo-200/60 dark:border-indigo-800/60">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center gap-1.5">
                                        <i class="bi bi-calendar3 text-indigo-600"></i> Edição / Ano do ENEM:
                                    </label>
                                    <select id="selectEnemYear" onchange="onCustomEnemFilterChange()" class="w-full bg-white dark:bg-slate-800 border-2 border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs font-outfit font-bold text-slate-800 dark:text-white focus:border-indigo-500 focus:outline-none transition shadow-xs">
                                        <option value="0">Qualquer Ano (Mix Aleatório das Provas)</option>
                                        <option value="2025">ENEM 2025 Oficial (INEP)</option>
                                        <option value="2024">ENEM 2024 Oficial (INEP)</option>
                                        <option value="2023">ENEM 2023 Oficial (INEP)</option>
                                        <option value="2022">ENEM 2022 Oficial (INEP)</option>
                                        <option value="2021">ENEM 2021 Oficial (INEP)</option>
                                        <option value="2020">ENEM 2020 Oficial (INEP)</option>
                                        <option value="2019">ENEM 2019 Oficial (INEP)</option>
                                        <option value="2018">ENEM 2018 Oficial (INEP)</option>
                                        <option value="2017">ENEM 2017 Oficial (INEP)</option>
                                        <option value="2016">ENEM 2016 Oficial (INEP)</option>
                                        <option value="2015">ENEM 2015 Oficial (INEP)</option>
                                        <option value="2014">ENEM 2014 Oficial (INEP)</option>
                                        <option value="2013">ENEM 2013 Oficial (INEP)</option>
                                        <option value="2012">ENEM 2012 Oficial (INEP)</option>
                                        <option value="2011">ENEM 2011 Oficial (INEP)</option>
                                        <option value="2010">ENEM 2010 Oficial (INEP)</option>
                                        <option value="2009">ENEM 2009 Oficial (INEP)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center gap-1.5">
                                        <i class="bi bi-journal-text text-indigo-600"></i> Caderno / Dia de Prova:
                                    </label>
                                    <select id="selectEnemDay" onchange="onCustomEnemFilterChange()" class="w-full bg-white dark:bg-slate-800 border-2 border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs font-outfit font-bold text-slate-800 dark:text-white focus:border-indigo-500 focus:outline-none transition shadow-xs">
                                        <option value="0">Ambos os Dias (1º e 2º Dia)</option>
                                        <option value="1">1º Dia — Linguagens e Ciências Humanas</option>
                                        <option value="2">2º Dia — Ciências da Natureza e Matemática</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center gap-1.5">
                                        <i class="bi bi-bookmark-check text-indigo-600"></i> Área do Conhecimento:
                                    </label>
                                    <select id="selectEnemSubject" onchange="onCustomEnemFilterChange()" class="w-full bg-white dark:bg-slate-800 border-2 border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2.5 text-xs font-outfit font-bold text-slate-800 dark:text-white focus:border-indigo-500 focus:outline-none transition shadow-xs">
                                        <option value="0">Todas as Áreas (Simulado Geral Completo)</option>
                                        <option value="5">Linguagens, Códigos e suas Tecnologias</option>
                                        <option value="6">Ciências Humanas e suas Tecnologias</option>
                                        <option value="natureza">Ciências da Natureza (Física, Química e Biologia)</option>
                                        <option value="1">Matemática e suas Tecnologias</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Barra Dinâmica de Download Direto do Caderno INEP para o Ano Selecionado -->
                            <div id="inepDirectDownloadBar" class="hidden bg-white dark:bg-slate-800 p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center text-base shrink-0">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                    </div>
                                    <div>
                                        <div id="inepBarTitle" class="font-outfit font-extrabold text-xs text-slate-900 dark:text-white">Cadernos Oficiais INEP — ENEM 2025</div>
                                        <div class="text-[11px] text-slate-500">Arquivos originais em PDF hospedados diretamente no portal <code>download.inep.gov.br</code></div>
                                    </div>
                                </div>
                                <div id="inepBarLinks" class="flex flex-wrap items-center gap-2">
                                    <!-- Preenchido via JS conforme o ano selecionado -->
                                </div>
                            </div>
                        </div>

                        <!-- Quantidade e Tempo (3 minutos por questão) -->
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-lg font-extrabold font-outfit text-slate-800 flex items-center gap-2 mb-0">
                                    <i class="bi bi-2-circle-fill text-indigo-600"></i> Quantidade de Questões e Tempo
                                </h2>
                                <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-xl border border-indigo-200">
                                    ⏱️ Média de 3 minutos por questão
                                </span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <button type="button" class="pill-selector p-3.5 rounded-2xl border-2 border-slate-200 font-outfit font-bold text-xs text-slate-700 hover:border-indigo-400 transition-all text-center" onclick="selectQuestionCount(15, 45, this)">
                                    <span class="block text-sm font-extrabold">15 Questões</span>
                                    <span class="text-[11px] opacity-80">45 minutos</span>
                                </button>
                                <button type="button" class="pill-selector selected p-3.5 rounded-2xl border-2 border-indigo-600 bg-indigo-600 text-white font-outfit font-extrabold text-xs shadow-md transition-all text-center" onclick="selectQuestionCount(30, 90, this)">
                                    <span class="block text-sm font-extrabold">30 Questões</span>
                                    <span class="text-[11px] opacity-80">1h 30min</span>
                                </button>
                                <button type="button" class="pill-selector p-3.5 rounded-2xl border-2 border-slate-200 font-outfit font-bold text-xs text-slate-700 hover:border-indigo-400 transition-all text-center" onclick="selectQuestionCount(45, 135, this)">
                                    <span class="block text-sm font-extrabold">45 Questões</span>
                                    <span class="text-[11px] opacity-80">2h 15min</span>
                                </button>
                                <button type="button" class="pill-selector p-3.5 rounded-2xl border-2 border-slate-200 font-outfit font-bold text-xs text-slate-700 hover:border-indigo-400 transition-all text-center" onclick="selectQuestionCount(90, 270, this)">
                                    <span class="block text-sm font-extrabold">90 Questões</span>
                                    <span class="text-[11px] opacity-80">4h 30min (Oficial)</span>
                                </button>
                            </div>
                        </div>

                        <!-- 3. Escolha do Modo de Resolução (Inspirado no questoesConcursos) -->
                        <div>
                            <h2 class="text-lg font-extrabold font-outfit mb-3 text-slate-800 flex items-center gap-2">
                                <i class="bi bi-3-circle-fill text-indigo-600"></i> Modo de Resolução
                            </h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div id="cardModeTimed" class="mode-card selected cursor-pointer p-4 rounded-2xl border-2 border-indigo-600 bg-indigo-50/50 hover:border-indigo-600 transition-all" onclick="selectPracticeMode('timed', this)">
                                    <div class="flex items-center gap-3 mb-1.5">
                                        <div class="mode-icon w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm font-bold shadow-xs">
                                            <i class="bi bi-stopwatch"></i>
                                        </div>
                                        <h3 class="font-outfit font-extrabold text-sm text-slate-900 mb-0">Simulado Cronometrado Oficial</h3>
                                    </div>
                                    <p class="text-xs text-slate-500 mb-0">Sob pressão de tempo. O gabarito e relatório são entregues após submeter toda a prova.</p>
                                </div>

                                <div id="cardModePractice" class="mode-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 hover:border-indigo-400 transition-all" onclick="selectPracticeMode('practice', this)">
                                    <div class="flex items-center gap-3 mb-1.5">
                                        <div class="mode-icon w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold shadow-xs">
                                            <i class="bi bi-patch-check-fill text-emerald-600"></i>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <h3 class="font-outfit font-extrabold text-sm text-slate-900 mb-0">Treino Livre (Feedback Imediato)</h3>
                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase bg-emerald-100 text-emerald-700">NOVO</span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-500 mb-0">Sem cronômetro regressivo. Responda questão por questão com gabarito imediato e resolução comentada!</p>
                                </div>
                            </div>
                        </div>

                        <!-- Botão de Ação -->
                        <div class="pt-4 border-t border-slate-100 flex justify-end">
                            <button onclick="startSimulado()" class="w-full sm:w-auto bg-emerald-500 hover:bg-emerald-600 text-white font-outfit font-black px-8 py-3.5 rounded-2xl shadow-[0_4px_0_0_#047857] active:translate-y-0.5 transition-all text-base flex items-center justify-center gap-2">
                                <i class="bi bi-play-fill text-xl"></i>
                                <span>INICIAR SIMULADO AGORA</span>
                            </button>
                        </div>
                    </div>

                    <!-- CARD DE HISTÓRICO DE SIMULADOS REALIZADOS -->
                    <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 sm:p-8 shadow-[0_4px_0_0_#e2e8f0]">
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-lg font-bold">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <div>
                                    <h2 class="text-lg font-extrabold font-outfit text-slate-900 mb-0.5">Histórico de Simulados Realizados</h2>
                                    <p class="text-xs text-slate-500 font-medium mb-0">Acompanhe seu histórico de notas, aproveitamento e ganho de XP nos vestibulares.</p>
                                </div>
                            </div>
                            <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-extrabold bg-slate-100 text-slate-700 border border-slate-200">
                                <i class="bi bi-list-check"></i> <?= count($simuladosHistory) ?> prova(s) registrada(s)
                            </span>
                        </div>

                        <?php if (empty($simuladosHistory)): ?>
                            <div class="p-8 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-2 text-xl font-bold">
                                    <i class="bi bi-journal-check"></i>
                                </div>
                                <h4 class="font-outfit font-extrabold text-sm text-slate-700 mb-1">Nenhum simulado realizado ainda</h4>
                                <p class="text-xs text-slate-500 font-medium mb-0 max-w-md mx-auto">Escolha o formato e a quantidade de questões acima para iniciar seu primeiro simulado e registrar seu histórico de evolução!</p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 shadow-sm">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-slate-100/90 text-slate-600 font-outfit font-black uppercase text-[11px] border-b-2 border-slate-200">
                                        <tr>
                                            <th class="py-3.5 px-4">Banca / Formato</th>
                                            <th class="py-3.5 px-4">Data & Horário</th>
                                            <th class="py-3.5 px-4">Desempenho</th>
                                            <th class="py-3.5 px-4">Tempo Gasto</th>
                                            <th class="py-3.5 px-4">XP Ganho</th>
                                            <th class="py-3.5 px-4 text-center">Resultado</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 bg-white font-medium text-slate-700">
                                        <?php 
                                        $examNames = [
                                            'enem' => ['name' => 'ENEM', 'color' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                            'fuvest' => ['name' => 'FUVEST / USP', 'color' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                            'unicamp' => ['name' => 'UNICAMP', 'color' => 'bg-purple-50 text-purple-700 border-purple-200'],
                                            'unesp' => ['name' => 'UNESP', 'color' => 'bg-sky-50 text-sky-700 border-sky-200'],
                                            'misto' => ['name' => 'Misto Nacional', 'color' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                        ];
                                        foreach ($simuladosHistory as $sim): 
                                            $examInfo = $examNames[$sim['exam_type']] ?? ['name' => strtoupper($sim['exam_type']), 'color' => 'bg-slate-100 text-slate-700 border-slate-200'];
                                            $dateStr = date('d/m/Y \à\s H:i', strtotime($sim['finished_at']));
                                            $scorePct = (int)$sim['score'];
                                            $isPassed = $scorePct >= 75;
                                            $minsSpent = floor(($sim['time_spent_sec'] ?? 0) / 60);
                                            $secsSpent = ($sim['time_spent_sec'] ?? 0) % 60;
                                        ?>
                                            <tr class="hover:bg-slate-50/80 transition-colors">
                                                <td class="py-3.5 px-4 font-bold">
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-extrabold border <?= $examInfo['color'] ?>">
                                                        <?= htmlspecialchars($examInfo['name']) ?>
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">
                                                    <?= $dateStr ?>
                                                </td>
                                                <td class="py-3.5 px-4 font-outfit">
                                                    <div class="font-extrabold text-slate-900 text-xs">
                                                        <?= (int)$sim['total_correct'] ?> / <?= (int)$sim['total_questions'] ?> acertos
                                                    </div>
                                                    <span class="text-[11px] font-bold <?= $isPassed ? 'text-emerald-600' : 'text-rose-500' ?>">
                                                        <?= $scorePct ?>% de aproveitamento
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 font-mono text-slate-600">
                                                    <?= $minsSpent ?>m <?= str_pad($secsSpent, 2, '0', STR_PAD_LEFT) ?>s
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xl font-outfit font-extrabold text-xs bg-amber-50 text-amber-700 border border-amber-200">
                                                        <i class="bi bi-star-fill text-amber-500 text-[10px]"></i> +<?= (int)$sim['xp_earned'] ?> XP
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 text-center">
                                                    <?php if ($isPassed): ?>
                                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                            <i class="bi bi-check-circle-fill text-emerald-600"></i> Aprovado
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-black bg-rose-100 text-rose-800 border border-rose-300">
                                                            <i class="bi bi-x-circle-fill text-rose-600"></i> Reprovado
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- STATE 2: Prova em Execução -->
                <div id="screenExam" class="hidden bg-white rounded-3xl border-2 border-slate-200 shadow-[0_4px_0_0_#e2e8f0] overflow-hidden">
                    <!-- Exam Header -->
                    <div class="bg-slate-900 text-white p-4 px-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <button onclick="confirmExit()" class="text-slate-400 hover:text-rose-400 transition-colors p-1.5 rounded-xl hover:bg-slate-800 flex items-center gap-1.5" title="Sair do Simulado">
                                <i class="bi bi-x-lg text-lg"></i>
                                <span class="text-xs font-bold hidden sm:inline text-slate-300 hover:text-rose-300">Sair da Prova</span>
                            </button>
                            <div class="h-6 w-px bg-slate-700"></div>
                            <div>
                                <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Progresso da Prova</div>
                                <div id="progressText" class="font-outfit font-bold text-white text-sm">Questão 1 de 30</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <div id="timerDisplay" class="bg-slate-800 px-3.5 py-1.5 rounded-xl border border-slate-700 font-mono text-amber-400 font-bold text-sm flex items-center gap-2">
                                <i class="bi bi-stopwatch-fill"></i>
                                <span id="timeRemaining">01:30:00</span>
                            </div>
                            <button onclick="finishSimulado(false)" class="bg-rose-600 hover:bg-rose-700 text-white font-outfit font-extrabold text-xs px-4 py-2 rounded-xl shadow-sm transition">
                                Entregar Prova
                            </button>
                        </div>
                    </div>

                    <!-- Exam Body -->
                    <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <!-- Mapa da Prova (Grid de Questões) -->
                        <div class="lg:col-span-4 bg-slate-50 p-5 rounded-3xl border-2 border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center justify-between">
                                <h3 class="font-outfit font-extrabold text-xs text-slate-700 uppercase tracking-wider mb-0 flex items-center gap-1.5">
                                    <i class="bi bi-grid-3x3-gap-fill text-indigo-600"></i> Mapa de Questões
                                </h3>
                                <span id="answeredCounterBadge" class="text-[11px] font-extrabold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-lg border border-indigo-200">0/30</span>
                            </div>
                            <div id="questionGrid" class="question-grid grid grid-cols-5 gap-2.5 max-h-80 overflow-y-auto pr-1">
                                <!-- Populated by JS -->
                            </div>
                            <div class="pt-3 border-t border-slate-200 space-y-2 text-xs font-bold text-slate-500">
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-white border-2 border-slate-300"></span> Pendente</div>
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-indigo-100 border-2 border-indigo-400"></span> Respondida</div>
                                <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-indigo-600"></span> Questão Atual</div>
                            </div>
                        </div>

                        <!-- Área da Questão -->
                        <div class="lg:col-span-8 space-y-5">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span id="qSource" class="px-3 py-1 bg-slate-100 text-slate-700 rounded-xl text-xs font-extrabold font-mono border border-slate-300 shadow-sm">ENEM 2023</span>
                                <span id="qSubject" class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-xl text-xs font-extrabold font-outfit border border-indigo-200 shadow-sm">Matemática</span>
                                <span id="qDifficulty" class="inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-extrabold border shadow-sm bg-amber-50 text-amber-700 border-amber-300"><i class="bi bi-dash-circle"></i> Médio</span>
                            </div>

                            <div id="qText" class="text-slate-900 text-base sm:text-lg leading-relaxed font-semibold bg-slate-50/80 p-6 rounded-3xl border-2 border-slate-200 shadow-sm">
                                Carregando questão...
                            </div>

                            <div id="qOptions" class="space-y-3.5 flex flex-col">
                                <!-- Populated by JS -->
                            </div>

                            <!-- Painel de Feedback Imediato no Treino Livre -->
                            <div id="feedbackContainer" class="hidden mt-4 space-y-3">
                                <!-- Preenchido dinamicamente no Treino Livre -->
                            </div>
                        </div>
                    </div>

                    <!-- Navegação do Exame -->
                    <div class="bg-slate-50 px-6 py-3 border-t border-slate-200 flex items-center justify-between">
                        <button id="btnPrev" onclick="prevQuestion()" class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold px-4 py-2 rounded-xl text-xs transition flex items-center gap-1">
                            <i class="bi bi-arrow-left"></i> Anterior
                        </button>
                        <button id="btnNext" onclick="nextQuestion()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-2 rounded-xl text-xs transition flex items-center gap-1">
                            Próxima <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- STATE 2B: Modo Prova Oficial INEP (Caderno PDF Oficial + Cartão-Resposta Interativo) -->
                <div id="screenInepOfficial" class="hidden bg-white rounded-3xl border-2 border-slate-200 overflow-hidden shadow-[0_4px_0_0_#e2e8f0] flex flex-col">
                    <!-- Barra Superior Oficial -->
                    <div class="bg-slate-900 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 text-white border-b border-slate-800">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <button onclick="confirmExitInepOfficial()" class="text-slate-400 hover:text-white transition text-xs font-bold flex items-center gap-1 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700">
                                <i class="bi bi-arrow-left"></i> Voltar
                            </button>
                            <div class="h-4 w-px bg-slate-700 hidden sm:block"></div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 uppercase tracking-wider">Prova Oficial INEP</span>
                                    <span id="inepOfficialHeaderTitle" class="font-outfit font-extrabold text-xs sm:text-sm text-white">ENEM 2025 — 1º Dia (Caderno 1 Azul)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Abas do Visualizador PDF (Caderno vs Gabarito) -->
                        <div class="flex items-center gap-1.5 bg-slate-800 p-1 rounded-xl border border-slate-700">
                            <button id="tabBtnInepProva" onclick="switchInepPdfTab('prova')" class="px-3 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-indigo-600 text-white transition flex items-center gap-1.5">
                                <i class="bi bi-book-half"></i> Caderno de Prova
                            </button>
                            <button id="tabBtnInepGabarito" onclick="switchInepPdfTab('gabarito')" class="px-3 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-300 hover:text-white transition flex items-center gap-1.5">
                                <i class="bi bi-file-earmark-check"></i> Folha de Gabarito INEP
                            </button>
                            <a id="inepExternalPdfLink" href="#" target="_blank" rel="noopener noreferrer" title="Abrir PDF em nova guia" class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-slate-400 hover:text-white transition flex items-center gap-1">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <div class="flex items-center gap-1.5 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700">
                                <i class="bi bi-stopwatch text-amber-400"></i>
                                <span id="inepTimeRemaining" class="font-outfit font-bold text-xs sm:text-sm tracking-wider">05:30:00</span>
                            </div>
                            <button onclick="finishInepOfficialExam(false)" class="bg-emerald-500 hover:bg-emerald-600 text-white font-outfit font-extrabold px-3.5 py-1.5 rounded-xl text-xs transition shadow-[0_2px_0_0_#059669] flex items-center gap-1.5">
                                <i class="bi bi-send-check-fill"></i> Entregar Cartão-Resposta
                            </button>
                        </div>
                    </div>

                    <!-- Corpo Dividido: Caderno de Prova (Esquerda) + Cartão-Resposta Interativo (Direita) -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 min-h-[700px]">
                        <!-- Coluna Esquerda: Visualizador do Caderno Oficial INEP (PDF Embutido) -->
                        <div class="lg:col-span-7 xl:col-span-8 bg-slate-800 flex flex-col border-b lg:border-b-0 lg:border-r border-slate-200 relative">
                            <div id="inepPdfLoadingOverlay" class="absolute inset-0 bg-slate-900/90 z-10 flex flex-col items-center justify-center text-white p-6 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-600/20 border border-indigo-500/40 flex items-center justify-center text-indigo-400 text-2xl mb-3 animate-pulse">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </div>
                                <p class="font-outfit font-extrabold text-sm mb-1">Carregando Caderno Oficial do INEP...</p>
                                <p class="text-xs text-slate-400 max-w-md">Baixando e renderizando a prova original diretamente dos servidores do INEP para você responder ao lado.</p>
                            </div>
                            <iframe id="inepPdfIframe" src="about:blank" class="w-full flex-1" style="height: calc(100vh - 130px); min-height: 680px;" onload="window.onInepIframeLoad && onInepIframeLoad()"></iframe>
                        </div>

                        <!-- Coluna Direita: Cartão-Resposta Interativo Padrão ENEM -->
                        <div class="lg:col-span-5 xl:col-span-4 bg-slate-50 flex flex-col" style="height: calc(100vh - 130px); min-height: 680px;">
                            <!-- Cabeçalho do Cartão-Resposta -->
                            <div class="p-4 bg-white border-b border-slate-200 space-y-3 shrink-0">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="font-outfit font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                                            <i class="bi bi-ui-radios-grid text-indigo-600"></i> Cartão-Resposta Oficial
                                        </h3>
                                        <p class="text-[11px] text-slate-500" id="inepSheetSubtitle">Leia as questões no caderno ao lado e preencha o gabarito abaixo</p>
                                    </div>
                                    <span id="inepAnsweredBadge" class="text-[11px] font-extrabold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-xl border border-indigo-200">
                                        0/90 marcadas
                                    </span>
                                </div>

                                <!-- Seletor de Idioma (Exibido apenas no 1º Dia: Questões 01 a 05) -->
                                <div id="inepLangSelectorBox" class="p-2.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80 flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-extrabold text-indigo-950 flex items-center gap-1.5">
                                        <i class="bi bi-translate text-indigo-600"></i> Língua Estrangeira (Q01–Q05):
                                    </span>
                                    <div class="flex items-center gap-1 bg-white p-0.5 rounded-xl border border-indigo-200">
                                        <button type="button" id="btnLangIngles" onclick="setInepLang('ingles')" class="px-2.5 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-indigo-600 text-white transition">
                                            Inglês
                                        </button>
                                        <button type="button" id="btnLangEspanhol" onclick="setInepLang('espanhol')" class="px-2.5 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-600 hover:text-slate-900 transition">
                                            Espanhol
                                        </button>
                                    </div>
                                </div>

                                <!-- Modo de Verificação + Filtros Rápidos -->
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                        <input type="checkbox" id="chkInepInstantFeedback" onchange="toggleInepInstantCheck(this.checked)" class="sr-only peer">
                                        <div class="w-8 h-4.5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3.5 after:w-3.5 after:transition-all relative peer-checked:bg-emerald-600"></div>
                                        <span class="text-[11px] font-bold text-slate-700 flex items-center gap-1">
                                            Conferir gabarito na hora
                                        </span>
                                    </label>

                                    <div class="flex items-center gap-1">
                                        <button type="button" onclick="filterInepSheet('all')" id="fltInep_all" class="inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-slate-900 text-white">Todas</button>
                                        <button type="button" onclick="filterInepSheet('area1')" id="fltInep_area1" class="inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">1ª Área (45)</button>
                                        <button type="button" onclick="filterInepSheet('area2')" id="fltInep_area2" class="inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">2ª Área (45)</button>
                                        <button type="button" onclick="filterInepSheet('pending')" id="fltInep_pending" class="inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Pendentes</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Lista Rolável de Questões (Bolhas A B C D E) -->
                            <div id="inepBubbleSheetContainer" class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-2">
                                <!-- Populated by JS -->
                            </div>

                            <!-- Rodapé do Cartão-Resposta -->
                            <div class="p-3 bg-white border-t border-slate-200 flex items-center justify-between gap-2 shrink-0">
                                <div class="text-[11px] text-slate-500 font-semibold" id="inepFooterStats">
                                    Progresso salvo automaticamente
                                </div>
                                <button type="button" onclick="finishInepOfficialExam(false)" class="bg-indigo-600 hover:bg-indigo-700 text-white font-outfit font-extrabold px-4 py-2 rounded-xl text-xs transition flex items-center gap-1.5 shadow-xs">
                                    <i class="bi bi-check2-all"></i> Finalizar e Corrigir Prova
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STATE 3: Boletim de Resultados -->
                <div id="screenResults" class="hidden bg-white rounded-3xl border-2 border-slate-200 p-6 sm:p-8 shadow-[0_4px_0_0_#e2e8f0] space-y-6">
                    <div class="text-center pb-4 border-b border-slate-100">
                        <div id="simuladoStatusBadge" class="mb-2"></div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold font-outfit text-slate-900 mb-1" id="simuladoResultTitle">Simulado Concluído!</h1>
                        <p id="resultMessage" class="text-xs sm:text-sm text-slate-500 mb-0">Calculando seu desempenho...</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Score Principal -->
                        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-6 flex flex-col items-center justify-center text-center">
                            <h3 class="font-outfit font-extrabold text-xs text-slate-400 uppercase tracking-wider mb-4">Pontuação Geral</h3>
                            <div class="score-circle" id="scoreCircle" style="--percentage: 0%">
                                <div class="score-circle-inner">
                                    <span id="scoreText">0</span><span class="text-sm text-slate-400">/0</span>
                                </div>
                            </div>
                            <div class="mt-4 text-indigo-600 font-outfit font-black text-xl" id="percentageText">0%</div>
                        </div>

                        <!-- Métricas -->
                        <div class="md:col-span-2 grid grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl shrink-0">
                                    <i class="bi bi-star-fill"></i>
                                </div>
                                <div>
                                    <div class="text-xs text-slate-500 font-semibold">XP Ganho</div>
                                    <div class="text-lg font-extrabold font-outfit text-amber-800" id="xpEarned">+0 XP</div>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <div>
                                    <div class="text-xs text-slate-500 font-semibold">Tempo Gasto</div>
                                    <div class="text-lg font-extrabold font-outfit text-indigo-800" id="timeSpent">00:00</div>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                                <div>
                                    <div class="text-xs text-slate-500 font-semibold">Taxa de Acerto</div>
                                    <div class="text-lg font-extrabold font-outfit text-emerald-800" id="accuracyRate">0%</div>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl shrink-0">
                                    <i class="bi bi-x-circle-fill"></i>
                                </div>
                                <div>
                                    <div class="text-xs text-slate-500 font-semibold">Erros</div>
                                    <div class="text-lg font-extrabold font-outfit text-rose-800" id="mistakesCount">0</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Desempenho por Matéria -->
                    <div class="bg-slate-50 rounded-2xl border border-slate-200 p-5">
                        <h3 class="font-outfit font-extrabold text-sm text-slate-800 mb-4 flex items-center gap-2">
                            <i class="bi bi-bar-chart-fill text-indigo-600"></i> Desempenho por Matéria
                        </h3>
                        <div id="subjectBreakdown" class="space-y-3">
                            <!-- Populated by JS -->
                        </div>
                    </div>

                    <!-- Desempenho por Dificuldade -->
                    <div class="bg-slate-50 rounded-2xl border border-slate-200 p-5">
                        <h3 class="font-outfit font-extrabold text-sm text-slate-800 mb-4 flex items-center gap-2">
                            <i class="bi bi-speedometer text-amber-600"></i> Desempenho por Nível de Dificuldade
                        </h3>
                        <div id="difficultyBreakdown" class="space-y-3">
                            <!-- Populated by JS -->
                        </div>
                    </div>

                    <!-- GABARITO COMENTADO QUESTÃO POR QUESTÃO -->
                    <div id="simuladoDetailedReviewWrapper" class="hidden bg-slate-50 rounded-2xl border border-slate-200 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h3 class="font-outfit font-extrabold text-sm text-slate-800 mb-0 flex items-center gap-2">
                                <i class="bi bi-journal-check text-indigo-600"></i> Gabarito Comentado Questão por Questão
                            </h3>
                            <div class="flex items-center gap-1.5 text-xs font-bold">
                                <button type="button" onclick="filterSimuladoReview('all')" id="btnRevAll" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white">Todas</button>
                                <button type="button" onclick="filterSimuladoReview('wrong')" id="btnRevWrong" class="px-2.5 py-1 rounded-lg bg-white text-rose-600 border border-slate-200">Só Erros</button>
                                <button type="button" onclick="filterSimuladoReview('correct')" id="btnRevCorrect" class="px-2.5 py-1 rounded-lg bg-white text-emerald-600 border border-slate-200">Só Acertos</button>
                            </div>
                        </div>
                        <div id="simuladoDetailedReviewList" class="space-y-3 max-h-[520px] overflow-y-auto pr-1"></div>
                    </div>

                    <!-- Botões de Ação -->
                    <div class="flex flex-col sm:flex-row gap-3 justify-end pt-3 border-t border-slate-100">
                        <a href="simulado.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-xl text-xs transition text-center">
                            Fazer Outro Simulado
                        </a>
                        <a href="dashboard.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 py-2.5 rounded-xl text-xs transition text-center">
                            Voltar à Trilha de Estudos
                        </a>
                    </div>
                </div>

            </section>
        </div>
    </main>

    <!-- JS ENGINE DO SIMULADO COM PERSISTÊNCIA TOTAL -->
    <script>
        const CURRENT_USER_ID = <?= (int)$userId ?>;
        const SIMULADO_STORAGE_KEY = `hipogabarito_simulado_state_${CURRENT_USER_ID}`;

        let selectedExam = 'enem';
        let selectedCount = 30;
        let selectedTimeMinutes = 90; // Média de 3 min por questão: 30 * 3 = 90 min
        let selectedExecutionMode = 'timed'; // 'timed' (cronometrado) ou 'practice' (treino livre feedback imediato)
        
        let questionsData = [];
        let userAnswers = {};
        let practiceFeedback = {}; // { [qId]: { chosen: 'a', is_correct: true/false, correct_option: 'b', explanation: '...' } }
        let currentQuestionIndex = 0;
        
        let timerInterval = null;
        let secondsRemaining = 0;
        let totalSeconds = 0;
        let elapsedSeconds = 0;
        let examEndTimeStamp = null;

        let isExamActive = false;
        let focusWarningActive = false;

        // ============================================================
        // SELEÇÃO DO MODO DE RESOLUÇÃO (CRONOMETRADO VS TREINO LIVRE)
        // ============================================================
        function selectPracticeMode(mode, el) {
            selectedExecutionMode = mode;
            document.querySelectorAll('.mode-card').forEach(c => {
                c.classList.remove('selected', 'border-indigo-600', 'bg-indigo-50/50');
                c.classList.add('border-slate-200');
                const icon = c.querySelector('.mode-icon');
                if (icon) {
                    icon.classList.remove('bg-indigo-600', 'text-white');
                    icon.classList.add('bg-slate-100', 'text-slate-700');
                }
            });
            el.classList.add('selected', 'border-indigo-600', 'bg-indigo-50/50');
            el.classList.remove('border-slate-200');
            const activeIcon = el.querySelector('.mode-icon');
            if (activeIcon) {
                activeIcon.classList.add('bg-indigo-600', 'text-white');
                activeIcon.classList.remove('bg-slate-100', 'text-slate-700');
            }
        }

        // ============================================================
        // PERSISTÊNCIA TOTAL (SALVAR, RECUPERAR E LIMPAR ESTADO)
        // ============================================================
        function saveSimuladoState() {
            if (!isExamActive || !questionsData || questionsData.length === 0) return;
            
            const state = {
                userId: CURRENT_USER_ID,
                selectedExam: selectedExam,
                selectedCount: selectedCount,
                selectedTimeMinutes: selectedTimeMinutes,
                selectedExecutionMode: selectedExecutionMode,
                questionsData: questionsData,
                userAnswers: userAnswers,
                practiceFeedback: practiceFeedback,
                currentQuestionIndex: currentQuestionIndex,
                totalSeconds: totalSeconds,
                elapsedSeconds: elapsedSeconds,
                examEndTimeStamp: examEndTimeStamp,
                isExamActive: true,
                savedAt: Date.now()
            };
            
            try {
                localStorage.setItem(SIMULADO_STORAGE_KEY, JSON.stringify(state));
            } catch (e) {
                console.error('Erro ao salvar estado do simulado no localStorage:', e);
            }
        }

        function clearSimuladoState() {
            try {
                localStorage.removeItem(SIMULADO_STORAGE_KEY);
            } catch (e) {
                console.error('Erro ao limpar estado do simulado:', e);
            }
        }

        function checkAndRestoreSimulado() {
            try {
                const raw = localStorage.getItem(SIMULADO_STORAGE_KEY);
                if (!raw) return;

                const state = JSON.parse(raw);
                if (!state || !state.questionsData || state.questionsData.length === 0) {
                    clearSimuladoState();
                    return;
                }

                selectedExecutionMode = state.selectedExecutionMode || 'timed';

                // Se for modo cronometrado, verificar expiração
                if (selectedExecutionMode === 'timed') {
                    if (!state.examEndTimeStamp) {
                        clearSimuladoState();
                        return;
                    }
                    const remaining = Math.floor((state.examEndTimeStamp - Date.now()) / 1000);
                    if (remaining <= 0) {
                        clearSimuladoState();
                        Swal.fire({
                            title: 'Tempo Expirado',
                            text: 'O tempo do simulado anterior expirou enquanto você esteve fora da página.',
                            icon: 'info',
                            confirmButtonColor: '#4f46e5'
                        });
                        return;
                    }
                    secondsRemaining = remaining;
                } else {
                    elapsedSeconds = state.elapsedSeconds || 0;
                }

                // Restaurar todas as variáveis
                questionsData = state.questionsData;
                userAnswers = state.userAnswers || {};
                practiceFeedback = state.practiceFeedback || {};
                currentQuestionIndex = state.currentQuestionIndex || 0;
                selectedExam = state.selectedExam || 'enem';
                selectedCount = state.selectedCount || 30;
                selectedTimeMinutes = state.selectedTimeMinutes || 90;
                totalSeconds = state.totalSeconds || (selectedTimeMinutes * 60);
                examEndTimeStamp = state.examEndTimeStamp;
                isExamActive = true;

                // Ajustar UI para modo foco
                const sidebar = document.getElementById('mainSidebar');
                if (sidebar) sidebar.classList.add('hidden');
            document.body.classList.add('exam-focus');
            window.scrollTo({ top: 0, behavior: 'instant' });

                const headerNav = document.querySelector('header');
                if (headerNav) headerNav.classList.add('hidden');

                const simuladoSec = document.getElementById('simuladoSection');
                if (simuladoSec) {
                    simuladoSec.classList.remove('lg:col-span-9');
                    simuladoSec.classList.add('lg:col-span-12');
                }

                document.getElementById('screenSelect').classList.add('hidden');
                document.getElementById('screenExam').classList.remove('hidden');

                startTimer();
                renderQuestionGrid();
                renderQuestion(currentQuestionIndex);

                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: selectedExecutionMode === 'practice' ? 'Treino Livre Restaurado!' : 'Simulado Restaurado!',
                    text: 'Seu progresso e respostas foram mantidos com segurança.'
                });
            } catch (err) {
                console.error('Erro ao restaurar simulado salvo:', err);
                clearSimuladoState();
            }
        }

        // ============================================================
        // CONFIGURAÇÃO DO SIMULADO
        // ============================================================
        function selectExamType(type, el) {
            selectedExam = type;
            document.querySelectorAll('.exam-card').forEach(card => {
                card.classList.remove('selected', 'border-indigo-600', 'bg-indigo-50/50');
                card.classList.add('border-slate-200');
                const icon = card.querySelector('.exam-icon');
                if (icon) {
                    icon.classList.remove('bg-indigo-600', 'text-white');
                    icon.classList.add('bg-slate-100', 'text-slate-700');
                }
            });
            el.classList.add('selected', 'border-indigo-600', 'bg-indigo-50/50');
            el.classList.remove('border-slate-200');
            const activeIcon = el.querySelector('.exam-icon');
            if (activeIcon) {
                activeIcon.classList.add('bg-indigo-600', 'text-white');
                activeIcon.classList.remove('bg-slate-100', 'text-slate-700');
            }

            const panelFiltros = document.getElementById('panelEnemFiltros');
            if (panelFiltros) {
                if (type === 'enem') {
                    panelFiltros.classList.remove('hidden');
                } else {
                    panelFiltros.classList.add('hidden');
                }
            }
        }

        function selectQuestionCount(count, timeMins, el) {
            selectedCount = count;
            selectedTimeMinutes = timeMins;
            document.querySelectorAll('.pill-selector').forEach(btn => {
                btn.classList.remove('selected', 'bg-indigo-600', 'text-white');
                btn.classList.add('border-slate-200', 'text-slate-700');
            });
            el.classList.add('selected', 'bg-indigo-600', 'text-white');
            el.classList.remove('border-slate-200', 'text-slate-700');
        }

        // Catálogo de links oficiais do INEP (download.inep.gov.br) para cada ano
        const INEP_OFFICIAL_PDFS = {
            '2025': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2025_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2025_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2025_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2025_GB_impresso_D2_CD7.pdf',
            },
            '2024': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_GB_impresso_D2_CD7.pdf',
            },
            '2023': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2023_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2023_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2023_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2023_GB_impresso_D2_CD7.pdf',
            },
            '2022': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2022_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2022_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2022_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2022_GB_impresso_D2_CD7.pdf',
            },
            '2021': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2021_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2021_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2021_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2021_GB_impresso_D2_CD7.pdf',
            },
            '2020': {
                d1_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2020_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2020_GB_impresso_D1_CD1.pdf',
                d2_prova: 'https://download.inep.gov.br/enem/provas_e_gabaritos/2020_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/enem/provas_e_gabaritos/2020_GB_impresso_D2_CD7.pdf',
            },
            '2019': {
                d1_prova: 'https://download.inep.gov.br/educacao_basica/enem/provas/2019/2019_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/educacao_basica/enem/gabaritos/2019/gabarito_1_dia_caderno_1_azul_aplicacao_regular.pdf',
                d2_prova: 'https://download.inep.gov.br/educacao_basica/enem/provas/2019/2019_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/educacao_basica/enem/gabaritos/2019/gabarito_2_dia_caderno_7_azul_aplicacao_regular.pdf',
            },
            '2018': {
                d1_prova: 'https://download.inep.gov.br/educacao_basica/enem/provas/2018/2018_PV_impresso_D1_CD1.pdf',
                d1_gab:   'https://download.inep.gov.br/educacao_basica/enem/gabaritos/2018/GAB_ENEM_2018_DIA_1_AZUL.pdf',
                d2_prova: 'https://download.inep.gov.br/educacao_basica/enem/provas/2018/2018_PV_impresso_D2_CD7.pdf',
                d2_gab:   'https://download.inep.gov.br/educacao_basica/enem/gabaritos/2018/GAB_ENEM_2018_DIA_2_AZUL.pdf',
            }
        };

        function selectSpecificInepExam(year, day, subjectVal, qCount, timeMins, btnEl) {
            const yearSel = document.getElementById('selectEnemYear');
            const daySel = document.getElementById('selectEnemDay');
            const subjSel = document.getElementById('selectEnemSubject');

            if (yearSel) yearSel.value = year;
            if (daySel) daySel.value = day;
            if (subjSel) subjSel.value = subjectVal || '0';

            // Atualizar quantidade de questões se correspondente a um botão pill
            if (qCount) {
                const pills = document.querySelectorAll('.pill-selector');
                pills.forEach(p => {
                    if (p.textContent.includes(`${qCount} Questões`)) {
                        selectQuestionCount(qCount, timeMins, p);
                    }
                });
            }

            highlightSelectedInepCard(year, day);
            updateInepDownloadBar();
        }

        function highlightSelectedInepCard(year, day) {
            document.querySelectorAll('.inep-exam-card').forEach(card => {
                const cYear = card.getAttribute('data-year');
                const cDay = card.getAttribute('data-day');
                const btn = card.querySelector('.btn-inep-select');

                if (cYear === String(year) && cDay === String(day)) {
                    card.classList.add('border-indigo-600', 'ring-2', 'ring-indigo-500/30', 'bg-indigo-50/40');
                    card.classList.remove('border-slate-200');
                    if (btn) {
                        btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                        btn.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
                        btn.innerHTML = `<i class="bi bi-check-circle-fill"></i> <span>Prova Selecionada</span>`;
                    }
                } else {
                    card.classList.remove('border-indigo-600', 'ring-2', 'ring-indigo-500/30', 'bg-indigo-50/40');
                    card.classList.add('border-slate-200');
                    if (btn) {
                        btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
                        btn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
                        btn.innerHTML = `<i class="bi bi-check2-circle"></i> <span>Selecionar Prova</span>`;
                    }
                }
            });
        }

        function onCustomEnemFilterChange() {
            const y = document.getElementById('selectEnemYear')?.value || '0';
            const d = document.getElementById('selectEnemDay')?.value || '0';
            highlightSelectedInepCard(y, d);
            updateInepDownloadBar();
        }

        function updateInepDownloadBar() {
            const y = document.getElementById('selectEnemYear')?.value || '0';
            const bar = document.getElementById('inepDirectDownloadBar');
            const titleEl = document.getElementById('inepBarTitle');
            const linksEl = document.getElementById('inepBarLinks');
            if (!bar || !titleEl || !linksEl) return;

            if (y === '0') {
                bar.classList.add('hidden');
                return;
            }

            bar.classList.remove('hidden');
            titleEl.textContent = `Cadernos e Gabaritos Oficiais INEP — ENEM ${y}`;

            const info = INEP_OFFICIAL_PDFS[y];
            const hasInteractiveGabarito = !!INEP_OFFICIAL_GABARITOS[`${y}_D1`];
            if (info) {
                linksEl.innerHTML = `
                    ${hasInteractiveGabarito ? `
                    <button type="button" onclick="openOfficialInepExamMode('${y}', '1')" class="px-2.5 py-1.5 rounded-xl font-outfit font-extrabold text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white transition inline-flex items-center gap-1 shadow-xs">
                        <i class="bi bi-pencil-square"></i> Responder 1º Dia na Prova
                    </button>
                    <button type="button" onclick="openOfficialInepExamMode('${y}', '2')" class="px-2.5 py-1.5 rounded-xl font-outfit font-extrabold text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white transition inline-flex items-center gap-1 shadow-xs">
                        <i class="bi bi-pencil-square"></i> Responder 2º Dia na Prova
                    </button>
                    ` : ''}
                    <a href="${info.d1_prova}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl font-outfit font-bold text-[11px] bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition inline-flex items-center gap-1">
                        <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> PDF 1º Dia
                    </a>
                    <a href="${info.d1_gab}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl font-outfit font-bold text-[11px] bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 transition inline-flex items-center gap-1">
                        <i class="bi bi-check2-circle text-emerald-600"></i> Gabarito D1
                    </a>
                    <a href="${info.d2_prova}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl font-outfit font-bold text-[11px] bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 transition inline-flex items-center gap-1">
                        <i class="bi bi-file-earmark-pdf-fill text-rose-500"></i> PDF 2º Dia
                    </a>
                    <a href="${info.d2_gab}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl font-outfit font-bold text-[11px] bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 transition inline-flex items-center gap-1">
                        <i class="bi bi-check2-circle text-emerald-600"></i> Gabarito D2
                    </a>
                `;
            } else {
                linksEl.innerHTML = `
                    <a href="https://www.gov.br/inep/pt-br/areas-de-atuacao/avaliacao-e-exames-educacionais/enem/provas-e-gabaritos" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl font-outfit font-extrabold text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white transition inline-flex items-center gap-1.5 shadow-xs">
                        <i class="bi bi-box-arrow-up-right"></i> Acessar Cadernos ENEM ${y} no Portal INEP
                    </a>
                `;
            }
        }

        // ============================================================
        // MODO PROVA OFICIAL INEP (RESPONDER DENTRO DA PROVA DO ENEM)
        // ============================================================
        const INEP_OFFICIAL_GABARITOS = {
            '2025_D1': {
                ingles:   ['D','D','D','E','A'],
                espanhol: ['B','A','D','D','C'],
                q6_45:    'E,C,D,C,E,B,C,E,C,A,E,C,A,E,B,C,B,C,B,E,B,A,B,A,B,D,E,B,C,E,D,A,B,C,A,B,A,D,D,C'.split(','),
                q46_90:   'E,D,E,C,A,D,C,E,E,D,C,A,D,B,D,E,B,B,A,C,D,D,E,C,B,A,D,A,B,B,C,A,B,A,C,E,E,D,D,B,C,B,C,E,A'.split(',')
            },
            '2025_D2': {
                q91_135:  'D,D,C,D,C,B,D,D,C,D,A,E,A,A,E,A,E,C,E,E,B,D,B,B,C,C,D,C,B,B,B,D,*,B,B,D,C,E,A,E,E,*,A,B,A'.split(','),
                q136_180: 'C,B,E,C,E,C,C,A,D,D,B,E,C,B,D,D,D,A,C,B,E,C,C,D,E,A,B,B,A,D,E,D,E,A,B,E,A,A,*,C,C,B,E,A,D'.split(',')
            },
            '2024_D1': {
                ingles:   ['C','A','A','A','E'],
                espanhol: ['C','D','D','D','A'],
                q6_45:    'E,C,B,E,C,E,D,D,C,B,D,E,D,D,C,E,C,B,D,C,B,C,E,A,D,B,B,D,B,D,D,C,B,E,D,A,D,E,E,B'.split(','),
                q46_90:   'C,E,C,E,B,E,B,C,D,B,A,D,D,E,B,B,A,B,C,D,C,A,E,C,E,D,A,D,B,A,E,A,B,E,A,D,C,E,D,A,D,A,C,B,C'.split(',')
            },
            '2024_D2': {
                q91_135:  'B,C,E,A,A,C,D,E,D,C,A,A,E,D,D,D,E,B,B,D,D,B,E,C,C,A,E,D,B,B,A,A,A,C,C,A,E,E,*,C,B,B,C,E,D'.split(','),
                q136_180: 'A,B,B,A,B,B,A,D,D,D,B,B,C,E,C,E,A,D,C,E,B,C,C,C,D,B,A,D,C,B,E,D,A,E,C,A,D,A,C,D,B,C,E,C,E'.split(',')
            },
            '2023_D1': {
                ingles:   ['B','B','D','A','B'],
                espanhol: ['A','A','E','B','A'],
                q6_45:    'D,A,C,E,E,D,C,C,D,B,A,D,B,D,E,D,C,C,E,B,C,A,C,E,A,C,A,A,C,A,A,C,A,C,B,B,E,A,A,E'.split(','),
                q46_90:   'C,D,A,E,E,C,A,B,A,A,C,E,A,A,D,E,C,B,D,A,A,B,C,D,C,A,B,A,D,C,D,E,A,B,A,A,B,C,D,D,E,B,A,D,B'.split(',')
            },
            '2023_D2': {
                q91_135:  'D,B,E,A,B,D,A,B,D,C,A,C,D,B,E,C,D,D,D,B,C,A,A,A,B,B,A,C,C,C,A,D,E,B,E,C,C,C,E,D,A,E,E,E,D'.split(','),
                q136_180: 'B,C,C,D,E,E,A,B,C,B,E,D,C,E,A,B,B,E,B,D,A,B,D,D,A,D,D,A,*,E,C,A,A,D,D,C,C,B,E,B,E,A,B,C,C'.split(',')
            },
            '2022_D1': {
                ingles:   ['D','C','B','D','E'],
                espanhol: ['E','D','C','A','A'],
                q6_45:    'E,A,A,A,C,A,B,B,D,B,E,B,A,C,C,B,E,E,E,C,C,B,B,D,C,A,A,A,D,C,C,A,B,E,D,B,D,E,C,E'.split(','),
                q46_90:   'D,E,A,B,E,E,D,A,E,B,A,A,E,C,B,E,C,B,A,B,C,D,D,A,A,A,D,B,C,E,D,A,E,A,C,D,B,B,C,D,C,B,E,C,A'.split(',')
            },
            '2022_D2': {
                q91_135:  'A,D,B,A,D,A,B,E,A,B,C,E,E,E,A,C,C,B,D,D,A,D,D,C,B,B,C,C,A,E,B,A,E,B,E,B,E,A,C,C,C,D,D,D,E'.split(','),
                q136_180: 'E,C,D,A,B,E,B,D,C,E,E,C,D,B,D,C,C,C,C,B,C,*,C,B,A,A,C,D,B,A,A,A,C,E,B,A,B,D,D,E,D,A,E,B,E'.split(',')
            },
            '2021_D1': {
                ingles:   ['C','A','A','B','B'],
                espanhol: ['C','A','E','A','A'],
                q6_45:    'B,D,C,D,E,A,D,C,E,D,B,E,D,D,D,A,B,B,B,B,D,E,B,C,E,A,D,A,B,D,B,A,C,A,C,D,C,D,D,C'.split(','),
                q46_90:   'B,A,D,C,B,A,D,B,C,E,D,D,E,B,B,A,D,B,C,A,B,E,E,C,C,A,E,A,B,E,B,A,A,E,C,B,B,A,B,A,A,E,E,B,B'.split(',')
            },
            '2021_D2': {
                q91_135:  'E,D,E,C,A,B,E,D,A,B,C,B,E,B,A,C,C,D,C,B,B,E,E,B,B,C,B,D,A,A,E,C,D,C,B,D,C,D,B,B,B,A,D,C,D'.split(','),
                q136_180: 'E,E,*,E,B,A,B,D,D,C,E,C,C,B,C,C,E,C,D,C,A,E,B,A,D,E,A,B,B,D,B,D,E,D,C,E,D,C,C,A,D,D,C,A,B'.split(',')
            }
        };

        let isInepOfficialActive = false;
        let currentInepYear = '2025';
        let currentInepDay = '1';
        let currentInepLang = 'ingles'; // 'ingles' ou 'espanhol'
        let inepInstantFeedback = false;
        let inepSheetFilter = 'all'; // 'all', 'area1', 'area2', 'pending'
        let inepUserAnswers = {}; // { [qNum]: 'A' | 'B' | 'C' | 'D' | 'E' }
        let inepTimerInterval = null;
        let inepSecondsRemaining = 0;
        let inepTotalSeconds = 0;
        let inepCurrentPdfTab = 'prova';

        function getInepCorrectLetter(year, day, qNum, lang) {
            const key = `${year}_D${day}`;
            const gab = INEP_OFFICIAL_GABARITOS[key];
            if (!gab) return null;

            if (String(day) === '1') {
                if (qNum >= 1 && qNum <= 5) {
                    return (lang === 'espanhol' ? gab.espanhol : gab.ingles)[qNum - 1];
                } else if (qNum >= 6 && qNum <= 45) {
                    return gab.q6_45[qNum - 6];
                } else if (qNum >= 46 && qNum <= 90) {
                    return gab.q46_90[qNum - 46];
                }
            } else {
                if (qNum >= 91 && qNum <= 135) {
                    return gab.q91_135[qNum - 91];
                } else if (qNum >= 136 && qNum <= 180) {
                    return gab.q136_180[qNum - 136];
                }
            }
            return null;
        }

        function getInepSubjectAreaName(day, qNum) {
            if (String(day) === '1') {
                return qNum <= 45 ? 'Linguagens, Códigos e suas Tecnologias' : 'Ciências Humanas e suas Tecnologias';
            } else {
                return qNum <= 135 ? 'Ciências da Natureza e suas Tecnologias' : 'Matemática e suas Tecnologias';
            }
        }

        function openOfficialInepExamMode(year, day) {
            const pdfInfo = INEP_OFFICIAL_PDFS[year];
            const gabKey = `${year}_D${day}`;
            if (!pdfInfo || !INEP_OFFICIAL_GABARITOS[gabKey]) {
                Swal.fire('Aviso', 'O gabarito interativo desta edição não está disponível.', 'warning');
                return;
            }

            currentInepYear = String(year);
            currentInepDay = String(day);
            currentInepLang = 'ingles';
            inepSheetFilter = 'all';
            inepUserAnswers = {};
            inepCurrentPdfTab = 'prova';

            // Tentar restaurar respostas salvas para esta mesma prova oficial
            const storageKey = `inep_official_${CURRENT_USER_ID}_${currentInepYear}_D${currentInepDay}`;
            try {
                const saved = localStorage.getItem(storageKey);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (parsed && parsed.answers) {
                        inepUserAnswers = parsed.answers;
                        currentInepLang = parsed.lang || 'ingles';
                    }
                }
            } catch (e) {}

            // Ocultar Sidebar e Header para imersão completa na prova
            const sidebar = document.getElementById('mainSidebar');
            if (sidebar) sidebar.classList.add('hidden');
            document.body.classList.add('exam-focus');
            window.scrollTo({ top: 0, behavior: 'instant' });

            const headerNav = document.querySelector('header');
            if (headerNav) headerNav.classList.add('hidden');

            const simuladoSec = document.getElementById('simuladoSection');
            if (simuladoSec) {
                simuladoSec.classList.remove('lg:col-span-9');
                simuladoSec.classList.add('lg:col-span-12');
            }

            document.getElementById('screenSelect').classList.add('hidden');
            document.getElementById('screenExam').classList.add('hidden');
            document.getElementById('screenResults').classList.add('hidden');
            document.getElementById('screenInepOfficial').classList.remove('hidden');

            // Configurar cabeçalho e seletor de idioma
            const cadernoDesc = currentInepDay === '1' ? '1º Dia (Caderno 1 Azul — Questões 01 a 90)' : '2º Dia (Caderno 7 Azul — Questões 91 a 180)';
            document.getElementById('inepOfficialHeaderTitle').textContent = `ENEM ${currentInepYear} — ${cadernoDesc}`;

            const langBox = document.getElementById('inepLangSelectorBox');
            if (langBox) {
                if (currentInepDay === '1') {
                    langBox.classList.remove('hidden');
                    setInepLang(currentInepLang, false);
                } else {
                    langBox.classList.add('hidden');
                }
            }

            // Atualizar botões de filtro de área
            const fltArea1 = document.getElementById('fltInep_area1');
            const fltArea2 = document.getElementById('fltInep_area2');
            if (fltArea1 && fltArea2) {
                if (currentInepDay === '1') {
                    fltArea1.textContent = 'Linguagens (01-45)';
                    fltArea2.textContent = 'Humanas (46-90)';
                } else {
                    fltArea1.textContent = 'Natureza (91-135)';
                    fltArea2.textContent = 'Matemática (136-180)';
                }
            }

            // Carregar PDF no iframe via proxy local
            switchInepPdfTab('prova');

            // Iniciar cronômetro oficial (1º Dia: 5h30 = 330 min | 2º Dia: 5h00 = 300 min)
            inepTotalSeconds = (currentInepDay === '1' ? 330 : 300) * 60;
            inepSecondsRemaining = inepTotalSeconds;
            isInepOfficialActive = true;
            startInepOfficialTimer();

            renderInepBubbleSheet();
        }

        function saveInepOfficialProgress() {
            const storageKey = `inep_official_${CURRENT_USER_ID}_${currentInepYear}_D${currentInepDay}`;
            try {
                localStorage.setItem(storageKey, JSON.stringify({
                    answers: inepUserAnswers,
                    lang: currentInepLang,
                    updatedAt: Date.now()
                }));
            } catch (e) {}
        }

        function clearInepOfficialProgress() {
            const storageKey = `inep_official_${CURRENT_USER_ID}_${currentInepYear}_D${currentInepDay}`;
            try {
                localStorage.removeItem(storageKey);
            } catch (e) {}
        }

        function switchInepPdfTab(tab) {
            inepCurrentPdfTab = tab;
            const pdfInfo = INEP_OFFICIAL_PDFS[currentInepYear];
            if (!pdfInfo) return;

            const rawUrl = currentInepDay === '1'
                ? (tab === 'gabarito' ? pdfInfo.d1_gab : pdfInfo.d1_prova)
                : (tab === 'gabarito' ? pdfInfo.d2_gab : pdfInfo.d2_prova);

            const proxyUrl = `api/inep_pdf_proxy.php?url=${encodeURIComponent(rawUrl)}`;
            const iframe = document.getElementById('inepPdfIframe');
            const overlay = document.getElementById('inepPdfLoadingOverlay');
            const extLink = document.getElementById('inepExternalPdfLink');

            if (extLink) extLink.href = rawUrl;

            const btnProva = document.getElementById('tabBtnInepProva');
            const btnGab = document.getElementById('tabBtnInepGabarito');
            if (btnProva && btnGab) {
                if (tab === 'prova') {
                    btnProva.className = 'px-3 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-indigo-600 text-white transition flex items-center gap-1.5';
                    btnGab.className = 'px-3 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-300 hover:text-white transition flex items-center gap-1.5';
                } else {
                    btnGab.className = 'px-3 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-emerald-600 text-white transition flex items-center gap-1.5';
                    btnProva.className = 'px-3 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-300 hover:text-white transition flex items-center gap-1.5';
                }
            }

            if (iframe) {
                if (overlay) overlay.classList.remove('hidden');
                iframe.src = proxyUrl;
            }
        }

        function onInepIframeLoad() {
            const overlay = document.getElementById('inepPdfLoadingOverlay');
            if (overlay) overlay.classList.add('hidden');
        }

        function setInepLang(lang, shouldRender = true) {
            currentInepLang = lang;
            const btnIng = document.getElementById('btnLangIngles');
            const btnEsp = document.getElementById('btnLangEspanhol');
            if (btnIng && btnEsp) {
                if (lang === 'ingles') {
                    btnIng.className = 'px-2.5 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-indigo-600 text-white transition';
                    btnEsp.className = 'px-2.5 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-600 hover:text-slate-900 transition';
                } else {
                    btnEsp.className = 'px-2.5 py-1 rounded-lg text-[11px] font-outfit font-extrabold bg-indigo-600 text-white transition';
                    btnIng.className = 'px-2.5 py-1 rounded-lg text-[11px] font-outfit font-bold text-slate-600 hover:text-slate-900 transition';
                }
            }
            saveInepOfficialProgress();
            if (shouldRender) renderInepBubbleSheet();
        }

        function toggleInepInstantCheck(enabled) {
            inepInstantFeedback = !!enabled;
            renderInepBubbleSheet();
        }

        function filterInepSheet(flt) {
            inepSheetFilter = flt;
            document.querySelectorAll('.inep-flt-btn').forEach(b => {
                b.className = 'inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200';
            });
            const activeBtn = document.getElementById(`fltInep_${flt}`);
            if (activeBtn) {
                activeBtn.className = 'inep-flt-btn px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-slate-900 text-white';
            }
            renderInepBubbleSheet();
        }

        function renderInepBubbleSheet() {
            const container = document.getElementById('inepBubbleSheetContainer');
            if (!container) return;

            const startQ = currentInepDay === '1' ? 1 : 91;
            const endQ = currentInepDay === '1' ? 90 : 180;
            const midQ = currentInepDay === '1' ? 45 : 135;

            const answeredKeys = Object.keys(inepUserAnswers);
            const answeredCount = answeredKeys.length;
            const badge = document.getElementById('inepAnsweredBadge');
            if (badge) {
                if (inepInstantFeedback && answeredCount > 0) {
                    let hits = 0;
                    answeredKeys.forEach(qStr => {
                        const qN = parseInt(qStr, 10);
                        const corr = getInepCorrectLetter(currentInepYear, currentInepDay, qN, currentInepLang);
                        if (corr === '*' || inepUserAnswers[qN] === corr) hits++;
                    });
                    const pct = Math.round((hits / answeredCount) * 100);
                    badge.textContent = `Acertos: ${hits}/${answeredCount} (${pct}%)`;
                    badge.className = 'text-[11px] font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-xl border border-emerald-200';
                } else {
                    badge.textContent = `${answeredCount}/90 marcadas`;
                    badge.className = answeredCount === 90
                        ? 'text-[11px] font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-xl border border-emerald-200'
                        : 'text-[11px] font-extrabold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-xl border border-indigo-200';
                }
            }

            let html = '';
            const letters = ['A', 'B', 'C', 'D', 'E'];

            for (let qNum = startQ; qNum <= endQ; qNum++) {
                // Aplicar filtro
                if (inepSheetFilter === 'area1' && qNum > midQ) continue;
                if (inepSheetFilter === 'area2' && qNum <= midQ) continue;
                if (inepSheetFilter === 'pending' && inepUserAnswers[qNum]) continue;

                // Separador de Área de Conhecimento
                if (qNum === startQ || qNum === midQ + 1) {
                    const areaTitle = getInepSubjectAreaName(currentInepDay, qNum);
                    const areaIcon = qNum <= midQ ? 'bi-journal-bookmark-fill text-indigo-600' : 'bi-compass-fill text-amber-600';
                    html += `
                        <div class="pt-2 pb-1 px-1 flex items-center gap-2">
                            <i class="bi ${areaIcon} text-xs"></i>
                            <span class="font-outfit font-extrabold text-[11px] uppercase tracking-wider text-slate-700">${areaTitle}</span>
                            <div class="flex-1 h-px bg-slate-200"></div>
                        </div>
                    `;
                }

                const chosen = inepUserAnswers[qNum] || null;
                const correctLetter = getInepCorrectLetter(currentInepYear, currentInepDay, qNum, currentInepLang);
                const isAnulada = correctLetter === '*';

                let rowBorder = 'border-slate-200 bg-white';
                let statusHtml = '';

                if (inepInstantFeedback && chosen) {
                    if (isAnulada || chosen === correctLetter) {
                        rowBorder = 'border-emerald-300 bg-emerald-50/40';
                        statusHtml = `<span class="text-[10px] font-extrabold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md flex items-center gap-1"><i class="bi bi-check-circle-fill"></i> ${isAnulada ? 'Anulada (+1)' : 'Certo'}</span>`;
                    } else {
                        rowBorder = 'border-rose-300 bg-rose-50/40';
                        statusHtml = `<span class="text-[10px] font-extrabold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-md flex items-center gap-1"><i class="bi bi-x-circle-fill"></i> Gab: ${correctLetter}</span>`;
                    }
                } else if (chosen) {
                    rowBorder = 'border-indigo-200 bg-indigo-50/20';
                    statusHtml = `<span class="text-[10px] font-bold text-indigo-600">Letra ${chosen}</span>`;
                } else if (isAnulada && inepInstantFeedback) {
                    statusHtml = `<span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded">Anulada INEP</span>`;
                }

                const langTag = (currentInepDay === '1' && qNum <= 5)
                    ? `<span class="text-[9px] font-bold uppercase text-indigo-500 ml-1">(${currentInepLang === 'ingles' ? 'ING' : 'ESP'})</span>`
                    : '';

                let bubblesHtml = '';
                letters.forEach(letter => {
                    const isPicked = chosen === letter;
                    let btnClass = 'bg-slate-100 text-slate-700 border-slate-300 hover:border-indigo-400 hover:bg-indigo-50';

                    if (inepInstantFeedback && chosen) {
                        if (letter === correctLetter) {
                            btnClass = 'bg-emerald-600 text-white border-emerald-700 shadow-xs ring-2 ring-emerald-300';
                        } else if (isPicked && letter !== correctLetter && !isAnulada) {
                            btnClass = 'bg-rose-600 text-white border-rose-700';
                        } else if (isPicked && isAnulada) {
                            btnClass = 'bg-emerald-600 text-white border-emerald-700';
                        } else {
                            btnClass = 'bg-white text-slate-400 border-slate-200 opacity-60';
                        }
                    } else if (isPicked) {
                        btnClass = 'bg-slate-900 text-white border-slate-900 shadow-xs ring-2 ring-indigo-500/30';
                    }

                    bubblesHtml += `
                        <button type="button" onclick="selectInepBubble(${qNum}, '${letter}')"
                            class="w-8 h-8 rounded-full font-outfit font-extrabold text-xs border transition-all flex items-center justify-center ${btnClass}">
                            ${letter}
                        </button>
                    `;
                });

                html += `
                    <div id="inepRow_${qNum}" class="px-3 py-2 rounded-2xl border ${rowBorder} flex items-center justify-between gap-2 transition">
                        <div class="flex items-center gap-1.5 min-w-[78px]">
                            <span class="font-outfit font-black text-xs text-slate-800">Q.${String(qNum).padStart(2, '0')}</span>
                            ${langTag}
                        </div>
                        <div class="flex items-center gap-1.5">
                            ${bubblesHtml}
                        </div>
                        <div class="min-w-[68px] text-right">
                            ${statusHtml}
                        </div>
                    </div>
                `;
            }

            if (!html) {
                html = `
                    <div class="text-center py-10 text-slate-400 text-xs font-semibold">
                        <i class="bi bi-check2-all text-2xl text-emerald-500 block mb-1"></i>
                        Nenhuma questão pendente neste filtro!
                    </div>
                `;
            }

            container.innerHTML = html;
        }

        function selectInepBubble(qNum, letter) {
            if (inepUserAnswers[qNum] === letter) {
                delete inepUserAnswers[qNum];
            } else {
                inepUserAnswers[qNum] = letter;
            }
            saveInepOfficialProgress();
            renderInepBubbleSheet();
        }

        function startInepOfficialTimer() {
            if (inepTimerInterval) clearInterval(inepTimerInterval);
            updateInepTimerDisplay();
            inepTimerInterval = setInterval(() => {
                inepSecondsRemaining = Math.max(0, inepSecondsRemaining - 1);
                updateInepTimerDisplay();
                if (inepSecondsRemaining <= 0) {
                    clearInterval(inepTimerInterval);
                    finishInepOfficialExam(true);
                }
            }, 1000);
        }

        function updateInepTimerDisplay() {
            const el = document.getElementById('inepTimeRemaining');
            if (!el) return;
            const hrs = Math.floor(inepSecondsRemaining / 3600);
            const mins = Math.floor((inepSecondsRemaining % 3600) / 60);
            const secs = inepSecondsRemaining % 60;
            el.textContent = `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }

        function confirmExitInepOfficial() {
            Swal.fire({
                title: 'Sair da Prova Oficial?',
                text: 'Suas marcações no cartão-resposta ficam salvas automaticamente no seu navegador para quando você voltar.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Voltar à Seleção',
                cancelButtonText: 'Continuar na Prova'
            }).then((res) => {
                if (res.isConfirmed) {
                    isInepOfficialActive = false;
                    if (inepTimerInterval) clearInterval(inepTimerInterval);

                    const sidebar = document.getElementById('mainSidebar');
                    if (sidebar) sidebar.classList.remove('hidden');
            document.body.classList.remove('exam-focus');

                    const headerNav = document.querySelector('header');
                    if (headerNav) headerNav.classList.remove('hidden');

                    const simuladoSec = document.getElementById('simuladoSection');
                    if (simuladoSec) {
                        simuladoSec.classList.remove('lg:col-span-12');
                        simuladoSec.classList.add('lg:col-span-9');
                    }

                    document.getElementById('screenInepOfficial').classList.add('hidden');
                    document.getElementById('screenSelect').classList.remove('hidden');
                }
            });
        }

        function finishInepOfficialExam(isTimeOut = false) {
            const answeredCount = Object.keys(inepUserAnswers).length;
            if (!isTimeOut && answeredCount === 0) {
                Swal.fire('Cartão-Resposta Vazio', 'Marque pelo menos uma questão no Cartão-Resposta antes de finalizar e corrigir a prova.', 'warning');
                return;
            }

            const confirmTitle = answeredCount < 90
                ? `Corrigir com ${answeredCount}/90 questões?`
                : 'Entregar Cartão-Resposta Oficial?';
            const confirmText = answeredCount < 90
                ? `Você marcou ${answeredCount} das 90 questões do caderno. Deseja corrigir a prova agora (avaliando as ${answeredCount} respondidas ou todas as 90)?`
                : 'Você preencheu todas as 90 questões! Deseja corrigir pelo Gabarito Oficial do INEP e contabilizar seu XP?';

            if (!isTimeOut) {
                Swal.fire({
                    title: confirmTitle,
                    text: confirmText,
                    icon: 'question',
                    showCancelButton: true,
                    showDenyButton: answeredCount < 90,
                    confirmButtonColor: '#10b981',
                    denyButtonColor: '#4f46e5',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: answeredCount < 90 ? `Corrigir as ${answeredCount} marcadas` : 'Sim, corrigir agora',
                    denyButtonText: `Avaliar sobre todas as 90`,
                    cancelButtonText: 'Voltar ao Cartão'
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitInepOfficialExam(true); // Avalia sobre as respondidas
                    } else if (result.isDenied) {
                        submitInepOfficialExam(false); // Avalia sobre as 90
                    }
                });
            } else {
                submitInepOfficialExam(false);
            }
        }

        function submitInepOfficialExam(onlyAnswered = false) {
            isInepOfficialActive = false;
            if (inepTimerInterval) clearInterval(inepTimerInterval);

            const startQ = currentInepDay === '1' ? 1 : 91;
            const endQ = currentInepDay === '1' ? 90 : 180;

            let totalEvaluated = 0;
            let totalCorrect = 0;
            const bySubject = {};

            for (let qNum = startQ; qNum <= endQ; qNum++) {
                const chosen = inepUserAnswers[qNum] || null;
                if (onlyAnswered && !chosen) continue;

                const areaName = getInepSubjectAreaName(currentInepDay, qNum);
                if (!bySubject[areaName]) {
                    bySubject[areaName] = { total: 0, correct: 0 };
                }

                const correctLetter = getInepCorrectLetter(currentInepYear, currentInepDay, qNum, currentInepLang);
                const isCorrect = chosen && (correctLetter === '*' || chosen === correctLetter);

                totalEvaluated++;
                bySubject[areaName].total++;
                if (isCorrect) {
                    totalCorrect++;
                    bySubject[areaName].correct++;
                }
            }

            const timeSpentSecs = Math.max(1, inepTotalSeconds - inepSecondsRemaining);
            clearInepOfficialProgress();

            Swal.fire({
                title: 'Corrigindo pelo Gabarito Oficial INEP...',
                text: 'Calculando nota e salvando seu desempenho',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('api/simulado.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    inep_official_submission: true,
                    year: currentInepYear,
                    day: currentInepDay,
                    total_questions: totalEvaluated,
                    correct_answers: totalCorrect,
                    time_spent: timeSpentSecs,
                    by_subject: bySubject
                })
            })
            .then(res => res.json())
            .then(res => {
                Swal.close();
                if (res.status === 'success') {
                    const sidebar = document.getElementById('mainSidebar');
                    if (sidebar) sidebar.classList.remove('hidden');
            document.body.classList.remove('exam-focus');

                    const headerNav = document.querySelector('header');
                    if (headerNav) headerNav.classList.remove('hidden');

                    const simuladoSec = document.getElementById('simuladoSection');
                    if (simuladoSec) {
                        simuladoSec.classList.remove('lg:col-span-12');
                        simuladoSec.classList.add('lg:col-span-9');
                    }

                    document.getElementById('screenInepOfficial').classList.add('hidden');
                    showResultsScreen(res);
                } else {
                    Swal.fire('Erro', res.message || 'Falha ao registrar resultado.', 'error');
                }
            })
            .catch(err => {
                Swal.close();
                console.error(err);
                Swal.fire('Erro', 'Ocorreu um erro de comunicação com o servidor.', 'error');
            });
        }

        function startSimulado() {
            Swal.fire({
                title: 'Carregando Simulado...',
                text: 'Buscando questões do banco de dados oficial',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            let yearParam = '';
            let dayParam = '';
            let subjectParam = '';
            if (selectedExam === 'enem') {
                const y = document.getElementById('selectEnemYear')?.value || '0';
                const d = document.getElementById('selectEnemDay')?.value || '0';
                const s = document.getElementById('selectEnemSubject')?.value || '0';
                if (y !== '0') yearParam = `&year=${encodeURIComponent(y)}`;
                if (d !== '0') dayParam = `&day=${encodeURIComponent(d)}`;
                if (s !== '0') subjectParam = `&subject_id=${encodeURIComponent(s)}`;
            }

            fetch(`api/simulado.php?exam=${selectedExam}&count=${selectedCount}${yearParam}${dayParam}${subjectParam}`)
                .then(res => res.json())
                .then(data => {
                    Swal.close();
                    if (data.status === 'success' && data.questions.length > 0) {
                        questionsData = data.questions;
                        userAnswers = {};
                        practiceFeedback = {};
                        currentQuestionIndex = 0;
                        elapsedSeconds = 0;

                        // Se for treino livre, atualizar o texto do botão de entrega
                        const btnFinish = document.querySelector('#screenExam button[onclick*="finishSimulado"]');
                        if (btnFinish) {
                            btnFinish.textContent = selectedExecutionMode === 'practice' ? 'Concluir Treino' : 'Entregar Prova';
                        }

                        // 1. Ocultar Sidebar e Header Superior para Foco Total
                        const sidebar = document.getElementById('mainSidebar');
                        if (sidebar) sidebar.classList.add('hidden');
            document.body.classList.add('exam-focus');
            window.scrollTo({ top: 0, behavior: 'instant' });

                        const headerNav = document.querySelector('header');
                        if (headerNav) headerNav.classList.add('hidden');

                        const simuladoSec = document.getElementById('simuladoSection');
                        if (simuladoSec) {
                            simuladoSec.classList.remove('lg:col-span-9');
                            simuladoSec.classList.add('lg:col-span-12');
                        }

                        // 2. Transicionar Telas
                        document.getElementById('screenSelect').classList.add('hidden');
                        document.getElementById('screenExam').classList.remove('hidden');

                        // 3. Iniciar Temporizador com Timestamp Absoluto
                        totalSeconds = selectedTimeMinutes * 60;
                        secondsRemaining = totalSeconds;
                        examEndTimeStamp = Date.now() + (totalSeconds * 1000);

                        // 4. Ativar Modo Foco e Salvar Estado
                        isExamActive = true;
                        saveSimuladoState();

                        startTimer();
                        renderQuestionGrid();
                        renderQuestion(0);
                    } else {
                        Swal.fire('Aviso', data.message || 'Não foi possível carregar as questões.', 'warning');
                    }
                })
                .catch(err => {
                    Swal.close();
                    console.error(err);
                    Swal.fire('Erro', 'Ocorreu uma falha ao conectar com o servidor.', 'error');
                });
        }

        function startTimer() {
            if (timerInterval) clearInterval(timerInterval);

            if (selectedExecutionMode === 'practice') {
                updateTimerDisplay();
                timerInterval = setInterval(() => {
                    elapsedSeconds++;
                    updateTimerDisplay();
                }, 1000);
            } else {
                updateTimerDisplay();
                timerInterval = setInterval(() => {
                    if (examEndTimeStamp) {
                        secondsRemaining = Math.max(0, Math.floor((examEndTimeStamp - Date.now()) / 1000));
                    } else {
                        secondsRemaining--;
                    }
                    updateTimerDisplay();

                    if (secondsRemaining <= 0) {
                        clearInterval(timerInterval);
                        isExamActive = false;
                        clearSimuladoState();
                        Swal.fire('Tempo Esgotado!', 'O tempo do simulado acabou. Suas respostas serão enviadas agora.', 'info').then(() => {
                            submitSimuladoData(true);
                        });
                    }
                }, 1000);
            }
        }

        function updateTimerDisplay() {
            const timeEl = document.getElementById('timeRemaining');
            if (!timeEl) return;

            if (selectedExecutionMode === 'practice') {
                const mins = Math.floor(elapsedSeconds / 60);
                const secs = elapsedSeconds % 60;
                timeEl.textContent = `Treino: ${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
            } else {
                const hours = Math.floor(secondsRemaining / 3600);
                const mins = Math.floor((secondsRemaining % 3600) / 60);
                const secs = secondsRemaining % 60;
                if (hours > 0) {
                    timeEl.textContent = `${hours.toString().padStart(2, '0')}:${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
                } else {
                    timeEl.textContent = `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
                }
            }
        }

        // Helper para badge de dificuldade
        function getDiffBadge(diff) {
            const map = {
                'fácil':   { label: 'Fácil',   icon: 'bi-check-circle',   color: 'bg-emerald-50 text-emerald-700 border-emerald-300' },
                'médio':   { label: 'Médio',   icon: 'bi-dash-circle',    color: 'bg-amber-50 text-amber-700 border-amber-300' },
                'difícil': { label: 'Difícil', icon: 'bi-exclamation-circle', color: 'bg-rose-50 text-rose-700 border-rose-300' }
            };
            return map[diff] || map['médio'];
        }

        function renderQuestionGrid() {
            const grid = document.getElementById('questionGrid');
            grid.innerHTML = '';

            // Agrupar visualmente por dificuldade com separadores
            let lastDiff = null;
            questionsData.forEach((q, idx) => {
                const diff = q.difficulty || 'médio';
                if (diff !== lastDiff) {
                    lastDiff = diff;
                    const info = getDiffBadge(diff);
                    const separator = document.createElement('div');
                    separator.className = `col-span-full flex items-center gap-2 ${idx > 0 ? 'pt-3 pb-1' : 'pt-1 pb-1'} px-0.5`;
                    separator.style.gridColumn = '1 / -1';
                    separator.style.width = '100%';
                    separator.innerHTML = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-extrabold border ${info.color}"><i class="bi ${info.icon}"></i> ${info.label}</span><div class="flex-1 h-px bg-slate-200"></div>`;
                    grid.appendChild(separator);
                }

                const btn = document.createElement('button');
                btn.className = 'q-grid-btn w-full py-1.5 rounded-lg font-outfit text-xs font-bold border transition-all text-center';
                btn.id = `qGridBtn_${idx}`;
                btn.textContent = idx + 1;
                btn.onclick = () => renderQuestion(idx);
                grid.appendChild(btn);
            });
            updateQuestionGridState();
        }

        function updateQuestionGridState() {
            const answeredCount = Object.keys(userAnswers).length;
            const badge = document.getElementById('answeredCounterBadge');

            if (selectedExecutionMode === 'practice') {
                const totalFb = Object.keys(practiceFeedback).length;
                const totalCorrect = Object.values(practiceFeedback).filter(f => f.is_correct).length;
                const pct = totalFb > 0 ? Math.round((totalCorrect / totalFb) * 100) : 0;
                if (badge) {
                    badge.textContent = `Acertos: ${totalCorrect}/${totalFb} (${pct}%)`;
                    badge.className = 'text-[11px] font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200';
                }
            } else {
                if (badge) {
                    badge.textContent = `${answeredCount}/${questionsData.length} respondidas`;
                    if (answeredCount === questionsData.length && questionsData.length > 0) {
                        badge.className = 'text-[11px] font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200';
                    } else {
                        badge.className = 'text-[11px] font-extrabold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-lg border border-indigo-200';
                    }
                }
            }

            questionsData.forEach((q, idx) => {
                const btn = document.getElementById(`qGridBtn_${idx}`);
                if (!btn) return;

                btn.classList.remove('bg-indigo-600', 'text-white', 'bg-indigo-100', 'text-indigo-800', 'border-indigo-400', 'bg-emerald-500', 'border-emerald-600', 'bg-rose-500', 'border-rose-600', 'ring-2', 'ring-indigo-600');
                
                if (selectedExecutionMode === 'practice' && practiceFeedback[q.id]) {
                    const isCorr = practiceFeedback[q.id].is_correct;
                    if (idx === currentQuestionIndex) {
                        btn.classList.add(isCorr ? 'bg-emerald-600' : 'bg-rose-600', 'text-white', 'ring-2', 'ring-indigo-600');
                    } else {
                        btn.classList.add(isCorr ? 'bg-emerald-500' : 'bg-rose-500', 'text-white', isCorr ? 'border-emerald-600' : 'border-rose-600');
                    }
                } else if (idx === currentQuestionIndex) {
                    btn.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');
                } else if (userAnswers[q.id]) {
                    btn.classList.add('bg-indigo-100', 'text-indigo-800', 'border-indigo-400');
                } else {
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
                }
            });
        }

        function renderQuestion(index) {
            currentQuestionIndex = index;
            saveSimuladoState();

            const q = questionsData[index];

            document.getElementById('progressText').textContent = `Questão ${index + 1} de ${questionsData.length}`;
            document.getElementById('qSource').textContent = q.source || 'VESTIBULAR';
            document.getElementById('qSubject').textContent = q.subject || 'Geral';

            // Badge de Dificuldade
            const diffInfo = getDiffBadge(q.difficulty || 'médio');
            const diffBadgeEl = document.getElementById('qDifficulty');
            if (diffBadgeEl) {
                diffBadgeEl.className = `inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-extrabold border shadow-sm ${diffInfo.color}`;
                diffBadgeEl.innerHTML = `<i class="bi ${diffInfo.icon}"></i> ${diffInfo.label}`;
            }

            // Extrair e renderizar imagens e textos oficiais da questão
            let rawText = q.question_text || '';
            const imgRegex = /!\[(.*?)\]\((https?:\/\/[^\s\)]+)\)/gi;
            let images = [];
            if (q.image_url && !String(q.image_url).includes('broken-image.svg')) {
                images.push({
                    alt: (q.image_caption || '').trim() || 'Figura da questão',
                    url: String(q.image_url).trim()
                });
            }
            let textWithoutImages = rawText.replace(imgRegex, (match, alt, url) => {
                if (!url.includes('broken-image.svg')) {
                    images.push({ alt: alt || 'Figura da questão', url: url });
                }
                return '';
            });

            textWithoutImages = textWithoutImages.replace(/\n{3,}/g, '\n\n').trim();

            const qTextEl = document.getElementById('qText');
            qTextEl.innerHTML = '';

            const textDiv = document.createElement('div');
            textDiv.className = 'whitespace-pre-line text-slate-800 dark:text-slate-100 font-medium text-base sm:text-lg leading-relaxed';
            textDiv.innerHTML = formatSimuladoMathText(textWithoutImages);
            qTextEl.appendChild(textDiv);

            if (images.length > 0) {
                const imgContainer = document.createElement('div');
                imgContainer.className = 'my-4 space-y-3';
                images.forEach(img => {
                    const imgBox = document.createElement('div');
                    imgBox.className = 'text-center p-3 rounded-2xl border border-slate-200 shadow-xs max-w-xl mx-auto';
                    imgBox.style.backgroundColor = '#ffffff';
                    const safeUrl = img.url.replace(/"/g, '&quot;');
                    const safeAlt = (img.alt || 'Figura da questão').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    imgBox.innerHTML = `
                        <img src="${safeUrl}" alt="${safeAlt}" class="max-h-80 sm:max-h-96 mx-auto rounded-xl object-contain cursor-zoom-in" loading="lazy" onerror="this.parentElement.style.display='none'">
                        <div class="flex items-center justify-between gap-2 mt-2 px-1">
                            <span class="text-[11px] text-slate-500 text-left">${safeAlt}</span>
                            <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-lg border border-slate-200"><i class="bi bi-zoom-in mr-1"></i>Ampliar</span>
                        </div>
                    `;
                    const renderedSimImg = imgBox.querySelector('img');
                    if (renderedSimImg) {
                        renderedSimImg.addEventListener('click', () => openSimuladoImageLightbox(renderedSimImg.src, img.alt));
                    }
                    imgContainer.appendChild(imgBox);
                });
                qTextEl.appendChild(imgContainer);
            }

            const optionsContainer = document.getElementById('qOptions');
            optionsContainer.innerHTML = '';

            const options = [
                { key: 'a', text: q.option_a },
                { key: 'b', text: q.option_b },
                { key: 'c', text: q.option_c },
                { key: 'd', text: q.option_d },
                { key: 'e', text: q.option_e }
            ];

            const fb = practiceFeedback[q.id];

            options.forEach(opt => {
                if (!opt.text) return;
                const isSelected = userAnswers[q.id] === opt.key;
                
                const optDiv = document.createElement('div');
                let extraClass = '';
                if (selectedExecutionMode === 'practice' && fb) {
                    extraClass = 'disabled-option ';
                    if (opt.key === fb.correct_option) {
                        extraClass += 'correct';
                    } else if (opt.key === fb.chosen && !fb.is_correct) {
                        extraClass += 'wrong';
                    }
                } else if (isSelected) {
                    extraClass = 'selected';
                }

                window.simuladoEliminatedOptions = window.simuladoEliminatedOptions || {};
                const qElimSet = window.simuladoEliminatedOptions[q.id] || {};
                const isEliminated = Boolean(qElimSet[opt.key]);

                optDiv.className = `simulado-option-card ${extraClass} ${isEliminated ? 'opacity-45 border-dashed' : ''}`;
                optDiv.onclick = () => {
                    if (window.simuladoEliminatedOptions[q.id]) {
                        delete window.simuladoEliminatedOptions[q.id][opt.key];
                    }
                    selectOption(q.id, opt.key);
                };

                let optContent = opt.text;
                let optImgHtml = '';
                const altImgMatch = optContent.match(/!\[(.*?)\]\((https?:\/\/[^\s\)]+)\)/i);
                if (altImgMatch) {
                    optContent = optContent.replace(/!\[.*?\]\(.*?\)/gi, '').trim();
                    optImgHtml = `<div class="mt-2"><img src="${altImgMatch[2]}" alt="${altImgMatch[1]}" class="max-h-24 rounded border border-slate-200 bg-white p-1" loading="lazy"></div>`;
                }

                let iconHtml = `<i class="bi ${isSelected ? 'bi-record-circle-fill text-indigo-600' : 'bi-circle text-slate-300'} text-base"></i>`;
                if (selectedExecutionMode === 'practice' && fb) {
                    if (opt.key === fb.correct_option) {
                        iconHtml = `<i class="bi bi-check-circle-fill text-emerald-600 text-lg"></i>`;
                    } else if (opt.key === fb.chosen && !fb.is_correct) {
                        iconHtml = `<i class="bi bi-x-circle-fill text-rose-600 text-lg"></i>`;
                    } else {
                        iconHtml = `<i class="bi bi-circle text-slate-200 text-base"></i>`;
                    }
                }

                optDiv.innerHTML = `
                    <div class="simulado-option-badge">
                        ${opt.key.toUpperCase()}
                    </div>
                    <div class="simulado-option-text flex-1 ${isEliminated ? 'line-through text-slate-400' : ''}">
                        <div>${formatSimuladoMathText(optContent || '')}</div>
                        ${optImgHtml}
                    </div>
                    <button type="button" class="btn-sim-elim w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 text-slate-400 flex items-center justify-center text-xs transition shrink-0 mr-1" title="Riscar/descartar alternativa (ou clique com botão direito)">
                        <i class="bi bi-scissors"></i>
                    </button>
                    <div class="simulado-option-indicator">
                        ${iconHtml}
                    </div>
                `;
                const toggleSimElim = (ev) => {
                    ev.stopPropagation();
                    ev.preventDefault();
                    if (selectedExecutionMode === 'practice' && fb) return;
                    window.simuladoEliminatedOptions[q.id] = window.simuladoEliminatedOptions[q.id] || {};
                    window.simuladoEliminatedOptions[q.id][opt.key] = !window.simuladoEliminatedOptions[q.id][opt.key];
                    renderQuestion(currentIndex);
                };
                const elimBtnEl = optDiv.querySelector('.btn-sim-elim');
                if (elimBtnEl) elimBtnEl.addEventListener('click', toggleSimElim);
                optDiv.addEventListener('contextmenu', toggleSimElim);
                optionsContainer.appendChild(optDiv);
            });

            // Feedback Banner no Treino Livre
            const feedbackContainer = document.getElementById('feedbackContainer');
            if (feedbackContainer) {
                if (selectedExecutionMode === 'practice' && fb) {
                    feedbackContainer.classList.remove('hidden');
                    feedbackContainer.innerHTML = `
                        <div class="p-4 rounded-2xl border-2 ${fb.is_correct ? 'border-emerald-300 bg-emerald-50 text-emerald-950' : 'border-rose-300 bg-rose-50 text-rose-950'} space-y-2.5 shadow-xs">
                            <div class="flex items-center gap-2.5 font-outfit font-black text-sm">
                                <i class="bi ${fb.is_correct ? 'bi-check-circle-fill text-emerald-600 text-xl' : 'bi-x-circle-fill text-rose-600 text-xl'}"></i>
                                <span>${fb.is_correct ? 'Gabarito Correto! Você acertou esta questão.' : `Resposta Incorreta. O gabarito oficial é a Letra ${fb.correct_option.toUpperCase()}.`}</span>
                            </div>
                            ${fb.explanation ? `
                            <div class="pt-2.5 border-t border-slate-200/80 text-xs text-slate-700 leading-relaxed">
                                <span class="font-outfit font-black text-slate-900 flex items-center gap-1.5 mb-1 text-[11px] uppercase tracking-wide">
                                    <i class="bi bi-lightbulb-fill text-amber-500"></i> Resolução Comentada:
                                </span>
                                <div class="whitespace-pre-line font-medium">${escapeHtml(fb.explanation)}</div>
                            </div>` : ''}
                        </div>
                    `;
                } else {
                    feedbackContainer.classList.add('hidden');
                    feedbackContainer.innerHTML = '';
                }
            }

            document.getElementById('btnPrev').disabled = index === 0;
            document.getElementById('btnNext').textContent = index === questionsData.length - 1 ? (selectedExecutionMode === 'practice' ? 'Concluir Treino' : 'Concluir Prova') : 'Próxima >';
            
            updateQuestionGridState();
        }

        async function selectOption(qId, optionKey) {
            if (selectedExecutionMode === 'practice') {
                if (practiceFeedback[qId]) return; // Já respondida no Treino Livre

                try {
                    const res = await fetch('api/save_answer.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ question_id: qId, chosen_option: optionKey })
                    });
                    const data = await res.json();
                    if (data.success) {
                        practiceFeedback[qId] = {
                            chosen: optionKey,
                            is_correct: data.is_correct,
                            correct_option: data.correct_option,
                            explanation: data.explanation_text
                        };
                        userAnswers[qId] = optionKey;
                        saveSimuladoState();
                        renderQuestion(currentQuestionIndex);
                        updateQuestionGridState();
                    } else {
                        Swal.fire('Aviso', data.message || 'Erro ao registrar resposta.', 'warning');
                    }
                } catch (e) {
                    console.error('Erro na resposta imediata:', e);
                }
            } else {
                userAnswers[qId] = optionKey;
                saveSimuladoState();
                renderQuestion(currentQuestionIndex);
            }
        }

        function prevQuestion() {
            if (currentQuestionIndex > 0) renderQuestion(currentQuestionIndex - 1);
        }

        function nextQuestion() {
            if (currentQuestionIndex < questionsData.length - 1) {
                renderQuestion(currentQuestionIndex + 1);
            } else {
                finishSimulado(false);
            }
        }

        function confirmExit() {
            Swal.fire({
                title: 'Desistiu do Simulado?',
                text: 'Seu progresso atual será cancelado e o simulado não será salvo.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sim, sair',
                cancelButtonText: 'Continuar Prova'
            }).then((res) => {
                if (res.isConfirmed) {
                    isExamActive = false;
                    clearSimuladoState();
                    if (timerInterval) clearInterval(timerInterval);
                    window.location.href = 'simulado.php';
                }
            });
        }

        // BLOQUEIO SE NÃO HOUVER TODAS AS QUESTÕES MARCADAS
        function finishSimulado(isTimeOut = false) {
            if (!isTimeOut) {
                const totalQ = questionsData.length;
                const answeredCount = Object.keys(userAnswers).length;
                const unansweredCount = totalQ - answeredCount;

                if (unansweredCount > 0) {
                    // Encontrar o índice da primeira questão pendente
                    const firstUnansweredIndex = questionsData.findIndex(q => !userAnswers[q.id]);

                    Swal.fire({
                        title: 'Questões Pendentes!',
                        html: `Você ainda não marcou <b>${unansweredCount} questão(ões)</b> pendente(s).<br><br>É obrigatório responder todas as questões antes de entregar o simulado.`,
                        icon: 'warning',
                        confirmButtonText: 'Ir para questão pendente',
                        confirmButtonColor: '#4f46e5'
                    }).then(() => {
                        if (firstUnansweredIndex !== -1) {
                            renderQuestion(firstUnansweredIndex);
                        }
                    });
                    return; // Bloqueia a conclusão
                }

                // Se todas as questões foram respondidas, pedir confirmação antes de entregar
                Swal.fire({
                    title: 'Entregar o Simulado?',
                    text: `Você respondeu todas as ${totalQ} questões. Deseja finalizar e ver seu resultado?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, entregar agora',
                    cancelButtonText: 'Revisar respostas',
                    confirmButtonColor: '#10b981',
                    cancelButtonColor: '#64748b'
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitSimuladoData(false);
                    }
                });
            } else {
                // Caso de tempo esgotado: envia automaticamente com o que foi respondido
                submitSimuladoData(true);
            }
        }

        function submitSimuladoData(isTimeOut = false) {
            isExamActive = false;
            clearSimuladoState();
            if (timerInterval) clearInterval(timerInterval);

            Swal.fire({
                title: 'Calculando Resultados...',
                text: 'Processando respostas e contabilizando XP',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const timeSpentSecs = Math.max(1, totalSeconds - secondsRemaining);

            fetch('api/simulado.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    answers: userAnswers,
                    time_spent: timeSpentSecs,
                    exam: selectedExam
                })
            })
            .then(res => res.json())
            .then(res => {
                Swal.close();
                if (res.status === 'success') {
                    // Restaurar Sidebar e Header na tela de resultados
                    const sidebar = document.getElementById('mainSidebar');
                    if (sidebar) sidebar.classList.remove('hidden');
            document.body.classList.remove('exam-focus');

                    const headerNav = document.querySelector('header');
                    if (headerNav) headerNav.classList.remove('hidden');

                    const simuladoSec = document.getElementById('simuladoSection');
                    if (simuladoSec) {
                        simuladoSec.classList.remove('lg:col-span-12');
                        simuladoSec.classList.add('lg:col-span-9');
                    }

                    showResultsScreen(res);
                } else {
                    Swal.fire('Erro', res.message || 'Falha ao salvar simulado.', 'error');
                }
            })
            .catch(err => {
                Swal.close();
                console.error(err);
                Swal.fire('Erro', 'Ocorreu um erro de comunicação com o servidor.', 'error');
            });
        }

        function showResultsScreen(res) {
            document.getElementById('screenExam').classList.add('hidden');
            document.getElementById('screenResults').classList.remove('hidden');

            const correct = res.correct_answers;
            const total = res.total_questions;
            const percentage = Math.round(res.score);
            const passed = percentage >= 75;

            const statusBadge = document.getElementById('simuladoStatusBadge');
            const resultTitle = document.getElementById('simuladoResultTitle');

            if (passed) {
                if (statusBadge) statusBadge.innerHTML = `<span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300"><i class="bi bi-check-circle-fill text-emerald-600"></i> APROVADO (${percentage}%)</span>`;
                if (resultTitle) resultTitle.textContent = "Parabéns! Simulado Aprovado!";
                document.getElementById('resultMessage').textContent = `Você acertou ${percentage}% das questões (mínimo de 75% exigido) e teve um ótimo resultado!`;
            } else {
                if (statusBadge) statusBadge.innerHTML = `<span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-extrabold bg-rose-100 text-rose-800 border border-rose-300"><i class="bi bi-x-circle-fill text-rose-600"></i> REPROVADO (${percentage}%)</span>`;
                if (resultTitle) resultTitle.textContent = "Não foi desta vez!";
                document.getElementById('resultMessage').textContent = `Você obteve ${percentage}% de aproveitamento. É necessário acertar no mínimo 75% das questões para ser aprovado no simulado.`;
            }

            document.getElementById('scoreText').textContent = correct;
            document.getElementById('scoreText').nextElementSibling.textContent = `/${total}`;
            document.getElementById('percentageText').textContent = `${percentage}% de acertos`;

            document.getElementById('scoreCircle').style.setProperty('--percentage', `${percentage}%`);
            document.getElementById('xpEarned').textContent = `+${res.xp_gained || 0} XP`;

            const mins = Math.floor(res.time_spent / 60);
            const secs = res.time_spent % 60;
            document.getElementById('timeSpent').textContent = `${mins}m ${secs}s`;
            document.getElementById('accuracyRate').textContent = `${percentage}%`;
            document.getElementById('mistakesCount').textContent = total - correct;

            // Breakdown por matéria
            const breakdownContainer = document.getElementById('subjectBreakdown');
            breakdownContainer.innerHTML = '';

            if (res.by_subject) {
                Object.keys(res.by_subject).forEach(subj => {
                    const item = res.by_subject[subj];
                    const pct = Math.round((item.correct / item.total) * 100);

                    const div = document.createElement('div');
                    div.className = 'space-y-1';
                    div.innerHTML = `
                        <div class="flex justify-between text-xs font-bold">
                            <span class="text-slate-700">${subj}</span>
                            <span class="text-indigo-600">${item.correct}/${item.total} (${pct}%)</span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: ${pct}%"></div>
                        </div>
                    `;
                    breakdownContainer.appendChild(div);
                });
            }

            // Breakdown por dificuldade
            const diffContainer = document.getElementById('difficultyBreakdown');
            if (diffContainer && res.by_difficulty) {
                diffContainer.innerHTML = '';
                const diffStyles = {
                    'fácil':   { label: 'Fácil',   bar: 'bg-emerald-500', badge: 'text-emerald-700' },
                    'médio':   { label: 'Médio',   bar: 'bg-amber-500',   badge: 'text-amber-700' },
                    'difícil': { label: 'Difícil', bar: 'bg-rose-500',    badge: 'text-rose-700' }
                };

                Object.keys(res.by_difficulty).forEach(diff => {
                    const item = res.by_difficulty[diff];
                    const pct = Math.round((item.correct / item.total) * 100);
                    const style = diffStyles[diff] || diffStyles['médio'];

                    const div = document.createElement('div');
                    div.className = 'space-y-1';
                    div.innerHTML = `
                        <div class="flex justify-between text-xs font-bold">
                            <span class="${style.badge} font-extrabold">${style.label}</span>
                            <span class="text-slate-600">${item.correct}/${item.total} (${pct}%)</span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full ${style.bar} rounded-full transition-all duration-500" style="width: ${pct}%"></div>
                        </div>
                    `;
                    diffContainer.appendChild(div);
                });
            }

            // Renderizar Gabarito Comentado Questão por Questão
            window.lastSimuladoReviewItems = res.review_items || [];
            renderSimuladoDetailedReview('all');
        }

        function formatSimuladoMathText(raw) {
            if (!raw) return '';
            let safe = String(raw)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
            safe = safe.replace(/R\$/g, '@@BRL@@');
            safe = safe.replace(/\$([^$\n]+?)\$/g, (_, expr) => {
                let c = expr.trim()
                    .replace(/\\rightarrow|\\to/g, '→')
                    .replace(/\\rightleftharpoons/g, '⇌')
                    .replace(/\\times|\\cdot/g, '·')
                    .replace(/\\Delta/g, 'Δ')
                    .replace(/\\pi/g, 'π')
                    .replace(/\\sqrt\{([^}]+)\}/g, '√($1)')
                    .replace(/\\frac\{([^}]+)\}\{([^}]+)\}/g, '($1)/($2)')
                    .replace(/\^\{([^}]+)\}/g, '<sup>$1</sup>')
                    .replace(/\^([A-Za-z0-9+\-]+)/g, '<sup>$1</sup>')
                    .replace(/_\{([^}]+)\}/g, '<sub>$1</sub>')
                    .replace(/_([A-Za-z0-9+\-]+)/g, '<sub>$1</sub>');
                return `<span class="inline-block px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 font-bold text-[0.92em]">${c}</span>`;
            });
            return safe.replace(/@@BRL@@/g, 'R$');
        }

        function filterSimuladoReview(mode) {
            ['all', 'wrong', 'correct'].forEach(m => {
                const btn = document.getElementById(m === 'all' ? 'btnRevAll' : (m === 'wrong' ? 'btnRevWrong' : 'btnRevCorrect'));
                if (!btn) return;
                if (m === mode) {
                    btn.className = 'px-2.5 py-1 rounded-lg bg-indigo-600 text-white';
                } else {
                    btn.className = 'px-2.5 py-1 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100';
                }
            });
            renderSimuladoDetailedReview(mode);
        }

        function renderSimuladoDetailedReview(filterMode = 'all') {
            const wrapper = document.getElementById('simuladoDetailedReviewWrapper');
            const listEl = document.getElementById('simuladoDetailedReviewList');
            const items = window.lastSimuladoReviewItems || [];
            if (!wrapper || !listEl) return;

            if (items.length === 0) {
                wrapper.classList.add('hidden');
                return;
            }
            wrapper.classList.remove('hidden');
            listEl.innerHTML = '';

            const filtered = items.filter(it => {
                if (filterMode === 'wrong') return !it.is_correct;
                if (filterMode === 'correct') return it.is_correct;
                return true;
            });

            if (filtered.length === 0) {
                listEl.innerHTML = `<div class="p-4 text-center text-xs font-bold text-slate-400">Nenhuma questão encontrada neste filtro.</div>`;
                return;
            }

            filtered.forEach((it, idx) => {
                const card = document.createElement('div');
                card.className = `p-4 rounded-2xl border-2 bg-white space-y-2 ${it.is_correct ? 'border-emerald-200' : 'border-rose-200'}`;
                const cleanPrompt = (it.question_text || '').replace(/!\[.*?\]\(.*?\)/g, '').trim();
                const shortPrompt = cleanPrompt.length > 260 ? cleanPrompt.substring(0, 260) + '...' : cleanPrompt;
                card.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-extrabold font-outfit text-slate-700">Questão #${idx + 1} • ${it.subject}</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold ${it.is_correct ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                            <i class="bi ${it.is_correct ? 'bi-check-circle-fill' : 'bi-x-circle-fill'}"></i>
                            ${it.is_correct ? `Acertou (${it.chosen_option.toUpperCase()})` : `Marcou ${it.chosen_option.toUpperCase()} • Gabarito: ${it.correct_option.toUpperCase()}`}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed mb-1">${formatSimuladoMathText(shortPrompt)}</p>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                        <div><strong class="text-emerald-700">Alternativa Correta (${it.correct_option.toUpperCase()}):</strong> ${formatSimuladoMathText(it.correct_text || '')}</div>
                        ${it.explanation_text ? `<div class="text-slate-500 pt-1 border-t border-slate-200"><strong>Resolução:</strong> ${formatSimuladoMathText(it.explanation_text)}</div>` : ''}
                    </div>
                `;
                listEl.appendChild(card);
            });
        }

        // ============================================================
        // SISTEMA DE FOCO TOTAL & ANTI-DISTRAÇÃO ("MANTENHA O FOCO!!!")
        // ============================================================
        function handleFocusLost() {
            if (!isExamActive || isInepOfficialActive || focusWarningActive) return;
            if (document.activeElement && document.activeElement.tagName === 'IFRAME') return;
            focusWarningActive = true;

            Swal.fire({
                title: '⚠️ Mantenha o foco!!!',
                text: 'Você saiu da tela do simulado! Para garantir uma preparação autêntica para o vestibular, mantenha sua atenção total na prova.',
                icon: 'warning',
                confirmButtonText: 'Voltar ao Simulado',
                confirmButtonColor: '#4f46e5',
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then(() => {
                focusWarningActive = false;
            });
        }

        document.addEventListener('visibilitychange', () => {
            if (document.hidden && isExamActive) {
                handleFocusLost();
            }
        });

        window.addEventListener('blur', () => {
            if (isExamActive) {
                handleFocusLost();
            }
        });

        window.addEventListener('beforeunload', (e) => {
            if (isExamActive) {
                e.preventDefault();
                e.returnValue = 'O simulado está em andamento. Suas respostas atuais foram salvas localmente.';
                return e.returnValue;
            }
        });

        // Inicialização: Verificar parâmetros da URL e restaurar simulado se a página foi recarregada
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const paramExam = urlParams.get('exam');
            const paramYear = urlParams.get('year');
            const paramDay  = urlParams.get('day');
            const paramSubj = urlParams.get('subject_id');
            const autoStart = urlParams.get('auto_start') === '1';

            if (paramExam === 'weaknesses') {
                selectedExam = 'weaknesses';
                selectedCount = 15;
                selectedTimeMinutes = 30;
                if (autoStart) {
                    startSimulado();
                    return;
                }
            } else if (paramExam) {
                const examCard = document.querySelector(`.exam-card[onclick*="'${paramExam}'"]`);
                if (examCard) selectExamType(paramExam, examCard);
            }
            if (paramYear) {
                const yearSel = document.getElementById('selectEnemYear');
                if (yearSel) yearSel.value = paramYear;
            }
            if (paramDay) {
                const daySel = document.getElementById('selectEnemDay');
                if (daySel) daySel.value = paramDay;
            }
            if (paramSubj) {
                const subjSel = document.getElementById('selectEnemSubject');
                if (subjSel) subjSel.value = paramSubj;
            }
            if (paramYear || paramDay) {
                onCustomEnemFilterChange();
            }

            checkAndRestoreSimulado();
        });

        function openSimuladoImageLightbox(src, caption) {
            const box = document.getElementById('simuladoImageLightbox');
            const img = document.getElementById('simuladoImageLightboxImg');
            const cap = document.getElementById('simuladoImageLightboxCaption');
            if (!box || !img) return;
            img.src = src;
            if (cap) {
                if (caption && caption !== 'Figura da questão') {
                    cap.textContent = caption;
                    cap.classList.remove('hidden');
                } else {
                    cap.textContent = '';
                    cap.classList.add('hidden');
                }
            }
            box.classList.remove('hidden');
            box.classList.add('flex');
        }
        function closeSimuladoImageLightbox() {
            const box = document.getElementById('simuladoImageLightbox');
            if (!box) return;
            box.classList.add('hidden');
            box.classList.remove('flex');
        }
    </script>

    <!-- LIGHTBOX DE ZOOM PARA IMAGEM DO SIMULADO -->
    <div id="simuladoImageLightbox" class="fixed inset-0 z-[2000] hidden items-center justify-center p-4 bg-slate-900/85 backdrop-blur-sm" onclick="closeSimuladoImageLightbox()">
        <div class="relative bg-white rounded-3xl p-4 sm:p-5 shadow-2xl text-center max-w-[92vw] max-h-[90vh]" onclick="event.stopPropagation()">
            <button type="button" onclick="closeSimuladoImageLightbox()" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center border border-slate-200" aria-label="Fechar zoom">
                <i class="bi bi-x-lg text-sm"></i>
            </button>
            <img id="simuladoImageLightboxImg" src="" alt="Imagem ampliada da questão" class="max-h-[78vh] max-w-full mx-auto rounded-xl object-contain">
            <p id="simuladoImageLightboxCaption" class="text-xs text-slate-500 mt-2 hidden"></p>
        </div>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php'; ?>
