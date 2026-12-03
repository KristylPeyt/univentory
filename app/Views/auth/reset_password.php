<!DOCTYPE html>
<html lang="en">
<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Univentory</title>

    <link rel="stylesheet" href="<?= base_url('css/auth/reset-pass.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
</head>
<body>

    <div class="reset-container">

        <div class="reset-left">

            <div class="brand">
                <h1>Uni<span>ventory</span></h1>
                <p>YOUR CAMPUS EVENT, ORGANIZED.</p>
            </div>

            <div class="reset-content">

                <div class="icon-wrapper">
                    <span>🔒</span>
                </div>

                <h2>Create New Password</h2>

                <p class="description">
                    Choose a strong password to keep your Univentory
                    account secure.
                </p>

                <?php if (session()->getFlashdata('account_error')): ?>
    <p class="error-message">
        <?= esc(session()->getFlashdata('account_error')) ?>
    </p>
<?php endif; ?>

<?php if (session()->getFlashdata('account_message')): ?>
    <p class="success-message">
        <?= esc(session()->getFlashdata('account_message')) ?>
    </p>
<?php endif; ?>

<form action="<?= site_url('reset-password') ?>" method="POST">
    <?= csrf_field() ?>

    <input type="hidden" name="token" value="<?= esc($token) ?>">
                    <div class="input-group">
                        <label for="password">New Password</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter new password"
                                required
                            >

                            <button type="button" class="toggle-password"
                                data-target="password">Show</button>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="confirm_password">Confirm Password</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm your new password"
                                required
                            >

                            <button type="button" class="toggle-password"
                                data-target="confirm_password">Show</button>
                        </div>
                    </div>

                    <div class="password-note">
                        <p>Your password should:</p>
                        <ul>
                            <li>Contain at least 8 characters</li>
                            <li>Include uppercase and lowercase letters</li>
                            <li>Include at least one number</li>
                        </ul>
                    </div>

                    <button type="submit" class="reset-btn">
                        Reset Password
                    </button>

                </form>

                <a href="<?= base_url('login') ?>" class="back-login">
                    ← Back to Login
                </a>

            </div>

            <div class="reset-footer">
                &copy; <?= date('Y') ?> Univentory. All rights reserved.
            </div>

        </div>

        <div class="reset-right">

            <div class="overlay-content">

                <span class="welcome-tag">ACCOUNT SECURITY</span>

                <h2>A Fresh Start<br>Begins Here.</h2>

                <p>
                    Keep your account protected and continue
                    enjoying everything happening around your campus.
                </p>

            </div>

        </div>

    </div>

    <script src="<?= base_url('js/auth/reset-pass.js') ?>"></script>

</body>
</html>
