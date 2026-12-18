<?php
if (!isset($configs)) {
    http_response_code(403);
    exit;
}
?>
<section id="ia"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-8">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('settings_ai_title'); ?>
    </h3>

    <label class="flex items-center justify-between p-6 rounded-3xl bg-primary-600 text-white shadow-xl cursor-pointer">
        <span class="text-lg font-black italic"><?php echo __('settings_ai_search'); ?></span>
        <input type="checkbox" name="enable_ai_search" value="1" <?php echo ($configs['enable_ai_search'] ?? '0') == '1' ? 'checked' : ''; ?>
            class="w-6 h-6 rounded border-white bg-white/20">
    </label>

    <div class="space-y-2">
        <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_ai_provider'); ?></label>
        <select name="ai_provider" id="ai_selector"
            class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-bold">
            <option value="gemini" <?php echo ($configs['ai_provider'] ?? '') == 'gemini' ? 'selected' : ''; ?>><?php echo __('ai_provider_gemini'); ?></option>
            <option value="openai" <?php echo ($configs['ai_provider'] ?? '') == 'openai' ? 'selected' : ''; ?>><?php echo __('ai_provider_openai'); ?></option>
            <option value="grok" <?php echo ($configs['ai_provider'] ?? '') == 'grok' ? 'selected' : ''; ?>><?php echo __('ai_provider_grok'); ?></option>
            <option value="deepseek" <?php echo ($configs['ai_provider'] ?? '') == 'deepseek' ? 'selected' : ''; ?>><?php echo __('ai_provider_deepseek'); ?></option>
            <option value="anthropic" <?php echo ($configs['ai_provider'] ?? '') == 'anthropic' ? 'selected' : ''; ?>><?php echo __('ai_provider_anthropic'); ?></option>
            <option value="groq" <?php echo ($configs['ai_provider'] ?? '') == 'groq' ? 'selected' : ''; ?>><?php echo __('ai_provider_groq'); ?></option>
            <option value="ollama" <?php echo ($configs['ai_provider'] ?? '') == 'ollama' ? 'selected' : ''; ?>><?php echo __('ai_provider_ollama'); ?></option>
            <option value="openrouter" <?php echo ($configs['ai_provider'] ?? '') == 'openrouter' ? 'selected' : ''; ?>><?php echo __('ai_provider_openrouter'); ?></option>
        </select>
    </div>

    <div id="ai_configs_container">
        <?php
        $providers = [
            'gemini' => __('ai_provider_gemini'),
            'openai' => __('ai_provider_openai'),
            'grok' => __('ai_provider_grok'),
            'deepseek' => __('ai_provider_deepseek'),
            'anthropic' => __('ai_provider_anthropic'),
            'groq' => __('ai_provider_groq'),
            'ollama' => __('ai_provider_ollama'),
            'openrouter' => __('ai_provider_openrouter')
        ];
        foreach ($providers as $key => $label): ?>
            <div id="config_<?php echo $key; ?>"
                class="ai-config-group space-y-4 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 hidden">
                <p class="text-sm font-black text-primary-600 uppercase"><?php echo $label; ?></p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_ai_api_key'); ?></label>
                        <input type="password" name="api_key_<?php echo $key; ?>"
                            value=""
                            placeholder="<?php echo htmlspecialchars(maskedSecretPlaceholder($configs['api_key_' . $key] ?? '')); ?>"
                            autocomplete="new-password"
                            class="w-full px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
                        <p class="text-[9px] text-slate-400"><?php echo __('settings_keep_existing_secret_hint'); ?></p>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_ai_model'); ?></label>
                        <input type="text" name="model_<?php echo $key; ?>"
                            value="<?php echo htmlspecialchars($configs['model_' . $key] ?? ''); ?>"
                            class="w-full px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section id="email"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __("settings_email_section"); ?>
    </h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_email_method'); ?></label>
            <select name="email_method" id="email_method_selector"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none font-bold">
                <option value="php_mail" <?php echo ($configs['email_method'] ?? '') == 'php_mail' ? 'selected' : ''; ?>><?php echo __('settings_email_method_php'); ?></option>
                <option value="smtp" <?php echo ($configs['email_method'] ?? '') == 'smtp' ? 'selected' : ''; ?>><?php echo __('settings_email_method_smtp'); ?></option>
                <option value="resend" <?php echo ($configs['email_method'] ?? '') == 'resend' ? 'selected' : ''; ?>><?php echo __('settings_email_method_resend'); ?></option>
                <option value="formsubmit" <?php echo ($configs['email_method'] ?? '') == 'formsubmit' ? 'selected' : ''; ?>><?php echo __('settings_email_method_formsubmit'); ?></option>
            </select>
        </div>
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_email_sender_name'); ?></label>
            <input type="text" name="smtp_from_name"
                value="<?php echo htmlspecialchars($configs['smtp_from_name'] ?? 'Evo KB'); ?>"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none">
        </div>
    </div>

    <div id="config_email_smtp"
        class="email-config-group space-y-4 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 hidden">
        <p class="text-sm font-black text-primary-600 uppercase"><?php echo __("settings_smtp_settings"); ?></p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="text" name="smtp_host"
                value="<?php echo htmlspecialchars($configs['smtp_host'] ?? ''); ?>"
                placeholder="<?php echo __("placeholder_smtp_host"); ?>"
                class="px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <input type="text" name="smtp_port"
                value="<?php echo htmlspecialchars($configs['smtp_port'] ?? '587'); ?>"
                placeholder="<?php echo __("placeholder_smtp_port"); ?>"
                class="px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <input type="text" name="smtp_user"
                value="<?php echo htmlspecialchars($configs['smtp_user'] ?? ''); ?>"
                placeholder="<?php echo __("placeholder_smtp_user"); ?>"
                class="px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <input type="password" name="smtp_pass"
                value=""
                placeholder="<?php echo htmlspecialchars(maskedSecretPlaceholder($configs['smtp_pass'] ?? '') ?: __("placeholder_smtp_pass")); ?>"
                autocomplete="new-password"
                class="px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <input type="email" name="smtp_from"
                value="<?php echo htmlspecialchars($configs['smtp_from'] ?? ''); ?>"
                placeholder="<?php echo __("placeholder_smtp_from"); ?>"
                class="md:col-span-2 px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
        </div>
    </div>

    <div id="config_email_resend"
        class="email-config-group space-y-4 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 hidden">
        <p class="text-sm font-black text-primary-600 uppercase"><?php echo __("settings_resend_settings"); ?></p>
        <div class="space-y-2">
            <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_resend_api_key"); ?></label>
            <input type="password" name="email_api_key"
                value=""
                placeholder="<?php echo htmlspecialchars(maskedSecretPlaceholder($configs['email_api_key'] ?? '')); ?>"
                autocomplete="new-password"
                class="w-full px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <p class="text-[9px] text-slate-400"><?php echo __('settings_keep_existing_secret_hint'); ?></p>
            <p class="text-[9px] text-slate-400"><?php echo __('settings_resend_hint'); ?></p>
        </div>
    </div>

    <div id="config_email_formsubmit"
        class="email-config-group space-y-4 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 hidden">
        <p class="text-sm font-black text-primary-600 uppercase"><?php echo __("settings_formsubmit_title"); ?></p>
        <div class="space-y-2">
            <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_formsubmit_id"); ?></label>
            <input type="text" name="formsubmit_id"
                value="<?php echo htmlspecialchars($configs['formsubmit_id'] ?? ''); ?>"
                class="w-full px-4 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none">
            <p class="text-[10px] text-primary-500 font-bold italic"><?php echo __("settings_formsubmit_hint"); ?></p>
        </div>
    </div>
</section>

<section id="redes"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
            <?php echo __("settings_social_title"); ?>
        </h3>
        <button type="button" onclick="addSocialRow()"
            class="px-4 py-2 bg-slate-100 dark:bg-slate-800 text-primary-600 rounded-xl font-bold text-xs uppercase transition-all flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i> <?php echo __("settings_social_add_btn"); ?>
        </button>
    </div>

    <div id="socialContainer" class="space-y-4">
        <?php
        $socialOptions = [
            'Facebook' => 'fa-brands fa-facebook',
            'YouTube' => 'fa-brands fa-youtube',
            'WhatsApp' => 'fa-brands fa-whatsapp',
            'Instagram' => 'fa-brands fa-instagram',
            'WeChat' => 'fa-brands fa-weixin',
            'TikTok' => 'fa-brands fa-tiktok',
            'Facebook Messenger' => 'fa-brands fa-facebook-messenger',
            'Douyin' => 'fa-solid fa-video',
            'QQ' => 'fa-brands fa-qq',
            'Weibo' => 'fa-brands fa-weibo',
            'Kuaishou' => 'fa-solid fa-play-circle',
            'Snapchat' => 'fa-brands fa-snapchat',
            'Qzone' => 'fa-solid fa-star',
            'Telegram' => 'fa-brands fa-telegram',
            'Pinterest' => 'fa-brands fa-pinterest',
            'Twitter (X)' => 'fa-brands fa-x-twitter',
            'Reddit' => 'fa-brands fa-reddit',
            'LinkedIn' => 'fa-brands fa-linkedin',
            'Quora' => 'fa-brands fa-quora',
            'Viber' => 'fa-brands fa-viber',
            'imo' => 'fa-solid fa-comment',
            'LINE' => 'fa-brands fa-line',
            'Picsart' => 'fa-solid fa-image',
            'Likee' => 'fa-solid fa-heart',
            'Discord' => 'fa-brands fa-discord',
            'Twitch' => 'fa-brands fa-twitch',
            'Stack Exchange' => 'fa-brands fa-stack-exchange',
            'Tieba' => 'fa-solid fa-comments'
        ];
        foreach ($sociais as $s): ?>
            <div class="social-row grid grid-cols-1 md:grid-cols-3 gap-4 p-4 bg-slate-50 dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 relative group">
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_platform"); ?></label>
                    <select name="social_nome[]" onchange="updateRowIcon(this)"
                        class="w-full px-3 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none text-sm font-bold">
                        <?php foreach ($socialOptions as $name => $icon): ?>
                            <option value="<?php echo $name; ?>" data-icon="<?php echo $icon; ?>" <?php echo ($s['nome'] == $name) ? 'selected' : ''; ?>><?php echo $name; ?></option>
                        <?php endforeach; ?>
                        <option value="Outra" data-icon="fa-solid fa-share-nodes" <?php echo (!isset($socialOptions[$s['nome']])) ? 'selected' : ''; ?>>
                            <?php echo __('settings_social_other'); ?>
                        </option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_url"); ?></label>
                    <input type="url" name="social_url[]"
                        value="<?php echo htmlspecialchars($s['url']); ?>"
                        class="w-full px-3 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none text-sm"
                        placeholder="https://...">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_icon"); ?></label>
                    <div class="flex items-center gap-2">
                        <input type="text" name="social_icone[]"
                            value="<?php echo htmlspecialchars($s['icone']); ?>"
                            class="social-icon-input w-full px-3 py-2 rounded-lg border bg-slate-100 dark:bg-slate-800/50 outline-none text-sm"
                            readonly>
                        <button type="button" onclick="this.closest('.social-row').remove()"
                            class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
