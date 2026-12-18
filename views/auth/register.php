<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-zinc-900 dark:text-white tracking-tight italic uppercase">
                <?php echo __('register_title'); ?>
            </h2>
            <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400 italic">
                <?php echo __('register_subtitle'); ?>
            </p>
        </div>
        
        <div class="bg-white dark:bg-zinc-900 py-8 px-10 shadow-xl ring-1 ring-primary-500/30 dark:ring-primary-500/30 rounded-3xl">
            <?php if (isset($error) && $error): ?>
                <div class="mb-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4">
                    <p class="text-sm text-red-700 dark:text-red-400"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($success) && $success): ?>
                <div class="mb-4 bg-green-50 dark:bg-green-900/30 border-l-4 border-green-500 p-4">
                    <p class="text-sm text-green-700 dark:text-green-400"><?php echo htmlspecialchars($success); ?></p>
                    <?php if (getConfig('require_email_verification', '0') != '1'): ?>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>login" class="text-sm font-bold text-green-700 dark:text-green-400 underline"><?php echo __('register_success_login_link'); ?> &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>

            <form class="space-y-6" action="<?php echo BASE_URL; ?>register" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo gerarCsrfToken(); ?>">
                
                <div>
                    <label for="nome_completo" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('register_full_name'); ?></label>
                    <div class="mt-1">
                        <input id="nome_completo" name="nome_completo" type="text" required onblur="suggestUsername(this.value)"
                            class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <label for="nome" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('register_username'); ?></label>
                    <div class="mt-1">
                        <input id="nome" name="nome" type="text" required placeholder="<?php echo __('register_username_ex'); ?>"
                            class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white">
                    </div>
                    <p class="mt-1 text-[10px] text-slate-400 italic"><?php echo __('register_username_hint'); ?></p>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('login_email_user'); ?></label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" required 
                            class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="senha" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('login_password'); ?></label>
                        <div class="mt-1 relative">
                            <input id="senha" name="senha" type="password" required oninput="checkPasswordStrength(this.value)"
                                class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white pr-10">
                            <button type="button" onclick="togglePassword('senha', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label for="senha_confirm" class="block text-sm font-medium text-slate-700 dark:text-slate-300"><?php echo __('register_confirm'); ?></label>
                        <div class="mt-1 relative">
                            <input id="senha_confirm" name="senha_confirm" type="password" required 
                                class="appearance-none block w-full px-3 py-2.5 border border-slate-300 dark:border-slate-700 rounded-lg shadow-sm placeholder-slate-400 focus:outline-none focus:ring-primary-600 focus:border-primary-600 sm:text-sm bg-white dark:bg-slate-800 text-zinc-900 dark:text-white pr-10">
                            <button type="button" onclick="togglePassword('senha_confirm', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 transition-colors">
                                <i data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="password-strength-container" class="hidden mt-2 space-y-2">
                    <p class="text-[10px] font-black uppercase tracking-widest text-zinc-900 dark:text-slate-400">
                        <?php echo __('password_strength'); ?>: <span id="strength-text"></span>
                    </p>
                    <ul class="space-y-1 text-[11px]">
                        <li id="req-length" class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="circle" class="w-3 h-3 req-icon"></i>
                            <?php echo __('pwd_error_min'); ?>
                        </li>
                        <li id="req-upper" class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="circle" class="w-3 h-3 req-icon"></i>
                            <?php echo __('pwd_error_upper'); ?>
                        </li>
                        <li id="req-lower" class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="circle" class="w-3 h-3 req-icon"></i>
                            <?php echo __('pwd_error_lower'); ?>
                        </li>
                        <li id="req-number" class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="circle" class="w-3 h-3 req-icon"></i>
                            <?php echo __('pwd_error_number'); ?>
                        </li>
                        <li id="req-special" class="flex items-center gap-1.5 text-slate-400">
                            <i data-lucide="circle" class="w-3 h-3 req-icon"></i>
                            <?php echo __('pwd_error_special'); ?>
                        </li>
                    </ul>
                </div>

                <div>
                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-bold text-white bg-primary-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-600 transition-all transform">
                        <?php echo __('register_btn'); ?>
                    </button>
                </div>
            </form>

            <?php
            $googleClientId = getConfig('google_client_id', '');
            if (!empty($googleClientId)):
                $googleState = bin2hex(random_bytes(16));
                $_SESSION['google_oauth_state'] = $googleState;
                $googleRedirectUri = rtrim(($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL, '/') . '/auth/google-callback';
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
                        <?php echo __('register_google'); ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php endif; ?>

            <div class="mt-6 text-center space-y-4">
                <div class="text-sm">
                    <span class="text-slate-500 dark:text-slate-400"><?php echo __('register_has_account'); ?></span> 
                    <a href="<?php echo BASE_URL; ?>login" class="font-bold text-primary-600 transition-colors"><?php echo __('register_login_here'); ?></a>
                </div>
                
                <div>
                    <a href="<?php echo BASE_URL; ?>" class="text-xs font-semibold text-slate-400 hover:text-zinc-900 dark:hover:text-white transition-colors">
                        &larr; <?php echo __('login_back'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const lang_weak = "<?php echo __('password_weak'); ?>";
    const lang_medium = "<?php echo __('password_medium'); ?>";
    const lang_strong = "<?php echo __('password_strong'); ?>";

    function suggestUsername(fullName) {
        const usernameInput = document.getElementById('nome');
        if (usernameInput.value !== '') return;

        let suggested = fullName.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s]/g, '')
            .trim()
            .replace(/\s+/g, '.');

        usernameInput.value = suggested;
    }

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

    function updateReqItem(id, passed) {
        const el = document.getElementById(id);
        const icon = el.querySelector('.req-icon');
        if (passed) {
            el.classList.remove('text-slate-400');
            el.classList.add('text-emerald-500');
            icon.setAttribute('data-lucide', 'check-circle');
        } else {
            el.classList.remove('text-emerald-500');
            el.classList.add('text-slate-400');
            icon.setAttribute('data-lucide', 'circle');
        }
    }

    function checkPasswordStrength(password) {
        const container = document.getElementById('password-strength-container');
        const textEl = document.getElementById('strength-text');

        if (password.length > 0) {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
            return;
        }

        const hasLength = password.length >= 8;
        const hasUpper = /[A-Z]/.test(password);
        const hasLower = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[^a-zA-Z0-9]/.test(password);

        updateReqItem('req-length', hasLength);
        updateReqItem('req-upper', hasUpper);
        updateReqItem('req-lower', hasLower);
        updateReqItem('req-number', hasNumber);
        updateReqItem('req-special', hasSpecial);
        lucide.createIcons();

        const metCount = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;

        if (metCount <= 2) {
            textEl.textContent = lang_weak;
            textEl.className = 'text-rose-500 font-bold';
        } else if (metCount < 5) {
            textEl.textContent = lang_medium;
            textEl.className = 'text-amber-500 font-bold';
        } else {
            textEl.textContent = lang_strong;
            textEl.className = 'text-emerald-500 font-black';
        }
    }
</script>

