/**
 * SUÍTE AUTOMATIZADA E2E, UI/UX E RESPONSIVIDADE — HIPOGABARITO
 * Execução: node --experimental-websocket tests/run_ui_tests.js
 */
const { spawn } = require('child_process');
const B = process.argv[2] || 'http://localhost/2025/projeto-final';
const sleep = ms => new Promise(r => setTimeout(r, ms));

let passed = 0, failed = 0;
function record(id, cat, name, ok, detail = '') {
    if (ok) passed++; else failed++;
    console.log(`${ok ? '[PASS]' : '[FAIL]'} ${id} | ${cat} — ${name}${detail ? ' (' + detail + ')' : ''}`);
}

(async () => {
    const ch = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
        '--headless=new',
        '--remote-debugging-port=9345',
        '--user-data-dir=' + process.env.TEMP + '\\hipo_e2e_' + Date.now(),
        '--no-first-run',
        '--hide-scrollbars',
        'about:blank'
    ]);
    await sleep(3000);
    const t = await (await fetch('http://127.0.0.1:9345/json/new?about:blank', { method: 'PUT' })).json();
    const ws = new WebSocket(t.webSocketDebuggerUrl);
    await new Promise(r => ws.onopen = r);

    let msgId = 0, cb = {}, curPage = '';
    const jsExceptions = [];
    const httpErrors = [];
    const send = (method, params = {}) => new Promise(r => {
        const i = ++msgId;
        cb[i] = r;
        ws.send(JSON.stringify({ id: i, method, params }));
    });
    ws.onmessage = e => {
        const m = JSON.parse(e.data);
        if (m.id && cb[m.id]) { cb[m.id](m.result || m.error); delete cb[m.id]; return; }
        const p = m.params;
        if (m.method === 'Runtime.exceptionThrown') {
            const d = p.exceptionDetails;
            jsExceptions.push(`${curPage}: ${(d.exception && d.exception.description) || d.text}`);
        }
        if (m.method === 'Network.responseReceived' && p.response.status >= 400 && !p.response.url.includes('favicon')) {
            httpErrors.push(`${curPage}: HTTP ${p.response.status} ${p.response.url}`);
        }
    };

    await send('Page.enable');
    await send('Runtime.enable');
    await send('Network.enable');

    // CT-051: Login real pela interface index.php
    await send('Emulation.setDeviceMetricsOverride', { width: 1366, height: 768, deviceScaleFactor: 1, mobile: false });
    curPage = 'index.php';
    await send('Page.navigate', { url: B + '/index.php' });
    await sleep(2500);
    await send('Runtime.evaluate', {
        expression: `(() => {
            document.getElementById('inputEmail').value = 'admin@sgm.com';
            document.getElementById('inputPassword').value = '123456';
            document.getElementById('formAuth').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        })()`
    });
    await sleep(3500);
    const afterLoginUrl = (await send('Runtime.evaluate', { expression: 'location.href' })).result.value;
    record('CT-051', 'E2E/RF-01', 'Login pelo formulário de index.php redireciona para dashboard.php', afterLoginUrl.includes('dashboard.php'), afterLoginUrl);

    // CT-052: Toggle de Dark Mode funciona e botão tem >= 40x40
    const themeCheck = JSON.parse((await send('Runtime.evaluate', {
        expression: `(() => {
            const btn = document.getElementById('themeToggleBtn');
            const rect = btn ? btn.getBoundingClientRect() : { width: 0, height: 0 };
            const before = document.documentElement.classList.contains('dark');
            if (btn) btn.click();
            const after = document.documentElement.classList.contains('dark');
            if (btn) btn.click(); // restaurar
            return JSON.stringify({ w: Math.round(rect.width), h: Math.round(rect.height), toggled: before !== after });
        })()`
    })).result.value);
    record('CT-052', 'UI/UX', 'Botão de Dark Mode alterna tema e tem alvo de toque >= 40x40px', themeCheck.toggled && themeCheck.w >= 40 && themeCheck.h >= 40, `${themeCheck.w}x${themeCheck.h}`);

    // CT-053: Fluxo E2E da Lição (lesson.php?id=1)
    curPage = 'lesson.php?id=1';
    await send('Page.navigate', { url: B + '/lesson.php?id=1' });
    await sleep(3500);
    const lessCheck = JSON.parse((await send('Runtime.evaluate', {
        expression: `(() => {
            const skip = document.getElementById('btnSkipToQuiz');
            if (skip) skip.click();
            return JSON.stringify({ hasSkip: !!skip, titleLen: (document.body.innerText || '').length });
        })()`
    })).result.value);
    await sleep(1000);
    const quizVisible = (await send('Runtime.evaluate', { expression: `document.querySelectorAll('.option-btn, [data-option], button').length > 3` })).result.value;
    record('CT-053', 'E2E/RF-04', 'Lição carrega teoria e transita para exercícios sem erros', lessCheck.titleLen > 200 && quizVisible);

    // CT-054: Fluxo E2E de Redação (589 temas + filtro + carregamento sob demanda)
    curPage = 'redacao.php';
    await send('Page.navigate', { url: B + '/redacao.php' });
    await sleep(4500);
    const redData = JSON.parse((await send('Runtime.evaluate', {
        expression: `(() => {
            const total = TODOS_TEMAS.length;
            const cards = document.querySelectorAll('.tema-card').length;
            document.getElementById('inputBuscaTema').value = 'tecnologia';
            aplicarFiltrosTemas();
            const filtered = parseInt(document.getElementById('countVisiveis')?.textContent || '0', 10);
            document.getElementById('inputBuscaTema').value = '';
            aplicarFiltrosTemas();
            iniciarEscritaComTema(TODOS_TEMAS[0].id, 'leitura');
            return JSON.stringify({ total, cards, filtered });
        })()`
    })).result.value);
    await sleep(2000);
    const motivLen = (await send('Runtime.evaluate', { expression: `document.getElementById('letrusTextosEtapa1')?.innerHTML.length || 0` })).result.value;
    record('CT-054', 'E2E/RF-06', 'Redação renderiza todos os cards, filtra e carrega textos motivadores sob demanda', redData.total === redData.cards && redData.cards > 500 && redData.filtered > 0 && motivLen > 200, `cards=${redData.cards}, filtro=${redData.filtered}, motivLen=${motivLen}`);

    // CT-055: Desktop (1366x768) — zero overflow + sidebar visível em simulado e metricas
    const desktopPages = ['dashboard.php', 'metricas.php', 'simulado.php', 'profile.php', 'leaderboard.php', 'formulario.php', 'provas_oficiais.php'];
    let deskOverflow = [];
    let deskSimSidebarOk = false;
    for (const pg of desktopPages) {
        curPage = 'desktop:' + pg;
        await send('Page.navigate', { url: B + '/' + pg });
        await sleep(3000);
        const info = JSON.parse((await send('Runtime.evaluate', {
            expression: `(() => {
                const sb = document.getElementById('mainSidebar');
                const notice = document.querySelector('.desktop-only-notice');
                return JSON.stringify({
                    scrollW: document.documentElement.scrollWidth,
                    sbDisp: sb ? getComputedStyle(sb).display : null,
                    noticeDisp: notice ? getComputedStyle(notice).display : null
                });
            })()`
        })).result.value);
        if (info.scrollW > 1366) deskOverflow.push(`${pg}:${info.scrollW}`);
        if (pg === 'simulado.php') deskSimSidebarOk = (info.sbDisp === 'block' && info.noticeDisp === 'none');
    }
    record('CT-055', 'Responsivo/Desktop', 'Zero overflow horizontal no Desktop (1366px) em todas as páginas', deskOverflow.length === 0, deskOverflow.join(', '));
    record('CT-056', 'UI/Desktop', 'Simulado no Desktop exibe sidebar e oculta aviso mobile-only', deskSimSidebarOk);

    // CT-057: Tablet (768x1024) — zero overflow em metricas e redacao
    await send('Emulation.setDeviceMetricsOverride', { width: 768, height: 1024, deviceScaleFactor: 1, mobile: true });
    let tabOverflow = [];
    for (const pg of ['metricas.php', 'redacao.php', 'dashboard.php', 'profile.php']) {
        curPage = 'tablet:' + pg;
        await send('Page.navigate', { url: B + '/' + pg });
        await sleep(pg === 'redacao.php' ? 4000 : 3000);
        const sw = (await send('Runtime.evaluate', { expression: 'document.documentElement.scrollWidth' })).result.value;
        if (sw > 768) tabOverflow.push(`${pg}:${sw}`);
    }
    record('CT-057', 'Responsivo/Tablet', 'Zero overflow horizontal no Tablet (768px)', tabOverflow.length === 0, tabOverflow.join(', '));

    // CT-058 & CT-059: Mobile (375x812) — 4 links na barra inferior + restrição de Simulado/Provas + zero overflow
    await send('Emulation.setDeviceMetricsOverride', { width: 375, height: 812, deviceScaleFactor: 1, mobile: true });
    let mobOverflow = [];
    let mobNavOk = true;
    let mobGatingOk = true;
    const desktopOnlyPages = ['simulado.php', 'provas_oficiais.php'];
    for (const pg of ['dashboard.php', 'redacao.php', 'leaderboard.php', 'profile.php', ...desktopOnlyPages]) {
        curPage = 'mobile:' + pg;
        await send('Page.navigate', { url: B + '/' + pg });
        await sleep(pg === 'redacao.php' ? 4000 : 2800);
        const m = JSON.parse((await send('Runtime.evaluate', {
            expression: `(() => {
                const links = [...document.querySelectorAll('#bottomNavBar a')].map(a => a.getAttribute('href'));
                const notice = document.querySelector('.desktop-only-notice');
                const sec = document.querySelector('main section');
                return JSON.stringify({
                    scrollW: document.documentElement.scrollWidth,
                    links,
                    noticeDisp: notice ? getComputedStyle(notice).display : null,
                    secDisp: sec ? getComputedStyle(sec).display : null
                });
            })()`
        })).result.value);
        if (m.scrollW > 375) mobOverflow.push(`${pg}:${m.scrollW}`);
        if (m.links.length !== 4 || m.links.includes('simulado.php') || m.links.includes('course_guide.php')) mobNavOk = false;
        if (desktopOnlyPages.includes(pg) && (m.noticeDisp !== 'block' || m.secDisp !== 'none')) mobGatingOk = false;
    }
    record('CT-058', 'Responsivo/Mobile', 'Zero overflow horizontal no Mobile (375px) em todas as páginas', mobOverflow.length === 0, mobOverflow.join(', '));
    record('CT-059', 'Mobile/UX', 'Barra inferior mobile tem exatamente 4 abas (Trilha, Redação, Amigos, Perfil)', mobNavOk);
    record('CT-060', 'Mobile/UX', 'Simulado e Provas Oficiais exibem tela "Disponível no computador" no Mobile', mobGatingOk);

    // CT-061 & CT-062: Zero exceções JS e zero erros HTTP 4xx/5xx durante toda a navegação
    record('CT-061', 'Console/JS', 'Zero exceções JavaScript em toda a jornada E2E', jsExceptions.length === 0, jsExceptions.slice(0, 3).join(' | '));
    record('CT-062', 'Rede/HTTP', 'Zero respostas HTTP >= 400 durante toda a jornada E2E', httpErrors.length === 0, httpErrors.slice(0, 3).join(' | '));

    console.log(`\n========================================`);
    console.log(`RESUMO UI/E2E: PASS=${passed} | FAIL=${failed} | TOTAL=${passed + failed}`);
    console.log(`========================================`);
    ch.kill();
    process.exit(failed > 0 ? 1 : 0);
})().catch(e => {
    console.error(e);
    process.exit(1);
});
