<div class="w-full px-4 py-8 md:py-12">

    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight uppercase italic">
                <?php echo __('updates_title'); ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                <?php echo __('updates_current_version'); ?>:
                <span class="font-black text-primary-600">v<?php echo htmlspecialchars($currentVersion); ?></span>
            </p>
        </div>
    </div>

    <!-- Update Checker -->
    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 md:p-8 mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-lg font-black uppercase tracking-tight flex items-center gap-2">
                    <i data-lucide="download-cloud" class="w-5 h-5 text-primary-600"></i>
                    <?php echo __('updates_check'); ?>
                </h2>
                <?php if (empty($manifestUrl)): ?>
                    <p class="text-sm text-amber-500 mt-1 flex items-center gap-1">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                        <?php echo __('updates_no_manifest_url'); ?>
                    </p>
                <?php endif; ?>
            </div>
            <button onclick="checkForUpdates()" id="btnCheck" <?php echo empty($manifestUrl) ? 'disabled' : ''; ?>
                class="px-6 py-3 bg-primary-600 text-white rounded-xl font-black text-sm shadow-lg transition-all flex items-center gap-2 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                <?php echo __('updates_check'); ?>
            </button>
        </div>

        <!-- Result Area -->
        <div id="updateResult" class="hidden"></div>
    </div>

    <!-- Manual Upload -->
    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 md:p-8 mb-8">
        <h2 class="text-lg font-black uppercase tracking-tight flex items-center gap-2 mb-2">
            <i data-lucide="upload" class="w-5 h-5 text-primary-600"></i>
            <?php echo __('updates_manual_upload'); ?>
        </h2>
        <p class="text-sm text-slate-500 mb-6"><?php echo __('updates_manual_upload_desc'); ?></p>

        <div id="uploadArea"
            class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-2xl p-8 text-center cursor-pointer hover:border-primary-500 hover:bg-primary-500/5 transition-all"
            onclick="document.getElementById('zipFileInput').click()">
            <i data-lucide="archive" class="w-10 h-10 text-slate-400 mx-auto mb-3"></i>
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300" id="uploadLabel"><?php echo __('updates_upload_drag'); ?></p>
            <p class="text-xs text-slate-400 mt-1"><?php echo __('updates_upload_format'); ?></p>
            <input type="file" id="zipFileInput" accept=".zip" class="hidden" onchange="handleFileSelect(this)">
        </div>

        <div id="uploadActions" class="hidden mt-4 flex items-center justify-between">
            <div class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                <i data-lucide="file-archive" class="w-4 h-4 text-primary-600"></i>
                <span id="selectedFileName" class="font-bold"></span>
                <span id="selectedFileSize" class="text-slate-400"></span>
            </div>
            <div class="flex gap-2">
                <button onclick="cancelUpload()"
                    class="px-4 py-2 rounded-xl text-sm font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
                    <?php echo __('btn_cancel'); ?>
                </button>
                <button onclick="submitUpload()" id="btnUpload"
                    class="px-6 py-2 bg-primary-600 text-white rounded-xl font-black text-sm shadow-lg transition-all flex items-center gap-2 hover:bg-primary-700">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <?php echo __('updates_upload_install'); ?>
                </button>
            </div>
        </div>

        <div id="uploadResult" class="hidden mt-4"></div>
    </div>

    <!-- Update History -->
    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 md:p-8">
        <h2 class="text-lg font-black uppercase tracking-tight flex items-center gap-2 mb-6">
            <i data-lucide="history" class="w-5 h-5 text-primary-600"></i>
            <?php echo __('updates_history'); ?>
        </h2>

        <?php if (empty($history)): ?>
            <p class="text-sm text-slate-400 text-center py-8"><?php echo __('updates_no_history'); ?></p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 text-left">
                            <th class="pb-3 font-black text-xs uppercase text-slate-400"><?php echo __('updates_col_version'); ?></th>
                            <th class="pb-3 font-black text-xs uppercase text-slate-400">Status</th>
                            <th class="pb-3 font-black text-xs uppercase text-slate-400"><?php echo __('updates_col_date'); ?></th>
                            <th class="pb-3 font-black text-xs uppercase text-slate-400"><?php echo __('updates_col_user'); ?></th>
                            <th class="pb-3 font-black text-xs uppercase text-slate-400"><?php echo __('updates_col_details'); ?></th>
                            <th class="pb-3 font-black text-xs uppercase text-slate-400"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <?php foreach ($history as $i => $log): ?>
                            <tr>
                                <td class="py-3 font-mono font-bold">
                                    v<?php echo htmlspecialchars($log['version_from']); ?>
                                    <i data-lucide="arrow-right" class="w-3 h-3 inline text-slate-400"></i>
                                    v<?php echo htmlspecialchars($log['version_to']); ?>
                                </td>
                                <td class="py-3">
                                    <?php if ($log['status'] === 'success'): ?>
                                        <span class="px-2 py-1 rounded-lg text-xs font-black bg-emerald-500/10 text-emerald-500"><?php echo __('updates_status_success'); ?></span>
                                    <?php elseif ($log['status'] === 'failed'): ?>
                                        <span class="px-2 py-1 rounded-lg text-xs font-black bg-rose-500/10 text-rose-500"><?php echo __('updates_status_failed'); ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded-lg text-xs font-black bg-amber-500/10 text-amber-500"><?php echo __('updates_status_rollback'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-slate-500"><?php echo date('d/m/Y H:i', strtotime($log['applied_at'])); ?></td>
                                <td class="py-3 text-slate-500"><?php echo htmlspecialchars($log['applied_by']); ?></td>
                                <td class="py-3 text-slate-500 text-xs"><?php echo htmlspecialchars($log['details'] ?? ''); ?></td>
                                <td class="py-3 text-right">
                                    <?php if ($i === 0 && $log['status'] === 'success'): ?>
                                        <button onclick="rollbackUpdate()"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold text-amber-600 bg-amber-500/10 hover:bg-amber-500/20 transition-all flex items-center gap-1">
                                            <i data-lucide="undo-2" class="w-3 h-3"></i>
                                            <?php echo __('updates_rollback'); ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const BASE = '<?php echo BASE_URL; ?>';
    const CSRF = '<?php echo gerarCsrfToken(); ?>';

    async function checkForUpdates() {
        const btn = document.getElementById('btnCheck');
        const result = document.getElementById('updateResult');
        const originalHtml = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> <?php echo __('updates_checking'); ?>';
        if (typeof lucide !== 'undefined') lucide.createIcons();

        try {
            const res = await fetch(BASE + 'admin/updates/check');
            const data = await res.json();
            result.classList.remove('hidden');

            if (!data.success) {
                result.innerHTML = `
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-500 flex items-center gap-2 text-sm font-bold">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                        ${data.error}
                    </div>`;
            } else if (data.available) {
                result.innerHTML = `
                    <div class="p-5 rounded-xl bg-primary-500/10 border border-primary-500/20">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <p class="font-black text-primary-600 flex items-center gap-2">
                                    <i data-lucide="package" class="w-5 h-5"></i>
                                    <?php echo __('updates_available'); ?>: v${data.latest}
                                </p>
                                ${data.released_at ? `<p class="text-xs text-slate-500 mt-1">${data.released_at}</p>` : ''}
                                ${data.changelog ? `<p class="text-sm text-slate-600 dark:text-slate-400 mt-2">${data.changelog}</p>` : ''}
                            </div>
                            <button onclick="applyUpdate()" id="btnInstall"
                                class="px-6 py-3 bg-emerald-600 text-white rounded-xl font-black text-sm shadow-lg transition-all flex items-center gap-2 hover:bg-emerald-700 shrink-0">
                                <i data-lucide="download" class="w-4 h-4"></i>
                                <?php echo __('updates_install'); ?>
                            </button>
                        </div>
                    </div>`;
            } else {
                result.innerHTML = `
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 flex items-center gap-2 text-sm font-bold">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                        <?php echo __('updates_up_to_date'); ?> (v${data.current})
                    </div>`;
            }

            if (typeof lucide !== 'undefined') lucide.createIcons();
        } catch (e) {
            result.classList.remove('hidden');
            result.innerHTML = `
                <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-500 flex items-center gap-2 text-sm font-bold">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <?php echo __('updates_connection_error'); ?>
                </div>`;
            if (typeof lucide !== 'undefined') lucide.createIcons();
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    async function applyUpdate() {
        if (!confirm('<?php echo __('updates_confirm_install'); ?>')) return;

        const btn = document.getElementById('btnInstall');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> <?php echo __('updates_installing'); ?>';
        if (typeof lucide !== 'undefined') lucide.createIcons();

        try {
            const formData = new FormData();
            formData.append('csrf_token', CSRF);

            const res = await fetch(BASE + 'admin/updates/apply', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                document.getElementById('updateResult').innerHTML = `
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 flex items-center gap-2 text-sm font-bold">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                        ${data.message} (v${data.version} - ${data.files} arquivos)
                    </div>`;
                if (typeof lucide !== 'undefined') lucide.createIcons();
                setTimeout(() => location.reload(), 2000);
            } else {
                alert(data.error);
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        } catch (e) {
            alert('<?php echo __('updates_connection_error'); ?>');
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    async function rollbackUpdate() {
        if (!confirm('<?php echo __('updates_confirm_rollback'); ?>')) return;

        try {
            const formData = new FormData();
            formData.append('csrf_token', CSRF);

            const res = await fetch(BASE + 'admin/updates/rollback', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                alert(data.message + ' (v' + data.version + ')');
                location.reload();
            } else {
                alert(data.error);
            }
        } catch (e) {
            alert('<?php echo __('updates_connection_error'); ?>');
        }
    }

    // --- Upload Manual ---
    let selectedFile = null;

    function handleFileSelect(input) {
        const file = input.files[0];
        if (!file) return;
        selectedFile = file;
        document.getElementById('selectedFileName').textContent = file.name;
        document.getElementById('selectedFileSize').textContent = '(' + (file.size / 1024 / 1024).toFixed(1) + ' MB)';
        document.getElementById('uploadActions').classList.remove('hidden');
        document.getElementById('uploadLabel').textContent = file.name;
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function cancelUpload() {
        selectedFile = null;
        document.getElementById('zipFileInput').value = '';
        document.getElementById('uploadActions').classList.add('hidden');
        document.getElementById('uploadResult').classList.add('hidden');
        document.getElementById('uploadLabel').textContent = '<?php echo __('updates_upload_drag'); ?>';
    }

    async function submitUpload() {
        if (!selectedFile) return;
        if (!confirm('<?php echo __('updates_confirm_install'); ?>')) return;

        const btn = document.getElementById('btnUpload');
        const result = document.getElementById('uploadResult');
        const originalHtml = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> <?php echo __('updates_installing'); ?>';
        if (typeof lucide !== 'undefined') lucide.createIcons();

        try {
            const formData = new FormData();
            formData.append('csrf_token', CSRF);
            formData.append('update_zip', selectedFile);

            const res = await fetch(BASE + 'admin/updates/upload', { method: 'POST', body: formData });
            const data = await res.json();

            result.classList.remove('hidden');

            if (data.success) {
                result.innerHTML = `
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 flex items-center gap-2 text-sm font-bold">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                        ${data.message} (v${data.version} - ${data.files} <?php echo __('updates_files'); ?>)
                    </div>`;
                if (typeof lucide !== 'undefined') lucide.createIcons();
                setTimeout(() => location.reload(), 2000);
            } else {
                result.innerHTML = `
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-500 flex items-center gap-2 text-sm font-bold">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                        ${data.error}
                    </div>`;
                if (typeof lucide !== 'undefined') lucide.createIcons();
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        } catch (e) {
            result.classList.remove('hidden');
            result.innerHTML = `
                <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-500 flex items-center gap-2 text-sm font-bold">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <?php echo __('updates_connection_error'); ?>
                </div>`;
            if (typeof lucide !== 'undefined') lucide.createIcons();
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
    }

    // Drag & drop
    const uploadArea = document.getElementById('uploadArea');
    if (uploadArea) {
        uploadArea.addEventListener('dragover', (e) => { e.preventDefault(); uploadArea.classList.add('border-primary-500', 'bg-primary-500/5'); });
        uploadArea.addEventListener('dragleave', () => { uploadArea.classList.remove('border-primary-500', 'bg-primary-500/5'); });
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('border-primary-500', 'bg-primary-500/5');
            const file = e.dataTransfer.files[0];
            if (file && file.name.endsWith('.zip')) {
                const input = document.getElementById('zipFileInput');
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                handleFileSelect(input);
            }
        });
    }
</script>
