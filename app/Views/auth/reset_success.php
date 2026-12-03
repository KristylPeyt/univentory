<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Updated | Univentory</title>

    <link rel="stylesheet" href="<?= base_url('css/auth/reset-success.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/auth/theme.css') ?>">
</head>
<body>

    <div class="success-container">

        <div class="success-card">

            <div class="success-icon">
                <span>✓</span>
            </div>

            <h1>Password Updated!</h1>

            <p class="success-message">
                Your password has been successfully changed.
                You can now log in using your new password.
            </p>

            <a href="<?= base_url('login') ?>" class="login-btn">
                Back to Login
            </a>

            <div class="brand">
                Uni<span>ventory</span>
            </div>

        </div>

    </div>

</body>
</html>
