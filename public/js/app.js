// Opens and closes the main menu on small screens.
document.addEventListener('click', (event) => {
    const button = event.target.closest('.nav-toggle');
    if (!button) {
        return;
    }
    const menu = document.getElementById(button.getAttribute('aria-controls'));
    const open = menu.classList.toggle('is-open');
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }
    document.querySelectorAll('.nav.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('.nav-toggle').forEach((button) => button.setAttribute('aria-expanded', 'false'));
    document.querySelectorAll('.lang-switcher[open]').forEach((switcher) => switcher.removeAttribute('open'));
});

// Closes the language menu when the user clicks outside of it.
document.addEventListener('click', (event) => {
    document.querySelectorAll('.lang-switcher[open]').forEach((switcher) => {
        if (!switcher.contains(event.target)) {
            switcher.removeAttribute('open');
        }
    });
});

// Copy buttons of a single value, such as a new API token. The clipboard needs HTTPS.
if (navigator.clipboard) {
    document.querySelectorAll('[data-copy-target]').forEach((button) => { button.hidden = false; });
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-copy-target]');
    if (!button || !navigator.clipboard) {
        return;
    }
    navigator.clipboard.writeText(document.getElementById(button.dataset.copyTarget).textContent).then(() => {
        const label = button.textContent;
        button.textContent = button.dataset.copiedLabel;
        setTimeout(() => { button.textContent = label; }, 1500);
    });
});

// Code examples of the documentation: tabs and copy button.
document.addEventListener('click', (event) => {
    const tab = event.target.closest('[data-code-tabs] [role="tab"]');
    if (tab) {
        const container = tab.closest('[data-code-tabs]');
        container.querySelectorAll('[role="tab"]').forEach((other) => {
            const selected = other === tab;
            other.setAttribute('aria-selected', selected ? 'true' : 'false');
            other.tabIndex = selected ? 0 : -1;
            document.getElementById(other.getAttribute('aria-controls')).hidden = !selected;
        });
        return;
    }

    const copyButton = event.target.closest('[data-code-tabs] [data-copy]');
    if (copyButton && navigator.clipboard) {
        const panel = copyButton.closest('[data-code-tabs]').querySelector('[role="tabpanel"]:not([hidden])');
        navigator.clipboard.writeText(panel.textContent).then(() => {
            const label = copyButton.textContent;
            copyButton.textContent = copyButton.dataset.copiedLabel;
            setTimeout(() => { copyButton.textContent = label; }, 1500);
        });
    }
});

// Asks for a confirmation before a form with a data-confirm attribute is sent, with the
// SweetAlert2 dialog (public/lib/sweetalert2/) when the page loads it.
document.addEventListener('submit', (event) => {
    const form = event.target;
    const { confirm: text, confirmTitle: title, confirmButton, confirmCancel, confirmStyle } = form.dataset;
    if (!text) {
        return;
    }

    if (!window.Swal) {
        if (!window.confirm(`${title}

${text}`)) {
            event.preventDefault();
        }
        return;
    }

    event.preventDefault();
    window.Swal.fire({
        icon: 'warning',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmButton,
        cancelButtonText: confirmCancel,
        reverseButtons: true,
        focusCancel: true,
        buttonsStyling: false,
        customClass: {
            confirmButton: `btn ${confirmStyle === 'danger' ? 'btn-danger' : 'btn-primary'}`,
            cancelButton: 'btn btn-outline',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit(); // Does not fire the submit event again.
        }
    });
});
