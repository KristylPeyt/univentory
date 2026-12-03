<!DOCTYPE html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pending Verification | Univentory</title>

    <link rel="stylesheet"
          href="<?= base_url('css/auth/pending.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
</head>
<body>

<main class="pending-container">

    <div class="pending-card">

        <!-- BRAND -->
        <div class="brand-section">

            <a href="<?= site_url('/') ?>" class="brand">
                Uni<span>ventory</span>
            </a>

            <p class="brand-tagline">
                YOUR CAMPUS EVENT, ORGANIZED.
            </p>

        </div>

        <!-- PENDING ICON -->
        <div class="pending-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>

            </svg>

        </div>

        <!-- HEADING -->
        <h1 id="pending-title">
            Account Pending Verification
        </h1>

        <p class="description" id="pending-description">
            Your account has been successfully registered.
            Our administrator is currently reviewing your
            information and school ID.
        </p>

        <div class="status-badge" id="status-badge">
            <span class="status-dot"></span>
            <span id="status-text">Pending Approval</span>
        </div>

        <!-- VERIFICATION PROGRESS -->
        <div class="verification-progress">

            <div class="progress-step completed">

                <div class="step-icon">✓</div>

                <div class="step-content">
                    <h3>Registration Completed</h3>
                    <p>Your information has been submitted.</p>
                </div>

            </div>

            <div class="progress-step current">

                <div class="step-icon">2</div>

                <div class="step-content">
                    <h3>Account Verification</h3>
                    <p>Waiting for administrator approval.</p>
                </div>

            </div>

            <div class="progress-step waiting">

                <div class="step-icon">3</div>

                <div class="step-content">
                    <h3>Access Your Account</h3>
                    <p>Available once your account is approved.</p>
                </div>

            </div>

        </div>

        <!-- AUTOMATIC STATUS CHECK -->
        <div class="checking-box" id="checking-box">

            <span class="loading-spinner"></span>

            <p id="checking-message" aria-live="polite">
                Waiting to check your account status...
            </p>

        </div>

        <p class="redirect-note" id="redirect-note">
            You will be automatically redirected once your
            account is approved.
        </p>

        <!-- BACK TO LOGIN -->
        <a href="<?= site_url('login') ?>" class="login-btn">
            Back to Login
        </a>

    </div>

    <footer class="pending-footer">
        &copy; <?= date('Y') ?> Univentory. All rights reserved.
    </footer>

</main>

<script
    src="<?= base_url('js/auth/pending.js') ?>"
    data-status-url="<?= esc(site_url('account/status'), 'attr') ?>"
    data-complete-url="<?= esc(site_url('account/complete'), 'attr') ?>"
    defer>
</script>
</body>
</html>
