document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('profileImageModal');
    const openButton = document.getElementById('profileImageOpen');
    const closeButton = document.getElementById('profileImageClose');
    const cancelButton = document.getElementById('profileImageCancel');
    const form = document.getElementById('profileImageForm');
    const fileInput = document.getElementById('profileImageFile');
    const preview = document.getElementById('profileImagePreview');
    const status = document.getElementById('profileImageStatus');
    const saveButton = document.getElementById('profileImageSave');
    if (!modal || !openButton || !closeButton || !cancelButton || !form || !fileInput || !preview || !status || !saveButton) {
        console.error('Unable to initialize profile image controls: required page elements are missing.');
        return;
    }

    let previewUrl = null;
    let previousBodyOverflow = '';

    function showPreview(source, altText) {
        preview.replaceChildren();
        if (source) {
            const image = document.createElement('img');
            image.className = 'profile-image-preview-photo';
            image.src = source;
            image.alt = altText;
            preview.appendChild(image);
        } else {
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-circle-user profile-image-preview-fallback';
            icon.setAttribute('aria-hidden', 'true');
            preview.appendChild(icon);
        }
    }

    function releasePreviewUrl() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
    }

    function closeModal() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = previousBodyOverflow;
        fileInput.value = '';
        saveButton.disabled = true;
        status.textContent = '';
        releasePreviewUrl();
        const currentImage = openButton.querySelector('.profile-avatar-image');
        showPreview(currentImage ? currentImage.src : '', currentImage ? 'Current profile image' : '');
        openButton.focus();
    }

    openButton.addEventListener('click', () => {
        const currentImage = openButton.querySelector('.profile-avatar-image');
        showPreview(currentImage ? currentImage.src : '', currentImage ? 'Current profile image' : '');
        previousBodyOverflow = document.body.style.overflow;
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        fileInput.focus();
    });
    closeButton.addEventListener('click', closeModal);
    cancelButton.addEventListener('click', closeModal);
    modal.addEventListener('click', event => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('active')) closeModal();
    });

    fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        releasePreviewUrl();
        status.textContent = '';
        saveButton.disabled = true;
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
            fileInput.value = '';
            status.textContent = 'The image must be 5 MB or smaller.';
            return;
        }
        if (file.type && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            fileInput.value = '';
            status.textContent = 'Choose a JPG, PNG, or WebP image.';
            return;
        }
        previewUrl = URL.createObjectURL(file);
        showPreview(previewUrl, 'Selected profile image preview');
        saveButton.disabled = false;
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!fileInput.files || !fileInput.files[0]) return;
        saveButton.disabled = true;
        status.textContent = 'Uploading profile image…';
        try {
            const response = await fetch('auth/profile_image.php', {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' }
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to save your profile image.');

            let avatarImage = openButton.querySelector('.profile-avatar-image');
            if (!avatarImage) {
                const fallback = openButton.querySelector('.profile-avatar-fallback');
                if (fallback) fallback.remove();
                avatarImage = document.createElement('img');
                avatarImage.className = 'profile-avatar-image';
                avatarImage.alt = '';
                openButton.insertBefore(avatarImage, openButton.querySelector('.profile-avatar-edit'));
            }
            avatarImage.src = data.profile_image;
            releasePreviewUrl();
            showPreview(data.profile_image, 'Current profile image');
            fileInput.value = '';
            status.textContent = 'Your profile image has been updated.';
        } catch (error) {
            status.textContent = error.message || 'Unable to save your profile image.';
            saveButton.disabled = false;
        }
    });
});
