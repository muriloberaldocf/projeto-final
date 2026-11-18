/**
 * HIPOGABARITO — PARSER DE TEORIA EDUCACIONAL
 * Converte resumos em Markdown + LaTeX inline para Cards Modulares de Alto Destaque 3D.
 */

function parseTheoryCardsToHTML(rawText, lessonData = {}) {
    if (!rawText || !rawText.trim()) {
        return `
            <div class="theory-card card-definition">
                <div class="theory-card-header">
                    <div class="theory-card-icon"><i class="bi bi-book-half"></i></div>
                    <h4 class="theory-card-title">Resumo Teórico do Conteúdo</h4>
                </div>
                <div class="theory-card-body">
                    Revise os conceitos essenciais desta etapa antes de resolver os exercícios práticos.
                </div>
            </div>
        `;
    }

    // Normalizar quebras de linha
    let text = rawText.replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();

    // Remover título inicial caso comece com emoji + **Título** (já exibido no Hero)
    text = text.replace(/^[\u{1F300}-\u{1FAFF}\u2600-\u27BF\uFE0F?\s]*\*\*[^*\n]+\*\*\s*\n+/u, '');

    // Regex Unicode-safe para cabeçalhos de seção: [emoji opcional] **Título:** [conteúdo inline opcional]
    const headerRegex = /^[\u{1F300}-\u{1FAFF}\u2600-\u27BF\uFE0F?\s]*\*\*([^*]+?)\*\*\s*(.*)$/u;

    const sections = [];
    const lines = text.split('\n');
    let currentSection = null;

    lines.forEach(line => {
        const trimmed = line.trim();
        if (!trimmed) {
            if (currentSection && currentSection.content.length > 0) {
                currentSection.content.push('');
            }
            return;
        }

        const match = trimmed.match(headerRegex);
        if (match) {
            const titleCandidate = match[1].trim();
            const trailingText = (match[2] || '').trim();

            // Garantir que é um cabeçalho de seção (termina com :/? ou é uma palavra-chave de card)
            const lowerTitle = titleCandidate.toLowerCase();
            const looksLikeSection = /[:?]$/.test(titleCandidate)
                || /^(o que é|definição|conceitos?|fórmulas?|exemplo|pegadinhas?|dica|atenção|resumo)/i.test(lowerTitle);

            if (looksLikeSection) {
                if (currentSection) {
                    sections.push(currentSection);
                }
                currentSection = {
                    rawHeader: titleCandidate,
                    content: []
                };
                if (trailingText) {
                    currentSection.content.push(trailingText);
                }
                return;
            }
        }

        if (!currentSection) {
            currentSection = {
                rawHeader: 'O que é?',
                content: []
            };
        }
        currentSection.content.push(trimmed);
    });

    if (currentSection) {
        sections.push(currentSection);
    }

    if (sections.length === 0) {
        return `
            <div class="theory-card card-definition">
                <div class="theory-card-body">
                    ${formatParagraphs(text)}
                </div>
            </div>
        `;
    }

    let html = '';

    sections.forEach(sec => {
        const headerText = sec.rawHeader.replace(/[*]/g, '').trim();
        const lowerHeader = headerText.toLowerCase();
        const bodyContent = sec.content.join('\n').trim();

        if (!bodyContent && !headerText) return;

        // 1. Tipo: O que é? / Definição
        if (lowerHeader.includes('o que é') || lowerHeader.includes('definição') || lowerHeader.includes('conceito inicial')) {
            html += `
                <div class="theory-card card-definition">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-book-half"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'O que é?')}</h4>
                    </div>
                    <div class="theory-card-body">
                        ${formatParagraphs(bodyContent)}
                    </div>
                </div>
            `;
        }
        // 2. Tipo: Conceitos Fundamentais / Pilares
        else if (lowerHeader.includes('conceito') || lowerHeader.includes('pilares') || lowerHeader.includes('fundamento') || lowerHeader.includes('organela')) {
            html += `
                <div class="theory-card card-concepts">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-lightbulb-fill"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'Conceitos Fundamentais')}</h4>
                    </div>
                    <div class="theory-card-body">
                        ${formatBulletList(bodyContent)}
                    </div>
                </div>
            `;
        }
        // 3. Tipo: Fórmulas / Operações / Passo a Passo / Tabela
        else if (lowerHeader.includes('fórmula') || lowerHeader.includes('passo a passo') || lowerHeader.includes('operaç') || lowerHeader.includes('tabela')) {
            html += `
                <div class="theory-card card-formulas">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-calculator-fill"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'Fórmulas & Procedimentos')}</h4>
                    </div>
                    <div class="theory-card-body">
                        ${formatFormulaList(bodyContent)}
                    </div>
                </div>
            `;
        }
        // 4. Tipo: Exemplo Prático Resolvido (Estruturado Passo a Passo)
        else if (lowerHeader.includes('exemplo') || lowerHeader.includes('exercício resolvido') || lowerHeader.includes('na prática')) {
            html += `
                <div class="theory-card card-example">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-pencil-square"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'Exemplo Prático Resolvido')}</h4>
                    </div>
                    <div class="theory-card-body">
                        <div class="theory-example-content">
                            ${formatExampleSteps(bodyContent)}
                        </div>
                    </div>
                </div>
            `;
        }
        // 5. Tipo: Pegadinhas Comuns no Vestibular
        else if (lowerHeader.includes('pegadinha') || lowerHeader.includes('armadilha') || lowerHeader.includes('atenção') || lowerHeader.includes('cuidado')) {
            html += `
                <div class="theory-card card-traps">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'Pegadinhas Comuns no Vestibular')}</h4>
                    </div>
                    <div class="theory-card-body">
                        ${formatTrapList(bodyContent)}
                    </div>
                </div>
            `;
        }
        // 6. Tipo: Dica de Ouro
        else if (lowerHeader.includes('dica de ouro') || lowerHeader.includes('dica') || lowerHeader.includes('macete')) {
            html += `
                <div class="theory-card card-golden">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-stars"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText || 'Dica de Ouro do Especialista')}</h4>
                    </div>
                    <div class="theory-card-body">
                        <div class="theory-golden-content">
                            ${formatInlineMarkdown(bodyContent)}
                        </div>
                    </div>
                </div>
            `;
        }
        // 7. Genérico / Outros Tópicos
        else {
            html += `
                <div class="theory-card">
                    <div class="theory-card-header">
                        <div class="theory-card-icon"><i class="bi bi-bookmark-star-fill"></i></div>
                        <h4 class="theory-card-title">${escapeHtml(headerText)}</h4>
                    </div>
                    <div class="theory-card-body">
                        ${formatParagraphs(bodyContent)}
                    </div>
                </div>
            `;
        }
    });

    return html;
}

// Helpers de Formatação
function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/**
 * Converte expressões LaTeX inline ($1s^2$, $Fe^{2+}$, $H_2O$, \rightarrow, \frac{a}{b}, etc.)
 * em HTML legível sem precisar carregar motor externo.
 */
function renderInlineLatex(expr) {
    let clean = escapeHtml(expr.trim());

    // Símbolos matemáticos e químicos comuns
    const replacements = [
        [/\\rightarrow|\\to/g, '→'],
        [/\\leftarrow/g, '←'],
        [/\\rightleftharpoons|\\leftrightarrow/g, '⇌'],
        [/\\times|\\cdot/g, '·'],
        [/\\div/g, '÷'],
        [/\\pm/g, '±'],
        [/\\leq|\\le/g, '≤'],
        [/\\geq|\\ge/g, '≥'],
        [/\\neq/g, '≠'],
        [/\\approx/g, '≈'],
        [/\\Delta/g, 'Δ'],
        [/\\alpha/g, 'α'],
        [/\\beta/g, 'β'],
        [/\\gamma/g, 'γ'],
        [/\\pi/g, 'π'],
        [/\\Omega/g, 'Ω'],
        [/\\lambda/g, 'λ'],
        [/\\mu/g, 'μ'],
        [/\\sqrt\{([^}]+)\}/g, '√($1)'],
        [/\\frac\{([^}]+)\}\{([^}]+)\}/g, '($1)/($2)'],
        [/\\text\{([^}]+)\}/g, '$1']
    ];

    replacements.forEach(([regex, sub]) => {
        clean = clean.replace(regex, sub);
    });

    // Sobrescritos e subscritos: ^{...}, ^x, _{...}, _x
    clean = clean
        .replace(/\^\{([^}]+)\}/g, '<sup>$1</sup>')
        .replace(/\^([A-Za-z0-9+\-]+)/g, '<sup>$1</sup>')
        .replace(/_\{([^}]+)\}/g, '<sub>$1</sub>')
        .replace(/_([A-Za-z0-9+\-]+)/g, '<sub>$1</sub>');

    return `<span class="theory-math-chip">${clean}</span>`;
}

function formatInlineMarkdown(text) {
    if (!text) return '';

    // Proteger moeda brasileira (R$) para não colidir com delimitadores LaTeX ($...$)
    let protectedText = text.replace(/R\$/g, '@@BRL@@');

    // Extrair expressões $...$ antes de processar *itálico* para não colidir
    const mathTokens = [];
    let withPlaceholders = protectedText.replace(/\$([^$\n]+?)\$/g, (match, inner) => {
        const idx = mathTokens.length;
        mathTokens.push(renderInlineLatex(inner));
        return `@@MATH_${idx}@@`;
    });

    let formatted = withPlaceholders
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/`(.*?)`/g, '<code class="theory-inline-code">$1</code>');

    // Restaurar expressões matemáticas formatadas e R$
    formatted = formatted
        .replace(/@@MATH_(\d+)@@/g, (_, idx) => mathTokens[Number(idx)] || '')
        .replace(/@@BRL@@/g, 'R$');
    return formatted;
}

function formatParagraphs(text) {
    if (!text) return '';
    const paragraphs = text.split(/\n{2,}/);
    return paragraphs.map(p => {
        const lines = p.split('\n');
        const formattedLines = lines.map(line => formatInlineMarkdown(line));
        return `<p class="mb-3">${formattedLines.join('<br>')}</p>`;
    }).join('');
}

/**
 * Converte linhas de tabela Markdown (| A | B |) em card visual responsivo.
 */
function renderMarkdownTable(tableLines, title = 'Representação Visual') {
    if (!tableLines || tableLines.length < 2) return '';

    const parseRow = (line) => line
        .trim()
        .replace(/^\|/, '')
        .replace(/\|$/, '')
        .split('|')
        .map(cell => cell.trim());

    const headers = parseRow(tableLines[0]);
    // Ignorar linha separadora |---|---|
    const startIdx = /^[\s|:-]+$/.test(tableLines[1]) ? 2 : 1;
    const rows = tableLines.slice(startIdx).map(parseRow);

    return `
        <div class="theory-visual-card">
            <div class="theory-visual-header">
                <i class="bi bi-table"></i>
                <span>${escapeHtml(title)}</span>
            </div>
            <div class="theory-visual-scroll">
                <table class="theory-visual-table">
                    <thead>
                        <tr>
                            ${headers.map(h => `<th>${formatInlineMarkdown(h)}</th>`).join('')}
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(r => `
                            <tr>
                                ${r.map(c => `<td>${formatInlineMarkdown(c)}</td>`).join('')}
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

/**
 * Estrutura o conteúdo de "Exemplo Prático" em passos visuais claros:
 * - Quebra por linhas/itens ou por sentenças lógicas.
 * - Renderiza tabelas Markdown (📊 Representação Visual:) em cards dedicados.
 * - Destaca alertas ("Cuidado:", "Atenção:", "Conclusão:", "Portanto:").
 */
function formatExampleSteps(text) {
    if (!text) return '';

    // Quebrar por linhas explícitas; agrupar blocos de tabela Markdown
    const rawLines = text.split('\n').map(l => l.trim()).filter(Boolean);

    const segments = [];
    let pendingTableTitle = 'Representação Visual';
    let i = 0;

    while (i < rawLines.length) {
        const line = rawLines[i];

        // Detectar imagem Markdown ![alt](url)
        const imgMatch = line.match(/^!\[(.*?)\]\(([^\s\)]+)\)$/);
        if (imgMatch) {
            segments.push({ type: 'image', alt: imgMatch[1] || 'Representação visual', url: imgMatch[2] });
            i++;
            continue;
        }

        // Detectar título de representação visual
        if (/^(?:📊\s*)?representa[çc][aã]o\s+visual\s*:/i.test(line)) {
            const customTitle = line.replace(/^(?:📊\s*)?representa[çc][aã]o\s+visual\s*:\s*/i, '').trim();
            pendingTableTitle = customTitle || 'Representação Visual';
            i++;
            continue;
        }

        // Detectar bloco de tabela Markdown
        if (line.startsWith('|') && line.endsWith('|')) {
            const tableLines = [];
            while (i < rawLines.length && rawLines[i].startsWith('|') && rawLines[i].endsWith('|')) {
                tableLines.push(rawLines[i]);
                i++;
            }
            segments.push({ type: 'table', title: pendingTableTitle, lines: tableLines });
            pendingTableTitle = 'Representação Visual';
            continue;
        }

        // Se já é bullet, passo numerado ou bloco rotulado (🎯, 📋, ⚙️, ✅, ⚠️), manter como item único
        if (/^(?:[•\-\*]|\d+[\.\)]|passo\s+\d+|🎯|📋|⚙️|✅|⚠️|problema\s*:|dados\s*:|resultado\s*:)/i.test(line)) {
            segments.push({ type: 'text', value: line.replace(/^[•\-\*]\s+/, '') });
            i++;
            continue;
        }

        // Dividir frases longas preservando decimais e abreviações
        const sentences = line
            .replace(/\b(ex|obs|p\.ex|prof|sr|sra)\./gi, '$1@@DOT@@')
            .split(/(?<=[.!?])\s+(?=[A-ZÁÉÍÓÚÂÊÔÃÕÇ0-9])/)
            .map(s => s.replace(/@@DOT@@/g, '.').trim())
            .filter(Boolean);

        for (let j = 0; j < sentences.length; j++) {
            const cur = sentences[j];
            if (cur.length < 28 && j + 1 < sentences.length && !/^(cuidado|atenção|conclusão|portanto|logo|resposta)/i.test(sentences[j + 1])) {
                segments.push({ type: 'text', value: `${cur} ${sentences[j + 1]}` });
                j++;
            } else {
                segments.push({ type: 'text', value: cur });
            }
        }
        i++;
    }

    if (segments.length === 0) {
        return `<div class="theory-example-step"><div class="theory-example-step-badge">1</div><div class="flex-grow-1">${formatInlineMarkdown(text)}</div></div>`;
    }

    let stepNum = 1;
    return `
        <div class="theory-example-steps">
            ${segments.map(item => {
                if (item.type === 'image') {
                    return `
                        <div class="p-3 rounded-4 border border-slate-200 text-center shadow-sm" style="background-color: #ffffff;">
                            <img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.alt)}" class="img-fluid rounded-3 mx-auto d-block" style="max-height: 320px; object-fit: contain;" loading="lazy">
                            ${item.alt ? `<div class="small text-secondary mt-2 fw-semibold">${escapeHtml(item.alt)}</div>` : ''}
                        </div>
                    `;
                }
                if (item.type === 'table') {
                    return renderMarkdownTable(item.lines, item.title);
                }
                const seg = item.value;

                // 1. Bloco Problema (🎯 Problema:)
                if (/^(?:🎯\s*)?problema\s*:/i.test(seg)) {
                    const clean = seg.replace(/^(?:🎯\s*)?problema\s*:\s*/i, '');
                    return `
                        <div class="theory-example-problem">
                            <div class="theory-example-block-label"><i class="bi bi-bullseye me-1"></i> Problema</div>
                            <div>${formatInlineMarkdown(clean)}</div>
                        </div>
                    `;
                }

                // 2. Bloco Dados (📋 Dados:)
                if (/^(?:📋\s*)?dados\s*:/i.test(seg)) {
                    const clean = seg.replace(/^(?:📋\s*)?dados\s*:\s*/i, '');
                    return `
                        <div class="theory-example-data">
                            <div class="theory-example-block-label"><i class="bi bi-card-list me-1"></i> Dados & Conceito</div>
                            <div>${formatInlineMarkdown(clean)}</div>
                        </div>
                    `;
                }

                // 3. Bloco Resultado Final (✅ Resultado:)
                if (/^(?:✅\s*)?(?:resultado(?:\s+final)?|resposta(?:\s+final)?|conclus[aã]o)\s*:/i.test(seg)) {
                    const clean = seg.replace(/^(?:✅\s*)?(?:resultado(?:\s+final)?|resposta(?:\s+final)?|conclus[aã]o)\s*:\s*/i, '');
                    return `
                        <div class="theory-example-result">
                            <i class="bi bi-check-circle-fill"></i>
                            <div class="flex-grow-1"><strong>Resultado:</strong> ${formatInlineMarkdown(clean)}</div>
                        </div>
                    `;
                }

                // 4. Bloco Alerta (⚠️ Cuidado / Atenção:)
                const isCallout = /^(?:⚠️\s*)?(cuidado|atenção|importante|nota|observação|dica)\b\s*[:\-]?/i.test(seg);
                if (isCallout) {
                    const formattedSeg = formatInlineMarkdown(
                        seg.replace(/^⚠️\s*/u, '').replace(/^([A-Za-zÁÉÍÓÚÂÊÔÃÕÇçãõê]+\s*[:\-])/u, '<strong>$1</strong>')
                    );
                    return `
                        <div class="theory-example-callout">
                            <i class="bi bi-exclamation-diamond-fill"></i>
                            <div class="flex-grow-1">${formattedSeg}</div>
                        </div>
                    `;
                }

                // 5. Passo Numerado (⚙️ Passo X: ou texto normal)
                const cleanStep = seg.replace(/^(?:⚙️\s*)?(?:passo\s*\d+\s*[:\-]?|\d+[\.\)]\s*)/i, '');
                const withLabel = cleanStep.replace(/^([^:.]{3,32}:)\s*/, '<strong>$1</strong> ');
                const currentStep = stepNum++;
                return `
                    <div class="theory-example-step">
                        <div class="theory-example-step-badge">${currentStep}</div>
                        <div class="flex-grow-1">${formatInlineMarkdown(withLabel)}</div>
                    </div>
                `;
            }).join('')}
        </div>
    `;
}

function formatBulletList(text) {
    if (!text) return '';
    const lines = text.split('\n');
    const items = [];
    let currentItem = [];

    lines.forEach(line => {
        const trimmed = line.trim();
        if (/^[•\-\*]\s+/.test(trimmed) || /^\d+\.\s+/.test(trimmed)) {
            if (currentItem.length > 0) {
                items.push(currentItem.join('<br>'));
                currentItem = [];
            }
            currentItem.push(trimmed.replace(/^[•\-\*]\s+/, '').replace(/^\d+\.\s+/, ''));
        } else if (trimmed) {
            currentItem.push(trimmed);
        }
    });
    if (currentItem.length > 0) {
        items.push(currentItem.join('<br>'));
    }

    if (items.length === 0) {
        return formatParagraphs(text);
    }

    return `
        <div class="theory-bullet-list">
            ${items.map((item) => `
                <div class="theory-bullet-item">
                    <div class="theory-bullet-dot"><i class="bi bi-check-lg"></i></div>
                    <div class="flex-grow-1">${formatInlineMarkdown(item)}</div>
                </div>
            `).join('')}
        </div>
    `;
}

function formatFormulaList(text) {
    if (!text) return '';
    const lines = text.split('\n');
    const items = [];

    lines.forEach(line => {
        const trimmed = line.trim();
        if (trimmed) {
            const cleanLine = trimmed.replace(/^[•\-\*]\s+/, '');
            items.push(cleanLine);
        }
    });

    if (items.length === 0) {
        return formatParagraphs(text);
    }

    return `
        <div class="theory-formulas-wrapper">
            ${items.map(item => `
                <div class="theory-formula-pill">
                    <i class="bi bi-braces text-primary me-2"></i> ${formatInlineMarkdown(item)}
                </div>
            `).join('')}
        </div>
    `;
}

function formatTrapList(text) {
    if (!text) return '';
    const lines = text.split('\n');
    const items = [];

    lines.forEach(line => {
        const trimmed = line.trim();
        if (trimmed) {
            const cleanLine = trimmed.replace(/^[•\-\*]\s+/, '');
            items.push(cleanLine);
        }
    });

    if (items.length === 0) {
        return formatParagraphs(text);
    }

    return items.map(item => `
        <div class="theory-trap-item">
            <i class="bi bi-x-circle-fill text-danger me-2"></i> ${formatInlineMarkdown(item)}
        </div>
    `).join('');
}

window.parseTheoryCardsToHTML = parseTheoryCardsToHTML;
window.formatTheoryInline = formatInlineMarkdown;
