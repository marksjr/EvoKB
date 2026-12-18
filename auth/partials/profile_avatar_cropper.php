<?php
if (!isset($user)) {
    http_response_code(403);
    exit;
}
?>
<!-- Painel Inline Full-Width: Editor de Avatar (sem popup modal) -->
<div id="avatar-crop-modal" class="hidden mt-4 bg-slate-50 dark:bg-zinc-950 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-white dark:bg-zinc-900">
        <div>
            <h4 class="font-bold text-base"><?php echo __('profile_photo_crop_title'); ?></h4>
            <p class="text-xs text-slate-500 mt-0.5"><?php echo __('profile_photo_crop_hint'); ?></p>
        </div>
        <button type="button" onclick="closeCropModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <div class="p-6">
        <div class="relative bg-slate-100 dark:bg-slate-800 rounded-2xl overflow-hidden" style="height: 320px;">
            <img id="crop-image" src="" alt="" class="max-w-full block">
        </div>
    </div>

    <div class="px-6 py-3 flex flex-wrap items-center justify-center gap-1 border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-zinc-900">
        <button type="button" onclick="cropZoom(0.1)" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_zoom_in'); ?>">
            <i data-lucide="zoom-in" class="w-5 h-5"></i>
        </button>
        <button type="button" onclick="cropZoom(-0.1)" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_zoom_out'); ?>">
            <i data-lucide="zoom-out" class="w-5 h-5"></i>
        </button>
        <div class="w-px h-6 bg-slate-200 dark:bg-slate-700 mx-1"></div>
        <button type="button" onclick="cropRotate(-45)" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_rotate_left'); ?>">
            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
        </button>
        <button type="button" onclick="cropRotate(45)" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_rotate_right'); ?>">
            <i data-lucide="rotate-cw" class="w-5 h-5"></i>
        </button>
        <div class="w-px h-6 bg-slate-200 dark:bg-slate-700 mx-1"></div>
        <button type="button" onclick="cropFlip('h')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_flip_h'); ?>">
            <i data-lucide="flip-horizontal" class="w-5 h-5"></i>
        </button>
        <button type="button" onclick="cropFlip('v')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_flip_v'); ?>">
            <i data-lucide="flip-vertical" class="w-5 h-5"></i>
        </button>
        <div class="w-px h-6 bg-slate-200 dark:bg-slate-700 mx-1"></div>
        <button type="button" onclick="cropReset()" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-slate-600 dark:text-slate-300" title="<?php echo __('profile_photo_crop_reset'); ?>">
            <i data-lucide="refresh-cw" class="w-5 h-5"></i>
        </button>
    </div>

    <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-zinc-900">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full overflow-hidden bg-slate-100 dark:bg-slate-800 ring-2 ring-primary-500">
                <img id="crop-preview-circle" src="" alt="" class="w-full h-full object-cover">
            </div>
            <span class="text-[10px] text-slate-400 uppercase font-bold">Preview</span>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="closeCropModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <?php echo __('profile_photo_crop_cancel'); ?>
            </button>
            <button type="button" onclick="applyCrop()" class="px-5 py-2.5 rounded-xl bg-primary-600 text-white text-sm font-bold shadow-lg shadow-primary-500/30 hover:bg-primary-700 transition-colors">
                <?php echo __('profile_photo_crop_confirm'); ?>
            </button>
        </div>
    </div>
</div>
