<?php
require_once '../includes/auth.php';
exigirPermissao('media');
require_once '../config/db.php';
require_once '../includes/functions.php';

$siteName = getConfig('site_name', 'Evo KB');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Arquivos - <?php echo htmlspecialchars($siteName); ?></title>
    <link href="<?php echo BASE_URL; ?>assets/style.css" rel="stylesheet">
    <script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/lucide/lucide.min.js"></script>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a', 950: '#172554' }
                    }
                }
            }
        }
    </script>
    <style>
        .file-card {
            min-height: 180px;
            display: flex;
            flex-direction: column;
        }

        .file-card p {
            word-break: break-all;
            white-space: normal;
        }

        .drop-zone.active {
            border-color: var(--primary-color, #2563eb);
            background-color: rgb(var(--primary-rgb, 37 99 235) / 0.1);
        }

        .sidebar-item.active {
            background-color: rgb(var(--primary-rgb, 37 99 235) / 0.1);
            color: var(--primary-color, #2563eb);
        }

        @keyframes slideInUp {
            from {
                transform: translateY(100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .toast {
            animation: slideInUp 0.3s ease-out;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-slate-100 transition-colors duration-300">

    <?php include '../includes/navbar.php'; ?>

    <main class="w-full px-4 sm:px-6 lg:px-8 py-8 flex flex-col min-h-[calc(100vh-80px)]">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8">
            <div>
                <h1 class="text-4xl font-black tracking-tighter uppercase italic"><?php echo __('fm_media_center'); ?>
                </h1>
                <div class="flex items-center gap-3 mt-2">
                    <nav id="breadcrumb" class="flex gap-2 text-xs font-bold text-slate-400 uppercase tracking-widest">
                        <button onclick="changeDir('')"
                            class="transition-colors">uploads</button>
                    </nav>
                    <span
                        class="text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-500 px-2 py-0.5 rounded-full font-bold uppercase tracking-tighter">
                        <span id="totalItemsCount">0</span> <?php echo __('fm_files_count'); ?>
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button onclick="triggerFileInput()"
                    class="px-6 py-3 bg-primary-600 text-white rounded-2xl font-black shadow-lg transition-all flex items-center gap-2">
                    <i data-lucide="upload-cloud" class="w-4 h-4"></i> <?php echo __('fm_upload_btn'); ?>
                </button>
                <button id="btnDeleteSelected" onclick="deleteSelected()"
                    class="hidden px-6 py-3 bg-rose-500 text-white rounded-2xl font-black shadow-lg hover:bg-rose-600 transition-all flex items-center gap-2">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> <?php echo __('btn_delete'); ?> (<span
                        id="selectedCount">0</span>)
                </button>
            </div>
        </div>

        <!-- Input de Arquivo real mas escondido -->
        <input type="file" id="fileInput" multiple class="hidden">

        <div class="flex-grow flex flex-col md:flex-row gap-8 md:overflow-hidden">

            <!-- Sidebar: Pastas -->
            <div
                class="w-full md:w-72 flex-shrink-0 bg-white dark:bg-zinc-900 rounded-[2rem] shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 flex flex-col overflow-hidden h-fit md:h-full">
                <div
                    class="p-6 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-800/50">
                    <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                        <?php echo __('fm_folders'); ?>
                    </h3>
                    <button onclick="openFolderModal()"
                        class="p-1.5 rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-600 transition-colors"
                        title="<?php echo __('fm_new_folder'); ?>">
                        <i data-lucide="folder-plus" class="w-4 h-4"></i>
                    </button>
                </div>
                <div id="folderContainer" class="flex-grow overflow-y-auto p-4 space-y-1 max-h-[300px] md:max-h-none">
                </div>
            </div>

            <!-- Principal: Arquivos -->
            <div class="flex-grow flex flex-col md:overflow-hidden">
                <div
                    class="bg-white dark:bg-zinc-900 rounded-3xl p-4 shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 mb-6 flex items-center gap-4">
                    <div class="relative flex-1">
                        <i data-lucide="search"
                            class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                        <input type="text" id="searchInput" oninput="filterFiles()"
                            placeholder="<?php echo __('fm_search_placeholder'); ?>"
                            class="w-full pl-11 pr-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border-none outline-none text-sm text-zinc-900 dark:text-white font-medium">
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer group px-2">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()"
                            class="w-5 h-5 rounded border-slate-300 text-primary-600 focus:ring-0">
                        <span
                            class="text-xs font-bold text-slate-500 group-whitespace-nowrap"><?php echo __('fm_select_all'); ?></span>
                    </label>
                </div>

                <div id="dropZone"
                    class="drop-zone flex-grow md:overflow-y-auto border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-[2.5rem] p-6 transition-all bg-white/30 dark:bg-zinc-900/30 min-h-[400px]">
                    <div id="fileContainer" class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                    </div>
                    <div id="emptyState"
                        class="hidden flex flex-col items-center justify-center h-full py-20 text-slate-400">
                        <div
                            class="w-24 h-24 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center mb-6">
                            <i data-lucide="cloud-upload" class="w-10 h-10 opacity-30"></i>
                        </div>
                        <p class="font-black uppercase tracking-widest text-sm text-slate-500">
                            <?php echo __('fm_empty_folder'); ?>
                        </p>
                        <p class="text-xs mt-2 italic text-slate-400 mb-8 text-center">
                            <?php echo __('fm_empty_folder_hint'); ?>
                        </p>
                        <button onclick="triggerFileInput()"
                            class="px-8 py-4 bg-primary-600 text-white rounded-2xl font-black shadow-xl transition-all flex items-center gap-3"><i
                                data-lucide="plus" class="w-5 h-5"></i> <?php echo __('fm_add_files'); ?></button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Painel Inline Full-Width Nova Pasta (Zero Popup — GEMINI.md) -->
    <div id="folderModal" class="hidden w-full px-4 sm:px-6 lg:px-8 pb-8">
        <div class="bg-white dark:bg-zinc-900 w-full rounded-3xl p-6 shadow-sm ring-1 ring-primary-500/30 border border-slate-200 dark:border-zinc-800">
            <h3 class="text-lg font-black tracking-tighter uppercase italic mb-4">
                <?php echo __('fm_create_folder_title'); ?>
            </h3>
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text" id="newFolderName" placeholder="<?php echo __('fm_folder_name_placeholder'); ?>"
                    class="flex-1 px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 outline-none focus:ring-2 focus:ring-primary-500 text-sm font-bold">
                <button type="button" onclick="closeFolderModal()"
                    class="px-6 py-3 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-2xl hover:bg-slate-200 transition-all"><?php echo __('btn_cancel'); ?></button>
                <button type="button" onclick="submitNewFolder()"
                    class="px-6 py-3 bg-primary-600 text-white font-black rounded-2xl shadow-lg shadow-primary-500/20 transition-all"><?php echo __('fm_btn_create'); ?></button>
            </div>
        </div>
    </div>

    <!-- Painel Inline Full-Width Preview de Mídia (Zero Popup — GEMINI.md) -->
    <div id="previewModal" class="hidden w-full px-4 sm:px-6 lg:px-8 pb-8">
        <div class="w-full bg-white dark:bg-zinc-900 rounded-3xl p-6 shadow-sm ring-1 ring-primary-500/30 border border-slate-200 dark:border-zinc-800 space-y-6">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 dark:border-zinc-800 pb-4">
                <div class="overflow-hidden">
                    <h3 id="previewName" class="text-lg md:text-xl font-black tracking-tight text-zinc-900 dark:text-white break-all md:truncate"></h3>
                    <p id="previewSize" class="text-[10px] md:text-xs text-slate-500 font-bold uppercase mt-1"></p>
                </div>
                <button type="button" onclick="closePreview()"
                    class="p-2 rounded-xl text-slate-400 hover:text-rose-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>
            <div id="mediaWrapper" class="w-full flex items-center justify-center bg-slate-50 dark:bg-zinc-950 rounded-2xl p-4 border border-slate-100 dark:border-zinc-800">
                <img id="previewImage" src="" class="mx-auto rounded-2xl shadow-lg max-h-[65vh] object-contain hidden">
                <video id="previewVideo" controls class="mx-auto rounded-2xl shadow-lg max-h-[65vh] w-full hidden"></video>
            </div>
            <div id="previewInfo" class="flex flex-col sm:flex-row justify-end gap-3">
                <a id="btnDownloadPreview" href="" download
                    class="justify-center px-6 py-3 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-2xl font-bold text-sm flex items-center gap-2 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all"><i
                        data-lucide="download" class="w-4 h-4"></i> Download</a>
                <button type="button" id="btnCopyUrl"
                    class="justify-center px-6 py-3 bg-primary-600 text-white rounded-2xl font-black text-sm flex items-center gap-2 shadow-lg shadow-primary-500/20 transition-all"><i
                        data-lucide="copy" class="w-4 h-4"></i> Copiar URL</button>
            </div>
        </div>
    </div>

    <!-- Container de Toasts -->
    <div id="toastContainer" class="fixed bottom-8 right-8 z-[200] space-y-3"></div>

    <script>
        function escapeHTML(str) {
            if (!str) return "";
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        let currentDir = '';
        let selectedItems = new Set();
        let allFiles = [];
        let allFolders = [];

        document.addEventListener('DOMContentLoaded', () => {
            loadFiles();
            initDragAndDrop();

            // Listener real para o input de arquivo
            const input = document.getElementById('fileInput');
            input.addEventListener('change', (e) => {
                if (e.target.files.length > 0) handleFileUpload(e.target.files);
            });
        });

        function triggerFileInput() {
            document.getElementById('fileInput').click();
        }

        async function loadFiles() {
            try {
                const res = await fetch(`<?php echo BASE_URL; ?>admin/file-manager/api?action=list&dir=${currentDir}`);
                const data = await res.json();
                if (data.success) {
                    allFiles = data.files;
                    allFolders = data.folders;
                    renderFolders();
                    renderFiles();
                    updateBreadcrumb();
                }
            } catch (e) {
                console.error("Erro no loadFiles:", e);
                showToast("<?php echo __('fm_toast_error_load'); ?>", 'error');
            }
        }

        function renderFolders() {
            const container = document.getElementById('folderContainer');
            container.innerHTML = '';
            const rootBtn = document.createElement('button');
            rootBtn.className = `sidebar-item w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all hover:bg-slate-50 dark:hover:bg-slate-800/50 ${currentDir === '' ? 'sidebar-item active' : 'text-slate-500'}`;
            rootBtn.innerHTML = `<i data-lucide="home" class="w-4 h-4"></i> <?php echo __('fm_root'); ?>`;
            rootBtn.onclick = () => changeDir('');
            container.appendChild(rootBtn);

            allFolders.forEach(folder => {
                const item = document.createElement('div');
                item.className = "group relative";
                const btn = document.createElement('button');
                btn.className = `sidebar-item w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition-all hover:bg-slate-50 dark:hover:bg-slate-800/50 ${currentDir === folder.path ? 'sidebar-item active' : 'text-slate-500'}`;
                btn.innerHTML = `<i data-lucide="folder" class="w-4 h-4"></i> <span class="truncate">${escapeHTML(folder.name)}</span>`;
                btn.onclick = () => changeDir(folder.path);
                const delBtn = document.createElement('button');
                delBtn.className = "absolute right-2 top-1/2 -translate-y-1/2 p-1.5 rounded-lg text-rose-400 opacity-0 group-hover:opacity-100 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-all";
                delBtn.innerHTML = `<i data-lucide="trash-2" class="w-3.5 h-3.5"></i>`;
                delBtn.onclick = (e) => { e.stopPropagation(); deleteFolder(folder.path); };
                item.appendChild(btn); item.appendChild(delBtn); container.appendChild(item);
            });
            lucide.createIcons();
        }

        function renderFiles() {
            const container = document.getElementById('fileContainer');
            const emptyState = document.getElementById('emptyState');
            container.innerHTML = '';

            if (allFiles.length === 0) {
                container.classList.add('hidden');
                emptyState.classList.remove('hidden');
                return;
            }

            container.classList.remove('hidden');
            emptyState.classList.add('hidden');

            allFiles.forEach(file => {
                const isSelected = selectedItems.has(file.real_name);
                const div = document.createElement('div');
                div.className = `file-card group relative bg-white dark:bg-zinc-900 rounded-2xl p-4 shadow-sm ring-1 ring-primary-500/30 dark:ring-primary-500/30 hover:shadow-md transition-all cursor-pointer ${isSelected ? 'ring-2 ring-primary-500 bg-primary-50 dark:bg-primary-900/20' : ''}`;
                div.onclick = (e) => { if (!e.target.closest('button') && !e.target.closest('input')) openPreview(file); };

                let icon = 'file';
                const ext = file.type ? file.type.toLowerCase() : '';
                if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) icon = 'image';
                else if (['mp4', 'webm', 'ogg'].includes(ext)) icon = 'video';
                else if (['pdf'].includes(ext)) icon = 'file-text';
                else if (['zip', 'rar', '7z'].includes(ext)) icon = 'archive';

                div.innerHTML = `
                    <div class="absolute top-3 left-3 z-10">
                        <input type="checkbox" class="w-5 h-5 rounded border-slate-300 text-primary-600 focus:ring-0 cursor-pointer" 
                               ${isSelected ? 'checked' : ''} onclick="toggleSelect('${file.real_name}', event)">
                    </div>
                    <div class="flex-grow flex items-center justify-center mb-3 overflow-hidden">
                        ${icon === 'image' ? `<img src="${file.url}" class="h-24 w-full object-cover rounded-xl">` : `<i data-lucide="${icon}" class="w-16 h-16 text-slate-300"></i>`}
                    </div>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300 text-center line-clamp-2" title="${escapeHTML(file.name)}">${escapeHTML(file.name)}</p>
                    <p class="text-[10px] text-slate-400 text-center mt-1 font-mono">${formatSize(file.size)}</p>
                    
                    <div class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity flex gap-1">
                        <button onclick="copyRawUrl('${file.url}'); event.stopPropagation();" class="p-1.5 bg-white dark:bg-slate-800 rounded-lg text-slate-500 shadow-sm ring-1 ring-slate-200 dark:ring-slate-700" title="Copiar Link"><i data-lucide="link" class="w-3.5 h-3.5"></i></button>
                        <button onclick="deleteFile('${file.real_name}'); event.stopPropagation();" class="p-1.5 bg-white dark:bg-slate-800 rounded-lg text-slate-500 hover:text-rose-500 shadow-sm ring-1 ring-slate-200 dark:ring-slate-700" title="Excluir"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                    </div>
                `;
                container.appendChild(div);
            });
            lucide.createIcons();
        }

        function updateBreadcrumb() {
            const nav = document.getElementById('breadcrumb');
            nav.innerHTML = '<button onclick="changeDir(\'\')" class="transition-colors">uploads</button>';
            if (currentDir) {
                const parts = currentDir.split('/');
                let path = '';
                parts.forEach(part => {
                    path += (path ? '/' : '') + part;
                    nav.innerHTML += ` <span class="text-slate-300">/</span> <button onclick="changeDir('${path}')" class="transition-colors">${part}</button>`;
                });
            }
            document.getElementById('totalItemsCount').innerText = allFiles.length;
        }

        function changeDir(dir) {
            currentDir = dir;
            selectedItems.clear();
            updateSelectionUI();
            loadFiles();
        }

        async function deleteFolder(path) {
            if (!confirm("<?php echo __('fm_confirm_delete_files'); ?>".replace(':count', '1 pasta (e todo o seu conteúdo)'))) return;
            const fd = new FormData();
            fd.append('items[]', path);
            fd.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            try {
                const res = await fetch('<?php echo BASE_URL; ?>admin/file-manager/api?action=delete', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) {
                    if (currentDir === path || currentDir.startsWith(path + '/')) currentDir = '';
                    loadFiles();
                    showToast("<?php echo __('fm_toast_success'); ?>");
                } else {
                    showToast(data.message || "<?php echo __('fm_toast_error'); ?>", 'error');
                }
            } catch (e) {
                showToast("<?php echo __('msg_error'); ?>", 'error');
            }
        }

        async function deleteFile(name) {
            if (!confirm("<?php echo __('fm_confirm_delete_files'); ?>".replace(':count', 1))) return;
            const path = currentDir ? currentDir + '/' + name : name;
            const fd = new FormData();
            fd.append('items[]', path);
            fd.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const res = await fetch('<?php echo BASE_URL; ?>admin/file-manager/api?action=delete', { method: 'POST', body: fd });
            if ((await res.json()).success) loadFiles();
        }

        function showToast(msg, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-3 text-white font-bold text-sm ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;
            toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" class="w-5 h-5"></i> ${msg}`;
            container.appendChild(toast);
            lucide.createIcons();
            setTimeout(() => toast.remove(), 3000);
        }

        function openFolderModal() { document.getElementById('folderModal').classList.remove('hidden'); document.getElementById('newFolderName').focus(); }
        function closeFolderModal() { document.getElementById('folderModal').classList.add('hidden'); document.getElementById('newFolderName').value = ''; }

        async function submitNewFolder() {
            const name = document.getElementById('newFolderName').value.trim();
            if (!name) return;
            const fd = new FormData();
            fd.append('dir', currentDir);
            fd.append('name', name);
            fd.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            const res = await fetch('<?php echo BASE_URL; ?>admin/file-manager/api?action=create_folder', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) { showToast("<?php echo __('msg_config_updated'); ?>"); closeFolderModal(); loadFiles(); }
            else { showToast(data.message || "<?php echo __('fm_toast_error'); ?>", 'error'); }
        }

        async function handleFileUpload(files) {
            if (files.length === 0) return;
            showToast("<?php echo __('fm_toast_loading'); ?>".replace(':count', files.length));
            const fd = new FormData();
            fd.append('dir', currentDir);
            for (let i = 0; i < files.length; i++) fd.append('files[]', files[i]);
            fd.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');
            try {
                const res = await fetch('<?php echo BASE_URL; ?>admin/file-manager/api?action=upload', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) { showToast("<?php echo __('fm_toast_success'); ?>"); loadFiles(); }
                else { showToast(data.message || "<?php echo __('fm_toast_error'); ?>", 'error'); }
            } catch (e) { showToast("<?php echo __('msg_error'); ?>", 'error'); }
            finally { document.getElementById('fileInput').value = ''; }
        }

        function toggleSelect(name, e) {
            e.stopPropagation();
            if (selectedItems.has(name)) selectedItems.delete(name);
            else selectedItems.add(name);
            updateSelectionUI();
        }

        function toggleSelectAll() {
            const check = document.getElementById('selectAll').checked;
            if (check) allFiles.forEach(f => selectedItems.add(f.real_name));
            else selectedItems.clear();
            updateSelectionUI();
        }

        function updateSelectionUI() {
            const btn = document.getElementById('btnDeleteSelected');
            const count = document.getElementById('selectedCount');
            count.textContent = selectedItems.size;
            if (selectedItems.size > 0) btn.classList.remove('hidden');
            else btn.classList.add('hidden');
            renderFiles();
        }

        async function deleteSelected() {
            if (selectedItems.size === 0) return;
            if (!confirm("<?php echo __('fm_confirm_delete_files'); ?>".replace(':count', selectedItems.size))) return;

            const itemsToDelete = Array.from(selectedItems).map(name =>
                currentDir ? currentDir + '/' + name : name
            );
            const fd = new FormData();
            itemsToDelete.forEach(item => fd.append('items[]', item));
            fd.append('csrf_token', '<?php echo gerarCsrfToken(); ?>');

            try {
                const res = await fetch('<?php echo BASE_URL; ?>admin/file-manager/api?action=delete', {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                
                if (data.success) {
                    selectedItems.clear();
                    updateSelectionUI();
                    loadFiles();
                    showToast("<?php echo __('fm_toast_success'); ?>");
                } else {
                    showToast(data.message || "<?php echo __('fm_toast_error'); ?>", 'error');
                }
            } catch (e) {
                showToast("<?php echo __('msg_error'); ?>", 'error');
            }
        }

        function initDragAndDrop() {
            const dz = document.getElementById('dropZone');
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dz.addEventListener(eventName, preventDefaults, false);
            });
            function preventDefaults(e) { e.preventDefault(); e.stopPropagation(); }

            ['dragenter', 'dragover'].forEach(eventName => {
                dz.addEventListener(eventName, () => dz.classList.add('active'), false);
            });
            ['dragleave', 'drop'].forEach(eventName => {
                dz.addEventListener(eventName, () => dz.classList.remove('active'), false);
            });

            dz.addEventListener('drop', handleDrop, false);
        }

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFileUpload(files);
        }

        function filterFiles() {
            const term = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('.file-card');
            items.forEach(item => {
                const name = item.querySelector('p').innerText.toLowerCase();
                if (name.includes(term)) item.classList.remove('hidden');
                else item.classList.add('hidden');
            });
        }

        function copyRawUrl(url) { navigator.clipboard.writeText(url); showToast("<?php echo __('fm_preview_url_copied'); ?>"); }
        function openPreview(item) {
            const modal = document.getElementById('previewModal');
            const img = document.getElementById('previewImage');
            const video = document.getElementById('previewVideo');
            img.classList.add('hidden'); video.classList.add('hidden'); video.src = "";
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(item.type.toLowerCase())) { img.src = item.url; img.classList.remove('hidden'); }
            else if (['mp4', 'webm', 'ogg'].includes(item.type.toLowerCase())) { video.src = item.url; video.classList.remove('hidden'); video.play(); }
            document.getElementById('previewName').textContent = item.name;
            document.getElementById('previewSize').textContent = formatSize(item.size);
            document.getElementById('btnDownloadPreview').href = item.url;
            document.getElementById('btnCopyUrl').onclick = () => copyRawUrl(item.url);
            modal.classList.remove('hidden');
            modal.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        function closePreview() { const video = document.getElementById('previewVideo'); video.pause(); video.src = ""; document.getElementById('previewModal').classList.add('hidden'); }
        function formatSize(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024; const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    </script>
</body>

</html>

