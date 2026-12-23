<div class="modal-overlay profile-image-modal" id="profileImageModal" role="dialog" aria-modal="true" aria-labelledby="profileImageTitle" aria-hidden="true">
    <div class="modal-box">
        <button class="modal-close" id="profileImageClose" type="button" aria-label="Close profile image editor">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
        <h2 class="modal-title" id="profileImageTitle">Change profile image</h2>
        <p class="modal-subtitle">Choose a JPG, PNG, or WebP image up to 5 MB.</p>
        <form class="modal-form" id="profileImageForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($profile_image_csrf, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="profile-image-preview" id="profileImagePreview">
                <?php if ($profile_image): ?>
                    <img class="profile-image-preview-photo" src="<?php echo htmlspecialchars($profile_image, ENT_QUOTES, 'UTF-8'); ?>" alt="Current profile image">
                <?php else: ?>
                    <i class="fa-solid fa-circle-user profile-image-preview-fallback" aria-hidden="true"></i>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="profileImageFile">Profile image</label>
                <input id="profileImageFile" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp" required>
            </div>
            <p class="profile-image-status" id="profileImageStatus" role="status" aria-live="polite"></p>
            <div class="profile-image-actions">
                <button class="profile-image-cancel" id="profileImageCancel" type="button">Cancel</button>
                <button class="submit-btn" id="profileImageSave" type="submit" disabled>
                    <span>Save image</span>
                    <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </div>
</div>
