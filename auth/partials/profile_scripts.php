<?php
if (!isset($user)) {
    http_response_code(403);
    exit;
}
?>
<script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/vendor/cropperjs/cropper.min.js"></script>
<script>
    lucide.createIcons();

    const lang_weak = "<?php echo __('password_weak'); ?>";
    const lang_medium = "<?php echo __('password_medium'); ?>";
    const lang_strong = "<?php echo __('password_strong'); ?>";

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const container = btn.querySelector('.icon-container');
        if (input.type === 'password') {
            input.type = 'text';
            container.innerHTML = '<i data-lucide="eye-off" class="w-5 h-5"></i>';
        } else {
            input.type = 'password';
            container.innerHTML = '<i data-lucide="eye" class="w-5 h-5"></i>';
        }
        lucide.createIcons();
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

        const metCount = [
            password.length >= 8,
            /[A-Z]/.test(password),
            /[a-z]/.test(password),
            /[0-9]/.test(password),
            /[^a-zA-Z0-9]/.test(password)
        ].filter(Boolean).length;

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

    // ========== Inline Avatar Crop Editor ==========
    let cropper = null;
    const avatarInput = document.getElementById('avatar-input');
    const cropModal = document.getElementById('avatar-crop-modal');
    const cropImage = document.getElementById('crop-image');
    const croppedHidden = document.getElementById('cropped_avatar');
    const avatarPreview = document.getElementById('avatar-preview');
    const avatarPlaceholder = document.getElementById('avatar-placeholder');
    const cropPreviewCircle = document.getElementById('crop-preview-circle');
    let flipH = 1, flipV = 1;

    if (avatarInput) {
        avatarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file || !file.type.startsWith('image/')) return;

            const reader = new FileReader();
            reader.onload = function(ev) {
                cropImage.src = ev.target.result;
                openCropModal();
            };
            reader.readAsDataURL(file);
        });
    }

    function openCropModal() {
        cropModal.classList.remove('hidden');
        flipH = 1;
        flipV = 1;

        if (cropper) {
            cropper.destroy();
        }

        setTimeout(() => {
            cropper = new Cropper(cropImage, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.85,
                responsive: true,
                restore: false,
                guides: false,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                crop: function() {
                    updateCropPreview();
                }
            });
            lucide.createIcons();
            cropModal.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 80);
    }

    function closeCropModal() {
        cropModal.classList.add('hidden');
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        if (!croppedHidden.value && avatarInput) {
            avatarInput.value = '';
        }
    }

    function updateCropPreview() {
        if (!cropper) return;
        try {
            const canvas = cropper.getCroppedCanvas({ width: 96, height: 96 });
            if (canvas) {
                cropPreviewCircle.src = canvas.toDataURL('image/png');
            }
        } catch (e) {}
    }

    function cropZoom(ratio) { if (cropper) cropper.zoom(ratio); }
    function cropRotate(deg) { if (cropper) cropper.rotate(deg); }
    function cropFlip(axis) {
        if (!cropper) return;
        if (axis === 'h') { flipH *= -1; cropper.scaleX(flipH); }
        else { flipV *= -1; cropper.scaleY(flipV); }
    }
    function cropReset() {
        if (cropper) { cropper.reset(); flipH = 1; flipV = 1; }
    }

    function applyCrop() {
        if (!cropper) return;
        const canvas = cropper.getCroppedCanvas({
            width: 512,
            height: 512,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });
        if (!canvas) return;

        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        croppedHidden.value = dataUrl;
        avatarPreview.src = dataUrl;
        avatarPreview.classList.remove('hidden');
        if (avatarPlaceholder) avatarPlaceholder.classList.add('hidden');
        if (avatarInput) avatarInput.value = '';

        closeCropModal();
    }

    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.getElementById(tabId).classList.remove('hidden');

        const btnDados = document.getElementById('btn-tab-dados');
        const btnRes = document.getElementById('btn-tab-resultados');
        if (tabId === 'tab-dados') {
            btnDados.classList.add('text-primary-600', 'border-primary-600');
            btnDados.classList.remove('text-slate-500', 'border-transparent');
            btnRes.classList.add('text-slate-500', 'border-transparent');
            btnRes.classList.remove('text-primary-600', 'border-primary-600');
        } else {
            btnRes.classList.add('text-primary-600', 'border-primary-600');
            btnRes.classList.remove('text-slate-500', 'border-transparent');
            btnDados.classList.add('text-slate-500', 'border-transparent');
            btnDados.classList.remove('text-primary-600', 'border-primary-600');
        }
    }
</script>
