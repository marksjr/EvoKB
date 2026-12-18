<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight italic uppercase">
                <?php echo __('login_title'); ?>
            </h2>
            <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400 italic">
                <?php echo __('login_subtitle'); ?>
            </p>
        </div>
        
        <div class="bg-white dark:bg-zinc-900 py-8 px-10 shadow-xl ring-1 ring-primary-500/30 dark:ring-primary-500/30 rounded-3xl">
            <?php if (isset($error) && $error): ?>
                <div class="mb-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4">
                    <p class="text-sm text-red-700 dark:text-red-400"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <form class="space-y-6" action="<?php echo BASE_URL; ?>login" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('login_email_user'); ?></label>
                    <div class="mt-1">
                        <input id="email" name="email" type="text" autocomplete="username" required 
                            class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="senha" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('login_password'); ?></label>
                        <div class="text-sm">
                            <a href="<?php echo BASE_URL; ?>auth/forgot-password" class="font-semibold text-primary-600 dark:text-primary-400 transition-colors"><?php echo __('login_forgot'); ?></a>
                        </div>
                    </div>
                    <div class="mt-1 relative">
                        <input id="senha" name="senha" type="password" autocomplete="current-password" required 
                            class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white pr-10">
                        <button type="button" onclick="togglePassword('senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                            <i data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <button type="submit" class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-primary-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-600 transition-colors">
                        <?php echo __('login_btn'); ?>
                    </button>
                </div>
            </form>

            <?php
            $googleClientId = getConfig('google_client_id', '');
            $googleRedirectUri = trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: getConfig('google_redirect_uri', '')));
            if ($googleRedirectUri === '' && trim((string) getenv('APP_URL')) !== '') {
                $googleRedirectUri = rtrim((string) getenv('APP_URL'), '/') . '/auth/google-callback';
            }
            if (!empty($googleClientId) && $googleRedirectUri !== ''):
                $googleState = bin2hex(random_bytes(16));
                $_SESSION['google_oauth_state'] = $googleState;
                $googleAuthUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                    'client_id' => $googleClientId,
                    'redirect_uri' => $googleRedirectUri,
                    'response_type' => 'code',
                    'scope' => 'email profile',
                    'prompt' => 'select_account',
                    'state' => $googleState
                ]);
            ?>
                <div class="mt-4">
                    <div class="relative mb-4">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200 dark:border-slate-700"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white dark:bg-zinc-900 text-slate-500"><?php echo __('login_or'); ?></span>
                        </div>
                    </div>
                    <a href="<?php echo htmlspecialchars($googleAuthUrl); ?>"
                       class="w-full flex items-center justify-center gap-3 py-2.5 px-4 border border-slate-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        <svg width="18" height="18" viewBox="0 0 48 48">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                        </svg>
                        <?php echo __('login_google'); ?>
                    </a>
                </div>
            <?php endif; ?>

            <div class="mt-6">
                <?php if (getConfig('enable_public_registration', '0') == '1'): ?>
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200 dark:border-slate-700"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white dark:bg-zinc-900 text-slate-500"><?php echo __('login_or'); ?></span>
                        </div>
                    </div>
                    <div class="mt-6 text-center">
                        <a href="<?php echo BASE_URL; ?>register" class="font-medium text-primary-600 dark:text-primary-400">
                            <?php echo __('login_create_account'); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="mt-4 text-center">
                    <a href="<?php echo BASE_URL; ?>" class="text-sm font-medium text-slate-500 hover:text-zinc-900 dark:text-slate-400 dark:hover:text-white transition-colors">
                        &larr; <?php echo __('login_back'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
        lucide.createIcons();
    }
</script>

