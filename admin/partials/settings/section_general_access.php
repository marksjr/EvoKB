<?php
if (!isset($configs)) {
    http_response_code(403);
    exit;
}
?>
<section id="geral"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-6">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('settings_branding_title'); ?>
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b dark:border-slate-800">
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_logo_type'); ?></label>
            <select name="logo_type" id="logo_type_selector"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-bold">
                <option value="text" <?php echo ($configs['logo_type'] ?? 'text') == 'text' ? 'selected' : ''; ?>><?php echo __('settings_logo_type_text'); ?></option>
                <option value="custom_text" <?php echo ($configs['logo_type'] ?? '') == 'custom_text' ? 'selected' : ''; ?>><?php echo __('settings_logo_type_custom'); ?></option>
                <option value="url" <?php echo ($configs['logo_type'] ?? '') == 'url' ? 'selected' : ''; ?>><?php echo __('settings_logo_type_url'); ?></option>
                <option value="upload" <?php echo ($configs['logo_type'] ?? '') == 'upload' ? 'selected' : ''; ?>><?php echo __('settings_logo_type_upload'); ?></option>
            </select>
        </div>

        <div id="config_logo_custom_text" class="logo-config-group space-y-2 hidden">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_logo_text'); ?></label>
            <input type="text" name="logo_text"
                value="<?php echo htmlspecialchars($configs['logo_text'] ?? ''); ?>"
                placeholder="Ex: EVO KB"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500">
        </div>

        <div id="config_logo_url" class="logo-config-group space-y-2 hidden">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_logo_image_url'); ?></label>
            <input type="text" name="site_logo_url"
                value="<?php echo htmlspecialchars($configs['site_logo_url'] ?? ''); ?>"
                placeholder="https://..."
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500">
        </div>

        <div id="config_logo_upload" class="logo-config-group space-y-2 hidden">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_logo_upload'); ?></label>
            <div class="flex items-center gap-4">
                <input type="file" name="logo_upload" accept="image/jpeg,image/png,image/gif,image/webp"
                    class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-600 file:text-white">
                <?php if (!empty($configs['logo_upload_path'])): ?>
                    <img src="<?php echo htmlspecialchars($configs['logo_upload_path']); ?>"
                        class="h-24 w-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white shadow-sm">
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_site_name'); ?></label>
            <input type="text" name="site_name"
                value="<?php echo htmlspecialchars($configs['site_name'] ?? ''); ?>"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500">
        </div>
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_site_tagline_label'); ?></label>
            <input type="text" name="site_tagline"
                value="<?php echo htmlspecialchars($configs['site_tagline'] ?? ''); ?>"
                class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500">
        </div>
    </div>

    <div class="space-y-2">
        <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_date_format'); ?></label>
        <select name="date_format"
            class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500 font-bold">
            <option value="d/m/Y" <?php echo ($configs['date_format'] ?? 'd/m/Y') == 'd/m/Y' ? 'selected' : ''; ?>><?php echo __('date_fmt_dmy'); ?></option>
            <option value="m/d/Y" <?php echo ($configs['date_format'] ?? '') == 'm/d/Y' ? 'selected' : ''; ?>><?php echo __('date_fmt_mdy'); ?></option>
            <option value="Y-m-d" <?php echo ($configs['date_format'] ?? '') == 'Y-m-d' ? 'selected' : ''; ?>><?php echo __('date_fmt_ymd'); ?></option>
        </select>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b dark:border-slate-800">
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_favicon_upload'); ?></label>
            <div class="flex items-center gap-4">
                <input type="file" name="favicon_upload" accept=".ico,image/png,image/jpeg,image/webp"
                    class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-600 file:text-white">
                <?php if (!empty($configs['favicon_url'])): ?>
                    <img src="<?php echo htmlspecialchars($configs['favicon_url']); ?>"
                        class="w-16 h-16 rounded-xl p-2 bg-white border border-slate-200 shadow-sm">
                <?php endif; ?>
            </div>
        </div>
        <div class="space-y-2">
            <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_primary_color'); ?></label>
            <div class="flex items-center gap-4">
                <input type="color" name="primary_color"
                    value="<?php echo htmlspecialchars($configs['primary_color'] ?? '#2563eb'); ?>"
                    class="h-12 w-24 rounded-xl border border-slate-200 dark:border-slate-800 bg-white cursor-pointer">
                <span class="text-sm font-bold text-slate-500 uppercase tracking-widest">
                    <?php echo htmlspecialchars($configs['primary_color'] ?? '#2563eb'); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="space-y-2">
        <label class="text-xs font-black uppercase text-slate-400"><?php echo __('settings_footer_about'); ?></label>
        <textarea name="footer_description" rows="3"
            class="w-full px-4 py-3 rounded-xl border bg-white dark:bg-slate-800 outline-none focus:ring-2 focus:ring-primary-500"><?php echo htmlspecialchars($configs['footer_description'] ?? ''); ?></textarea>
    </div>
</section>

<section id="acesso"
    class="bg-white dark:bg-zinc-900 p-8 rounded-3xl shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 space-y-4">
    <h3 class="font-black text-lg uppercase tracking-widest text-slate-400">
        <?php echo __('settings_privacy_title'); ?>
    </h3>
    <?php
    $opts = [
        'enable_public_registration' => __('settings_opt_public_reg'),
        'require_email_verification' => __('settings_opt_email_verification'),
        'require_login_for_search' => __('settings_opt_require_login'),
        'require_approval_for_editors' => __('settings_opt_approve_editors'),
        'allow_change_full_name' => __('settings_opt_change_name'),
        'enable_comments' => __('settings_opt_comments')
    ];
    foreach ($opts as $k => $v): ?>
        <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 cursor-pointer">
            <span class="font-bold"><?php echo $v; ?></span>
            <input type="checkbox" name="<?php echo $k; ?>" value="1" <?php echo ($configs[$k] ?? '0') == '1' ? 'checked' : ''; ?>
                class="w-6 h-6 rounded border-slate-300 text-primary-600">
        </label>
    <?php endforeach; ?>

    <div class="mt-6 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 space-y-4">
        <div class="flex items-center gap-2 text-primary-600 mb-1">
            <i data-lucide="log-in" class="w-4 h-4"></i>
            <span class="text-[10px] font-black uppercase tracking-widest"><?php echo __('settings_google_login'); ?></span>
        </div>
        <p class="text-[10px] text-slate-400 italic leading-relaxed">
            <?php echo __('settings_google_hint'); ?>
        </p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_google_client_id'); ?></label>
                <input type="text" name="google_client_id"
                    value="<?php echo htmlspecialchars($configs['google_client_id'] ?? ''); ?>"
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-bold"
                    placeholder="123456789.apps.googleusercontent.com">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_google_client_secret'); ?></label>
                <input type="password" name="google_client_secret"
                    value=""
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-bold"
                    placeholder="<?php echo !empty($configs['google_client_secret']) ? '••••••••' : ''; ?>">
            </div>
            <div class="md:col-span-2 space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400">Google OAuth Redirect URI (fixo)</label>
                <input type="url" name="google_redirect_uri"
                    value="<?php echo htmlspecialchars($configs['google_redirect_uri'] ?? ''); ?>"
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-mono"
                    placeholder="https://seudominio.com/auth/google-callback">
            </div>
        </div>
    </div>

    <div class="mt-6 p-6 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 space-y-4">
        <div class="flex items-center gap-2 text-primary-600 mb-1">
            <i data-lucide="database" class="w-4 h-4"></i>
            <span class="text-[10px] font-black uppercase tracking-widest"><?php echo __('settings_maintenance_title'); ?></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_max_upload'); ?></label>
                <input type="number" name="max_upload_size" min="1"
                    value="<?php echo htmlspecialchars($configs['max_upload_size'] ?? '100'); ?>"
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-bold">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __('settings_log_retention'); ?></label>
                <input type="number" name="log_retention_days" min="7"
                    value="<?php echo htmlspecialchars($configs['log_retention_days'] ?? '180'); ?>"
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-bold">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400">Cota Diária de Upload Forms (MB)</label>
                <input type="number" name="form_daily_upload_quota_mb" min="10"
                    value="<?php echo htmlspecialchars($configs['form_daily_upload_quota_mb'] ?? '200'); ?>"
                    class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-bold">
            </div>
        </div>

        <div class="space-y-1">
            <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_allowed_exts"); ?></label>
            <input type="text" name="allowed_extensions"
                value="<?php echo htmlspecialchars($configs['allowed_extensions'] ?? 'jpg,jpeg,png,gif,webp,mp4,webm,ogg,pdf,doc,docx,xls,xlsx,zip'); ?>"
                class="w-full px-4 py-2 rounded-xl border bg-white dark:bg-zinc-900 outline-none text-sm font-medium"
                placeholder="Ex: jpg,png,mp4,pdf...">
            <p class="text-[9px] text-slate-400 italic">
                <?php echo __("settings_allowed_exts_hint"); ?>
            </p>
        </div>

        <p class="text-[10px] text-slate-400 italic leading-relaxed pt-2">
            <?php echo __("settings_media_hint"); ?>
        </p>
    </div>
</section>
