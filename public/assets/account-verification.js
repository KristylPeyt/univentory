document.addEventListener('DOMContentLoaded', () => {

    const page = document.querySelector('.verification-page');

    if (!page) return;

    const searchInput = document.getElementById('accountSearch');
    const statusFilter = document.getElementById('statusFilter');
    const departmentFilter = document.getElementById('departmentFilter');
    const accountRows = page.querySelectorAll('.account-row');
    const emptyState = document.getElementById('verificationEmpty');

    // ==========================================
    // SEARCH AND STATUS FILTER
    // ==========================================

    function filterAccounts() {

        const search = searchInput.value.toLowerCase().trim();
        const status = statusFilter.value;
        const department = departmentFilter.value.toLowerCase();

        let visibleCount = 0;

        accountRows.forEach(row => {

            const text = row.textContent.toLowerCase();
            const accountStatus = row.dataset.status;

            const matchesSearch = text.includes(search);

            const matchesStatus =
                status === 'all' || accountStatus === status;

            const visible = matchesSearch && matchesStatus
                && (department === '' || row.dataset.department.trim().toLowerCase() === department);

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        emptyState.hidden = visibleCount !== 0;
    }

    searchInput.addEventListener('input', filterAccounts);
    statusFilter.addEventListener('change', filterAccounts);
    departmentFilter.addEventListener('change', filterAccounts);

    filterAccounts();

    // ==========================================
    // OPEN REVIEW MODAL
    // ==========================================

    const reviewButtons = page.querySelectorAll(
        '.verification-review-btn'
    );

    reviewButtons.forEach(button => {

        button.addEventListener('click', () => {

            const dialog = document.getElementById(
                button.dataset.dialog
            );

            if (!dialog || dialog.open) return;

            // Load school ID images.

            dialog.querySelectorAll('img[data-src]')
                .forEach(image => {

                    if (!image.hasAttribute('src')) {
                        image.src = image.dataset.src;
                    }

                });

            dialog.showModal();

            document.body.classList.add(
                'verification-modal-open'
            );

        });

    });

    // ==========================================
    // CLOSE REVIEW MODAL
    // ==========================================

    const dialogs = page.querySelectorAll(
        '.verification-modal'
    );

    dialogs.forEach(dialog => {

        const closeButton = dialog.querySelector(
            '.verification-close'
        );

        closeButton.addEventListener('click', () => {
            dialog.close();
        });

        // Close when clicking outside.

        dialog.addEventListener('click', event => {

            if (event.target !== dialog) return;

            const rect = dialog.getBoundingClientRect();

            const outside =
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom;

            if (outside) {
                dialog.close();
            }

        });

        // Restore scrolling and clear ID previews.

        dialog.addEventListener('close', () => {

            document.body.classList.remove(
                'verification-modal-open'
            );

            dialog.querySelectorAll('img[data-src]')
                .forEach(image => {
                    image.removeAttribute('src');
                });

        });

    });

    // ==========================================
    // CUSTOM CONFIRMATION MODAL
    // ==========================================

    const confirmationModal = document.getElementById(
        'confirmationModal'
    );

    const confirmationTitle = document.getElementById(
        'confirmationTitle'
    );

    const confirmationMessage = document.getElementById(
        'confirmationMessage'
    );

    const confirmationRoleBox = document.getElementById(
        'confirmationRoleBox'
    );

    const confirmationRole = document.getElementById(
        'confirmationRole'
    );

    const confirmationSymbol = document.getElementById(
        'confirmationSymbol'
    );

    const cancelConfirmation = document.getElementById(
        'cancelConfirmation'
    );

    const submitConfirmation = document.getElementById(
        'submitConfirmation'
    );

    let activeForm = null;

    const confirmedForms = new WeakSet();

    // ==========================================
    // APPROVE ACCOUNT
    // ==========================================

    page.querySelectorAll('.verification-approve-form')
        .forEach(form => {

            form.addEventListener('submit', event => {

                if (confirmedForms.has(form)) {

                    confirmedForms.delete(form);

                    return;
                }

                event.preventDefault();

                const selectedRole = form.querySelector(
                    'input[name="role"]:checked'
                );

                if (!selectedRole) {
                    form.reportValidity();
                    return;
                }

                const role = selectedRole.value;

                const roleName =
                    role.charAt(0).toUpperCase() +
                    role.slice(1);

                activeForm = form;

                confirmationModal.classList.remove(
                    'danger'
                );

                confirmationSymbol.textContent = '✓';

                confirmationTitle.textContent =
                    'Confirm Account Approval';

                confirmationMessage.textContent =
                    `Are you sure you want to approve this account and assign the ${roleName} role?`;

                confirmationRoleBox.hidden = false;

                confirmationRole.textContent = roleName;

                submitConfirmation.textContent =
                    'Yes, Approve';

                confirmationModal.showModal();

                cancelConfirmation.focus();

            });

        });

    // ==========================================
    // REJECT ACCOUNT
    // ==========================================

    page.querySelectorAll('.verification-reject-form')
        .forEach(form => {

            form.addEventListener('submit', event => {

                if (confirmedForms.has(form)) {

                    confirmedForms.delete(form);

                    return;
                }

                event.preventDefault();

                activeForm = form;

                confirmationModal.classList.add(
                    'danger'
                );

                confirmationSymbol.textContent = '!';

                confirmationTitle.textContent =
                    'Reject Account?';

                confirmationMessage.textContent =
                    'Are you sure you want to reject this account registration? The user will not be able to access their account.';

                confirmationRoleBox.hidden = true;

                submitConfirmation.textContent =
                    'Yes, Reject';

                confirmationModal.showModal();

                cancelConfirmation.focus();

            });

        });

    // ==========================================
    // CANCEL CONFIRMATION
    // ==========================================

    cancelConfirmation.addEventListener('click', () => {

        activeForm = null;

        confirmationModal.close();

    });

    confirmationModal.addEventListener('close', () => {

        activeForm = null;

    });

    // ==========================================
    // CONFIRM ACTION
    // ==========================================

    submitConfirmation.addEventListener('click', () => {

        if (!activeForm) return;

        const form = activeForm;

        if (!form.reportValidity()) {

            confirmationModal.close();

            return;
        }

        activeForm = null;

        confirmationModal.close();

        confirmedForms.add(form);

        form.requestSubmit();

    });

});
