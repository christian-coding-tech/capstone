(() => {
    const overlay = document.getElementById('actionLoader');
    const caption = document.getElementById('actionLoaderCaption');
    if (!overlay || !caption) return;

    let logoutDialog;

    window.ActionLoading = {
        show(message) {
            caption.textContent = message;
            overlay.classList.add('is-active');
            overlay.setAttribute('aria-hidden', 'false');
        },
        hide() {
            overlay.classList.remove('is-active');
            overlay.setAttribute('aria-hidden', 'true');
        }
    };

    document.addEventListener('click', event => {
        const logoutLink = event.target.closest('a[href]');
        if (!logoutLink || !/\/auth\/logout\.php(?:[?#]|$)/i.test(logoutLink.pathname + logoutLink.search + logoutLink.hash)) return;
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || logoutLink.target && logoutLink.target !== '_self') return;

        if (typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;
        event.preventDefault();

        if (!logoutDialog) {
            logoutDialog = document.createElement('dialog');
            logoutDialog.className = 'proposal-confirm-dialog logout-confirm-dialog';
            logoutDialog.setAttribute('aria-labelledby', 'logoutConfirmTitle');
            logoutDialog.setAttribute('aria-describedby', 'logoutConfirmDescription');
            logoutDialog.innerHTML = `
                <div class="proposal-confirm-icon logout-confirm-icon" aria-hidden="true"><i class="fa-solid fa-right-from-bracket"></i></div>
                <p class="proposal-confirm-eyebrow">Account</p>
                <h2 id="logoutConfirmTitle">Confirm logout</h2>
                <p id="logoutConfirmDescription">Are you sure you want to log out of your account?</p>
                <form method="dialog" class="proposal-confirm-actions">
                    <button type="submit" class="action-btn proposal-confirm-cancel" value="cancel">Stay signed in</button>
                    <button type="submit" class="action-btn logout-confirm-submit" value="logout">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out
                    </button>
                </form>`;
            document.body.appendChild(logoutDialog);
        }

        const destination = logoutLink.href;
        logoutDialog.returnValue = '';
        logoutDialog.addEventListener('close', () => {
            if (logoutDialog.returnValue !== 'logout') return;
            window.ActionLoading.show('Signing out of your account…');
            if (window.PageTransition) window.PageTransition.navigate(destination);
            else window.location.assign(destination);
        }, { once: true });
        logoutDialog.showModal();
    });
})();
