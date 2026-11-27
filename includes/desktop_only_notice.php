<?php
$noticeTitle = $desktopOnlyTitle ?? 'Disponível no computador';
$noticeDesc = $desktopOnlyDesc ?? 'Esta ferramenta foi otimizada para telas maiores. Acesse pelo computador ou notebook para ter a melhor experiência.';
$noticeIcon = $desktopOnlyIcon ?? 'bi-laptop';
?>
<div class="desktop-only-notice lg:hidden py-6">
    <div class="max-w-md mx-auto bg-white dark:bg-slate-800 rounded-3xl border-2 border-slate-200 dark:border-slate-700 p-6 sm:p-8 text-center shadow-sm space-y-4">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-3xl">
            <i class="bi <?= htmlspecialchars($noticeIcon) ?>"></i>
        </div>
        <h2 class="font-outfit font-extrabold text-xl text-slate-900 dark:text-white mb-0">
            <?= htmlspecialchars($noticeTitle) ?>
        </h2>
        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-0">
            <?= htmlspecialchars($noticeDesc) ?>
        </p>
        <a href="dashboard.php" class="inline-flex items-center justify-center gap-2 w-full py-3 px-5 rounded-2xl bg-[#6842C2] hover:bg-[#5734ab] text-white font-outfit font-extrabold text-sm shadow-sm transition-all no-underline">
            <i class="bi bi-map-fill"></i>
            <span>Voltar para a Trilha de Estudos</span>
        </a>
    </div>
</div>
