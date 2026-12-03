<section class="verification-page">

    <!-- PAGE HEADING -->
    <div class="verification-heading">
        <div>
            <span class="verification-eyebrow">
                ADMINISTRATION · ACCOUNT MANAGEMENT
            </span>

            <h1>Account Verification</h1>

            <p>
                Review, verify, and manage campus account registrations.
            </p>
        </div>
    </div>

    <!-- SUCCESS MESSAGE -->
    <?php if ($message = session()->getFlashdata('verification_success')): ?>

        <div class="verification-alert success" role="status">
            <?= esc($message) ?>
        </div>

    <?php endif; ?>

    <!-- ERROR MESSAGE -->
    <?php if ($error = session()->getFlashdata('verification_error')): ?>

        <div class="verification-alert error" role="alert">
            <?= esc($error) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->
    <div class="verification-stats">

        <div class="verification-stat pending">
            <span class="stat-label">Pending Accounts</span>
            <h2><?= esc($counts['pending']) ?></h2>
            <p>Awaiting verification</p>
        </div>

        <div class="verification-stat approved">
            <span class="stat-label">Approved Accounts</span>
            <h2><?= esc($counts['approved']) ?></h2>
            <p>Successfully verified</p>
        </div>

        <div class="verification-stat rejected">
            <span class="stat-label">Rejected Accounts</span>
            <h2><?= esc($counts['rejected']) ?></h2>
            <p>Unsuccessful verification</p>
        </div>

    </div>

    <!-- REGISTRATION TABLE -->
    <div class="verification-panel">

        <div class="verification-panel-header">

            <div>
                <h2>Account Registrations</h2>
                <p>View and manage registered campus users.</p>
            </div>

            <div class="verification-filters">

                <input
                    type="search"
                    id="accountSearch"
                    aria-label="Search accounts"
                    placeholder="Search accounts..."
                >

                <select
                    id="statusFilter"
                    aria-label="Filter by account status"
                >
                    <option value="all">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>

                <select id="departmentFilter" aria-label="Filter by department">
                    <option value="">All departments</option>
                    <?php foreach (\Config\CampusDepartments::NAMES as $department): ?>
                        <option value="<?= esc($department, 'attr') ?>"><?= esc($department) ?></option>
                    <?php endforeach ?>
                </select>
            </div>

        </div>

        <div class="verification-table-wrapper">

            <table class="verification-table" aria-label="Account registrations">

                <thead>
                    <tr>
                        <th scope="col">Full Name</th>
                        <th scope="col">School ID</th>
                        <th scope="col">Department</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date Registered</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody id="accountTable">

                    <?php foreach ($accounts as $account): ?>

                        <tr
                            class="account-row"
                            id="account-<?= (int) $account['id'] ?>"
                            data-status="<?= esc($account['account_status'], 'attr') ?>"
                            data-department="<?= esc($account['department'] ?? '', 'attr') ?>"
                        >

                            <td>
                                <div class="verification-user">
                                    <strong>
                                        <?= esc($account['full_name']) ?>
                                    </strong>

                                    <small>
                                        <?= esc($account['email']) ?>
                                    </small>
                                </div>
                            </td>

                            <td>
                                <?= esc($account['student_number']) ?>
                            </td>

                            <td>
                                <?= esc($account['department']) ?>
                            </td>

                            <td>
                                <?= $account['account_status'] === 'pending'
                                    ? 'Unassigned'
                                    : esc(ucfirst($account['role'])) ?>
                            </td>

                            <td>
                                <span class="verification-badge <?= esc($account['account_status'], 'attr') ?>">
                                    <?= esc(ucfirst($account['account_status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= esc(date(
                                    'M d, Y',
                                    strtotime($account['created_at'])
                                )) ?>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="verification-review-btn"
                                    data-dialog="review-<?= (int) $account['id'] ?>"
                                >
                                    <?= $account['account_status'] === 'pending'
                                        ? 'Review'
                                        : 'View Details' ?>
                                </button>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr id="verificationEmpty"
                        <?= $accounts !== [] ? 'hidden' : '' ?>>

                        <td colspan="7" class="verification-empty">
                            No matching account registrations found.
                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </div>

    <!-- ACCOUNT REVIEW MODALS -->
    <?php foreach ($accounts as $account): ?>

        <dialog
            class="verification-modal"
            id="review-<?= (int) $account['id'] ?>"
            aria-labelledby="review-title-<?= (int) $account['id'] ?>"
        >

            <div class="verification-modal-header">

                <div>
                    <h2 id="review-title-<?= (int) $account['id'] ?>">
                        Review Registration
                    </h2>

                    <p>Review the submitted account information.</p>
                </div>

                <button type="button" class="dialog-icon-close dialog-icon-close-light verification-close" aria-label="Close dialog"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>

            </div>

            <div class="verification-modal-body">

                <!-- PERSONAL INFORMATION -->
                <h3>Personal Information</h3>

                <div class="verification-details">

                    <div class="detail-item">
                        <span>First Name</span>
                        <strong>
                            <?= esc($account['first_name']) ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        <span>Last Name</span>
                        <strong>
                            <?= esc($account['last_name']) ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        <span>Email Address</span>
                        <strong>
                            <?= esc($account['email']) ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        <span>School ID Number</span>
                        <strong>
                            <?= esc($account['student_number']) ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        <span>Department</span>
                        <strong>
                            <?= esc($account['department']) ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        <span>Account Status</span>

                        <strong>
                            <?= esc(ucfirst($account['account_status'])) ?>
                        </strong>
                    </div>

                </div>

                <!-- SCHOOL ID DOCUMENTS -->
                <h3>School ID Verification</h3>

                <p class="verification-description">
                    Review both sides of the submitted school ID
                    before approving this account.
                </p>

                <div class="verification-id-grid">

                    <?php foreach (['front', 'back'] as $side): ?>

                        <div class="verification-id-card">

                            <h4>
                                School ID — <?= esc(ucfirst($side)) ?>
                            </h4>

                            <?php if (! empty($account['school_id_' . $side])): ?>

                                <a
                                    href="<?= site_url(
                                        'admin/account-verification/id/'
                                        . (int) $account['id']
                                        . '/' . $side
                                    ) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <img
                                        data-src="<?= site_url(
                                            'admin/account-verification/id/'
                                            . (int) $account['id']
                                            . '/' . $side
                                        ) ?>"
                                        alt="<?= esc('School ID ' . $side, 'attr') ?>"
                                    >
                                </a>

                                <small>Click image to enlarge</small>

                            <?php else: ?>

                                <p class="verification-no-image">
                                    No image uploaded.
                                </p>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if ($account['account_status'] === 'pending'): ?>

                    <!-- APPROVAL FORM -->
                    <form
                        method="post"
                        class="verification-approve-form"
                        action="<?= site_url(
                            'admin/account-verification/approve/'
                            . (int) $account['id']
                        ) ?>"
                    >

                        <?= csrf_field() ?>

                        <h3>Assign Account Role</h3>

                        <p class="verification-description">
                            Select the appropriate role based on
                            the submitted school ID.
                        </p>

                        <div class="verification-role-options">

                            <label class="verification-role-option">
                                <input
                                    type="radio"
                                    name="role"
                                    value="student"
                                    required
                                >
                                <span>Student</span>
                            </label>

                            <label class="verification-role-option">
                                <input
                                    type="radio"
                                    name="role"
                                    value="faculty"
                                    required
                                >
                                <span>Faculty</span>
                            </label>

                        </div>

                        <button
                            type="submit"
                            class="verification-approve-btn"
                        >
                            Approve Account
                        </button>

                    </form>

                    <!-- REJECTION FORM -->
                    <form
                        method="post"
                        class="verification-reject-form"
                        action="<?= site_url(
                            'admin/account-verification/reject/'
                            . (int) $account['id']
                        ) ?>"
                    >

                        <?= csrf_field() ?>

                        <button
                            type="submit"
                            class="verification-reject-btn"
                        >
                            Reject Account
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </dialog>

    <?php endforeach; ?>

    <!-- CUSTOM CONFIRMATION MODAL -->

<dialog class="confirmation-modal"
        id="confirmationModal"
        aria-labelledby="confirmationTitle">

    <div class="confirmation-content">

        <div class="confirmation-icon" id="confirmationIcon">
            <span id="confirmationSymbol">&#10003;</span>
        </div>

        <h2 id="confirmationTitle">
            Confirm Account Approval
        </h2>

        <p id="confirmationMessage"></p>

        <div class="confirmation-role" id="confirmationRoleBox">
            <span>Selected account role</span>
            <strong id="confirmationRole"></strong>
        </div>

        <div class="confirmation-actions">

            <button type="button"
                    class="confirmation-cancel"
                    id="cancelConfirmation">
                Cancel
            </button>

            <button type="button"
                    class="confirmation-submit"
                    id="submitConfirmation">
                Yes, Approve
            </button>

        </div>

    </div>

</dialog>

</section>
