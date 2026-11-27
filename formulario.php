<?php
/**
 * PÁGINA: MEU FORMULÁRIO DE BOLSO — HIPOGABARITO
 * Consulta rápida e rastreador de domínio de todas as fórmulas de Matemática, Física e Química.
 */
require_once __DIR__ . '/config/db.php';
checkAuth();

$pageTitle = 'Meu Formulário de Bolso — HipoGabarito';
$currentPage = 'formulario.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full flex-1">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="lg:col-span-9 space-y-5">
            <!-- HERO HEADER -->
            <div class="bg-gradient-to-r from-[#6842C2] via-indigo-600 to-violet-600 rounded-3xl p-6 text-white shadow-lg border-2 border-indigo-400/40 relative overflow-hidden">
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-xs font-extrabold uppercase tracking-wider mb-2">
                            <i class="bi bi-calculator-fill text-amber-300"></i> Formulário Interativo
                        </span>
                        <h1 class="font-outfit font-black text-2xl sm:text-3xl mb-1">Meu Formulário de Bolso</h1>
                        <p class="text-xs sm:text-sm text-indigo-100 max-w-xl mb-0">
                            Consulte todas as fórmulas essenciais de Matemática, Física e Química, acompanhe quais já dominou e treine no estilo Duolingo!
                        </p>
                    </div>
                    <div class="bg-white/15 backdrop-blur-sm rounded-2xl p-3.5 border border-white/20 text-center min-w-[140px]">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-100">Domínio Total</div>
                        <div id="masteryHeadline" class="font-outfit font-black text-2xl">0 / 0</div>
                        <div class="w-full h-2 bg-black/20 rounded-full overflow-hidden mt-1.5">
                            <div id="masteryProgressBar" class="h-full bg-emerald-400 rounded-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARDS DE AÇÃO POR MATÉRIA -->
            <div id="subjectCardsRow" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5"></div>

            <!-- FILTROS E BUSCA -->
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-4 shadow-[0_3px_0_0_#e2e8f0] flex flex-col md:flex-row items-stretch md:items-center gap-3">
                <div class="relative flex-1">
                    <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="formulaSearchInput" placeholder="Buscar por nome, assunto ou símbolo (ex.: Ohm, λ, Bhaskara, Clapeyron)..." class="w-full pl-10 pr-4 py-2.5 rounded-2xl border-2 border-slate-200 text-xs font-semibold focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="setSubjectFilter('all')" data-sub="all" class="sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-extrabold bg-indigo-600 text-white">Todas</button>
                    <button type="button" onclick="setSubjectFilter('matematica')" data-sub="matematica" class="sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Matemática</button>
                    <button type="button" onclick="setSubjectFilter('fisica')" data-sub="fisica" class="sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Física</button>
                    <button type="button" onclick="setSubjectFilter('quimica')" data-sub="quimica" class="sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Química</button>
                </div>
                <select id="statusFilterSelect" onchange="renderFormulasList()" class="px-3 py-2 rounded-xl border-2 border-slate-200 text-xs font-bold text-slate-700 bg-white">
                    <option value="all">Todos os status</option>
                    <option value="needs_review">🔴 Preciso Revisar</option>
                    <option value="unseen">⚪ Não Praticadas</option>
                    <option value="mastered">🟢 Dominadas</option>
                </select>
            </div>

            <!-- GRADE DE FÓRMULAS -->
            <div id="formulasGrid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div class="col-span-full text-center py-10 text-slate-400 text-sm font-bold">
                    Carregando fórmulas...
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    let allFormulas = [];
    let currentSubFilter = 'all';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatMathHTML(str) {
        let s = escapeHtml(str);
        // Expoentes entre parênteses: a^(m + n) -> a<sup>m + n</sup>
        s = s.replace(/\^\(([^)]+)\)/g, '<sup>$1</sup>');
        // Expoentes simples: a^m, 2^x, (1 + i)^t -> <sup>...</sup>
        s = s.replace(/\^([a-zA-Z0-9+-]+)/g, '<sup>$1</sup>');
        // Índices subscritos: V_f, X_v, S_∞, H_prod, T_C, d_líq -> <sub>...</sub>
        s = s.replace(/_([a-zA-Z0-9∞áéíóúâêôãõçÁÉÍÓÚ]+)/g, '<sub>$1</sub>');
        return s;
    }

    function setSubjectFilter(slug) {
        currentSubFilter = slug;
        document.querySelectorAll('.sub-filter-btn').forEach(btn => {
            const active = (btn.dataset.sub === slug);
            btn.className = active
                ? 'sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-extrabold bg-indigo-600 text-white'
                : 'sub-filter-btn px-3 py-2 rounded-xl text-xs font-outfit font-bold bg-slate-100 text-slate-600 hover:bg-slate-200';
        });
        renderFormulasList();
    }

    function renderFormulasList() {
        const grid = document.getElementById('formulasGrid');
        const q = (document.getElementById('formulaSearchInput')?.value || '').trim().toLowerCase();
        const statusFilter = document.getElementById('statusFilterSelect')?.value || 'all';

        const filtered = allFormulas.filter(f => {
            if (currentSubFilter !== 'all' && f.subject_slug !== currentSubFilter) return false;
            if (statusFilter !== 'all' && f.status !== statusFilter) return false;
            if (q) {
                const hay = `${f.display_formula} ${f.lesson_title} ${f.unit_title} ${f.legend} ${f.explanation} ${f.subject_name}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (filtered.length === 0) {
            grid.innerHTML = `<div class="col-span-full bg-white rounded-3xl border-2 border-slate-200 p-8 text-center text-slate-500 text-sm font-bold">Nenhuma fórmula encontrada com os filtros atuais.</div>`;
            return;
        }

        grid.innerHTML = filtered.map(f => {
            let statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500 border border-slate-200">Não praticada</span>';
            if (f.status === 'mastered') {
                statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-200"><i class="bi bi-check-circle-fill me-1"></i>Dominada</span>';
            } else if (f.status === 'needs_review') {
                statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200"><i class="bi bi-arrow-repeat me-1"></i>Revisar</span>';
            }

            return `
                <div class="bg-white rounded-3xl border-2 border-slate-200 p-4 shadow-[0_3px_0_0_#e2e8f0] flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 truncate">${escapeHtml(f.subject_name)} • ${escapeHtml(f.lesson_title)}</span>
                            ${statusBadge}
                        </div>
                        <div class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-200 text-center font-outfit font-black text-xl text-indigo-950 mb-2">
                            ${formatMathHTML(f.display_formula)}
                        </div>
                        ${f.legend ? `<p class="text-[11px] font-bold text-indigo-700 mb-1.5"><i class="bi bi-info-circle me-1"></i>${formatMathHTML(f.legend)}</p>` : ''}
                        <p class="text-xs text-slate-600 mb-0 leading-relaxed">${formatMathHTML(f.explanation)}</p>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                        <a href="lesson.php?id=${f.lesson_id}&mode=formulas&skip_theory=1" class="text-xs font-outfit font-extrabold text-indigo-600 hover:text-indigo-800 no-underline inline-flex items-center gap-1">
                            <i class="bi bi-lightning-charge-fill"></i> Treinar esta lição
                        </a>
                    </div>
                </div>
            `;
        }).join('');
    }

    document.addEventListener('DOMContentLoaded', async () => {
        document.getElementById('formulaSearchInput')?.addEventListener('input', renderFormulasList);

        try {
            const res = await fetch('api/get_formulas.php');
            const data = await res.json();
            if (!data.success) return;

            allFormulas = data.formulas || [];
            const stats = data.stats || { total: 0, mastered: 0 };
            const pct = stats.total > 0 ? Math.round((stats.mastered / stats.total) * 100) : 0;

            document.getElementById('masteryHeadline').textContent = `${stats.mastered} / ${stats.total}`;
            document.getElementById('masteryProgressBar').style.width = `${pct}%`;

            const row = document.getElementById('subjectCardsRow');
            row.innerHTML = (data.subjects || []).map(s => {
                const spct = s.total > 0 ? Math.round((s.mastered / s.total) * 100) : 0;
                return `
                    <div class="bg-white rounded-3xl border-2 border-slate-200 p-4 shadow-[0_3px_0_0_#e2e8f0] flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <h3 class="font-outfit font-extrabold text-sm text-slate-900 mb-0">${escapeHtml(s.name)}</h3>
                                <span class="text-xs font-black text-indigo-600">${s.mastered}/${s.total}</span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden border border-slate-200">
                                <div class="h-full bg-emerald-500 rounded-full" style="width: ${spct}%"></div>
                            </div>
                        </div>
                        <a href="lesson.php?mode=formulas_track&subject=${encodeURIComponent(s.slug)}&skip_theory=1" class="w-full py-2 px-3 rounded-xl font-outfit font-extrabold text-xs bg-indigo-600 hover:bg-indigo-700 text-white shadow-[0_3px_0_0_#312e81] text-center no-underline transition-all">
                            ⚡ Treinar Fórmulas (${s.total})
                        </a>
                    </div>
                `;
            }).join('');

            renderFormulasList();
        } catch (err) {
            console.error('Erro ao carregar Meu Formulário:', err);
        }
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
