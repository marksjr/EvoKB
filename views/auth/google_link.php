<div class="min-h-[75vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-3xl shadow-xl ring-1 ring-slate-200 dark:ring-zinc-800 p-8 space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-primary-600/10 text-primary-600 mb-2">
                <i data-lucide="link-2" class="w-7 h-7"></i>
            </div>
            <h1 class="text-2xl font-black text-zinc-900 dark:text-white tracking-tight">
                Vincular conta Google
            </h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Já existe uma conta local para <strong><?php echo htmlspecialchars($pendingEmail ?? ''); ?></strong>.
                Para sua segurança, confirme sua senha local para autorizar o vínculo com o Google.
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-900/30 border-l-4 border-rose-500 text-rose-700 dark:text-rose-300 text-sm font-medium">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>auth/google-link" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">

            <div>
                <label for="senha" class="block text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400 mb-2">
                    Senha atual da conta local
                </label>
                <input type="password" id="senha" name="senha" required autocomplete="current-password"
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-zinc-900 dark:text-white focus:ring-2 focus:ring-primary-600 outline-none">
            </div>

            <button type="submit"
                class="w-full py-3.5 px-4 rounded-xl bg-primary-600 text-white font-black text-sm shadow-lg transition-all hover:opacity-95">
                Confirmar vínculo e entrar
            </button>
        </form>

        <div class="text-center pt-4 border-t border-slate-100 dark:border-zinc-800">
            <a href="<?php echo BASE_URL; ?>login" class="text-sm font-bold text-slate-500 hover:text-zinc-900 dark:hover:text-white">
                Cancelar e voltar ao login
            </a>
        </div>
    </div>
</div>
