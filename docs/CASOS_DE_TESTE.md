# Catálogo Completo de Casos de Teste — HipoGabarito

**Ambiente testado:** `http://localhost/2025/projeto-final` (XAMPP / PHP 8 / MySQL / Chrome Headless)  
**Data da execução:** 27/11/2026  
**Referências:** [REGRAS_DE_NEGOCIO.md](../REGRAS_DE_NEGOCIO.md) (RN-01 a RN-29, RF-01 a RF-13, RNF-01 a RNF-07)

## Como executar as suítes automatizadas

```powershell
# 1. Suíte de API, Banco de Dados, Regras de Negócio e Segurança (50 casos)
C:\xampp\php\php.exe tests\run_all_tests.php

# 2. Suíte E2E, UI/UX e Responsividade em 3 viewports (12 casos)
node --experimental-websocket tests\run_ui_tests.js
```

> Ambas as suítes são seguras para rodar localmente: a suíte PHP cria usuários temporários isolados (`qa_user_a_*` / `qa_user_b_*`) e remove tudo ao final (`finally`), sem alterar a conta do usuário.

---

## Resumo Executivo da Execução

| Suíte | Total | Aprovados (PASS) | Falhas (FAIL) | Arquivo |
| :--- | :---: | :---: | :---: | :--- |
| API, Banco, Segurança e Regras de Negócio | 50 | **50** | **0** | `tests/run_all_tests.php` |
| E2E, UI/UX, Responsividade e Restrição Mobile | 12 | **12** | **0** | `tests/run_ui_tests.js` |
| **Total Automatizado** | **62** | **62** | **0** | — |
| Casos Manuais / Integração Externa (Gemini, PWA, Áudio) | 8 | *Manual* | — | Matriz abaixo (CT-063 a CT-070) |

### Defeito Detectado e Corrigido
- **`CT-042` — Auto-solicitação de amizade após registro (`api/friends.php:14` e `api/auth.php:126`):** corrigido com cast explícito `(int)` em `$userId = (int)$_SESSION['user_id']` e `$_SESSION['user_id'] = (int)$pdo->lastInsertId()`. Revalidado com **50/50 PASS**.

---

## Matriz Completa de Casos de Teste

### Domínio 1 — Autenticação, Controle de Acesso e Segurança (RN-01 a RN-05)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-001** | RN-01 | Acesso anônimo às 9 páginas protegidas (`dashboard.php`, `lesson.php`, `simulado.php`, `redacao.php`, `profile.php`, `metricas.php`, `leaderboard.php`, `formulario.php`, `provas_oficiais.php`) | HTTP 302 com `Location: index.php` em 9/9 páginas | **PASS** |
| **CT-002** | RN-01 | Acesso anônimo às 15 APIs protegidas (`get_roadmap`, `get_lesson`, `get_metrics`, `get_leaderboard`, `get_formulas`, `get_notifications`, `get_redacao_tema`, `simulado`, `friends`, `save_answer`, `submit_lesson`, `update_avatar`, `update_frame`, `upload_avatar`, `corrigir_redacao`) | HTTP 401 ou JSON `success: false` / `status: error` em 15/15 endpoints | **PASS** |
| **CT-003** | RN-05 | Chamada `GET` para `api/auth.php?action=login` e `action=register` | HTTP 405 Method Not Allowed | **PASS** |
| **CT-004** | RF-01 | Login com e-mail e senha vazios | Rejeitado (`success: false`) | **PASS** |
| **CT-005** | RF-01 | Login com e-mail em formato inválido (`email-invalido`) | Rejeitado (`success: false`) | **PASS** |
| **CT-006** | RN-05 | Tentativa de SQL Injection no login (`' OR '1'='1`) | Rejeitado com segurança (`success: false`) | **PASS** |
| **CT-007** | RN-02 | Registro com senha menor que 6 caracteres (`12345`) | Rejeitado (`success: false`) | **PASS** |
| **CT-008** | RF-01 | Registro com nome menor que 2 caracteres (`A`) | Rejeitado (`success: false`) | **PASS** |
| **CT-009** | RN-02 | Registro válido de novo estudante | Conta criada com `role = 'student'` e `password_hash` Bcrypt (`$2y$`) | **PASS** |
| **CT-010** | RF-01 | Registro com e-mail já cadastrado | Rejeitado (`success: false`) | **PASS** |
| **CT-011** | RF-01 | Registro de segundo usuário isolado | Conta criada corretamente com sessão independente | **PASS** |
| **CT-012** | RN-03 | Rate Limiting após 5 tentativas falhas em 10 minutos (IP isolado `198.51.100.77`) | `blocked = true` na 5ª falha; liberado após `clearLoginAttempts` | **PASS** |
| **CT-013** | RN-04 | Anti-Session Fixation no login e invalidação total no logout | `PHPSESSID` regenerado no login; logout redireciona 302 e sessão retorna 401 depois | **PASS** |
| **CT-014** | Segurança | Proteção contra SSRF no `api/inep_pdf_proxy.php` | URL vazia → 400; domínio externo, protocolo HTTP ou arquivo não-PDF → 403 | **PASS** |

---

### Domínio 2 & 3 — Trilha, Lições, Modo Chefão, XP, Nível e Ofensiva (RN-06 a RN-15)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-015** | RN-13 | `api/get_roadmap.php` autenticado | HTTP 200 com matérias, unidades, lições e dados do usuário | **PASS** |
| **CT-016** | RF-04 | `api/get_lesson.php?id=1` | HTTP 200 com título, `intro_text` e array de questões | **PASS** |
| **CT-017** | RN-14 | `api/get_lesson.php?id=1&mode=boss` | `is_boss_mode = true` com exatamente 5 questões | **PASS** |
| **CT-018** | RF-04 | `api/save_answer.php` com `question_id` inexistente (`99999999`) | Rejeitado (`success: false`) | **PASS** |
| **CT-019** | RN-06 | `api/save_answer.php` com alternativa errada e alternativa certa (anti-cheat no servidor) | Errada retorna `is_correct: false`, certa retorna `is_correct: true`, sem perda de vidas | **PASS** |
| **CT-020** | RN-08 | `api/submit_lesson.php` com `score_percent = 40` (< 60%) | `passed: false` e `xp_gained = 0` | **PASS** |
| **CT-021** | RN-08 | `api/submit_lesson.php` aprovado com `score_percent = 60` | `passed: true` e `xp_gained = xp_reward + 10` (30 XP na lição 1) | **PASS** |
| **CT-022** | RN-07/08 | `api/submit_lesson.php` aprovado com `score_percent = 100` | `xp_gained = xp_reward + 25` e `level = floor(xp / 100) + 1` | **PASS** |
| **CT-023** | RN-08/14 | `api/submit_lesson.php` em Modo Chefão (`mode=boss`, 100%) | `xp_gained = 75` (50 base + 25 bônus de precisão) | **PASS** |
| **CT-024** | RN-12 | Registro em `user_daily_activity` após múltiplas lições no dia | Acumula `xp_earned` (150 XP) e `lessons_completed` (3) corretamente | **PASS** |
| **CT-025** | RN-11 | Ofensiva diária (`recordUserActivityStreak`) em dia consecutivo e após quebra | Ontem → hoje incrementa `1 → 2`; 4 dias sem freeze reseta `5 → 1` | **PASS** |
| **CT-026** | RF-04 | `api/get_formulas.php` | HTTP 200 com estatísticas e 67 fórmulas cadastradas | **PASS** |

---

### Domínio 4 — Redação, Temas sob Demanda e Validações (RN-16 a RN-19)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-027** | RF-06 | `api/get_redacao_tema.php` com `id=0`, `id=9999999` e `id` válido | `id=0` → 400; inexistente → 404; válido → 200 com `textos_motivadores` | **PASS** |
| **CT-028** | RN-05 | `api/corrigir_redacao.php` sem `csrf_token` | Rejeitado com erro de token de segurança inválido | **PASS** |
| **CT-029** | RN-16 | `api/corrigir_redacao.php` com CSRF válido e texto < 150 caracteres | Rejeitado informando mínimo de 150 caracteres | **PASS** |
| **CT-030** | RN-16 | `api/corrigir_redacao.php` com anexo `.php` proibido | Rejeitado informando formato não suportado | **PASS** |
| **CT-031** | RF-06 | `visualizar_pdf.php` com `id=0` e `id` válido | `id=0` → HTTP 400; `id` válido → HTTP 200 | **PASS** |

---

### Domínio 5 — Simulados Cronometrados (RN-09, RN-20 a RN-22)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-032** | RN-20 | `api/simulado.php` GET para `enem`, `fuvest`, `unicamp`, `unesp` e `misto` | 5/5 bancas retornam `status: success` com questões válidas | **PASS** |
| **CT-033** | RN-21 | `api/simulado.php?exam=enem&count=30` | 30 questões ordenadas `Fácil → Médio → Difícil` (9 fácil, 13 médio, 8 difícil) | **PASS** |
| **CT-034** | RN-09/22 | `api/simulado.php` POST com 0 respostas | Rejeitado (`status: error`) | **PASS** |
| **CT-035** | RN-09/22 | `api/simulado.php` POST com 10/10 respostas corretas | `score = 100`, `xp_gained = 100` (30 base + 30 bônus ≥75% + 40 bônus ≥90%) | **PASS** |

---

### Domínio 6 — Cosméticos, Avatares, Molduras e Upload (RN-23 a RN-25)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-036** | RN-23 | `api/update_avatar.php` com avatar inexistente, bloqueado (`bi-crown` com 0 XP) e liberado (`bi-person-circle`) | Inexistente e bloqueado rejeitados; liberado equipado | **PASS** |
| **CT-037** | RN-24 | `api/update_frame.php` com moldura inválida, bloqueada (`frame-gold` com 0 XP) e liberada (`frame-indigo`) | Inválida e bloqueada rejeitadas; liberada equipada | **PASS** |
| **CT-038** | RN-25 | `api/upload_avatar.php` com arquivo de texto renomeado para `.jpg` (MIME spoofing) | Rejeitado por `getimagesize()` / `finfo` | **PASS** |
| **CT-039** | RN-25 | `api/upload_avatar.php` com imagem PNG válida (1×1) | Aceito, salvo em `uploads/avatars/` e retornado em `avatar_url` | **PASS** |

---

### Domínio 7 — Rede Social, Amigos e Leaderboard (RN-26 a RN-27)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-040** | RN-26 | `api/friends.php?action=search&q=a` (< 2 caracteres) | Retorna array vazio `users: []` | **PASS** |
| **CT-041** | RN-26 | `api/friends.php?action=search&q=<email>` | Encontra usuário correspondente | **PASS** |
| **CT-042** | RN-26 | `api/friends.php` auto-solicitação (`friend_id = próprio user_id`) | Bloqueada com `success: false` | **PASS** |
| **CT-043** | RN-26 | Ciclo completo: enviar convite → bloquear duplicata → aceitar convite | Envio OK, duplicata bloqueada, aceite OK | **PASS** |
| **CT-044** | RN-27 | `api/get_leaderboard.php` após amizade aceita | Ordena amigos por `xp DESC` (usuário A > usuário B) | **PASS** |
| **CT-045** | RN-26 | `api/friends.php` remoção de amizade (`remove_friend`) | Amizade removida com `success: true` | **PASS** |

---

### Domínio 8 — Métricas, Cursos, Notificações e Integridade do BD (RN-28, RN-29, RNF-01)

| ID | Regra | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-046** | RN-29 | `api/get_metrics.php` para usuário sem histórico e para usuário ativo | Usuário novo retorna estado neutro sem erro; usuário ativo retorna KPIs populados | **PASS** |
| **CT-047** | Remoção | Rotas antigas do Guia SiSU (`course_guide.php` e `api/get_course_guides.php`) | Retornam HTTP 404 após remoção completa | **PASS** |
| **CT-048** | HUD | `api/get_notifications.php` | HTTP 200 com JSON válido | **PASS** |
| **CT-049** | RN-28 | Auditoria SQL em `questions` (`multiple_choice`) | 0 questões sem enunciado, sem 5 opções ou com gabarito fora de `a..e` | **PASS** |
| **CT-050** | RNF-01 | Auditoria SQL em `users.password_hash` | 0 senhas em texto plano (100% Bcrypt) | **PASS** |

---

### Domínio 9 — E2E, UI/UX, Responsividade e Restrição Mobile (RF-01 a RF-13, RNF-06)

| ID | Categoria | Caso de Teste | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :---: |
| **CT-051** | E2E / RF-01 | Login real via formulário de `index.php` (`admin@sgm.com`) | Redireciona para `dashboard.php` | **PASS** |
| **CT-052** | UI / UX | Alternância de Dark Mode (`#themeToggleBtn`) | Alterna classe `html.dark` e possui alvo de toque `40×40px` | **PASS** |
| **CT-053** | E2E / RF-04 | Fluxo de lição (`lesson.php?id=1`) | Carrega teoria e transita para exercícios sem erros | **PASS** |
| **CT-054** | E2E / RF-06 | Portal de Redação (`redacao.php`) | Renderiza 589 cards, filtra busca (60 resultados para "tecnologia") e carrega textos motivadores sob demanda (15.313 chars) | **PASS** |
| **CT-055** | Desktop 1366px | Verificação de overflow horizontal em 9 páginas no Desktop | `scrollWidth <= 1366` em 9/9 páginas | **PASS** |
| **CT-056** | Desktop 1366px | Layout de `simulado.php` no Desktop | Sidebar lateral visível (`block`) e aviso mobile oculto (`none`) | **PASS** |
| **CT-057** | Tablet 768px | Verificação de overflow horizontal em `metricas.php`, `redacao.php`, `dashboard.php`, `profile.php` | `scrollWidth <= 768` em todas | **PASS** |
| **CT-058** | Mobile 375px | Verificação de overflow horizontal em 8 páginas no Mobile | `scrollWidth <= 375` em 8/8 páginas | **PASS** |
| **CT-059** | Mobile UX | Barra de navegação inferior (`#bottomNavBar`) | Exatamente 4 abas: `Trilha`, `Redação`, `Amigos` e `Perfil` | **PASS** |
| **CT-060** | Mobile UX | Acesso direto a `simulado.php` e `provas_oficiais.php` no Mobile | Exibe aviso "Disponível no computador" e oculta `<section>` principal | **PASS** |
| **CT-061** | Console JS | Monitoramento de exceções JavaScript em toda a jornada E2E | `0` exceções JS | **PASS** |
| **CT-062** | Rede HTTP | Monitoramento de respostas HTTP >= 400 em toda a jornada E2E | `0` erros HTTP | **PASS** |

---

### Domínio 10 — Casos de Teste Manuais / Integração Externa (Dependem de API Externa ou Hardware)

| ID | Regra | Caso de Teste | Como Validar |
| :--- | :--- | :--- | :--- |
| **CT-063** | RN-17 / RF-07 | Correção completa de redação digitada via Google Gemini | Informar chave válida em `redacao.php`, enviar redação > 150 chars e validar nota 0–1000 + C1..C5 + XP em `redacao_resultado.php` |
| **CT-064** | RN-17 | OCR de redação manuscrita (foto JPG/PNG ou PDF) | Anexar foto legível (< 15 MB), validar transcrição em `texto_lido` e relatório |
| **CT-065** | RN-19 | Alerta de detecção de IA (`probabilidade_ia >= 80%`) | Submeter texto gerado por IA e validar exibição do badge de alerta em `redacao_resultado.php` |
| **CT-066** | RN-16 | Rejeição de anexo de redação > 15 MB | Tentar anexar PDF/imagem de 16 MB e verificar mensagem de limite excedido |
| **CT-067** | RN-25 | Rejeição de upload de avatar > 5 MB | Tentar subir imagem de 6 MB em `profile.php` e verificar rejeição |
| **CT-068** | RNF-05 | Sonorização sintética via Web Audio API | Responder questão certa/errada em `lesson.php` com áudio ativado e confirmar som sem latência |
| **CT-069** | PWA | Instalação PWA e página `offline.html` | Desconectar rede no DevTools (Offline) após registro do `sw.js` e confirmar fallback `offline.html` |
| **CT-070** | RN-03 | Bloqueio HTTP 429 real via interface de login | Errar a senha 5 vezes seguidas no formulário de `index.php` e validar mensagem de bloqueio por 10 minutos |
