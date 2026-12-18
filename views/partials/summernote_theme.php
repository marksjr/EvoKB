<!-- Assets locais do Summernote + tema escuro unificado (modularidade & zero CDN) -->
<link href="<?php echo BASE_URL; ?>assets/vendor/summernote/summernote-lite.min.css" rel="stylesheet">
<style>
    .dark .note-editor .note-editing-area .note-editable a { color: #60a5fa !important; }
    .dark .note-editor.note-frame { border-color: #334155 !important; }
    .dark .note-editor .note-editing-area .note-codable { background: #0f172a !important; color: #e2e8f0 !important; border-color: #334155 !important; }
    .dark .note-toolbar { background: #1e293b !important; border-color: #334155 !important; }
    .dark .note-toolbar .note-btn:not(.note-color-btn) { color: #e2e8f0 !important; background: transparent !important; }
    .dark .note-toolbar .note-btn:hover,
    .dark .note-toolbar .note-btn.active,
    .dark .note-toolbar .note-btn:active { background: #334155 !important; }
    .dark .note-toolbar .note-current-fontname,
    .dark .note-toolbar .note-current-fontsize,
    .dark .note-toolbar .note-icon-caret { color: #e2e8f0 !important; }
    .dark .note-popover .popover-content { background: #1e293b !important; border-color: #334155 !important; }
    .dark .note-popover .popover-content a { color: #60a5fa !important; }
    .dark .note-popover .popover-content .note-btn { color: #e2e8f0 !important; background: transparent !important; border-color: #475569 !important; }
    .dark .note-popover .popover-content .note-btn:hover { background: #334155 !important; }
    .dark .note-popover .arrow::after { border-bottom-color: #1e293b !important; border-top-color: #1e293b !important; }
    .dark .note-dropdown-menu { background: #1e293b !important; border-color: #334155 !important; color: #e2e8f0 !important; }
    .dark .note-dropdown-item { color: #e2e8f0 !important; }
    .dark .note-dropdown-item:hover { background: #334155 !important; }
    .note-color-palette .note-color-btn { background-image: none !important; background-clip: padding-box !important; }
    .dark .note-color-palette .note-color-btn { border: 1px solid #475569 !important; }
    .dark .note-color .note-dropdown-menu { min-width: 350px; }
    .dark .note-color .note-dropdown-menu .note-palette-title { color: #e2e8f0 !important; font-weight: 600; }
    .dark .note-color .note-dropdown-menu .note-color-reset,
    .dark .note-color .note-dropdown-menu .note-color-select { color: #e2e8f0 !important; background: #334155 !important; border-color: #475569 !important; }
    .dark .note-holder { background: transparent !important; }
    .dark .note-modal .note-modal-content { background: #1e293b !important; color: #e2e8f0 !important; border-color: #334155 !important; }
    .dark .note-modal .note-modal-header,
    .dark .note-modal .note-modal-footer { border-color: #334155 !important; }
    .dark .note-modal .note-modal-header .note-modal-title,
    .dark .note-modal .note-modal-header .close,
    .dark .note-modal label { color: #e2e8f0 !important; text-shadow: none !important; }
    .dark .note-modal input[type="text"],
    .dark .note-modal input[type="url"],
    .dark .note-modal input[type="file"] { background: #0f172a !important; color: #e2e8f0 !important; border-color: #475569 !important; }
    .dark .note-editor .note-editing-area .note-editable { background-color: #18181b !important; color: #f8fafc !important; }
    .dark .note-statusbar { background-color: #1e293b !important; border-top-color: #334155 !important; }
    .note-editor.note-frame { border-radius: 1rem !important; overflow: hidden !important; }
</style>
<script src="<?php echo BASE_URL; ?>assets/vendor/jquery/jquery.min.js"></script>
<script src="<?php echo BASE_URL; ?>assets/vendor/summernote/summernote-lite.min.js"></script>
