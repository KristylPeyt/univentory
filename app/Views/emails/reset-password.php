<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Univentory Password</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif;">

    <div style="width:100%; padding:40px 15px; box-sizing:border-box; background-color:#f1f5f9;">

        <div style="max-width:560px; margin:0 auto; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">

            <!-- Header -->
            <div style="background-color:#334155; padding:32px 25px; text-align:center;">

                <h1 style="margin:0; color:#142B45; font-size:29px; font-weight:700; letter-spacing:-1px;">
                    Uni<span style="color:#14B8A6;">ventory</span>
                </h1>

                <p style="margin:9px 0 0; color:#cbd5e1; font-size:10px; letter-spacing:2px;">
                    YOUR CAMPUS EVENT, ORGANIZED.
                </p>

            </div>

            <!-- Email Content -->
            <div style="padding:38px 35px; color:#334155;">

                <!-- Security Icon -->
                <div style="width:54px; height:54px; margin:0 auto 22px; background-color:#ccfbf1; border-radius:50%; text-align:center; line-height:54px; font-size:25px;">
                    🔒
                </div>

                <h2 style="margin:0 0 15px; color:#172554; font-size:24px; font-weight:700; text-align:center;">
                    Reset Your Password
                </h2>

                <p style="margin:0 0 15px; color:#475569; font-size:14px; line-height:1.8;">
                    Hello <?= esc($fullName) ?>,
                </p>

                <p style="margin:0 0 18px; color:#475569; font-size:14px; line-height:1.8;">
                    We received a request to reset your Univentory account password.
                    Click the button below to create a new password and regain access to your account.
                </p>

                <!-- Reset Button -->
                <div style="padding:25px 0; text-align:center;">

                    <a href="<?= esc($resetUrl, 'attr') ?>"
                       style="display:inline-block; padding:15px 34px; background-color:#0d9488; color:#ffffff; text-decoration:none; border-radius:7px; font-size:14px; font-weight:700;">
                        Reset My Password
                    </a>

                </div>

                <!-- Expiration Notice -->
                <div style="padding:15px 17px; margin-bottom:22px; background-color:#f0fdfa; border-left:4px solid #0d9488; border-radius:5px;">

                    <p style="margin:0; color:#115e59; font-size:12px; line-height:1.7;">
                        <strong>Security Notice</strong><br>
                        This password reset link will expire in 30 minutes.
                        If you did not request this change, you can safely ignore this email.
                    </p>

                </div>

                <p style="margin:0 0 10px; color:#64748b; font-size:12px; line-height:1.7;">
                    If the button doesn't work, copy and paste this link into your browser:
                </p>

                <a href="<?= esc($resetUrl, 'attr') ?>"
                   style="color:#0d9488; font-size:12px; line-height:1.7; word-break:break-all;">
                    <?= esc($resetUrl) ?>
                </a>

            </div>

            <!-- Footer -->
            <div style="padding:22px 20px; background-color:#f8fafc; border-top:1px solid #e2e8f0; text-align:center;">

                <p style="margin:0; color:#64748b; font-size:11px;">
                    &copy; <?= date('Y') ?> Univentory. All rights reserved.
                </p>

                <p style="margin:7px 0 0; color:#94a3b8; font-size:10px; letter-spacing:1px;">
                    YOUR CAMPUS EVENT, ORGANIZED.
                </p>

            </div>

        </div>

    </div>

</body>
</html>
