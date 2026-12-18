<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'pt-BR'; ?>" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo gerarCsrfToken(); ?>">
    <title><?php echo htmlspecialchars($title ?? getConfig('site_name', 'Evo KB')); ?></title>

    <?php $favicon = getConfig('favicon_url'); if ($favicon): ?>
        <link rel="shortcut icon" href="<?php echo $favicon; ?>" type="image/x-icon">
    <?php endif; ?>

    <?php
    $primaryColor = getConfig('primary_color', '#2563eb');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $primaryColor)) {
        $primaryColor = '#2563eb';
    }
    $primaryRgb = function_exists('hexToRgbTriplet') ? hexToRgbTriplet($primaryColor) : '37 99 235';
    ?>

    <!-- Local Compiled Tailwind CSS (zero runtime CDN) -->
    <link href="<?php echo BASE_URL; ?>assets/css/app.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($primaryColor, ENT_QUOTES, 'UTF-8'); ?>;
            --primary-rgb: <?php echo $primaryRgb; ?>;
        }
    </style>
    <!-- Initialize Theme Immediately to prevent flash -->
    <script<?php echo function_exists('cspNonceAttr') ? cspNonceAttr() : ''; ?>>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>

    <!-- Local Lucide Icons & Font Awesome -->
    <script<?php echo function_exists('cspNonceAttr') ? cspNonceAttr() : ''; ?> src="<?php echo BASE_URL; ?>assets/vendor/lucide/lucide.min.js"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/vendor/fontawesome/css/all.min.css">

    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    
    <?php echo $extra_head ?? ''; ?>
</head>
<body class="bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300 flex flex-col min-h-full">

    <?php \Core\View::partial('navbar'); ?>

    <main class="flex-grow">
        <?php echo $content; ?>
    </main>

    <?php \Core\View::partial('footer'); ?>

    <script<?php echo function_exists('cspNonceAttr') ? cspNonceAttr() : ''; ?>>
        // Inicializar ícones Lucide
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Lógica do botão Voltar ao Topo flutuante (se existir)
        const backToTopBtn = document.getElementById('backToTop');
        if (backToTopBtn) {
            window.addEventListener('scroll', function () {
                const scrollHeight = document.documentElement.scrollHeight;
                const scrollPos = window.innerHeight + window.pageYOffset;

                if (scrollPos > (scrollHeight / 2)) {
                    backToTopBtn.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
                } else {
                    backToTopBtn.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
                }
            });
        }

        // Scripts do Navbar (Tema e Menu Mobile)
        const themeBtn = document.getElementById('themeToggle');
        const sunIcon = document.getElementById('sunIcon');
        const moonIcon = document.getElementById('moonIcon');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuIcon = document.getElementById('mobileMenuIcon');

        function updateIcons() {
            if (document.documentElement.classList.contains('dark')) {
                sunIcon?.classList.remove('hidden');
                moonIcon?.classList.add('hidden');
            } else {
                moonIcon?.classList.remove('hidden');
                sunIcon?.classList.add('hidden');
            }
        }

        updateIcons();

        themeBtn?.addEventListener('click', () => {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
            updateIcons();
        });

        mobileMenuBtn?.addEventListener('click', () => {
            mobileMenu?.classList.toggle('hidden');
            if (mobileMenu?.classList.contains('hidden')) {
                mobileMenuIcon?.setAttribute('d', 'M4 6h16M4 12h16M4 18h16');
            } else {
                mobileMenuIcon?.setAttribute('d', 'M6 18L18 6M6 6l12 12');
            }
        });
    </script>
    
    <?php if (getConfig('enable_cookie_notice', '0') === '1'):
        $cookieLaw = getConfig('cookie_law_type', 'lgpd');
        $privacyUrl = trim((string) getConfig('cookie_privacy_url', ''));
        if ($privacyUrl === '') {
            $privacyUrl = BASE_URL . 'privacidade';
        }
        $cookieConsentDays = (int) getConfig('cookie_consent_days', '365');
        if ($cookieConsentDays < 30) $cookieConsentDays = 30;
        $privacyLink = '';
        if (!empty($privacyUrl)) {
            $privacyLink = '<a href="' . htmlspecialchars($privacyUrl) . '" target="_blank" rel="noopener" class="font-bold text-primary-600 dark:text-primary-400 underline underline-offset-2 hover:no-underline">';
        }
    ?>
    <!-- Cookie Overlay -->
    <div id="cookieOverlay" class="fixed inset-0 z-[9998] bg-black/20 backdrop-blur-[1px] transition-opacity duration-500 opacity-0 pointer-events-none"></div>
    <!-- Cookie Consent Banner -->
    <div id="cookieConsent" role="dialog" aria-modal="true" aria-label="<?php echo __('cookie_aria_label'); ?>" tabindex="-1" class="fixed bottom-0 left-0 right-0 z-[9999] transition-all duration-500 translate-y-full outline-none">
        <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-700 shadow-2xl shadow-black/20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-5">

                <?php if ($cookieLaw === 'lgpd'): ?>
                <!-- LGPD Banner (Brasil) -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <div class="flex items-start gap-3 flex-1">
                        <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0 mt-0.5">
                            <i data-lucide="cookie" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
                        </div>
                        <div class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            <p><?php echo __('cookie_lgpd_text'); ?>
                            <?php if (!empty($privacyUrl)): ?>
                                <?php echo __('cookie_lgpd_privacy_link', ['link' => $privacyLink . __('cookie_privacy_policy') . '</a>']); ?>
                            <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0 w-full sm:w-auto">
                        <button onclick="handleCookieConsent('rejected')"
                            class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 rounded-xl transition-colors">
                            <?php echo __('cookie_btn_reject'); ?>
                        </button>
                        <button onclick="handleCookieConsent('accepted')"
                            class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-lg shadow-primary-500/20 transition-colors">
                            <?php echo __('cookie_btn_accept'); ?>
                        </button>
                    </div>
                </div>

                <?php elseif ($cookieLaw === 'gdpr'): ?>
                <!-- GDPR Banner (Europa) -->
                <div class="space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0 mt-0.5">
                            <i data-lucide="shield-check" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
                        </div>
                        <div class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            <p><?php echo __('cookie_gdpr_text'); ?>
                            <?php if (!empty($privacyUrl)): ?>
                                <?php echo __('cookie_gdpr_privacy_link', ['link' => $privacyLink . __('cookie_privacy_policy') . '</a>']); ?>
                            <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 pl-0 sm:pl-12">
                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 dark:bg-zinc-800 text-sm cursor-not-allowed opacity-70">
                            <input type="checkbox" checked disabled class="w-4 h-4 rounded text-primary-600">
                            <span class="font-medium text-slate-500 dark:text-slate-400"><?php echo __('cookie_gdpr_necessary'); ?></span>
                        </label>
                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-sm cursor-pointer transition-colors">
                            <input type="checkbox" id="gdpr_analytics" class="w-4 h-4 rounded text-primary-600">
                            <span class="font-medium text-slate-600 dark:text-slate-300"><?php echo __('cookie_gdpr_analytics'); ?></span>
                        </label>
                        <label class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-sm cursor-pointer transition-colors">
                            <input type="checkbox" id="gdpr_marketing" class="w-4 h-4 rounded text-primary-600">
                            <span class="font-medium text-slate-600 dark:text-slate-300"><?php echo __('cookie_gdpr_marketing'); ?></span>
                        </label>
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pl-0 sm:pl-12">
                        <button onclick="handleCookieConsent('rejected')"
                            class="px-5 py-2.5 text-sm font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 rounded-xl transition-colors">
                            <?php echo __('cookie_btn_reject_all'); ?>
                        </button>
                        <button onclick="handleGdprConsent()"
                            class="px-5 py-2.5 text-sm font-bold text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/30 hover:bg-primary-100 dark:hover:bg-primary-900/50 rounded-xl transition-colors">
                            <?php echo __('cookie_btn_accept_selected'); ?>
                        </button>
                        <button onclick="handleCookieConsent('accepted', {analytics: true, marketing: true})"
                            class="px-5 py-2.5 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-lg shadow-primary-500/20 transition-colors">
                            <?php echo __('cookie_btn_accept_all'); ?>
                        </button>
                    </div>
                </div>

                <?php elseif ($cookieLaw === 'ccpa'): ?>
                <!-- CCPA Banner (EUA) -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <div class="flex items-start gap-3 flex-1">
                        <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0 mt-0.5">
                            <i data-lucide="eye-off" class="w-5 h-5 text-primary-600 dark:text-primary-400"></i>
                        </div>
                        <div class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            <p><?php echo __('cookie_ccpa_text'); ?>
                            <?php if (!empty($privacyUrl)): ?>
                                <?php echo $privacyLink . __('cookie_privacy_policy') . '</a>. '; ?>
                            <?php endif; ?>
                            <?php echo __('cookie_ccpa_rights'); ?>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0 w-full sm:w-auto">
                        <button onclick="handleCookieConsent('opted_out')"
                            class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 rounded-xl transition-colors whitespace-nowrap">
                            <?php echo __('cookie_btn_opt_out'); ?>
                        </button>
                        <button onclick="handleCookieConsent('accepted')"
                            class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-lg shadow-primary-500/20 transition-colors">
                            OK
                        </button>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
    <script<?php echo function_exists('cspNonceAttr') ? cspNonceAttr() : ''; ?>>
        // ── API Pública window.CookieConsent ──
        window.CookieConsent = (function() {
            var CONSENT_DAYS = <?php echo $cookieConsentDays; ?>;
            var LAW = '<?php echo $cookieLaw; ?>';
            var _callbacks = [];

            function _getData() {
                try { return JSON.parse(localStorage.getItem('cookie_consent_data')) || null; } catch(e) { return null; }
            }

            function _isExpired(data) {
                if (!data || !data.date) return true;
                var diff = (new Date() - new Date(data.date)) / (1000 * 60 * 60 * 24);
                return diff > CONSENT_DAYS;
            }

            return {
                /** Retorna o status atual: 'accepted','rejected','partial','opted_out' ou null */
                getStatus: function() {
                    var data = _getData();
                    if (!data || _isExpired(data)) return null;
                    return data.consent;
                },
                /** Retorna os dados completos do consentimento */
                getData: function() {
                    var data = _getData();
                    if (!data || _isExpired(data)) return null;
                    return data;
                },
                /** Verifica se uma categoria foi permitida (analytics, marketing) */
                isAllowed: function(category) {
                    var data = _getData();
                    if (!data || _isExpired(data)) return false;
                    if (data.consent === 'accepted') return true;
                    if (data.consent === 'rejected' || data.consent === 'opted_out') return false;
                    if (data.categories) return !!data.categories[category];
                    return false;
                },
                /** Registra callback para quando o consentimento for dado */
                onConsent: function(fn) { _callbacks.push(fn); },
                /** @internal Dispara callbacks */
                _fire: function(data) { _callbacks.forEach(function(fn) { try { fn(data); } catch(e) {} }); },
                /** Lei configurada */
                law: LAW,
                /** Dias de expiração */
                expiryDays: CONSENT_DAYS
            };
        })();

        // ── Inicialização ──
        (function() {
            var status = window.CookieConsent.getStatus();

            if (!status) {
                // Limpar dados expirados
                localStorage.removeItem('cookie_consent');
                localStorage.removeItem('cookie_consent_data');
                document.cookie = 'cookie_consent=; Max-Age=0; path=/; SameSite=Lax';

                setTimeout(function() {
                    var banner = document.getElementById('cookieConsent');
                    var overlay = document.getElementById('cookieOverlay');
                    if (banner) {
                        banner.classList.remove('translate-y-full');
                        if (overlay) overlay.classList.remove('opacity-0', 'pointer-events-none');
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                        // Focus no banner para acessibilidade
                        banner.focus();
                    }
                }, 800);
            }
        })();

        function handleCookieConsent(choice, categories) {
            var days = window.CookieConsent.expiryDays;
            var data = {
                consent: choice,
                date: new Date().toISOString(),
                law: window.CookieConsent.law
            };
            if (categories) data.categories = categories;
            localStorage.setItem('cookie_consent', choice);
            localStorage.setItem('cookie_consent_data', JSON.stringify(data));
            document.cookie = 'cookie_consent=' + choice + '; Max-Age=' + (days * 86400) + '; path=/; SameSite=Lax';

            window.CookieConsent._fire(data);
            closeBanner();
        }

        <?php if ($cookieLaw === 'gdpr'): ?>
        function handleGdprConsent() {
            var analytics = document.getElementById('gdpr_analytics')?.checked || false;
            var marketing = document.getElementById('gdpr_marketing')?.checked || false;
            var choice = (analytics || marketing) ? 'partial' : 'rejected';
            handleCookieConsent(choice, {analytics: analytics, marketing: marketing});
        }
        <?php endif; ?>

        function closeBanner() {
            var banner = document.getElementById('cookieConsent');
            var overlay = document.getElementById('cookieOverlay');
            if (banner) {
                banner.classList.add('translate-y-full');
                if (overlay) {
                    overlay.classList.add('opacity-0', 'pointer-events-none');
                }
                setTimeout(function() {
                    banner.remove();
                    if (overlay) overlay.remove();
                }, 500);
            }
        }

        function reopenCookieConsent() {
            localStorage.removeItem('cookie_consent');
            localStorage.removeItem('cookie_consent_data');
            document.cookie = 'cookie_consent=; Max-Age=0; path=/; SameSite=Lax';
            window.location.reload();
        }

        // ESC fecha o banner
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                var banner = document.getElementById('cookieConsent');
                if (banner && !banner.classList.contains('translate-y-full')) {
                    handleCookieConsent('rejected');
                }
            }
        });
    </script>
    <?php endif; ?>

    <script>
        window.submitPostAction = function (action, params) {
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = action;
            form.style.display = 'none';
            var tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = 'csrf_token';
            tokenInput.value = (params && params.csrf_token) || (tokenMeta ? tokenMeta.content : '');
            form.appendChild(tokenInput);
            if (params) {
                Object.keys(params).forEach(function (key) {
                    if (key === 'csrf_token') return;
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = params[key];
                    form.appendChild(input);
                });
            }
            document.body.appendChild(form);
            form.submit();
        };
    </script>
    <?php echo $extra_scripts ?? ''; ?>
</body>
</html>
