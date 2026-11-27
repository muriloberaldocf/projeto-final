<?php
/**
 * TUTORIAL DE BOAS-VINDAS (ONBOARDING) COM FIGURINHAS DO HIPO
 * Exibido automaticamente apenas no primeiro acesso de novos usuários (onboarding_completed = 0)
 * ou manualmente via ?tutorial=1 para pré-visualização.
 */
$hipoFirstName = explode(' ', trim($_SESSION['user_name'] ?? 'Estudante'))[0];
?>
<style>
    @keyframes hipoStickerFloat {
        0%, 100% { transform: translateY(0px) rotate(-1deg); }
        50% { transform: translateY(-8px) rotate(1.5deg); }
    }
    @keyframes hipoStickerPop {
        0% { transform: scale(0.78); opacity: 0; }
        70% { transform: scale(1.06); opacity: 1; }
        100% { transform: scale(1); opacity: 1; }
    }
    .hipo-sticker-float {
        animation: hipoStickerFloat 3.2s ease-in-out infinite;
    }
    .hipo-sticker-pop {
        animation: hipoStickerPop 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
</style>

<div id="hipoOnboardingModal" class="fixed inset-0 z-[100] bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="hipoOnbTitle">
    <div class="w-full max-w-md bg-white dark:bg-slate-800 rounded-3xl border-2 border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <!-- Barra de progresso no topo -->
        <div class="h-2 bg-slate-100 dark:bg-slate-700 w-full shrink-0">
            <div id="hipoOnbProgress" class="h-full bg-gradient-to-r from-[#6842C2] to-indigo-500 transition-all duration-300" style="width: 20%;"></div>
        </div>

        <!-- Cabeçalho com contador e botão Pular -->
        <div class="flex items-center justify-between px-5 pt-4 pb-1 shrink-0">
            <span id="hipoOnbStepCounter" class="text-[11px] font-outfit font-black uppercase tracking-wider text-[#6842C2] dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 px-3 py-1 rounded-full">
                Passo 1 de 5
            </span>
            <button type="button" id="hipoOnbSkipBtn" onclick="finishHipoOnboarding(true)" class="text-xs font-outfit font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 px-2 py-1 rounded-lg transition">
                Pular tutorial
            </button>
        </div>

        <!-- Conteúdo rolável do passo -->
        <div class="px-6 py-4 text-center overflow-y-auto flex-1 space-y-4">
            <!-- Figurinha do Hipo (moldura circular estilo adesivo) -->
            <div class="relative mx-auto w-36 h-36 sm:w-40 sm:h-40 flex items-center justify-center">
                <div id="hipoOnbGlow" class="absolute inset-1 rounded-full bg-indigo-100/90 dark:bg-indigo-900/40 blur-md transition-colors duration-300"></div>
                <div class="relative z-10 w-32 h-32 sm:w-36 sm:h-36 rounded-full bg-white p-2.5 border-4 border-indigo-200 dark:border-indigo-500/70 shadow-xl flex items-center justify-center overflow-hidden hipo-sticker-float">
                    <img id="hipoOnbImg" src="assets/img/mascote_comemorando.png" alt="Figurinha do Hipo" class="w-full h-full object-contain">
                </div>
            </div>

            <!-- Balão / Badge de destaque -->
            <div>
                <span id="hipoOnbBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-outfit font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 border border-amber-200 dark:border-amber-700/60">
                    ✨ Bem-vindo(a) ao HipoGabarito
                </span>
            </div>

            <!-- Título e texto -->
            <div class="space-y-2">
                <h2 id="hipoOnbTitle" class="font-outfit font-black text-xl sm:text-2xl text-slate-900 dark:text-white leading-tight mb-0"></h2>
                <p id="hipoOnbDesc" class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-0"></p>
            </div>

            <!-- Dica prática do passo -->
            <div id="hipoOnbTip" class="text-xs font-semibold text-indigo-800 dark:text-indigo-200 bg-indigo-50/90 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/70 rounded-2xl px-4 py-2.5"></div>
        </div>

        <!-- Rodapé com bolinhas + botões -->
        <div class="px-6 pb-5 pt-3 border-t border-slate-100 dark:border-slate-700/80 space-y-4 shrink-0 bg-slate-50/60 dark:bg-slate-800/80">
            <!-- Indicadores de passo -->
            <div id="hipoOnbDots" class="flex items-center justify-center gap-2"></div>

            <!-- Navegação -->
            <div class="flex items-center gap-2.5">
                <button type="button" id="hipoOnbPrevBtn" onclick="moveHipoOnboarding(-1)" class="hidden px-4 py-3 rounded-2xl bg-slate-200/80 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 font-outfit font-extrabold text-sm transition">
                    Voltar
                </button>
                <button type="button" id="hipoOnbNextBtn" onclick="moveHipoOnboarding(1)" class="flex-1 py-3 px-5 rounded-2xl bg-[#6842C2] hover:bg-[#5734ab] text-white font-outfit font-black text-sm shadow-[0_4px_0_0_#3D256B] active:translate-y-0.5 transition-all">
                    Próximo <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        const userFirstName = <?= json_encode($hipoFirstName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        const steps = [
            {
                img: 'assets/img/mascote_comemorando.png',
                alt: 'Hipo comemorando sua chegada',
                glow: 'bg-indigo-100/90 dark:bg-indigo-900/40',
                badge: '🎉 Primeira vez por aqui!',
                title: `Olá, ${userFirstName}! Eu sou o Hipo!`,
                desc: 'Que alegria ter você no HipoGabarito! Em poucos segundos vou te mostrar como transformar seus estudos para o vestibular em uma jornada divertida.',
                tip: '💡 Aqui não existe sistema de vidas: você pode praticar quantas vezes quiser sem bloqueios!'
            },
            {
                img: 'assets/img/mascote_positivo.png',
                alt: 'Hipo dando sinal de positivo',
                glow: 'bg-emerald-100/90 dark:bg-emerald-900/40',
                badge: '🗺️ Trilha de Estudos',
                title: 'Avance fase por fase na Trilha',
                desc: 'Escolha sua matéria no topo e conclua as lições com teoria direta ao ponto e questões reais de vestibulares. No fim de cada unidade, encare o Modo Chefão!',
                tip: '🎯 Acerte 60% ou mais na lição para liberar a próxima fase e ganhar bônus de precisão.'
            },
            {
                img: 'assets/img/mascote_fogo.png',
                alt: 'Hipo pegando fogo na ofensiva',
                glow: 'bg-amber-100/90 dark:bg-amber-900/40',
                badge: '🔥 Ofensiva & Recompensas',
                title: 'Mantenha o fogo aceso todo dia!',
                desc: 'Complete pelo menos 1 atividade por dia para aumentar sua ofensiva e bater sua meta diária de 50 XP. Acumule XP para subir de nível e desbloquear títulos e molduras!',
                tip: '❄️ A cada 5 dias seguidos você ganha um Escudo de Ofensiva para proteger sua sequência.'
            },
            {
                img: 'assets/img/mascote_emburrado.png',
                alt: 'Hipo emburrado lembrando de treinar redação',
                glow: 'bg-rose-100/90 dark:bg-rose-900/40',
                badge: '✍️ Redação com IA & Simulados',
                title: 'Não deixe o Hipo emburrado!',
                desc: 'Treine redações com mais de 500 temas e correção nas 5 competências do ENEM (por texto ou foto). E quando estiver no computador, aproveite os Simulados Cronometrados!',
                tip: '🏆 Você também pode adicionar amigos no Ranking para competir de forma saudável.'
            },
            {
                img: 'assets/img/mascote_comemorando.png',
                alt: 'Hipo pronto para começar',
                glow: 'bg-purple-100/90 dark:bg-purple-900/40',
                badge: '🚀 Tudo pronto!',
                title: 'Bora garantir seus primeiros XP?',
                desc: 'Sua trilha já está liberada! Clique no primeiro nó brilhante do mapa para começar sua primeira lição agora mesmo.',
                tip: '✨ Este tutorial aparece apenas uma vez. Bons estudos e rumo à aprovação!'
            }
        ];

        let currentStep = 0;
        let finished = false;

        function renderStep(idx) {
            currentStep = Math.max(0, Math.min(steps.length - 1, idx));
            const s = steps[currentStep];
            const img = document.getElementById('hipoOnbImg');
            const glow = document.getElementById('hipoOnbGlow');
            const badge = document.getElementById('hipoOnbBadge');
            const title = document.getElementById('hipoOnbTitle');
            const desc = document.getElementById('hipoOnbDesc');
            const tip = document.getElementById('hipoOnbTip');
            const counter = document.getElementById('hipoOnbStepCounter');
            const progress = document.getElementById('hipoOnbProgress');
            const prevBtn = document.getElementById('hipoOnbPrevBtn');
            const nextBtn = document.getElementById('hipoOnbNextBtn');
            const dots = document.getElementById('hipoOnbDots');

            if (img) {
                img.classList.remove('hipo-sticker-pop');
                void img.offsetWidth;
                img.src = s.img;
                img.alt = s.alt;
                img.classList.add('hipo-sticker-pop');
            }
            if (glow) glow.className = `absolute inset-2 rounded-full blur-md transition-colors duration-300 ${s.glow}`;
            if (badge) badge.textContent = s.badge;
            if (title) title.textContent = s.title;
            if (desc) desc.textContent = s.desc;
            if (tip) tip.textContent = s.tip;
            if (counter) counter.textContent = `Passo ${currentStep + 1} de ${steps.length}`;
            if (progress) progress.style.width = `${((currentStep + 1) / steps.length) * 100}%`;

            if (prevBtn) prevBtn.classList.toggle('hidden', currentStep === 0);
            if (nextBtn) {
                if (currentStep === steps.length - 1) {
                    nextBtn.innerHTML = 'Começar minha Jornada! <i class="bi bi-rocket-takeoff-fill ms-1"></i>';
                } else {
                    nextBtn.innerHTML = 'Próximo <i class="bi bi-arrow-right ms-1"></i>';
                }
            }

            if (dots) {
                dots.innerHTML = steps.map((_, i) => {
                    const active = i === currentStep;
                    return `<button type="button" aria-label="Ir para o passo ${i + 1}" onclick="goToHipoOnboardingStep(${i})" class="h-2.5 rounded-full transition-all ${active ? 'w-7 bg-[#6842C2] dark:bg-indigo-400' : 'w-2.5 bg-slate-300 dark:bg-slate-600 hover:bg-slate-400'}"></button>`;
                }).join('');
            }
        }

        window.goToHipoOnboardingStep = function(idx) {
            if (typeof sounds !== 'undefined') sounds.playClick();
            renderStep(idx);
        };

        window.moveHipoOnboarding = function(delta) {
            if (delta > 0 && currentStep === steps.length - 1) {
                finishHipoOnboarding(false);
                return;
            }
            if (typeof sounds !== 'undefined') sounds.playClick();
            renderStep(currentStep + delta);
        };

        window.finishHipoOnboarding = function(skipped) {
            if (finished) return;
            finished = true;
            if (!skipped && typeof sounds !== 'undefined' && typeof sounds.playSuccess === 'function') {
                sounds.playSuccess();
            }
            const modal = document.getElementById('hipoOnboardingModal');
            if (modal) modal.remove();
            document.body.style.overflow = '';

            fetch('api/complete_onboarding.php', {
                method: 'POST',
                credentials: 'same-origin'
            }).catch(() => {});

            // Limpar ?tutorial=1 da URL caso tenha sido aberto em modo preview
            if (window.location.search.includes('tutorial=1')) {
                const url = new URL(window.location.href);
                url.searchParams.delete('tutorial');
                window.history.replaceState({}, '', url.toString());
            }
        };

        document.addEventListener('keydown', function onKey(e) {
            if (finished || !document.getElementById('hipoOnboardingModal')) {
                document.removeEventListener('keydown', onKey);
                return;
            }
            if (e.key === 'ArrowRight') moveHipoOnboarding(1);
            else if (e.key === 'ArrowLeft' && currentStep > 0) moveHipoOnboarding(-1);
            else if (e.key === 'Escape') finishHipoOnboarding(true);
        });

        document.body.style.overflow = 'hidden';
        renderStep(0);
    })();
</script>
