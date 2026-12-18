<?php
if (!isset($configs)) {
    http_response_code(403);
    exit;
}
?>
<script>
    lucide.createIcons();

    function toggleApiSecret() {
        const field = document.getElementById('apiSecretField');
        if (!field) return;
        field.type = field.type === 'password' ? 'text' : 'password';
    }

    function copyApiSecret() {
        const field = document.getElementById('apiSecretField');
        if (!field) return;
        field.select();
        field.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(field.value).then(() => {
            alert('<?php echo __('msg_api_copied'); ?>');
        });
    }

    const aiSelector = document.getElementById('ai_selector');
    const aiConfigGroups = document.querySelectorAll('.ai-config-group');
    function updateAIFields() {
        if (!aiSelector) return;
        const selected = aiSelector.value;
        aiConfigGroups.forEach(group => {
            group.classList.toggle('hidden', group.id !== 'config_' + selected);
        });
    }
    if (aiSelector) {
        aiSelector.addEventListener('change', updateAIFields);
        updateAIFields();
    }

    const logoSelector = document.getElementById('logo_type_selector');
    const logoConfigGroups = document.querySelectorAll('.logo-config-group');
    function updateLogoFields() {
        if (!logoSelector) return;
        const selected = logoSelector.value;
        logoConfigGroups.forEach(group => {
            group.classList.toggle('hidden', group.id !== 'config_logo_' + selected);
        });
    }
    if (logoSelector) {
        logoSelector.addEventListener('change', updateLogoFields);
        updateLogoFields();
    }

    const colorPicker = document.querySelector('input[name="primary_color"]');
    if (colorPicker && colorPicker.nextElementSibling) {
        const colorHex = colorPicker.nextElementSibling;
        colorPicker.addEventListener('input', (e) => {
            colorHex.textContent = e.target.value.toUpperCase();
        });
    }

    const emailSelector = document.getElementById('email_method_selector');
    const emailConfigGroups = document.querySelectorAll('.email-config-group');
    function updateEmailFields() {
        if (!emailSelector) return;
        const selected = emailSelector.value;
        emailConfigGroups.forEach(group => {
            group.classList.toggle('hidden', group.id !== 'config_email_' + selected);
        });
    }
    if (emailSelector) {
        emailSelector.addEventListener('change', updateEmailFields);
        updateEmailFields();
    }

    const socialOptionsHtml = `
        <option value="Facebook" data-icon="fa-brands fa-facebook">Facebook</option>
        <option value="YouTube" data-icon="fa-brands fa-youtube">YouTube</option>
        <option value="WhatsApp" data-icon="fa-brands fa-whatsapp">WhatsApp</option>
        <option value="Instagram" data-icon="fa-brands fa-instagram">Instagram</option>
        <option value="WeChat" data-icon="fa-brands fa-weixin">WeChat</option>
        <option value="TikTok" data-icon="fa-brands fa-tiktok">TikTok</option>
        <option value="Facebook Messenger" data-icon="fa-brands fa-facebook-messenger">Facebook Messenger</option>
        <option value="Douyin" data-icon="fa-solid fa-video">Douyin</option>
        <option value="QQ" data-icon="fa-brands fa-qq">QQ</option>
        <option value="Weibo" data-icon="fa-brands fa-weibo">Weibo</option>
        <option value="Kuaishou" data-icon="fa-solid fa-play-circle">Kuaishou</option>
        <option value="Snapchat" data-icon="fa-brands fa-snapchat">Snapchat</option>
        <option value="Qzone" data-icon="fa-solid fa-star">Qzone</option>
        <option value="Telegram" data-icon="fa-brands fa-telegram">Telegram</option>
        <option value="Pinterest" data-icon="fa-brands fa-pinterest">Pinterest</option>
        <option value="Twitter (X)" data-icon="fa-brands fa-x-twitter">Twitter (X)</option>
        <option value="Reddit" data-icon="fa-brands fa-reddit">Reddit</option>
        <option value="LinkedIn" data-icon="fa-brands fa-linkedin">LinkedIn</option>
        <option value="Quora" data-icon="fa-brands fa-quora">Quora</option>
        <option value="Viber" data-icon="fa-brands fa-viber">Viber</option>
        <option value="imo" data-icon="fa-solid fa-comment">imo</option>
        <option value="LINE" data-icon="fa-brands fa-line">LINE</option>
        <option value="Picsart" data-icon="fa-solid fa-image">Picsart</option>
        <option value="Likee" data-icon="fa-solid fa-heart">Likee</option>
        <option value="Discord" data-icon="fa-brands fa-discord">Discord</option>
        <option value="Twitch" data-icon="fa-brands fa-twitch">Twitch</option>
        <option value="Stack Exchange" data-icon="fa-brands fa-stack-exchange">Stack Exchange</option>
        <option value="Tieba" data-icon="fa-solid fa-comments">Tieba</option>
        <option value="Outra" data-icon="fa-solid fa-share-nodes"><?php echo __('settings_social_other'); ?></option>
    `;

    function updateRowIcon(select) {
        const icon = select.options[select.selectedIndex].getAttribute('data-icon');
        const row = select.closest('.social-row');
        if (row) row.querySelector('.social-icon-input').value = icon;
    }

    function addSocialRow() {
        const container = document.getElementById('socialContainer');
        if (!container) return;
        const div = document.createElement('div');
        div.className = "social-row grid grid-cols-1 md:grid-cols-3 gap-4 p-4 bg-slate-50 dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 relative group";
        div.innerHTML = `
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_platform"); ?></label>
                <select name="social_nome[]" onchange="updateRowIcon(this)" class="w-full px-3 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none text-sm font-bold">
                    ${socialOptionsHtml}
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_url"); ?></label>
                <input type="url" name="social_url[]" class="w-full px-3 py-2 rounded-lg border bg-white dark:bg-zinc-900 outline-none text-sm" placeholder="https://...">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-slate-400"><?php echo __("settings_social_icon"); ?></label>
                <div class="flex items-center gap-2">
                    <input type="text" name="social_icone[]" value="fa-brands fa-facebook" class="social-icon-input w-full px-3 py-2 rounded-lg border bg-slate-100 dark:bg-slate-800/50 outline-none text-sm" readonly>
                    <button type="button" onclick="this.closest('.social-row').remove()" class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-lg transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
            </div>
        `;
        container.appendChild(div);
        lucide.createIcons();
    }

    const cookieToggle = document.getElementById('enable_cookie_notice');
    const cookiePanel = document.getElementById('cookie_settings_panel');
    if (cookieToggle && cookiePanel) {
        cookieToggle.addEventListener('change', () => {
            cookiePanel.classList.toggle('hidden', !cookieToggle.checked);
        });
    }

    document.querySelectorAll('.cookie-law-option input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.cookie-law-option').forEach(opt => {
                opt.classList.remove('border-primary-500', 'bg-primary-50', 'dark:bg-primary-900/20');
                opt.classList.add('border-slate-200', 'dark:border-slate-700', 'bg-slate-50', 'dark:bg-slate-800');
            });
            const currentOpt = radio.closest('.cookie-law-option');
            if (currentOpt) {
                currentOpt.classList.add('border-primary-500', 'bg-primary-50', 'dark:bg-primary-900/20');
                currentOpt.classList.remove('border-slate-200', 'dark:border-slate-700', 'bg-slate-50', 'dark:bg-slate-800');
            }
            document.querySelectorAll('.law-info').forEach(info => info.classList.add('hidden'));
            const infoEl = document.getElementById('law_info_' + radio.value);
            if (infoEl) infoEl.classList.remove('hidden');
            document.querySelectorAll('.cookie-preview').forEach(p => p.classList.add('hidden'));
            const previewEl = document.getElementById('preview_' + radio.value);
            if (previewEl) previewEl.classList.remove('hidden');
        });
    });

    const togglePreviewBtn = document.getElementById('togglePreview');
    const previewWrapper = document.getElementById('cookiePreviewWrapper');
    if (togglePreviewBtn && previewWrapper) {
        togglePreviewBtn.addEventListener('click', () => {
            previewWrapper.classList.toggle('hidden');
            lucide.createIcons();
        });
    }

    window.addEventListener('scroll', () => {
        const sections = document.querySelectorAll('section');
        const navLinks = document.querySelectorAll('.nav-link');
        let current = '';
        sections.forEach(section => {
            if (window.pageYOffset >= section.offsetTop - 150) {
                current = section.getAttribute('id');
            }
        });
        navLinks.forEach(link => {
            link.classList.remove('bg-white', 'dark:bg-zinc-900', 'shadow-sm', 'ring-1', 'text-primary-600', 'border-primary-600');
            link.classList.add('text-slate-500', 'border-transparent');

            if (link.getAttribute('href') === '#' + current) {
                link.classList.add('bg-white', 'dark:bg-zinc-900', 'shadow-sm', 'ring-1', 'text-primary-600', 'border-primary-600');
                link.classList.remove('text-slate-500', 'border-transparent');

                if (window.innerWidth < 1024) {
                    link.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            }
        });
    });
</script>
