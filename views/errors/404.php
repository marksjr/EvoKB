<div class="min-h-[70vh] flex items-center justify-center px-4">
    <div class="max-w-md w-full text-center">
        <div class="mb-8">
            <h1 class="text-9xl font-black text-slate-200 dark:text-slate-800 animate-pulse">404</h1>
            <div class="relative -mt-20">
                <h2 class="text-3xl font-bold text-zinc-900 dark:text-white mb-4"><?php echo __('error_404_title') ?? 'Página não encontrada'; ?></h2>
                <p class="text-slate-500 dark:text-slate-400 mb-8">
                    <?php echo __('error_404_message') ?? 'Desculpe, a página que você está procurando não existe ou foi movida.'; ?>
                </p>
                <a href="<?php echo BASE_URL; ?>" class="inline-flex items-center justify-center px-8 py-3 border border-transparent text-base font-bold rounded-full text-white bg-primary-600 shadow-lg hover:shadow-primary-500/30 transition-all transform hover:-translate-y-1">
                    <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
                    <?php echo __('btn_back_home') ?? 'Voltar para Home'; ?>
                </a>
            </div>
        </div>
    </div>
</div>

