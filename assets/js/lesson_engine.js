/**
 * MOTOR DE LIÇÕES GAMIFICADAS - HIPOGABARITO
 * - Etapa 1: Tela de Guia Teórico & Resumo de Alto Rendimento com visual Modular 3D.
 * - Etapa 2: Quiz de Exercícios com feedback imediato e revisão teórica em modal.
 * - Suporte completo a Dark Mode, áudio e atalhos de teclado.
 * (O parser de teoria é carregado a partir de assets/js/theory_parser.js)
 */

// ==========================================================================
// 2. CONTROLADOR PRINCIPAL DA LIÇÃO & DO QUIZ
// ==========================================================================
document.addEventListener('DOMContentLoaded', () => {
    const lessonId = window.LESSON_ID || 0;
    const lessonStage = window.LESSON_STAGE || 1;
    const lessonMode = window.LESSON_MODE || '';
    const isErrorsMode = (lessonMode === 'errors');
    const isFormulasMode = (lessonMode === 'formulas' || lessonMode === 'formulas_track');
    const isFormulasTrackMode = (lessonMode === 'formulas_track');
    if (!lessonId && !isErrorsMode && !isFormulasTrackMode) return;

    // Estado da Lição
    let questions = [];
    let currentIndex = 0;
    let selectedOption = null;
    let correctAnswersCount = 0;
    let currentStreakCount = 0;
    let maxStreakInSession = 0;
    let isAnswerChecked = false;
    let isBossChallenge = (lessonMode === 'boss' || lessonStage === 4);
    let lessonDataCache = null;
    let lessonStartTime = null;
    let lastSaveAnswerPromise = null;

    // Estado do Construtor de Fórmulas e Mini-Jogos (estilo Duolingo)
    let isCurrentFormulaQuestion = false;
    let isCurrentMatchPairs = false;
    let isCurrentTrueFalse = false;
    let formulaSlotCount = 0;
    let formulaSlots = [];
    let formulaBankTokens = [];
    let selectedTrueFalse = null;
    let matchState = null;

    function formatLessonDuration(seconds) {
        const sec = Math.max(1, Math.round(seconds));
        const mins = Math.floor(sec / 60);
        const remSecs = sec % 60;
        if (mins === 0) {
            return `${remSecs}s`;
        }
        return `${mins}m ${remSecs.toString().padStart(2, '0')}s`;
    }

    // Elementos do DOM
    const theoryScreen = document.getElementById('theoryScreen');
    const quizScreen = document.getElementById('quizScreen');
    const theoryHeaderControls = document.getElementById('theoryHeaderControls');
    const quizHeaderControls = document.getElementById('quizHeaderControls');
    const quizFooter = document.getElementById('quizFooter');
    const theoryCardsContainer = document.getElementById('theoryCardsContainer');
    const reviewModalCardsBody = document.getElementById('reviewModalCardsBody');
    const btnStartQuiz = document.getElementById('btnStartQuiz');
    const btnSkipToQuiz = document.getElementById('btnSkipToQuiz');
    const progressBar = document.getElementById('lessonProgress');
    const optionsContainer = document.getElementById('optionsContainer');
    const examTag = document.getElementById('examTag');
    const modeBadge = document.getElementById('modeBadge');
    const questionText = document.getElementById('questionText');
    const btnCheck = document.getElementById('btnCheck');
    const feedbackDrawer = document.getElementById('feedbackDrawer');
    const feedbackTitle = document.getElementById('feedbackTitle');
    const explanationBox = document.getElementById('explanationBox');
    const btnContinue = document.getElementById('btnContinue');

    // Carregar Dados da Lição e Questões via API (considerando a etapa 1 a 4, Caderno de Erros ou Treino de Fórmulas)
    const apiUrl = isErrorsMode
        ? `api/get_lesson.php?mode=errors&subject=${encodeURIComponent(window.SUBJECT_SLUG || 'matematica')}`
        : (isFormulasTrackMode
            ? `api/get_lesson.php?mode=formulas_track&subject=${encodeURIComponent(window.SUBJECT_SLUG || 'matematica')}`
            : `api/get_lesson.php?id=${lessonId}&stage=${lessonStage}&mode=${lessonMode}`);

    fetch(apiUrl)
        .then(res => res.json())
        .then(data => {
            if (isErrorsMode && data.success && (data.empty_errors || !data.questions || data.questions.length === 0)) {
                lessonDataCache = data;
                if (theoryScreen) theoryScreen.style.display = 'none';
                if (theoryHeaderControls) theoryHeaderControls.style.setProperty('display', 'none', 'important');
                if (quizHeaderControls) quizHeaderControls.style.setProperty('display', 'flex', 'important');
                const btnOpenReview = document.getElementById('btnOpenReviewModal');
                if (btnOpenReview) btnOpenReview.style.display = 'none';
                if (quizFooter) quizFooter.style.display = 'none';
                if (quizScreen) {
                    quizScreen.style.display = 'flex';
                    const backUrl = `dashboard.php?subject=${encodeURIComponent(data.subject_slug || window.SUBJECT_SLUG || 'matematica')}`;
                    quizScreen.innerHTML = `
                        <div class="card card-aprova text-center p-4 p-md-5 my-3 shadow-lg border-2 border-emerald-200 w-100">
                            <div class="mb-3 d-flex justify-content-center">
                                <img src="assets/img/mascote_comemorando.png" alt="Caderno Zerado" class="img-fluid" style="width: 130px; height: 130px; object-fit: contain;">
                            </div>
                            <div class="mb-2">
                                <span class="badge bg-success-subtle text-success border border-success fw-bold px-3 py-1.5 fs-6 rounded-pill">
                                    <i class="bi bi-check-circle-fill me-1"></i> CADERNO DE ERROS ZERADO!
                                </span>
                            </div>
                            <h3 class="fw-bold font-outfit text-dark mb-2">Nenhum erro pendente em ${escapeHtml(data.subject_name || window.SUBJECT_NAME || 'nesta trilha')}!</h3>
                            <p class="text-secondary small mb-4">Você já dominou todas as questões erradas desta trilha. Continue avançando nos estudos!</p>
                            <a href="${backUrl}" class="btn btn-aprova-primary py-3 px-4 fw-bold fs-6 shadow">
                                <i class="bi bi-map me-1"></i> Voltar à Trilha
                            </a>
                        </div>
                    `;
                }
                return;
            }

            if (!data.success || !data.questions || data.questions.length === 0) {
                alert('Não foram encontradas questões para esta etapa.');
                window.location.href = 'dashboard.php';
                return;
            }

            lessonDataCache = data;
            questions = data.questions;

            if (isErrorsMode) {
                const btnOpenReview = document.getElementById('btnOpenReviewModal');
                if (btnOpenReview) btnOpenReview.style.display = 'none';
            }

            if (modeBadge) {
                if (isErrorsMode) {
                    modeBadge.innerHTML = `<span class="badge bg-danger text-white font-monospace"><i class="bi bi-journal-x me-1"></i> CADERNO DE ERROS • ${escapeHtml((data.subject_name || 'TRILHA').toUpperCase())}</span>`;
                } else if (isFormulasMode || data.is_formulas_mode) {
                    modeBadge.innerHTML = `<span class="badge bg-indigo-600 text-white font-monospace" style="background:#6842C2;"><i class="bi bi-calculator-fill me-1"></i> TREINO DE FÓRMULAS</span>`;
                } else if (data.is_boss_mode) {
                    isBossChallenge = true;
                    modeBadge.innerHTML = `<span class="badge bg-danger text-white font-monospace"><i class="bi bi-shield-lock-fill me-1"></i> ETAPA 4: DESAFIO BOSS</span>`;
                } else {
                    modeBadge.innerHTML = `<span class="lesson-stage-badge"><i class="bi bi-layers-fill me-1"></i> ETAPA ${lessonStage} DE 4</span>`;
                }
            }

            // 1. Preencher Detalhes do Hero Header da Teoria
            const theoryLessonTitle = document.getElementById('theoryLessonTitle');
            const theorySubjectBadge = document.getElementById('theorySubjectBadge');
            const theoryUnitSubtitle = document.getElementById('theoryUnitSubtitle');
            const theoryTodaMateriaBtn = document.getElementById('theoryTodaMateriaBtn');
            const reviewModalTitle = document.getElementById('reviewModalTitle');

            if (theoryLessonTitle) theoryLessonTitle.textContent = data.lesson_title || 'Lição';
            if (reviewModalTitle) reviewModalTitle.textContent = data.lesson_title || 'Lição';
            if (theorySubjectBadge && data.subject_name) {
                theorySubjectBadge.innerHTML = `<i class="bi bi-bookmark-fill me-1"></i> ${data.subject_name}`;
            }
            if (theoryUnitSubtitle && data.unit_title) {
                theoryUnitSubtitle.textContent = `${data.unit_title} • Guia Teórico Completo & Resumo de Alto Rendimento`;
            }

            // Link do Toda Matéria
            if (data.video_url && theoryTodaMateriaBtn) {
                theoryTodaMateriaBtn.innerHTML = `
                    <a href="${data.video_url}" target="_blank" rel="noopener noreferrer" class="theory-meta-badge todamateria-badge font-outfit fw-bold">
                        <i class="bi bi-journal-bookmark-fill"></i> Ler Artigo Completo no Toda Matéria <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                    </a>
                `;
                theoryTodaMateriaBtn.style.display = 'inline-block';
            }

            // 2. Renderizar Cards Modulares de Teoria
            const cardsHtml = parseTheoryCardsToHTML(data.intro_text, data);
            if (theoryCardsContainer) {
                theoryCardsContainer.innerHTML = cardsHtml;
            }
            if (reviewModalCardsBody) {
                reviewModalCardsBody.innerHTML = cardsHtml;
            }

            // Atualizar botão com contagem de questões e XP
            if (btnStartQuiz) {
                btnStartQuiz.innerHTML = `
                    <span>Começar Exercícios (${questions.length} Questões)</span>
                    <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                `;
            }

            // Se for Boss, Caderno de Erros, Treino de Fórmulas ou skip_theory=1, vai direto ao quiz
            const urlParams = new URLSearchParams(window.location.search);
            if (isBossChallenge || isErrorsMode || isFormulasMode || urlParams.get('skip_theory') === '1') {
                startQuiz();
            }
        })
        .catch(err => {
            console.error('Erro ao carregar lição:', err);
        });

    // ==========================================================================
    // 3. TRANSIÇÃO: TEORIA -> QUIZ DE EXERCÍCIOS
    // ==========================================================================
    function startQuiz() {
        if (typeof sounds !== 'undefined') sounds.playClick();
        if (!lessonStartTime) {
            lessonStartTime = Date.now();
        }

        if (theoryScreen) theoryScreen.style.display = 'none';
        if (theoryHeaderControls) {
            theoryHeaderControls.style.display = 'none';
            theoryHeaderControls.style.setProperty('display', 'none', 'important');
        }

        if (quizScreen) quizScreen.style.display = 'flex';
        if (quizHeaderControls) {
            quizHeaderControls.style.display = 'flex';
            quizHeaderControls.style.setProperty('display', 'flex', 'important');
        }
        if (quizFooter) quizFooter.style.display = 'block';

        window.scrollTo({ top: 0, behavior: 'smooth' });
        loadQuestion(currentIndex);
    }

    function showTheoryScreen() {
        if (typeof sounds !== 'undefined') sounds.playClick();

        if (quizScreen) quizScreen.style.display = 'none';
        if (quizHeaderControls) {
            quizHeaderControls.style.display = 'none';
            quizHeaderControls.style.setProperty('display', 'none', 'important');
        }
        if (quizFooter) quizFooter.style.display = 'none';

        if (theoryScreen) theoryScreen.style.display = 'block';
        if (theoryHeaderControls) {
            theoryHeaderControls.style.display = 'flex';
            theoryHeaderControls.style.setProperty('display', 'flex', 'important');
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    window.showTheoryScreen = showTheoryScreen;
    window.startQuiz = startQuiz;

    if (btnStartQuiz) btnStartQuiz.addEventListener('click', startQuiz);
    if (btnSkipToQuiz) btnSkipToQuiz.addEventListener('click', startQuiz);

    // ==========================================================================
    // 4. LÓGICA DO QUIZ & QUESTÕES
    // ==========================================================================
    function loadQuestion(index) {
        if (!lessonStartTime) {
            lessonStartTime = Date.now();
        }

        if (index >= questions.length) {
            finishLesson();
            return;
        }

        const q = questions[index];
        selectedOption = null;
        isAnswerChecked = false;

        const progressPercent = Math.round((index / questions.length) * 100);
        if (progressBar) progressBar.style.width = `${progressPercent}%`;

        const questionCounter = document.getElementById('questionCounter');
        if (questionCounter) {
            questionCounter.textContent = `QUESTÃO ${index + 1} DE ${questions.length}`;
        }

        if (feedbackDrawer) {
            feedbackDrawer.classList.remove('show', 'success', 'error');
        }
        btnCheck.disabled = true;

        examTag.textContent = isBossChallenge ? 'CHEFÃO BOSS' : (q.topic_title ? `📚 ${q.topic_title} • ${q.exam_source || 'VESTIBULAR'}` : (q.exam_source || 'VESTIBULAR'));

        if (isErrorsMode && modeBadge) {
            const subLabel = escapeHtml(((lessonDataCache && lessonDataCache.subject_name) || window.SUBJECT_NAME || 'TRILHA').toUpperCase());
            const attemptsHtml = (q.wrong_attempts && q.wrong_attempts > 1)
                ? ` <span class="badge bg-warning text-dark font-monospace ms-1"><i class="bi bi-arrow-repeat me-1"></i>Errou ${q.wrong_attempts}x</span>`
                : '';
            modeBadge.innerHTML = `<span class="badge bg-danger text-white font-monospace"><i class="bi bi-journal-x me-1"></i> CADERNO DE ERROS • ${subLabel}</span>${attemptsHtml}`;
        }
        
        // Extrair imagens markdown (se existirem no question_text) + sanitização de links
        const extractedImages = [];
        const rawQuestionText = q.question_text || '';
        const textWithoutMdImgs = rawQuestionText.replace(/!\[(.*?)\]\((https?:\/\/[^\s\)]+)\)/gi, (match, alt, url) => {
            if (!url.includes('broken-image.svg')) {
                extractedImages.push({
                    url: url.trim(),
                    caption: (alt || '').trim() || 'Figura da questão'
                });
            }
            return '';
        });

        let cleanText = textWithoutMdImgs
            .replace(/!\[.*?\]\(.*?\)/gi, '')
            .replace(/\[(.*?)\]\((?:https?:\/\/.*?)\)/gi, '$1')
            .replace(/https?:\/\/[^\s\)\"]+/gi, '')
            .replace(/www\.[^\s\)\"]+/gi, '')
            .replace(/(?:Disponível em|Acesso em)[\:\.\,\s]*/gi, '')
            .replace(/\n{3,}/g, '\n\n')
            .trim();

        const safeFormat = (str) => {
            const escaped = escapeHtml(str || '');
            return typeof window.formatTheoryInline === 'function' ? window.formatTheoryInline(escaped) : escaped;
        };

        questionText.innerHTML = safeFormat(cleanText);
        questionText.style.whiteSpace = 'pre-line';

        const questionImageContainer = document.getElementById('questionImageContainer');
        if (questionImageContainer) {
            const imagesToRender = [];
            const directImgUrl = (q.image_url || '').trim();
            if (directImgUrl && !directImgUrl.includes('broken-image.svg')) {
                imagesToRender.push({
                    url: directImgUrl,
                    caption: (q.image_caption || '').trim() || 'Figura de apoio da questão'
                });
            }
            extractedImages.forEach(img => imagesToRender.push(img));

            if (imagesToRender.length > 0) {
                questionImageContainer.classList.remove('d-none');
                questionImageContainer.innerHTML = '';
                imagesToRender.forEach(item => {
                    const card = document.createElement('div');
                    card.className = 'p-3 rounded-4 border border-slate-200 text-center mx-auto shadow-sm mb-3';
                    card.style.backgroundColor = '#ffffff';
                    card.style.maxWidth = '640px';
                    card.innerHTML = `
                        <img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.caption)}" class="img-fluid rounded-3 mx-auto d-block" style="max-height: 360px; object-fit: contain; cursor: zoom-in;" loading="lazy" onerror="this.parentElement.style.display='none'">
                        <div class="d-flex align-items-center justify-content-between mt-2 px-1 gap-2">
                            <span class="small text-secondary text-start">${escapeHtml(item.caption)}</span>
                            <span class="badge bg-light text-secondary border fw-semibold"><i class="bi bi-zoom-in me-1"></i>Clique para ampliar</span>
                        </div>
                    `;
                    const renderedImg = card.querySelector('img');
                    if (renderedImg && typeof openQuestionImageLightbox === 'function') {
                        renderedImg.addEventListener('click', () => openQuestionImageLightbox(renderedImg.src, item.caption));
                    }
                    questionImageContainer.appendChild(card);
                });
            } else {
                questionImageContainer.innerHTML = '';
                questionImageContainer.classList.add('d-none');
            }
        }

        // RESET DE ESTADOS INTERATIVOS
        isCurrentFormulaQuestion = (q.question_type === 'formula_builder' && q.formula_data && Array.isArray(q.formula_data.segments));
        isCurrentMatchPairs = (q.question_type === 'match_pairs' && q.formula_data && Array.isArray(q.formula_data.pairs));
        isCurrentTrueFalse = (q.question_type === 'true_false' && q.formula_data && typeof q.formula_data.correct_bool !== 'undefined');
        selectedTrueFalse = null;
        matchState = null;

        if (isCurrentFormulaQuestion) {
            renderFormulaBuilder(q.formula_data);
            return;
        }
        if (isCurrentMatchPairs) {
            renderMatchPairs(q);
            return;
        }
        if (isCurrentTrueFalse) {
            renderTrueFalse(q);
            return;
        }

        const options = [
            { letter: 'a', text: q.option_a, key: '1' },
            { letter: 'b', text: q.option_b, key: '2' },
            { letter: 'c', text: q.option_c, key: '3' },
            { letter: 'd', text: q.option_d, key: '4' },
            { letter: 'e', text: q.option_e, key: '5' }
        ];

        optionsContainer.innerHTML = '';
        options.forEach(opt => {
            if (!opt.text) return;
            const card = document.createElement('div');
            card.className = 'quiz-card-aprova';
            card.dataset.option = opt.letter;
            card.setAttribute('role', 'button');
            card.setAttribute('tabindex', '0');
            card.innerHTML = `
                <div class="quiz-badge-aprova">${opt.letter.toUpperCase()}</div>
                <div class="quiz-text-aprova">${safeFormat(opt.text)}</div>
                <button type="button" class="btn-eliminate-option" title="Riscar/descartar alternativa (ou clique com botão direito)" aria-label="Riscar alternativa">
                    <i class="bi bi-scissors"></i>
                </button>
                <div class="quiz-indicator-aprova">
                    <span class="quiz-key-hint d-none d-sm-inline-block">${opt.key}</span>
                    <i class="bi bi-circle quiz-circle-icon"></i>
                    <i class="bi bi-check-circle-fill quiz-check-icon"></i>
                    <i class="bi bi-x-circle-fill quiz-wrong-icon"></i>
                </div>
            `;

            const elimBtn = card.querySelector('.btn-eliminate-option');
            const toggleEliminate = (ev) => {
                ev.stopPropagation();
                ev.preventDefault();
                if (card.classList.contains('disabled-card')) return;
                card.classList.toggle('eliminated');
            };
            if (elimBtn) {
                elimBtn.addEventListener('click', toggleEliminate);
            }
            card.addEventListener('contextmenu', toggleEliminate);

            card.addEventListener('click', () => {
                card.classList.remove('eliminated');
                selectOption(opt.letter);
            });
            optionsContainer.appendChild(card);
        });
    }

    // ==========================================================================
    // 4B. CONSTRUTOR DE FÓRMULAS INTERATIVO (ESTILO DUOLINGO)
    // ==========================================================================
    function countFormulaSlots(segments) {
        let count = 0;
        (segments || []).forEach(seg => {
            if (seg.type === 'slot') count++;
            else if (seg.type === 'fraction') {
                count += countFormulaSlots(seg.num);
                count += countFormulaSlots(seg.den);
            }
        });
        return count;
    }

    function formatMathTokenHTML(str) {
        let s = escapeHtml(str || '');
        s = s.replace(/\^\(([^)]+)\)/g, '<sup>$1</sup>');
        s = s.replace(/\^([a-zA-Z0-9+-]+)/g, '<sup>$1</sup>');
        s = s.replace(/_([a-zA-Z0-9∞áéíóúâêôãõçÁÉÍÓÚ]+)/g, '<sub>$1</sub>');
        return s;
    }

    function renderFormulaSegmentsHTML(segments, nextEmptyIdx) {
        return (segments || []).map(seg => {
            if (seg.type === 'text') {
                return `<span class="formula-text-piece">${formatMathTokenHTML(seg.value || '')}</span>`;
            }
            if (seg.type === 'slot') {
                const slotVal = formulaSlots[seg.index];
                const isFilled = (slotVal !== null && slotVal !== undefined);
                const isNext = (!isFilled && seg.index === nextEmptyIdx && !isAnswerChecked);
                const cls = `formula-slot${isFilled ? ' is-filled' : ''}${isNext ? ' is-next' : ''}${isAnswerChecked ? ' is-locked' : ''}`;
                return `<button type="button" class="${cls}" data-slot-index="${seg.index}" title="${isFilled ? 'Clique para devolver ao banco' : 'Espaço da fórmula'}">${isFilled ? formatMathTokenHTML(slotVal.value) : '?'}</button>`;
            }
            if (seg.type === 'fraction') {
                return `
                    <span class="formula-fraction">
                        <span class="formula-frac-num">${renderFormulaSegmentsHTML(seg.num, nextEmptyIdx)}</span>
                        <span class="formula-frac-den">${renderFormulaSegmentsHTML(seg.den, nextEmptyIdx)}</span>
                    </span>
                `;
            }
            return '';
        }).join('');
    }

    function renderFormulaBuilder(fData) {
        formulaSlotCount = countFormulaSlots(fData.segments);
        formulaSlots = Array(formulaSlotCount).fill(null);

        // Embaralhar peças do banco (Fisher-Yates)
        formulaBankTokens = [...(fData.tokens || [])];
        for (let i = formulaBankTokens.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [formulaBankTokens[i], formulaBankTokens[j]] = [formulaBankTokens[j], formulaBankTokens[i]];
        }

        updateFormulaBuilderDOM(fData);
    }

    function updateFormulaBuilderDOM(fData) {
        const nextEmptyIdx = formulaSlots.findIndex(v => v === null);
        const usedTokenIndices = new Set(formulaSlots.filter(Boolean).map(s => s.tokenIdx));
        const allFilled = (formulaSlotCount > 0 && nextEmptyIdx === -1);

        const legendHtml = fData.legend
            ? `<div><span class="formula-legend-bar"><i class="bi bi-info-circle-fill"></i> ${formatMathTokenHTML(fData.legend)}</span></div>`
            : '';

        const bankHtml = formulaBankTokens.map((tok, idx) => {
            const isUsed = usedTokenIndices.has(idx);
            return `
                <button type="button" class="formula-token-chip${isUsed ? ' is-used' : ''}" data-token-idx="${idx}" ${isUsed || isAnswerChecked ? 'disabled' : ''}>
                    <span class="formula-token-key d-none d-sm-inline-block">${idx + 1}</span>
                    <span>${formatMathTokenHTML(tok)}</span>
                </button>
            `;
        }).join('');

        optionsContainer.innerHTML = `
            <div class="formula-builder-wrapper">
                <div class="formula-board-card">
                    <div class="formula-equation-line">
                        ${renderFormulaSegmentsHTML(fData.segments, nextEmptyIdx)}
                    </div>
                    ${legendHtml}
                </div>
                <div>
                    <div class="formula-bank-label">
                        <span><i class="bi bi-grid-3x3-gap-fill me-1 text-indigo-600"></i> Toque nas peças para completar a fórmula</span>
                        ${!isAnswerChecked && formulaSlots.some(Boolean) ? '<button type="button" id="btnClearFormula" class="btn btn-sm btn-link text-decoration-none p-0 fw-bold text-secondary" style="font-size:11px;"><i class="bi bi-arrow-counterclockwise"></i> Limpar</button>' : ''}
                    </div>
                    <div class="formula-token-bank">${bankHtml}</div>
                </div>
            </div>
        `;

        // Eventos dos chips do banco
        optionsContainer.querySelectorAll('.formula-token-chip:not(.is-used)').forEach(chip => {
            chip.addEventListener('click', () => {
                if (isAnswerChecked) return;
                const tokIdx = parseInt(chip.dataset.tokenIdx, 10);
                pickFormulaToken(tokIdx, fData);
            });
        });

        // Eventos dos slots preenchidos (devolver ao banco)
        optionsContainer.querySelectorAll('.formula-slot.is-filled').forEach(slotEl => {
            slotEl.addEventListener('click', () => {
                if (isAnswerChecked) return;
                const slotIdx = parseInt(slotEl.dataset.slotIndex, 10);
                removeFormulaSlot(slotIdx, fData);
            });
        });

        const btnClear = document.getElementById('btnClearFormula');
        if (btnClear) {
            btnClear.addEventListener('click', () => {
                if (isAnswerChecked) return;
                if (typeof sounds !== 'undefined') sounds.playClick();
                formulaSlots = Array(formulaSlotCount).fill(null);
                updateFormulaBuilderDOM(fData);
            });
        }

        btnCheck.disabled = !allFilled;
    }

    function pickFormulaToken(tokIdx, fData) {
        if (isAnswerChecked) return;
        const emptyIdx = formulaSlots.findIndex(v => v === null);
        if (emptyIdx === -1) return;
        if (formulaSlots.some(s => s && s.tokenIdx === tokIdx)) return;

        if (typeof sounds !== 'undefined') sounds.playClick();
        formulaSlots[emptyIdx] = { tokenIdx: tokIdx, value: formulaBankTokens[tokIdx] };
        updateFormulaBuilderDOM(fData);
    }

    function removeFormulaSlot(slotIdx, fData) {
        if (isAnswerChecked) return;
        if (!formulaSlots[slotIdx]) return;
        if (typeof sounds !== 'undefined') sounds.playClick();
        formulaSlots[slotIdx] = null;
        updateFormulaBuilderDOM(fData);
    }

    // ==========================================================================
    // 4C. MINI-JOGO: COMBINAR PARES (MATCH PAIRS) & VERDADEIRO/FALSO
    // ==========================================================================
    function renderMatchPairs(q) {
        const pairs = q.formula_data.pairs || [];
        const leftItems = pairs.map((p, idx) => ({ id: idx, text: p.left }));
        const rightItems = pairs.map((p, idx) => ({ id: idx, text: p.right }));

        // Embaralhar ambas as colunas
        for (let i = leftItems.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [leftItems[i], leftItems[j]] = [leftItems[j], leftItems[i]];
        }
        for (let i = rightItems.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [rightItems[i], rightItems[j]] = [rightItems[j], rightItems[i]];
        }

        matchState = {
            leftItems,
            rightItems,
            selectedLeft: null,
            selectedRight: null,
            matchedIds: new Set(),
            mistakes: 0,
            totalPairs: pairs.length
        };

        btnCheck.disabled = true;
        updateMatchPairsDOM(q);
    }

    function updateMatchPairsDOM(q) {
        if (!matchState) return;
        const leftHtml = matchState.leftItems.map((item, idx) => {
            const matched = matchState.matchedIds.has(item.id);
            const selected = (matchState.selectedLeft === item.id);
            return `
                <button type="button" class="match-card${matched ? ' is-matched' : ''}${selected ? ' is-selected' : ''}" data-side="left" data-pair-id="${item.id}" ${matched || isAnswerChecked ? 'disabled' : ''}>
                    <span class="formula-token-key d-none d-sm-inline-block">${idx + 1}</span>
                    <span>${escapeHtml(item.text)}</span>
                </button>
            `;
        }).join('');

        const rightHtml = matchState.rightItems.map((item, idx) => {
            const matched = matchState.matchedIds.has(item.id);
            const selected = (matchState.selectedRight === item.id);
            return `
                <button type="button" class="match-card${matched ? ' is-matched' : ''}${selected ? ' is-selected' : ''}" data-side="right" data-pair-id="${item.id}" ${matched || isAnswerChecked ? 'disabled' : ''}>
                    <span class="formula-token-key d-none d-sm-inline-block">${idx + 5}</span>
                    <span>${escapeHtml(item.text)}</span>
                </button>
            `;
        }).join('');

        optionsContainer.innerHTML = `
            <div class="mb-2 d-flex align-items-center justify-content-between small text-muted fw-bold">
                <span><i class="bi bi-link-45deg text-indigo-600 me-1"></i> Combine os ${matchState.totalPairs} pares (${matchState.matchedIds.size}/${matchState.totalPairs})</span>
                <span class="${matchState.mistakes > 1 ? 'text-danger' : 'text-secondary'}">Deslizes: ${matchState.mistakes}</span>
            </div>
            <div class="match-pairs-grid">
                <div class="match-col">${leftHtml}</div>
                <div class="match-col">${rightHtml}</div>
            </div>
        `;

        optionsContainer.querySelectorAll('.match-card:not(.is-matched)').forEach(btn => {
            btn.addEventListener('click', () => {
                if (isAnswerChecked || !matchState) return;
                const side = btn.dataset.side;
                const pairId = parseInt(btn.dataset.pairId, 10);
                handleMatchSelection(side, pairId, q);
            });
        });
    }

    function handleMatchSelection(side, pairId, q) {
        if (!matchState || isAnswerChecked || matchState.matchedIds.has(pairId)) return;
        if (typeof sounds !== 'undefined') sounds.playClick();

        if (side === 'left') {
            matchState.selectedLeft = (matchState.selectedLeft === pairId) ? null : pairId;
        } else {
            matchState.selectedRight = (matchState.selectedRight === pairId) ? null : pairId;
        }

        if (matchState.selectedLeft !== null && matchState.selectedRight !== null) {
            if (matchState.selectedLeft === matchState.selectedRight) {
                matchState.matchedIds.add(matchState.selectedLeft);
                matchState.selectedLeft = null;
                matchState.selectedRight = null;
                if (typeof sounds !== 'undefined') sounds.playCorrect();
                updateMatchPairsDOM(q);

                if (matchState.matchedIds.size === matchState.totalPairs) {
                    finalizeMatchPairs(q);
                }
            } else {
                matchState.mistakes++;
                if (typeof sounds !== 'undefined') sounds.playError();
                const badL = optionsContainer.querySelector(`.match-card[data-side="left"][data-pair-id="${matchState.selectedLeft}"]`);
                const badR = optionsContainer.querySelector(`.match-card[data-side="right"][data-pair-id="${matchState.selectedRight}"]`);
                if (badL) badL.classList.add('is-wrong-flash');
                if (badR) badR.classList.add('is-wrong-flash');
                matchState.selectedLeft = null;
                matchState.selectedRight = null;
                setTimeout(() => updateMatchPairsDOM(q), 380);
            }
        } else {
            updateMatchPairsDOM(q);
        }
    }

    function finalizeMatchPairs(q) {
        if (isAnswerChecked || !matchState) return;
        isAnswerChecked = true;
        const isCorrect = (matchState.mistakes <= 1);

        if (isCorrect) {
            currentStreakCount++;
            if (currentStreakCount > maxStreakInSession) maxStreakInSession = currentStreakCount;
            correctAnswersCount++;
        } else {
            currentStreakCount = 0;
        }

        lastSaveAnswerPromise = fetch('api/save_answer.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                question_id: q.id,
                all_matched: true,
                mistakes_count: matchState.mistakes
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.combo_milestone) showComboMilestoneToast(data.combo_milestone);
        })
        .catch(err => console.error(err));

        feedbackDrawer.className = isCorrect ? 'feedback-drawer show success' : 'feedback-drawer show error';
        feedbackTitle.innerHTML = isCorrect
            ? `<div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill fs-2 text-success"></i><span class="text-success fw-bold font-outfit fs-4">Pares Combinados com Maestria!</span></div>`
            : `<div class="d-flex align-items-center gap-2"><i class="bi bi-exclamation-circle-fill fs-2 text-danger"></i><span class="text-danger fw-bold font-outfit fs-4">Concluído com ${matchState.mistakes} deslizes — vale revisar!</span></div>`;
        explanationBox.innerHTML = `
            <div class="exp-step-card ${isCorrect ? 'exp-step-conclusion' : 'exp-step-mistake'}">
                <div class="exp-step-card-header"><span class="exp-step-badge">🔗 Síntese dos Pares</span></div>
                <div class="exp-step-content">${escapeHtml(q.explanation_text || '')}</div>
            </div>
        `;
    }

    function renderTrueFalse(q) {
        selectedTrueFalse = null;
        btnCheck.disabled = true;
        optionsContainer.innerHTML = `
            <div class="tf-buttons-grid">
                <button type="button" class="tf-choice-btn text-emerald-700" data-tf="true">
                    <i class="bi bi-check-circle-fill fs-2 text-success"></i>
                    <span>VERDADEIRO</span>
                    <span class="small text-muted fw-semibold" style="font-size: 11px;">Tecla V ou 1</span>
                </button>
                <button type="button" class="tf-choice-btn text-rose-700" data-tf="false">
                    <i class="bi bi-x-circle-fill fs-2 text-danger"></i>
                    <span>FALSO (PEGADINHA!)</span>
                    <span class="small text-muted fw-semibold" style="font-size: 11px;">Tecla F ou 2</span>
                </button>
            </div>
        `;
        optionsContainer.querySelectorAll('.tf-choice-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (isAnswerChecked) return;
                if (typeof sounds !== 'undefined') sounds.playClick();
                selectedTrueFalse = (btn.dataset.tf === 'true');
                optionsContainer.querySelectorAll('.tf-choice-btn').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
                btnCheck.disabled = false;
            });
        });
    }

    // Selecionar Alternativa
    function selectOption(letter) {
        if (isAnswerChecked) return;

        if (typeof sounds !== 'undefined') sounds.playClick();
        selectedOption = letter;

        document.querySelectorAll('.quiz-card-aprova').forEach(card => {
            const circleIcon = card.querySelector('.quiz-circle-icon');
            if (card.dataset.option === letter) {
                card.classList.add('selected');
                if (circleIcon) {
                    circleIcon.className = 'bi bi-record-circle-fill quiz-circle-icon';
                }
            } else {
                card.classList.remove('selected');
                if (circleIcon) {
                    circleIcon.className = 'bi bi-circle quiz-circle-icon';
                }
            }
        });

        btnCheck.disabled = false;
    }

    // Atalhos de Teclado
    document.addEventListener('keydown', (e) => {
        if (quizScreen && quizScreen.style.display === 'none') {
            if (e.key === 'Enter') {
                startQuiz();
            }
            return;
        }

        if (isAnswerChecked) {
            if (e.key === 'Enter') {
                btnContinue.click();
            }
            return;
        }

        if (isCurrentFormulaQuestion) {
            const currentQ = questions[currentIndex];
            const fData = currentQ ? currentQ.formula_data : null;
            if (fData) {
                if (e.key === 'Backspace') {
                    e.preventDefault();
                    for (let i = formulaSlots.length - 1; i >= 0; i--) {
                        if (formulaSlots[i] !== null) {
                            removeFormulaSlot(i, fData);
                            break;
                        }
                    }
                    return;
                }
                const numKey = parseInt(e.key, 10);
                if (!isNaN(numKey) && numKey >= 1 && numKey <= formulaBankTokens.length) {
                    pickFormulaToken(numKey - 1, fData);
                    return;
                }
                if (e.key === 'Enter' && btnCheck && !btnCheck.disabled) {
                    checkAnswer();
                    return;
                }
            }
            return;
        }

        if (isCurrentTrueFalse) {
            const k = e.key.toLowerCase();
            if (k === 'v' || k === '1') {
                const btn = optionsContainer.querySelector('.tf-choice-btn[data-tf="true"]');
                if (btn) btn.click();
                return;
            }
            if (k === 'f' || k === '2') {
                const btn = optionsContainer.querySelector('.tf-choice-btn[data-tf="false"]');
                if (btn) btn.click();
                return;
            }
            if (e.key === 'Enter' && btnCheck && !btnCheck.disabled) {
                checkAnswer();
                return;
            }
            return;
        }

        if (isCurrentMatchPairs && matchState) {
            const numKey = parseInt(e.key, 10);
            if (!isNaN(numKey) && numKey >= 1 && numKey <= 8) {
                const currentQ = questions[currentIndex];
                if (numKey <= 4 && matchState.leftItems[numKey - 1]) {
                    handleMatchSelection('left', matchState.leftItems[numKey - 1].id, currentQ);
                } else if (numKey >= 5 && matchState.rightItems[numKey - 5]) {
                    handleMatchSelection('right', matchState.rightItems[numKey - 5].id, currentQ);
                }
            }
            return;
        }

        const keyMap = {
            '1': 'a', 'a': 'a', 'A': 'a',
            '2': 'b', 'b': 'b', 'B': 'b',
            '3': 'c', 'c': 'c', 'C': 'c',
            '4': 'd', 'd': 'd', 'D': 'd',
            '5': 'e', 'e': 'e', 'E': 'e'
        };

        if (keyMap[e.key]) {
            selectOption(keyMap[e.key]);
        } else if (e.key === 'Enter' && btnCheck && !btnCheck.disabled) {
            checkAnswer();
        }
    });

    // Verificação de Resposta
    function checkAnswer() {
        if (isAnswerChecked) return;

        const currentQ = questions[currentIndex];

        // FLUXO DE VERIFICAÇÃO DO CONSTRUTOR DE FÓRMULAS
        if (isCurrentFormulaQuestion && currentQ && currentQ.formula_data) {
            if (formulaSlots.some(s => s === null)) return;
            isAnswerChecked = true;

            const fData = currentQ.formula_data;
            const chosenTokens = formulaSlots.map(s => String(s.value).trim());
            const acceptedList = Array.isArray(fData.accepted_answers) ? fData.accepted_answers : [];

            const isCorrect = acceptedList.some(acc =>
                Array.isArray(acc) &&
                acc.length === chosenTokens.length &&
                acc.every((val, idx) => String(val).trim() === chosenTokens[idx])
            );

            if (isCorrect) {
                currentStreakCount++;
                if (currentStreakCount > maxStreakInSession) maxStreakInSession = currentStreakCount;
                correctAnswersCount++;
            } else {
                currentStreakCount = 0;
            }

            // Colorir slots como corretos/errados e travar banco
            optionsContainer.querySelectorAll('.formula-slot').forEach(slotEl => {
                slotEl.classList.add('is-locked', isCorrect ? 'is-correct' : 'is-wrong');
            });
            optionsContainer.querySelectorAll('.formula-token-chip').forEach(chip => {
                chip.disabled = true;
            });
            const btnClear = document.getElementById('btnClearFormula');
            if (btnClear) btnClear.style.display = 'none';
            btnCheck.disabled = true;

            lastSaveAnswerPromise = fetch('api/save_answer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    question_id: currentQ.id,
                    chosen_tokens: chosenTokens
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.combo_milestone) {
                    showComboMilestoneToast(data.combo_milestone);
                }
            })
            .catch(err => console.error(err));

            const displayFormula = fData.display_formula || '';
            const explanation = currentQ.explanation_text || '';

            if (isCorrect) {
                if (typeof sounds !== 'undefined') sounds.playCorrect();
                feedbackDrawer.className = 'feedback-drawer show success';
                const errClearedBadge = isErrorsMode
                    ? `<span class="badge bg-success text-white rounded-pill ms-2" style="font-size: 11px;"><i class="bi bi-check2-all me-1"></i>Saiu do Caderno de Erros!</span>`
                    : '';
                feedbackTitle.innerHTML = `<div class="d-flex align-items-center flex-wrap gap-2"><i class="bi bi-check-circle-fill fs-2 text-success"></i><span class="text-success fw-bold font-outfit fs-4">Fórmula Perfeita!</span>${errClearedBadge}</div>`;
                explanationBox.innerHTML = `
                    <div class="exp-step-card exp-step-conclusion">
                        <div class="exp-step-card-header"><span class="exp-step-badge">🧮 Fórmula Dominada: ${formatMathTokenHTML(displayFormula)}</span></div>
                        <div class="exp-step-content">${formatMathTokenHTML(explanation)}</div>
                    </div>
                `;
            } else {
                if (typeof sounds !== 'undefined') sounds.playError();
                feedbackDrawer.className = 'feedback-drawer show error';
                const errReturnBadge = isErrorsMode
                    ? `<span class="badge bg-danger text-white rounded-pill ms-2" style="font-size: 11px;"><i class="bi bi-arrow-repeat me-1"></i>Voltou para o Caderno de Erros</span>`
                    : '';
                feedbackTitle.innerHTML = `<div class="d-flex align-items-center flex-wrap gap-2"><i class="bi bi-x-circle-fill fs-2 text-danger"></i><span class="text-danger fw-bold font-outfit fs-4">Ops! Revise a Fórmula</span>${errReturnBadge}</div>`;
                explanationBox.innerHTML = `
                    <div class="exp-step-card exp-step-mistake">
                        <div class="exp-step-card-header"><span class="exp-step-badge"><i class="bi bi-lightbulb-fill"></i> Fórmula Correta</span></div>
                        <div class="exp-step-content">
                            <div class="fs-5 fw-extrabold font-outfit text-success mb-2">${formatMathTokenHTML(displayFormula)}</div>
                            <div>${formatMathTokenHTML(explanation)}</div>
                        </div>
                    </div>
                `;
            }
            return;
        }

        // FLUXO DE VERIFICAÇÃO: VERDADEIRO OU FALSO
        if (isCurrentTrueFalse && currentQ && currentQ.formula_data) {
            if (selectedTrueFalse === null) return;
            isAnswerChecked = true;
            btnCheck.disabled = true;

            const correctBool = Boolean(currentQ.formula_data.correct_bool);
            const isCorrect = (selectedTrueFalse === correctBool);

            if (isCorrect) {
                currentStreakCount++;
                if (currentStreakCount > maxStreakInSession) maxStreakInSession = currentStreakCount;
                correctAnswersCount++;
            } else {
                currentStreakCount = 0;
            }

            optionsContainer.querySelectorAll('.tf-choice-btn').forEach(btn => {
                btn.disabled = true;
                const val = (btn.dataset.tf === 'true');
                if (val === correctBool) btn.classList.add('is-correct');
                else if (val === selectedTrueFalse && !isCorrect) btn.classList.add('is-wrong');
            });

            lastSaveAnswerPromise = fetch('api/save_answer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    question_id: currentQ.id,
                    chosen_bool: selectedTrueFalse
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.combo_milestone) showComboMilestoneToast(data.combo_milestone);
            })
            .catch(err => console.error(err));

            if (isCorrect) {
                if (typeof sounds !== 'undefined') sounds.playCorrect();
                feedbackDrawer.className = 'feedback-drawer show success';
                feedbackTitle.innerHTML = `<div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill fs-2 text-success"></i><span class="text-success fw-bold font-outfit fs-4">Mandou bem! Não caiu na pegadinha!</span></div>`;
            } else {
                if (typeof sounds !== 'undefined') sounds.playError();
                feedbackDrawer.className = 'feedback-drawer show error';
                feedbackTitle.innerHTML = `<div class="d-flex align-items-center gap-2"><i class="bi bi-x-circle-fill fs-2 text-danger"></i><span class="text-danger fw-bold font-outfit fs-4">Opa! A afirmação é ${correctBool ? 'VERDADEIRA' : 'FALSA'}!</span></div>`;
            }
            explanationBox.innerHTML = `
                <div class="exp-step-card ${isCorrect ? 'exp-step-conclusion' : 'exp-step-mistake'}">
                    <div class="exp-step-card-header"><span class="exp-step-badge">⚡ Explicação Direta</span></div>
                    <div class="exp-step-content">${escapeHtml(currentQ.explanation_text || '')}</div>
                </div>
            `;
            return;
        }

        if (!selectedOption) return;
        isAnswerChecked = true;
        const isCorrect = (selectedOption === currentQ.correct_option.toLowerCase());

        if (isCorrect) {
            currentStreakCount++;
            if (currentStreakCount > maxStreakInSession) {
                maxStreakInSession = currentStreakCount;
            }
        } else {
            currentStreakCount = 0;
        }

        lastSaveAnswerPromise = fetch('api/save_answer.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                question_id: currentQ.id,
                chosen_option: selectedOption,
                is_correct: isCorrect
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.combo_milestone) {
                showComboMilestoneToast(data.combo_milestone);
            }
        })
        .catch(err => console.error(err));

        const hideResolution = isBossChallenge || currentQ.hide_resolution || currentQ.is_boss;

        // Atualizar estado visual de cada card de alternativa
        document.querySelectorAll('.quiz-card-aprova').forEach(card => {
            const cardOpt = card.dataset.option;
            card.classList.remove('selected');

            if (cardOpt === currentQ.correct_option.toLowerCase()) {
                card.classList.add('is-correct');
            } else if (cardOpt === selectedOption && !isCorrect) {
                card.classList.add('is-wrong');
            } else {
                card.classList.add('is-disabled');
            }
        });

        function diagnoseUserMistake(question, chosenLetter, correctLetter) {
            if (!chosenLetter || chosenLetter.toLowerCase() === correctLetter.toLowerCase()) return null;

            const chosenKey = 'option_' + chosenLetter.toLowerCase();
            const correctKey = 'option_' + correctLetter.toLowerCase();
            const chosenText = (question[chosenKey] || '').trim();
            const correctText = (question[correctKey] || '').trim();
            const explanation = question.explanation_text || '';
            const qText = question.question_text || '';

            let mistakeReason = '';
            let mistakeType = 'distractor';

            // 1. Procurar se a própria explicação cita a opção do aluno ou distratores específicos
            const optRegex = new RegExp(`(?:alternativa|opção|letra|item)\\s*${chosenLetter}\\b([^\\.\\n]*[\\.\\n])`, 'i');
            const optMatch = explanation.match(optRegex);
            if (optMatch && optMatch[0]) {
                const sentenceMatch = explanation.match(new RegExp(`[^.\\n]*\\b(?:alternativa|opção|letra|item)\\s*${chosenLetter}\\b[^.\\n]*[\\.]?`, 'i'));
                if (sentenceMatch) {
                    mistakeReason = sentenceMatch[0].trim();
                    mistakeType = 'direct_distractor';
                }
            }

            // 2. Análise matemática/quantitativa se ambas as alternativas envolverem números
            if (!mistakeReason) {
                const chosenNumMatch = chosenText.replace(',', '.').match(/[-+]?\d*\.?\d+/);
                const correctNumMatch = correctText.replace(',', '.').match(/[-+]?\d*\.?\d+/);

                if (chosenNumMatch && correctNumMatch) {
                    const chosenVal = parseFloat(chosenNumMatch[0]);
                    const correctVal = parseFloat(correctNumMatch[0]);

                    // Caso A: Soma Linear de Porcentagens
                    const percentMatches = [...qText.matchAll(/(\d+(?:,\d+)?)\s*%/g)];
                    if (percentMatches.length >= 2) {
                        const nums = percentMatches.map(m => {
                            const idx = m.index;
                            const prefix = qText.substring(Math.max(0, idx - 40), idx).toLowerCase();
                            const isNeg = /(desvaloriz|perda|queda|desconto|preju|redu)/.test(prefix);
                            const val = parseFloat(m[1].replace(',', '.'));
                            return isNeg ? -val : val;
                        });
                        const linearSum = nums.reduce((a, b) => a + b, 0);

                        if (Math.abs(chosenVal - linearSum) < 0.1 || (Math.abs(chosenVal - 15.0) < 0.1 && linearSum === 0)) {
                            const expr = nums.map((n, i) => (i > 0 && n >= 0 ? '+ ' : '') + n + '%').join(' ');
                            mistakeReason = `Você provavelmente somou e subtraiu as porcentagens de forma direta (<code>${expr} = ${linearSum.toFixed(1).replace('.', ',')}%</code>). Em aumentos e descontos sucessivos, cada taxa incide sobre o saldo já corrigido (efeito multiplicativo por fatores <code>(1 + i)</code>), e não por adição linear.`;
                            mistakeType = 'linear_sum';
                        }
                    }

                    // Caso B: Esqueceu de subtrair o principal (1,00 ou 100%)
                    if (!mistakeReason) {
                        if (Math.abs(chosenVal - (correctVal + 100)) < 1 || Math.abs(chosenVal - (correctVal / 100 + 1)) < 0.05) {
                            mistakeReason = `Você calculou o fator acumulado total, mas esqueceu de subtrair a base inicial (100% ou 1,00) para encontrar a taxa líquida final de rendimento.`;
                            mistakeType = 'calculation_slip';
                        }
                    }

                    // Caso C: Inversão de sinal ou operação oposta
                    if (!mistakeReason) {
                        if (Math.abs(chosenVal + correctVal) < 0.01 && chosenVal !== correctVal) {
                            mistakeReason = `Houve uma inversão de sinal (positivo/negativo). Atenção ao sentido das grandezas no enunciado (por exemplo, desaceleração vs aceleração ou perda vs ganho).`;
                            mistakeType = 'sign_error';
                        }
                    }

                    // Caso D: Deslize de cálculo próximo ao valor correto
                    if (!mistakeReason && Math.abs(chosenVal - correctVal) / Math.max(1, Math.abs(correctVal)) < 0.35) {
                        mistakeReason = `Você seguiu a linha de raciocínio correta da fórmula, mas cometeu uma pequena imprecisão aritmética nas multiplicações ou simplificações intermediárias.`;
                        mistakeType = 'calculation_slip';
                    }

                    // Caso E: Fator de 10 ou conversão de unidades
                    if (!mistakeReason) {
                        const ratio = chosenVal / (correctVal || 1);
                        if (Math.abs(ratio - 10) < 0.1 || Math.abs(ratio - 0.1) < 0.01 || Math.abs(ratio - 1000) < 1 || Math.abs(ratio - 0.001) < 0.0001) {
                            mistakeReason = `Atenção à conversão de unidades de medida (como metros para centímetros ou gramas para quilogramas), o que alterou a ordem de grandeza do resultado.`;
                            mistakeType = 'unit_conversion';
                        }
                    }
                }
            }

            // 3. Fallback inteligente para questões conceituais, humanas, biologia e ENEM
            if (!mistakeReason) {
                const isExamItem = explanation.includes('Gabarito Oficial:') || explanation.includes('Resolução Pedagógica:') || explanation.includes('distrator');
                if (isExamItem) {
                    mistakeReason = `A alternativa <strong>(${chosenLetter.toUpperCase()})</strong> é um distrator comum: ela aborda um elemento secundário ou uma interpretação parcial do texto-base, enquanto o comando da questão requer com precisão o que está sintetizado na alternativa correta <strong>(${correctLetter.toUpperCase()})</strong>.`;
                } else {
                    mistakeReason = `Ao optar pela alternativa <strong>(${chosenLetter.toUpperCase()})</strong>, você considerou uma afirmação que não atende às condições estabelecidas no problema. A alternativa correta <strong>(${correctLetter.toUpperCase()})</strong> é a única que satisfaz todos os critérios.`;
                }
            }

            return {
                chosenLetter: chosenLetter.toUpperCase(),
                chosenText: chosenText,
                correctLetter: correctLetter.toUpperCase(),
                correctText: correctText,
                reason: mistakeReason,
                type: mistakeType
            };
        }

        function formatExplanationDetailed(rawText, isSuccess, correctLetter, questionObj, chosenLetter) {
            if (!rawText) return '<span class="text-muted">Resolução não disponível para esta questão.</span>';

            // 1. Limpeza de quebras e resíduos
            let text = rawText
                .replace(/\\n/g, '\n')
                .replace(/\\\\n/g, '\n')
                .replace(/\r/g, '')
                .replace(/!\[.*?\]\(.*?\)/gi, '')
                .replace(/https?:\/\/[^\s\)\"]+/gi, '')
                .replace(/www\.[^\s\)\"]+/gi, '')
                .trim();

            // 2. Padronização de operadores matemáticos para símbolos amigáveis
            text = text
                .replace(/=>/g, ' ➔ ')
                .replace(/->/g, ' ➔ ')
                .replace(/\s\*\s/g, ' × ')
                .replace(/(\d+)\s*\*\s*(\d+)/g, '$1 × $2')
                .replace(/(\d+)\s*\/\s*(\d+)/g, '$1 ÷ $2')
                .replace(/sqrt\((.*?)\)/gi, '√($1)')
                .replace(/\bdelta\b/gi, 'Δ')
                .replace(/\bpi\b/gi, 'π');

            const pillClass = isSuccess ? 'success' : 'error';
            const pillIcon = isSuccess ? 'bi-check-circle-fill' : 'bi-lightbulb-fill';
            const pillText = isSuccess ? 'Resolução Passo a Passo' : `Como Chegar ao Resultado (Gabarito: ${correctLetter.toUpperCase()})`;

            let html = `
                <div class="exp-header-pill ${pillClass}">
                    <i class="bi ${pillIcon}"></i> ${pillText}
                </div>
            `;

            html += `<div class="exp-step-list">`;

            // SE FOI ERRO: Diagnóstico específico de onde o aluno errou com base na resposta dele
            if (!isSuccess && questionObj && chosenLetter) {
                const diag = diagnoseUserMistake(questionObj, chosenLetter, correctLetter);
                if (diag) {
                    html += `
                        <div class="exp-step-card exp-step-mistake">
                            <div class="exp-step-card-header">
                                <span class="exp-step-badge">
                                    <i class="bi bi-search"></i> Diagnóstico: Onde você errou
                                </span>
                                <span class="exp-step-badge-sub text-danger">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Sua escolha: Opção ${diag.chosenLetter}
                                </span>
                            </div>
                            <div class="exp-step-content">
                                <div class="exp-mistake-comparison">
                                    <span class="exp-mistake-tag user-pick">
                                        <i class="bi bi-x-circle-fill"></i> Você marcou: <strong>(${diag.chosenLetter}) ${diag.chosenText}</strong>
                                    </span>
                                    <span class="exp-mistake-tag correct-pick">
                                        <i class="bi bi-check-circle-fill"></i> Gabarito correto: <strong>(${diag.correctLetter}) ${diag.correctText}</strong>
                                    </span>
                                </div>
                                <div class="exp-mistake-explanation mt-2">
                                    ${diag.reason}
                                </div>
                            </div>
                        </div>
                    `;
                }
            }

            // 3. Estruturação especial para itens do ENEM (com Gabarito Oficial e Resolução Pedagógica)
            if (text.includes('Gabarito Oficial:') && text.includes('Resolução Pedagógica:')) {
                const parts = text.split('Resolução Pedagógica:');
                const gabHeader = parts[0].replace('Gabarito Oficial:', '').trim();
                const resBody = parts[1] ? parts[1].trim() : '';

                html += `
                    <div class="exp-step-card exp-step-official">
                        <div class="exp-step-card-header">
                            <span class="exp-step-badge"><i class="bi bi-award-fill"></i> Gabarito Oficial</span>
                        </div>
                        <div class="exp-step-content">${gabHeader}</div>
                    </div>
                `;

                const subSentences = resBody
                    .split(/(?<=[0-9a-zA-Z\.\)])\.\s+(?=[A-Z0-9А-Я]|Logo|Portanto|As demais)/)
                    .map(s => s.trim())
                    .filter(Boolean);

                let sNum = 1;
                subSentences.forEach((sentence, sIdx) => {
                    const isLast = (sIdx === subSentences.length - 1 && subSentences.length > 1);
                    const isConc = isLast || /(portanto|logo|conclusão|as demais opções)/i.test(sentence);
                    const cardClass = isConc ? 'exp-step-conclusion' : 'exp-step-concept';
                    const badgeIcon = isConc ? '🎯' : '💡';
                    const badgeTitle = isConc ? 'Conclusão & Gabarito' : `Etapa ${sNum}: Análise Pedagógica`;
                    if (!isConc) sNum++;

                    const cleanSentence = sentence.endsWith('.') ? sentence : sentence + '.';
                    html += `
                        <div class="exp-step-card ${cardClass}">
                            <div class="exp-step-card-header">
                                <span class="exp-step-badge">${badgeIcon} ${badgeTitle}</span>
                            </div>
                            <div class="exp-step-content">${cleanSentence}</div>
                        </div>
                    `;
                });

                html += `</div>`;
                return html;
            }

            // 4. Estruturação modular com quebra inteligente de etapas
            let lines = [];
            const rawLines = text.split('\n').map(l => l.trim()).filter(Boolean);
            for (const rl of rawLines) {
                const sub = rl.split(/(?<=[0-9a-zA-Z\.\)])\.\s+(?=[A-Z0-9А-Я]|Logo|Portanto|Subtraindo|Assim|Aplicando|Substituindo|Multiplicando|Temos que)/);
                for (const s of sub) {
                    const clean = s.trim();
                    if (clean) lines.push(clean.endsWith('.') ? clean : clean + '.');
                }
            }

            let stepNum = 1;
            lines.forEach((line, idx) => {
                const isLast = (idx === lines.length - 1 && lines.length > 1);
                const isConclusion = isLast || /(portanto|logo|ou seja|resultado|resposta|conclusão|ganho líquido|valor final)/i.test(line);

                if (isConclusion) {
                    html += `
                        <div class="exp-step-card exp-step-conclusion">
                            <div class="exp-step-card-header">
                                <span class="exp-step-badge">🎯 Conclusão & Resultado Final</span>
                            </div>
                            <div class="exp-step-content">${line}</div>
                        </div>
                    `;
                } else {
                    const hasMath = /([=+\/×÷%><➔]|\d+\s*-\s*\d+)/.test(line);
                    const cardClass = hasMath ? 'exp-step-calc' : 'exp-step-concept';
                    const icon = hasMath ? '🧮' : '💡';
                    const typeTitle = hasMath ? 'Cálculo & Desenvolvimento' : 'Fundamentação Teórica';

                    html += `
                        <div class="exp-step-card ${cardClass}">
                            <div class="exp-step-card-header">
                                <span class="exp-step-badge">${icon} Etapa ${stepNum}: ${typeTitle}</span>
                            </div>
                            <div class="exp-step-content">${line}</div>
                        </div>
                    `;
                    stepNum++;
                }
            });
            html += `</div>`;

            return html;
        }

        if (isCorrect) {
            if (typeof sounds !== 'undefined') sounds.playCorrect();
            correctAnswersCount++;
            feedbackDrawer.className = 'feedback-drawer show success';
            const errClearedBadge = isErrorsMode
                ? `<span class="badge bg-success text-white rounded-pill ms-2" style="font-size: 11px;"><i class="bi bi-check2-all me-1"></i>Saiu do Caderno de Erros!</span>`
                : '';
            feedbackTitle.innerHTML = `<div class="d-flex align-items-center flex-wrap gap-2"><i class="bi bi-check-circle-fill fs-2 text-success"></i><span class="text-success fw-bold font-outfit fs-4">Excelente! Resposta Correta!</span>${errClearedBadge}</div>`;

            if (hideResolution) {
                explanationBox.innerHTML = `<em class="text-muted"><i class="bi bi-shield-lock-fill text-danger me-1"></i> Desafio Boss: A resolução detalhada fica oculta para manter o desafio!</em>`;
            } else {
                explanationBox.innerHTML = formatExplanationDetailed(currentQ.explanation_text, true, currentQ.correct_option, currentQ, selectedOption);
            }
        } else {
            if (typeof sounds !== 'undefined') sounds.playError();
            feedbackDrawer.className = 'feedback-drawer show error';
            const errReturnBadge = isErrorsMode
                ? `<span class="badge bg-danger text-white rounded-pill ms-2" style="font-size: 11px;"><i class="bi bi-arrow-repeat me-1"></i>Voltou para o Caderno de Erros</span>`
                : '';
            feedbackTitle.innerHTML = `<div class="d-flex align-items-center flex-wrap gap-2"><i class="bi bi-x-circle-fill fs-2 text-danger"></i><span class="text-danger fw-bold font-outfit fs-4">Resposta Incorreta (Gabarito: Opção ${currentQ.correct_option.toUpperCase()})</span>${errReturnBadge}</div>`;

            if (hideResolution) {
                explanationBox.innerHTML = `<em class="text-muted"><i class="bi bi-shield-lock-fill text-danger me-1"></i> Desafio Boss: A resolução detalhada fica oculta para manter o desafio!</em>`;
            } else {
                explanationBox.innerHTML = formatExplanationDetailed(currentQ.explanation_text, false, currentQ.correct_option, currentQ, selectedOption);
            }
        }
    }

    if (btnCheck) btnCheck.addEventListener('click', checkAnswer);

    if (btnContinue) {
        btnContinue.addEventListener('click', () => {
            if (feedbackDrawer) {
                feedbackDrawer.classList.remove('show', 'success', 'error');
            }
            currentIndex++;
            loadQuestion(currentIndex);
        });
    }

    // ==========================================================================
    // 5. CONCLUSÃO DA LIÇÃO COM RECOMPENSAS & LEVEL UP
    // ==========================================================================
    async function finishLesson() {
        const scorePercent = Math.round((correctAnswersCount / questions.length) * 100);

        if (feedbackDrawer) {
            feedbackDrawer.classList.remove('show', 'success', 'error');
            feedbackDrawer.style.display = 'none';
        }
        const footer = document.querySelector('.lesson-footer');
        if (footer) {
            footer.style.display = 'none';
        }

        // Garante que a última resposta já foi persistida antes de consultar o saldo do Caderno de Erros
        if (lastSaveAnswerPromise) {
            try { await lastSaveAnswerPromise; } catch (e) {}
        }

        fetch('api/submit_lesson.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                lesson_id: lessonId,
                stage: lessonStage,
                score_percent: scorePercent,
                mode: lessonMode,
                subject: window.SUBJECT_SLUG || '',
                resolved_count: correctAnswersCount,
                total_reviewed: questions.length
            })
        })
        .then(res => res.json())
        .then(res => {
            const body = document.getElementById('quizScreen');
            const passed = (res.passed !== undefined) ? res.passed : (scorePercent >= (lessonMode === 'skip_ahead' ? 70 : 60));
            const redirectUrl = window.SUBJECT_SLUG ? ('dashboard.php?subject=' + encodeURIComponent(window.SUBJECT_SLUG)) : 'dashboard.php';
            const consecutiveStreak = res.consecutive_streak !== undefined ? res.consecutive_streak : maxStreakInSession;
            const isLastStage = (lessonStage >= 4);
            const isSkipMode = (lessonMode === 'skip_ahead' || res.is_skip_ahead);

            // Tempo total gasto na lição
            const elapsedSecs = lessonStartTime ? Math.max(1, Math.round((Date.now() - lessonStartTime) / 1000)) : 0;
            const formattedTime = formatLessonDuration(elapsedSecs);

            // TELA FINAL DEDICADA DO CADERNO DE ERROS POR TRILHA
            if (isErrorsMode || res.is_errors_review) {
                const remaining = (res.remaining_errors_count !== undefined)
                    ? Number(res.remaining_errors_count)
                    : Math.max(0, questions.length - correctAnswersCount);
                const subjectName = res.subject_name || (lessonDataCache && lessonDataCache.subject_name) || window.SUBJECT_NAME || 'Trilha';
                const subjectSlug = res.subject_slug || window.SUBJECT_SLUG || 'matematica';
                const retryErrorsUrl = `lesson.php?mode=errors&subject=${encodeURIComponent(subjectSlug)}&skip_theory=1`;
                const allCleared = (remaining === 0);

                if (allCleared) {
                    if (typeof sounds !== 'undefined') sounds.playComplete();
                } else if (correctAnswersCount > 0) {
                    if (typeof sounds !== 'undefined') sounds.playComplete();
                } else {
                    if (typeof sounds !== 'undefined') sounds.playError();
                }

                const errMascotImg = allCleared
                    ? 'assets/img/mascote_comemorando.png'
                    : (correctAnswersCount > 0 ? 'assets/img/mascote_positivo.png' : 'assets/img/mascote_emburrado.png');

                let errLevelUpHtml = '';
                if (res.leveled_up) {
                    errLevelUpHtml = `
                        <div class="alert alert-warning border-warning shadow-sm rounded-4 py-3 mb-4 text-center">
                            <i class="bi bi-stars text-warning fs-3 d-block mb-1"></i>
                            <h4 class="fw-bold text-dark mb-0 font-outfit">SUBIU DE NÍVEL!</h4>
                            <span class="badge bg-warning text-dark font-monospace mt-1 px-3 py-1 fs-6">NÍVEL ${res.level} CONQUISTADO</span>
                        </div>
                    `;
                }

                body.innerHTML = `
                    ${errLevelUpHtml}
                    <div class="card card-aprova text-center p-4 p-md-5 my-3 shadow-lg border-2 ${allCleared ? 'border-emerald-200' : 'border-rose-200'}">
                        <div class="mb-3 d-flex justify-content-center">
                            <img src="${errMascotImg}" alt="Mascote HipoGabarito" class="img-fluid drop-shadow" style="width: 140px; height: 140px; object-fit: contain;">
                        </div>
                        <div class="mb-2">
                            <span class="badge ${allCleared ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger'} fw-bold px-3 py-1.5 fs-6 rounded-pill">
                                <i class="bi ${allCleared ? 'bi-check-circle-fill' : 'bi-journal-x'} me-1"></i>
                                ${allCleared ? `CADERNO DE ${escapeHtml(subjectName.toUpperCase())} ZERADO!` : `REVISÃO CONCLUÍDA • ${remaining} ${remaining === 1 ? 'VOLTOU' : 'VOLTARAM'} AO CADERNO`}
                            </span>
                        </div>
                        <h3 class="fw-bold font-outfit text-dark mb-1">
                            ${allCleared ? 'Parabéns! Todos os erros foram dominados!' : 'Rodada do Caderno de Erros finalizada!'}
                        </h3>
                        <p class="text-secondary small mb-4">
                            ${allCleared
                                ? `Você acertou todas as questões pendentes da trilha de <strong>${escapeHtml(subjectName)}</strong> e zerou o seu Caderno de Erros!`
                                : `Você dominou <strong>${correctAnswersCount}</strong> ${correctAnswersCount === 1 ? 'questão' : 'questões'} (removidas do caderno). As <strong>${remaining}</strong> que você continuou errando voltaram para o Caderno de Erros de <strong>${escapeHtml(subjectName)}</strong>.`}
                        </p>

                        <div class="row g-2 g-sm-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-emerald-50 border-2 border-emerald-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-emerald-700 font-outfit fw-bold text-xs uppercase"><i class="bi bi-check-circle-fill me-1"></i>Dominadas</span>
                                    <span class="fs-4 fw-extrabold text-emerald-600 font-outfit">${correctAnswersCount}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Saíram do caderno</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-rose-50 border-2 border-rose-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-danger font-outfit fw-bold text-xs uppercase"><i class="bi bi-arrow-repeat me-1"></i>Pendentes</span>
                                    <span class="fs-4 fw-extrabold text-danger font-outfit">${remaining}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Voltaram ao caderno</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-indigo-50 border-2 border-indigo-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-indigo-600 font-outfit fw-bold text-xs uppercase"><i class="bi bi-lightning-charge-fill me-1"></i>XP Ganho</span>
                                    <span class="fs-4 fw-extrabold text-indigo-700 font-outfit">+${res.xp_gained || 0}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Revisão de erros</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-sky-50 border-2 border-sky-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-sky-700 font-outfit fw-bold text-xs uppercase"><i class="bi bi-stopwatch-fill me-1"></i>Tempo</span>
                                    <span class="fs-4 fw-extrabold text-sky-700 font-outfit">${formattedTime}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Duração da sessão</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
                            ${!allCleared ? `
                                <button type="button" onclick="window.location.href='${retryErrorsUrl}'" class="btn btn-aprova-primary py-3 fw-bold flex-fill fs-6 shadow">
                                    <i class="bi bi-arrow-repeat me-1"></i> Refazer ${remaining === 1 ? 'a 1 que voltou' : `as ${remaining} que voltaram`}
                                </button>
                                <button type="button" onclick="window.location.href='${redirectUrl}'" class="btn btn-light border py-3 fw-bold flex-fill fs-6 text-secondary">
                                    <i class="bi bi-map me-1"></i> Voltar à Trilha
                                </button>
                            ` : `
                                <button type="button" onclick="window.location.href='${redirectUrl}'" class="btn btn-aprova-primary py-3 fw-bold w-100 fs-6 shadow">
                                    <i class="bi bi-map me-1"></i> CONCLUIR & VOLTAR À TRILHA
                                </button>
                            `}
                        </div>
                    </div>
                `;
                return;
            }

            // Mascote Dinâmico conforme scorePercent e aprovação
            let mascotImg = 'assets/img/mascote_positivo.png';
            let mascotAlt = 'Mascote HipoGabarito';
            if (scorePercent >= 90) {
                mascotImg = 'assets/img/mascote_comemorando.png';
                mascotAlt = 'Mascote Comemorando';
            } else if (passed) {
                mascotImg = 'assets/img/mascote_positivo.png';
                mascotAlt = 'Mascote Joinha Positivo';
            } else if (scorePercent > 30) {
                mascotImg = 'assets/img/mascote_emburrado.png';
                mascotAlt = 'Mascote Emburrado Quase Passou';
            } else {
                mascotImg = 'assets/img/mascote_fogo.png';
                mascotAlt = 'Mascote Muito Pistola Fogo';
            }

            if (passed) {
                if (typeof sounds !== 'undefined') sounds.playComplete();
            } else {
                if (typeof sounds !== 'undefined') sounds.playError();
            }

            let levelUpHtml = '';
            if (passed && res.leveled_up) {
                levelUpHtml = `
                    <div class="alert alert-warning border-warning shadow-sm rounded-4 py-3 mb-4 text-center">
                        <i class="bi bi-stars text-warning fs-3 d-block mb-1"></i>
                        <h4 class="fw-bold text-dark mb-0 font-outfit">SUBIU DE NÍVEL!</h4>
                        <span class="badge bg-warning text-dark font-monospace mt-1 px-3 py-1 fs-6">NÍVEL ${res.level} CONQUISTADO</span>
                    </div>
                `;
            }

            if (passed) {
                // TELA DE VITÓRIA / APROVADO NA ETAPA
                const nextStageNum = Math.min(4, lessonStage + 1);
                const nextStageUrl = `lesson.php?id=${lessonId}&stage=${nextStageNum}&skip_theory=1`;

                const winTitle = isSkipMode 
                    ? '⚡ Salto Quântico Conquistado!' 
                    : (isLastStage ? '🎉 Lição 100% Dominada!' : `Etapa ${lessonStage} Concluída com Sucesso!`);

                const winBadgeText = isSkipMode
                    ? `⚡ SIMULADO CUMULATIVO GABARITADO (${res.unlocked_previous_count || 1} LIÇÕES PULADAS)`
                    : `ETAPA ${lessonStage} DE 4 SUPERADA!`;

                const winDesc = isSkipMode
                    ? `Parabéns! Você provou domínio completo em todos os conteúdos acumulados e desbloqueou todas as lições até aqui com <strong>+${res.xp_gained} XP</strong>!`
                    : (isLastStage ? 'Você completou todas as 4 etapas deste conteúdo e conquistou maestria máxima!' : `Você atingiu a pontuação mínima e liberou a <strong>Etapa ${nextStageNum} de 4</strong>!`);

                body.innerHTML = `
                    ${levelUpHtml}
                    <div class="card card-aprova text-center p-4 p-md-5 my-3 shadow-lg border-2 ${isSkipMode ? 'border-amber-300' : 'border-emerald-200'}">
                        <!-- MASCOTE DINÂMICO HIPOGABARITO -->
                        <div class="mb-3 d-flex justify-content-center">
                            <div class="position-relative d-inline-block">
                                <img src="${mascotImg}" alt="${mascotAlt}" class="img-fluid drop-shadow" style="width: 140px; height: 140px; object-fit: contain; animation: bounceIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                            </div>
                        </div>
                        <div class="mb-2">
                            <span class="badge ${isSkipMode ? 'bg-warning-subtle text-warning border border-warning' : 'bg-success-subtle text-success border border-success'} fw-bold px-3 py-1.5 fs-6 rounded-pill">
                                <i class="bi bi-check-circle-fill me-1"></i> ${winBadgeText}
                            </span>
                        </div>
                        <h3 class="fw-bold font-outfit text-dark mb-1">${winTitle}</h3>
                        <p class="text-secondary small mb-4">${winDesc}</p>

                        <!-- PAINEL 4 MÉTRICAS SOLICITADAS: XP, COMBO TOTAL, TEMPO E ACERTOS -->
                        <div class="row g-2 g-sm-3 mb-4">
                            <!-- 1. XP GANHO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-indigo-50 border-2 border-indigo-200 rounded-3 text-center shadow-xs h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-indigo-600 font-outfit fw-bold text-xs uppercase"><i class="bi bi-lightning-charge-fill me-1"></i>XP Ganho</span>
                                    <span class="fs-4 fw-extrabold text-indigo-700 font-outfit">+${res.xp_gained}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Total recebido</span>
                                </div>
                            </div>
                            <!-- 2. SEQUÊNCIA DE ACERTOS TOTAL (COMBO GERAL) -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-amber-50 border-2 border-amber-300 rounded-3 text-center shadow-xs h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-amber-800 font-outfit fw-bold text-xs uppercase"><i class="bi bi-fire me-1 text-danger"></i>Combo Total</span>
                                    <span class="fs-4 fw-extrabold text-amber-600 font-outfit">${consecutiveStreak}x 🔥</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Acertos consecutivos</span>
                                </div>
                            </div>
                            <!-- 3. TEMPO GASTO NA LIÇÃO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-sky-50 border-2 border-sky-200 rounded-3 text-center shadow-xs h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-sky-700 font-outfit fw-bold text-xs uppercase"><i class="bi bi-stopwatch-fill me-1 text-sky-500"></i>Tempo</span>
                                    <span class="fs-4 fw-extrabold text-sky-700 font-outfit">${formattedTime}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Duração da sessão</span>
                                </div>
                            </div>
                            <!-- 4. TAXA DE ACERTO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-emerald-50 border-2 border-emerald-200 rounded-3 text-center shadow-xs h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-emerald-700 font-outfit fw-bold text-xs uppercase"><i class="bi bi-check-circle-fill me-1 text-emerald-500"></i>Acertos</span>
                                    <span class="fs-4 fw-extrabold text-emerald-600 font-outfit">${scorePercent}%</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">${correctAnswersCount} de ${questions.length} certas</span>
                                </div>
                            </div>
                        </div>

                        <!-- BARRA DE ETAPAS DA LIÇÃO (1 A 4) -->
                        <div class="p-3 bg-light rounded-4 border mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold font-outfit small text-secondary">${isSkipMode ? 'Modo de Trilha:' : 'Progresso na Lição:'}</span>
                                <span class="badge bg-indigo-100 text-indigo-700 font-outfit fw-bold">${isSkipMode ? 'Simulado Concluído 🚀' : `${lessonStage} / 4 Concluídas`}</span>
                            </div>
                            <div class="d-flex gap-2">
                                <div class="flex-fill rounded-pill" style="height: 8px; background-color: #10b981;"></div>
                                <div class="flex-fill rounded-pill" style="height: 8px; background-color: #10b981;"></div>
                                <div class="flex-fill rounded-pill" style="height: 8px; background-color: #10b981;"></div>
                                <div class="flex-fill rounded-pill" style="height: 8px; background-color: #10b981;"></div>
                            </div>
                        </div>

                        <!-- OFENSIVA DIÁRIA -->
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded-3 border mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-fire text-warning fs-4"></i>
                                <span class="fw-bold font-outfit text-dark">Ofensiva de Dias Consecutivos</span>
                            </div>
                            <span class="badge bg-warning text-dark font-monospace px-3 py-1.5 fs-6">${res.streak_days} DIAS</span>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
                            ${!isLastStage ? `
                                <button type="button" onclick="window.location.href='${nextStageUrl}'" class="btn btn-aprova-primary py-3 fw-bold flex-fill fs-6 shadow">
                                    IR PARA ETAPA ${nextStageNum} <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                                <button type="button" onclick="window.location.href='${redirectUrl}'" class="btn btn-light border py-3 fw-bold flex-fill fs-6 text-secondary">
                                    Voltar à Trilha
                                </button>
                            ` : `
                                <button type="button" onclick="window.location.href='${redirectUrl}'" class="btn btn-aprova-primary py-3 fw-bold w-100 fs-6 shadow">
                                    CONCLUIR & VOLTAR À TRILHA
                                </button>
                            `}
                        </div>
                    </div>
                `;
            } else {
                // TELA DE DERROTA / REPROVADO (< 60%) COM MASCOTE E AS 4 MÉTRICAS
                const failTitle = scorePercent <= 30 ? 'Eita! Foi uma lição difícil...' : 'Quase lá! Vamos tentar de novo?';
                const failBadge = scorePercent <= 30 ? 'PRECISA REVISAR COM ATENÇÃO' : `QUASE PASSOU (${scorePercent}%)`;

                body.innerHTML = `
                    <div class="card card-aprova text-center p-4 p-md-5 my-3 shadow-lg border-2 border-rose-200">
                        <!-- MASCOTE DINÂMICO HIPOGABARITO -->
                        <div class="mb-3 d-flex justify-content-center">
                            <div class="position-relative d-inline-block">
                                <img src="${mascotImg}" alt="${mascotAlt}" class="img-fluid drop-shadow" style="width: 140px; height: 140px; object-fit: contain; animation: shakeX 0.7s cubic-bezier(0.36, 0.07, 0.19, 0.97);">
                            </div>
                        </div>
                        <div class="mb-2">
                            <span class="badge bg-danger-subtle text-danger border border-danger fw-bold px-3 py-1.5 fs-6 rounded-pill">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> ${failBadge}
                            </span>
                        </div>
                        <h3 class="fw-bold font-outfit text-dark mb-1">${failTitle}</h3>
                        <p class="text-secondary small mb-4">Você acertou <strong>${correctAnswersCount} de ${questions.length}</strong> questões (${scorePercent}%). Para avançar para a próxima etapa, é preciso atingir pelo menos <strong>60%</strong>.</p>

                        <!-- 4 MÉTRICAS DE DESEMPENHO -->
                        <div class="row g-2 g-sm-3 mb-4">
                            <!-- 1. XP GANHO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-light border rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-muted font-outfit fw-bold text-xs uppercase"><i class="bi bi-lightning-charge me-1"></i>XP Ganho</span>
                                    <span class="fs-4 fw-bold text-secondary font-outfit">+0</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Sem nota mínima</span>
                                </div>
                            </div>
                            <!-- 2. SEQUÊNCIA DE ACERTOS TOTAL (COMBO GERAL) -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-amber-50 border border-amber-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-amber-800 font-outfit fw-bold text-xs uppercase"><i class="bi bi-fire me-1 text-danger"></i>Combo Total</span>
                                    <span class="fs-4 fw-extrabold text-amber-600 font-outfit">${consecutiveStreak}x 🔥</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Acertos consecutivos</span>
                                </div>
                            </div>
                            <!-- 3. TEMPO GASTO NA LIÇÃO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-sky-50 border border-sky-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-sky-700 font-outfit fw-bold text-xs uppercase"><i class="bi bi-stopwatch-fill me-1 text-sky-500"></i>Tempo</span>
                                    <span class="fs-4 fw-extrabold text-sky-700 font-outfit">${formattedTime}</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">Duração da sessão</span>
                                </div>
                            </div>
                            <!-- 4. TAXA DE ACERTO -->
                            <div class="col-6 col-md-3">
                                <div class="p-3 bg-rose-50 border border-rose-200 rounded-3 text-center h-100 d-flex flex-column justify-content-center">
                                    <span class="d-block text-danger font-outfit fw-bold text-xs uppercase"><i class="bi bi-graph-down-arrow me-1 text-danger"></i>Acertos</span>
                                    <span class="fs-4 fw-extrabold text-danger font-outfit">${scorePercent}%</span>
                                    <span class="d-block text-muted" style="font-size: 10px;">${correctAnswersCount} de ${questions.length} certas</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <button type="button" onclick="window.location.reload()" class="btn btn-aprova-primary py-3 fw-bold flex-fill fs-6 shadow">
                                <i class="bi bi-arrow-clockwise me-1"></i> Tentar Esta Etapa Novamente
                            </button>
                            <button type="button" onclick="window.location.href='${redirectUrl}'" class="btn btn-light border py-3 fw-bold flex-fill fs-6 text-secondary">
                                <i class="bi bi-map me-1"></i> Voltar à Trilha
                            </button>
                        </div>
                    </div>
                `;
            }
        })
        .catch(err => {
            console.error('Erro ao enviar progresso:', err);
            const redirectUrl = window.SUBJECT_SLUG ? ('dashboard.php?subject=' + encodeURIComponent(window.SUBJECT_SLUG)) : 'dashboard.php';
            window.location.href = redirectUrl;
        });
    }
});

/**
 * Toast de Conquista / Combo de Acertos Consecutivos (Mural)
 */
function showComboMilestoneToast(milestone) {
    let container = document.getElementById('comboToastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'comboToastContainer';
        container.className = 'fixed top-6 right-6 z-[9999] pointer-events-none flex flex-col gap-2 max-w-sm';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto bg-slate-900/95 text-white p-4 rounded-2xl border-2 border-amber-400 shadow-[0_8px_20px_rgba(0,0,0,0.3)] backdrop-blur-md transform translate-y-[-20px] opacity-0 transition-all duration-300 flex items-center gap-3.5';
    toast.innerHTML = `
        <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-amber-500 to-yellow-300 text-slate-900 flex items-center justify-center text-2xl font-black shrink-0 shadow-md animate-bounce">
            🎯
        </div>
        <div>
            <div class="flex items-center gap-1.5 mb-0.5">
                <span class="text-[10px] font-black uppercase tracking-wider bg-amber-400/20 text-amber-300 px-2 py-0.5 rounded-full border border-amber-400/30">Mural de Conquistas</span>
                <span class="text-xs text-amber-400 font-extrabold">+${milestone.xp_bonus || 100} XP</span>
            </div>
            <h4 class="font-outfit font-black text-sm text-white leading-tight mb-0.5">${milestone.title || 'Sequência Incrível!'}</h4>
            <p class="text-xs text-slate-300 font-medium leading-snug mb-0">${milestone.description || 'Publicado no mural para seus amigos!'}</p>
        </div>
    `;

    container.appendChild(toast);

    // Animar entrada
    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-[-20px]', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    });

    // Auto-remover após 4.5s
    setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('translate-y-[-20px]', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 4500);
}
