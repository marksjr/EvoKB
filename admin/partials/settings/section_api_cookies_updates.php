<?php
if (!isset($configs)) {
    http_response_code(403);
    exit;
}
$currentLaw = $configs['cookie_law_type'] ?? 'lgpd';
?>
<section id="api"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('settings_api_title'); ?>
    </h3>

    <div class="p-6 rounded-2xl bg-primary-50 dark:bg-primary-900/20 border border-primary-100 dark:border-primary-800">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-primary-600 text-white rounded-xl shadow-lg shadow-primary-500/30">
                <i data-lucide="key" class="w-6 h-6"></i>
            </div>
            <div class="space-y-2 flex-1">
                <h4 class="font-bold text-primary-900 dark:text-primary-300">
                    <?php echo __('settings_api_secret_title'); ?>
                </h4>
                <p class="text-xs text-primary-700 dark:text-primary-400 leading-relaxed">
                    <?php echo __('settings_api_secret_desc'); ?>
                </p>

                <div class="mt-4 relative">
                    <label class="text-[10px] font-black uppercase text-primary-400 mb-1 block"><?php echo __('settings_api_current_key'); ?></label>
                    <div class="flex items-center gap-2">
                        <input type="password" name="api_secret" id="apiSecretField"
                            value="<?php echo htmlspecialchars($configs['api_secret'] ?? ''); ?>"
                            class="w-full px-4 py-3 rounded-xl bg-white dark:bg-zinc-950 border border-primary-200 dark:border-primary-800 text-slate-600 dark:text-slate-300 font-mono text-sm outline-none focus:ring-2 focus:ring-primary-500">
                        <button type="button" onclick="toggleApiSecret()"
                            class="p-3 bg-white dark:bg-slate-800 border border-primary-200 dark:border-primary-800 rounded-xl text-primary-600 transition-colors"
                            title="<?php echo __('btn_show_hide'); ?>">
                            <i data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                        <button type="button" onclick="copyApiSecret()"
                            class="p-3 bg-primary-600 text-white rounded-xl shadow-lg transition-colors"
                            title="<?php echo __('btn_copy'); ?>">
                            <i data-lucide="copy" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700">
        <h4 class="font-bold text-sm mb-4 flex items-center gap-2">
            <i data-lucide="book-open" class="w-4 h-4 text-slate-400"></i>
            <?php echo __('settings_api_docs_title'); ?>
        </h4>
        <div class="space-y-2 text-xs text-slate-500 font-mono bg-white dark:bg-zinc-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <p><span class="text-rose-500">POST</span>
                <?php echo htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . 'api/external-data'); ?>
            </p>
            <p class="text-slate-400"><?php echo __("settings_api_headers"); ?></p>
            <p class="pl-4">Content-Type: application/json</p>
            <p class="pl-4">X-API-KEY: <span class="text-emerald-500"><?php echo __("settings_api_key_placeholder"); ?></span></p>
            <p class="text-slate-400 mt-2"><?php echo __("settings_api_body_example"); ?></p>
            <pre class="pl-4 text-[10px] text-slate-500">{
  "external_id": "12345",
  "data": {
    "Vendas": "R$ 5000",
    "Meta": "100%"
  }
}</pre>
        </div>
    </div>
</section>

<section id="cookies"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('settings_cookies_title'); ?>
    </h3>

    <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
        <?php echo __('settings_cookies_desc'); ?>
    </p>

    <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 cursor-pointer">
        <span class="font-bold"><?php echo __('settings_cookies_enable'); ?></span>
        <input type="checkbox" name="enable_cookie_notice" id="enable_cookie_notice" value="1"
            <?php echo ($configs['enable_cookie_notice'] ?? '0') == '1' ? 'checked' : ''; ?>
            class="w-6 h-6 rounded border-slate-300 text-primary-600">
    </label>

    <div id="cookie_settings_panel" class="space-y-6 <?php echo ($configs['enable_cookie_notice'] ?? '0') == '1' ? '' : 'hidden'; ?>">
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_cookies_law_label'); ?></label>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php
                $laws = [
                    'lgpd' => ['flag' => '🇧🇷', 'name' => 'LGPD', 'region' => __('settings_cookies_law_brazil')],
                    'gdpr' => ['flag' => '🇪🇺', 'name' => 'GDPR', 'region' => __('settings_cookies_law_europe')],
                    'ccpa' => ['flag' => '🇺🇸', 'name' => 'CCPA', 'region' => __('settings_cookies_law_usa')],
                ];
                foreach ($laws as $lawKey => $lawInfo): ?>
                    <label class="cookie-law-option relative flex flex-col items-center gap-2 p-4 rounded-2xl border-2 cursor-pointer transition-all <?php echo $currentLaw === $lawKey ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:border-slate-300'; ?>">
                        <input type="radio" name="cookie_law_type" value="<?php echo $lawKey; ?>" class="sr-only" <?php echo $currentLaw === $lawKey ? 'checked' : ''; ?>>
                        <span class="text-2xl"><?php echo $lawInfo['flag']; ?></span>
                        <span class="font-black text-sm"><?php echo $lawInfo['name']; ?></span>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400 text-center"><?php echo $lawInfo['region']; ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="law_info_lgpd" class="law-info p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 <?php echo $currentLaw === 'lgpd' ? '' : 'hidden'; ?>">
            <div class="flex items-start gap-3">
                <span class="text-lg flex-shrink-0">🇧🇷</span>
                <div class="text-xs text-emerald-700 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold"><?php echo __('settings_cookies_lgpd_title'); ?></p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><?php echo __('settings_cookies_lgpd_rule1'); ?></li>
                        <li><?php echo __('settings_cookies_lgpd_rule2'); ?></li>
                        <li><?php echo __('settings_cookies_lgpd_rule3'); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="law_info_gdpr" class="law-info p-4 rounded-2xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 <?php echo $currentLaw === 'gdpr' ? '' : 'hidden'; ?>">
            <div class="flex items-start gap-3">
                <span class="text-lg flex-shrink-0">🇪🇺</span>
                <div class="text-xs text-blue-700 dark:text-blue-300 leading-relaxed space-y-1">
                    <p class="font-bold"><?php echo __('settings_cookies_gdpr_title'); ?></p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><?php echo __('settings_cookies_gdpr_rule1'); ?></li>
                        <li><?php echo __('settings_cookies_gdpr_rule2'); ?></li>
                        <li><?php echo __('settings_cookies_gdpr_rule3'); ?></li>
                        <li><?php echo __('settings_cookies_gdpr_rule4'); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="law_info_ccpa" class="law-info p-4 rounded-2xl bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800 <?php echo $currentLaw === 'ccpa' ? '' : 'hidden'; ?>">
            <div class="flex items-start gap-3">
                <span class="text-lg flex-shrink-0">🇺🇸</span>
                <div class="text-xs text-violet-700 dark:text-violet-300 leading-relaxed space-y-1">
                    <p class="font-bold"><?php echo __('settings_cookies_ccpa_title'); ?></p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><?php echo __('settings_cookies_ccpa_rule1'); ?></li>
                        <li><?php echo __('settings_cookies_ccpa_rule2'); ?></li>
                        <li><?php echo __('settings_cookies_ccpa_rule3'); ?></li>
                        <li><?php echo __('settings_cookies_ccpa_rule4'); ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2 space-y-2">
                <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_cookies_privacy_url'); ?></label>
                <input type="url" name="cookie_privacy_url"
                    value="<?php echo htmlspecialchars($configs['cookie_privacy_url'] ?? ''); ?>"
                    placeholder="https://seusite.com/privacidade"
                    class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500">
                <p class="text-[10px] text-slate-400 italic"><?php echo __('settings_cookies_privacy_url_hint'); ?></p>
            </div>
            <div class="space-y-2">
                <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_cookies_expiry_label'); ?></label>
                <input type="number" name="cookie_consent_days" min="30" max="730"
                    value="<?php echo htmlspecialchars($configs['cookie_consent_days'] ?? '365'); ?>"
                    class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-bold">
                <p class="text-[10px] text-slate-400 italic"><?php echo __('settings_cookies_expiry_hint'); ?></p>
            </div>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_cookies_preview_label'); ?></label>
                <button type="button" id="togglePreview" class="text-[10px] font-bold text-primary-600 hover:text-primary-700 uppercase tracking-wider flex items-center gap-1">
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    <?php echo __('settings_cookies_preview_toggle'); ?>
                </button>
            </div>
            <div id="cookiePreviewWrapper" class="hidden">
                <div class="rounded-2xl border-2 border-dashed border-slate-200 dark:border-slate-700 overflow-hidden">
                    <div id="preview_lgpd" class="cookie-preview bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-700 shadow-inner <?php echo $currentLaw !== 'lgpd' ? 'hidden' : ''; ?>">
                        <div class="px-6 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="flex items-start gap-3 flex-1">
                                <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0">
                                    <i data-lucide="cookie" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed"><?php echo __('cookie_lgpd_text'); ?></p>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="px-4 py-2 text-xs font-bold text-slate-500 bg-slate-100 dark:bg-zinc-800 rounded-lg"><?php echo __('cookie_btn_reject'); ?></span>
                                <span class="px-4 py-2 text-xs font-bold text-white bg-primary-600 rounded-lg"><?php echo __('cookie_btn_accept'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div id="preview_gdpr" class="cookie-preview bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-700 shadow-inner <?php echo $currentLaw !== 'gdpr' ? 'hidden' : ''; ?>">
                        <div class="px-6 py-4 space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0">
                                    <i data-lucide="shield-check" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed"><?php echo __('cookie_gdpr_text'); ?></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-10">
                                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded bg-slate-100 dark:bg-zinc-800 text-[10px] font-medium text-slate-400 opacity-60">
                                    <input type="checkbox" checked disabled class="w-3 h-3 rounded"> <?php echo __('cookie_gdpr_necessary'); ?>
                                </span>
                                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded bg-slate-100 dark:bg-zinc-800 text-[10px] font-medium text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" disabled class="w-3 h-3 rounded"> <?php echo __('cookie_gdpr_analytics'); ?>
                                </span>
                                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded bg-slate-100 dark:bg-zinc-800 text-[10px] font-medium text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" disabled class="w-3 h-3 rounded"> <?php echo __('cookie_gdpr_marketing'); ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-2 pl-10">
                                <span class="px-3 py-1.5 text-[10px] font-bold text-slate-500 bg-slate-100 dark:bg-zinc-800 rounded-lg"><?php echo __('cookie_btn_reject_all'); ?></span>
                                <span class="px-3 py-1.5 text-[10px] font-bold text-primary-600 bg-primary-50 dark:bg-primary-900/30 rounded-lg"><?php echo __('cookie_btn_accept_selected'); ?></span>
                                <span class="px-3 py-1.5 text-[10px] font-bold text-white bg-primary-600 rounded-lg"><?php echo __('cookie_btn_accept_all'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div id="preview_ccpa" class="cookie-preview bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-700 shadow-inner <?php echo $currentLaw !== 'ccpa' ? 'hidden' : ''; ?>">
                        <div class="px-6 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="flex items-start gap-3 flex-1">
                                <div class="p-2 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex-shrink-0">
                                    <i data-lucide="eye-off" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed"><?php echo __('cookie_ccpa_text'); ?> <?php echo __('cookie_ccpa_rights'); ?></p>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="px-4 py-2 text-xs font-bold text-slate-500 bg-slate-100 dark:bg-zinc-800 rounded-lg whitespace-nowrap"><?php echo __('cookie_btn_opt_out'); ?></span>
                                <span class="px-4 py-2 text-xs font-bold text-white bg-primary-600 rounded-lg">OK</span>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="text-[10px] text-slate-400 italic text-center mt-1"><?php echo __('settings_cookies_preview_hint'); ?></p>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800">
            <div class="flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                <div class="text-xs text-amber-700 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold"><?php echo __('settings_cookies_how_title'); ?></p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><?php echo __('settings_cookies_how1'); ?></li>
                        <li><?php echo __('settings_cookies_how2'); ?></li>
                        <li><?php echo __('settings_cookies_how3'); ?></li>
                        <li><?php echo __('settings_cookies_how4'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="updates"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('menu_updates'); ?>
    </h3>

    <div class="flex items-center gap-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800">
        <span class="text-xs font-black uppercase text-slate-400"><?php echo __('updates_current_version'); ?>:</span>
        <span class="font-mono font-black text-primary-600">v<?php echo htmlspecialchars(getConfig('app_version', '1.0.0')); ?></span>
    </div>

    <div class="space-y-2">
        <label class="text-xs font-black uppercase text-slate-400">URL do Manifesto de Atualizações (HTTPS obrigatório)</label>
        <input type="url" name="update_manifest_url"
            value="<?php echo htmlspecialchars($configs['update_manifest_url'] ?? ''); ?>"
            placeholder="https://exemplo.com/manifest.json"
            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-mono text-sm">
        <p class="text-xs text-slate-400">Manifesto assinado contendo version, download_url, sha256 e signature.</p>
    </div>

    <div class="space-y-2">
        <label class="text-xs font-black uppercase text-slate-400">Chave Pública RSA (PEM) para Verificação de Assinatura</label>
        <textarea name="update_manifest_public_key" rows="4"
            placeholder="-----BEGIN PUBLIC KEY-----&#10;...&#10;-----END PUBLIC KEY-----"
            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-mono text-xs"><?php echo htmlspecialchars($configs['update_manifest_public_key'] ?? ''); ?></textarea>
        <p class="text-xs text-slate-400">Alternativamente, configure via variável de ambiente <code>UPDATE_MANIFEST_PUBLIC_KEY</code>.</p>
    </div>

    <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 cursor-pointer">
        <span class="font-bold text-sm">Permitir execução automática de SQL de atualização (uso avançado)</span>
        <input type="checkbox" name="update_allow_sql_migrations" value="1" <?php echo ($configs['update_allow_sql_migrations'] ?? '0') == '1' ? 'checked' : ''; ?>
            class="w-6 h-6 rounded border-slate-300 text-primary-600">
    </label>

    <a href="<?php echo BASE_URL; ?>admin/updates"
        class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 text-white rounded-xl font-bold text-sm hover:bg-primary-700 transition-all">
        <i data-lucide="download-cloud" class="w-4 h-4"></i>
        <?php echo __('updates_check'); ?>
    </a>
</section>
