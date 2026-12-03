<!DOCTYPE html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | UniVentory</title>

    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/register.css') ?>">
</head>

<body>

<main class="register-container">

    <!-- LEFT SECTION -->
    <section class="register-left">

        <div class="brand">
            <img
                class="login-logo"
                src="<?= esc(base_url('assets/univentory-wordmark.png'), 'attr') ?>"
                width="300"
                height="141"
                alt="UniVentory"
            >
        </div>

        <div class="register-content">

            <span class="section-tag">
                JOIN YOUR CAMPUS COMMUNITY
            </span>

            <h1>Create an account</h1>

            <p class="description">
                Start your campus journey with UniVentory.
                Complete the information below to create your account.
            </p>

            <!-- ERROR MESSAGE -->
            <?php if ($error = session()->getFlashdata('account_error')): ?>

                <div class="register-alert alert-error" role="alert">

                    <span class="alert-icon" aria-hidden="true">!</span>

                    <div class="alert-content">
                        <strong>Registration failed</strong>
                        <p><?= esc($error) ?></p>
                    </div>

                </div>

            <?php endif; ?>

            <!-- SUCCESS MESSAGE -->
            <?php if ($message = session()->getFlashdata('account_message')): ?>

                <div class="register-alert alert-success" role="status">

                    <span class="alert-icon" aria-hidden="true">✓</span>

                    <div class="alert-content">
                        <strong>Registration successful</strong>
                        <p><?= esc($message) ?></p>
                    </div>

                </div>

            <?php endif; ?>

            <!-- REGISTRATION FORM -->
            <form
                action="<?= site_url('account/register') ?>"
                method="post"
                enctype="multipart/form-data"
            >

                <?= csrf_field() ?>

                <!-- PERSONAL INFORMATION -->
                <div class="form-section-heading">
                    <span class="section-number">01</span>

                    <div>
                        <h2>Personal information</h2>
                        <p>Tell us a little about yourself.</p>
                    </div>
                </div>

                <div class="input-row">

                    <div class="input-group">

                        <label for="first_name">First name</label>

                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            placeholder="Enter first name"
                            autocomplete="given-name"
                            required
                        >

                    </div>

                    <div class="input-group">

                        <label for="last_name">Last name</label>

                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            placeholder="Enter last name"
                            autocomplete="family-name"
                            required
                        >

                    </div>

                </div>

                <!-- EMAIL -->
                <div class="input-group">

                    <label for="email">Email address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        autocomplete="email"
                        required
                    >

                </div>

                <!-- SCHOOL ID NUMBER -->
                <div class="input-group">

                    <label for="school_id">School ID number</label>

                    <input
                        type="text"
                        id="school_id"
                        name="school_id"
                        placeholder="Enter your school ID number"
                        required
                    >

                </div>

                <!-- DEPARTMENT -->
                <div class="input-group">

                    <label for="department">Department</label>

                    <select
                        id="department"
                        name="department"
                        required
                    >

                        <option value="" disabled selected>
                            Select your department
                        </option>

                        <?php foreach (\Config\CampusDepartments::NAMES as $department): ?>

                            <option value="<?= esc($department, 'attr') ?>">
                                <?= esc($department) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- IDENTITY VERIFICATION -->
                <div class="form-section-heading">

                    <span class="section-number">02</span>

                    <div>
                        <h2>Identity verification</h2>
                        <p>Upload clear images of your school ID.</p>
                    </div>

                </div>

                <div class="verification-note">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="20" height="20"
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

                    <p>
                        Your account will undergo administrator verification
                        before you can access the platform.
                    </p>

                </div>

                <div class="input-row upload-row">

                    <!-- FRONT ID -->
                    <div class="input-group">

                        <label for="school_id_front">
                            School ID — Front
                        </label>

                        <div class="upload-box">

                            <input
                                type="file"
                                id="school_id_front"
                                name="school_id_front"
                                accept=".jpg,.jpeg,.png"
                                required
                            >

                            <label for="school_id_front"
                                   class="upload-label">

                                <img
                                    id="front-preview"
                                    class="id-preview"
                                    alt="Front ID preview"
                                    hidden
                                >

                                <span class="upload-icon">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         width="24" height="24"
                                         viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.7"
                                         stroke-linecap="round"
                                         stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <path d="m17 8-5-5-5 5M12 3v12"/>
                                    </svg>

                                </span>

                                <span id="front-file-name">
                                    Upload front ID
                                </span>

                                <small>JPG, JPEG or PNG</small>
                                <small>Maximum 5 MB</small>

                            </label>

                        </div>

                    </div>

                    <!-- BACK ID -->
                    <div class="input-group">

                        <label for="school_id_back">
                            School ID — Back
                        </label>

                        <div class="upload-box">

                            <input
                                type="file"
                                id="school_id_back"
                                name="school_id_back"
                                accept=".jpg,.jpeg,.png"
                                required
                            >

                            <label for="school_id_back"
                                   class="upload-label">

                                <img
                                    id="back-preview"
                                    class="id-preview"
                                    alt="Back ID preview"
                                    hidden
                                >

                                <span class="upload-icon">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         width="24" height="24"
                                         viewBox="0 0 24 24"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="1.7"
                                         stroke-linecap="round"
                                         stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <path d="m17 8-5-5-5 5M12 3v12"/>
                                    </svg>

                                </span>

                                <span id="back-file-name">
                                    Upload back ID
                                </span>

                                <small>JPG, JPEG or PNG</small>
                                <small>Maximum 5 MB</small>

                            </label>

                        </div>

                    </div>

                </div>

                <!-- ACCOUNT SECURITY -->
                <div class="form-section-heading">

                    <span class="section-number">03</span>

                    <div>
                        <h2>Account security</h2>
                        <p>Create a password to protect your account.</p>
                    </div>

                </div>

                <!-- PASSWORD -->
                <div class="input-group">

                    <label for="password">Password</label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create your password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="password"
                        >
                            Show
                        </button>

                    </div>

                    <small class="field-hint">
                        Use at least 8 characters.
                    </small>

                </div>

                <!-- CONFIRM PASSWORD -->
                <div class="input-group">

                    <label for="confirm_password">
                        Confirm password
                    </label>

                    <div class="password-wrapper">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter your password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="confirm_password"
                        >
                            Show
                        </button>

                    </div>

                </div>

                <!-- REGISTER BUTTON -->
                <button type="submit" class="register-btn">

                    <span>Create account</span>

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

            </form>

            <!-- LOGIN LINK -->
            <p class="login-link">
                Already have an account?

                <a href="<?= base_url('login') ?>">
                    Sign in
                </a>
            </p>

            <div class="security-note">
                Your school ID is required for account verification.
            </div>

        </div>

        <footer class="register-footer">
            &copy; <?= date('Y') ?> UniVentory. All rights reserved.
        </footer>

    </section>

    <!-- RIGHT SECTION -->
    <aside class="register-right">

        <div class="right-header">

            <span class="platform-tag">
                UNIVERSITY EVENT MANAGEMENT SYSTEM
            </span>

        </div>

        <div class="overlay-content">

            <span class="welcome-tag">
                <span class="status-dot"></span>
                YOUR CAMPUS JOURNEY STARTS HERE
            </span>

            <h2>
                Be part of your<br>
                <span>campus community.</span>
            </h2>

            <p>
                Discover new opportunities, participate in meaningful
                activities, and stay connected with everything happening
                across your university.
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
                            <path d="M8 14h2M14 14h2"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Explore campus events</h3>
                        <p>Discover activities that match your interests.</p>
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
                            <path d="M17 3a4 4 0 0 1 0 8"/>
                            <path d="M22 21v-2a6 6 0 0 0-4-5.7"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Connect and participate</h3>
                        <p>Become an active part of your university.</p>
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
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>

                    </div>

                    <div>
                        <h3>Verified campus community</h3>
                        <p>Accounts are reviewed by an administrator.</p>
                    </div>

                </div>

            </div>

        </div>

        <div class="right-footer">
            CONNECT. PARTICIPATE. EXPERIENCE.
        </div>

    </aside>

</main>

<script src="<?= base_url('js/auth/register.js') ?>" defer></script>

</body>
</html>
