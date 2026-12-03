<!DOCTYPE html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | UniVentory</title>

    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/login.css') ?>">
</head>

<body>

<main class="login-container">

    <!-- LEFT SECTION -->
    <section class="login-left">

        <div class="brand">
            <img
                class="login-logo"
                src="<?= esc(base_url('assets/univentory-wordmark.png'), 'attr') ?>"
                width="300"
                height="141"
                alt="UniVentory"
            >
        </div>

        <div class="login-content">

            <span class="section-tag">
                YOUR CAMPUS, CONNECTED
            </span>

            <h1>Welcome back!</h1>

            <p class="description">
                Sign in to discover, participate in, and manage
                your campus events.
            </p>

            <!-- ERROR MESSAGE -->
            <?php if ($error = session()->getFlashdata('account_error')): ?>

                <div class="alert-message login-error" role="alert">

                    <span class="alert-icon" aria-hidden="true">!</span>

                    <div>
                        <strong>Login failed</strong>
                        <p><?= esc($error) ?></p>
                    </div>

                </div>

            <?php endif; ?>

            <!-- SUCCESS MESSAGE -->
            <?php if ($message = session()->getFlashdata('account_message')): ?>

                <div class="alert-message login-success" role="status">

                    <span class="alert-icon" aria-hidden="true">✓</span>

                    <div>
                        <strong>Account notification</strong>
                        <p><?= esc($message) ?></p>
                    </div>

                </div>

            <?php endif; ?>

            <!-- LOGIN FORM -->
            <form action="<?= site_url('login') ?>" method="post">

                <?= csrf_field() ?>

                <!-- EMAIL -->
                <div class="input-group">

                    <label for="email">Email address</label>

                    <div class="input-wrapper">

                        <svg class="field-icon"
                             xmlns="http://www.w3.org/2000/svg"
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
                            placeholder="Enter your email address"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>

                <!-- PASSWORD -->
                <div class="input-group">

                    <label for="password">Password</label>

                    <div class="input-wrapper password-wrapper">

                        <svg class="field-icon"
                             xmlns="http://www.w3.org/2000/svg"
                             width="19" height="19"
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

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            id="togglePassword"
                            class="password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >

                            <svg class="eye-icon"
                                 xmlns="http://www.w3.org/2000/svg"
                                 width="20" height="20"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <svg class="eye-off-icon"
                                 xmlns="http://www.w3.org/2000/svg"
                                 width="20" height="20"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true"
                                 hidden>
                                <path d="m3 3 18 18"/>
                                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                <path d="M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a14 14 0 0 1-3 3.8"/>
                                <path d="M6.2 6.2C3.5 8.5 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.2-.9"/>
                            </svg>

                        </button>

                    </div>

                </div>

                <!-- FORGOT PASSWORD -->
                <div class="form-options">

                    <a href="<?= base_url('forgot-password') ?>">
                        Forgot password?
                    </a>

                </div>

                <!-- SIGN IN BUTTON -->
                <button type="submit" class="login-btn">

                    <span>Sign in</span>

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="19" height="19"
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

                <!-- REGISTER LINK -->
                <p class="register-link">
                    Don't have an account?

                    <a href="<?= base_url('register') ?>">
                        Register
                    </a>
                </p>

            </form>

            <!-- SECURITY NOTE -->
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

                <span>Secure access to your campus community.</span>

            </div>

        </div>

        <footer class="login-footer">
            &copy; <?= date('Y') ?> UniVentory. All rights reserved.
        </footer>

    </section>

    <!-- RIGHT SECTION -->
    <aside class="login-right">

        <div class="right-header">

            <span class="platform-tag">
                UNIVERSITY EVENT MANAGEMENT SYSTEM
            </span>

        </div>

        <div class="overlay-content">

            <span class="welcome-tag">
                <span class="status-dot"></span>
                CAMPUS LIFE, SIMPLIFIED
            </span>

            <h2>
                Every event.<br>
                <span>One university hub.</span>
            </h2>

            <p>
                Discover opportunities, connect with your campus
                community, and make every experience count.
            </p>

            <!-- FEATURE CARDS -->
            <div class="feature-list">

                <div class="feature-card">

                    <div class="feature-icon">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="23" height="23"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                            <path d="M8 14h2M14 14h2M8 17h2"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Discover campus events</h3>
                        <p>Explore upcoming activities and opportunities.</p>
                    </div>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="23" height="23"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M2 21v-2a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v2"/>
                            <path d="M17 3a4 4 0 0 1 0 8M22 21v-2a6 6 0 0 0-4-5.7"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Connect with your community</h3>
                        <p>Participate and engage in campus life.</p>
                    </div>

                </div>

                <div class="feature-card">

                    <div class="feature-icon">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="23" height="23"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Never miss an update</h3>
                        <p>Stay informed with event announcements.</p>
                    </div>

                </div>

            </div>

        </div>

        <div class="right-footer">
            CONNECT. PARTICIPATE. EXPERIENCE.
        </div>

    </aside>

</main>

<script src="<?= base_url('js/auth/login.js') ?>" defer></script>

</body>
</html>
