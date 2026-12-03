<!DOCTYPE html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | UniVentory</title>

    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/forgot-pass.css') ?>">
</head>

<body>

<main class="recovery-container">

    <!-- LEFT SECTION -->
    <section class="recovery-left">

        <a href="<?= base_url('login') ?>" class="brand">
            <img
                class="login-logo"
                src="<?= esc(base_url('assets/univentory-wordmark.png'), 'attr') ?>"
                alt="UniVentory"
                width="300"
                height="141"
            >
        </a>

        <div class="recovery-content">

            <span class="section-tag">
                SECURE ACCOUNT RECOVERY
            </span>

            <h1>Forgot password?</h1>

            <p class="description">
                No worries! Enter your registered email address
                and we'll send you a link to reset your password.
            </p>

            <!-- ERROR MESSAGE -->
            <?php if ($error = session()->getFlashdata('account_error')): ?>
                <div class="alert-message error-message" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>

                    <div>
                        <strong>Something went wrong</strong>
                        <p><?= esc($error) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SUCCESS MESSAGE -->
            <?php if ($message = session()->getFlashdata('account_message')): ?>
                <div class="alert-message success-message" role="status">
                    <span class="alert-icon" aria-hidden="true">✓</span>

                    <div>
                        <strong>Recovery request received</strong>
                        <p><?= esc($message) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- RECOVERY FORM -->
            <form action="<?= site_url('forgot-password') ?>" method="POST">

                <?= csrf_field() ?>

                <div class="input-group">

                    <label for="email">Email address</label>

                    <div class="input-wrapper">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="19" height="19"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="3"/>
                            <path d="m2 7 10 6 10-6"/>
                        </svg>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your registered email"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>

                <button type="submit" class="recovery-btn">
                    <span>Send reset link</span>

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="18" height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </button>

            </form>

            <a href="<?= base_url('login') ?>" class="back-login">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="17" height="17"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>

                Back to login
            </a>

            <div class="security-note">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="18" height="18"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>

                <span>Your account security is our priority.</span>
            </div>

        </div>

        <footer class="recovery-footer">
            &copy; <?= date('Y') ?> UniVentory. All rights reserved.
        </footer>

    </section>

    <!-- RIGHT SECTION -->
    <aside class="recovery-right">

        <div class="right-header">
            <span class="platform-tag">
                UNIVERSITY EVENT MANAGEMENT SYSTEM
            </span>
        </div>

        <div class="overlay-content">

            <span class="welcome-tag">
                <span class="status-dot"></span>
                ACCOUNT RECOVERY
            </span>

            <h2>
                Let's get you<br>
                <span>back on track.</span>
            </h2>

            <p>
                Reconnect with your campus community.
                Your events, activities, and next experiences
                are just a step away.
            </p>

            <div class="security-card">

                <div class="security-card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="25" height="25"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>

                <div>
                    <h3>Safe and secure recovery</h3>
                    <p>Recover your account through your registered email.</p>
                </div>

            </div>

        </div>

        <div class="right-footer">
            CONNECT. PARTICIPATE. EXPERIENCE.
        </div>

    </aside>

</main>

</body>
</html>
