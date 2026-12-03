<!DOCTYPE html>
<html lang="en">

<head>
  <?= view('campus/components/csrf-client', [], ['saveData' => false]) ?>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Account | UniVentory</title>

    <!-- STYLESHEETS -->

    <link rel="stylesheet"
          href="<?= base_url('assets/styles.css') ?>">

    <link rel="stylesheet"
          href="<?= base_url('assets/campus.css') ?>">

    <link rel="stylesheet"
          href="<?= base_url('assets/student-account.css') ?>">

    <!-- SCRIPTS -->

    <script src="<?= base_url('assets/qrcode.js') ?>" defer></script>

    <script src="<?= base_url('assets/student-pass.js') ?>" defer></script>

    <script src="<?= base_url('assets/app.js') ?>" defer></script>

</head>

<body>

<!-- CAMPUS HEADER -->

<?= view(
    'campus/components/header',
    [
        'account' => $account,
        'current' => 'account'
    ],
    ['saveData' => false]
) ?>

<main class="shell student-account-page">

    <!-- PAGE HEADING -->

    <header class="account-page-heading">

        <div>

            <span class="account-page-eyebrow">
                PERSONAL WORKSPACE
            </span>

            <h1 class="page-title">My Account</h1>

            <p>
                View your student information and manage
                your digital attendance pass.
            </p>

        </div>

        <div class="account-role">

            <span class="account-role-dot"></span>

            Student Account

        </div>

    </header>

    <?php

        $parts = preg_split(
            '/\s+/u',
            trim($account['name']),
            -1,
            PREG_SPLIT_NO_EMPTY
        ) ?: [];

        $initials = mb_strtoupper(
            implode(
                '',
                array_map(
                    static fn (string $part): string =>
                        mb_substr($part, 0, 1),
                    array_slice($parts, 0, 2)
                )
            )
        );

    ?>

    <!-- DIGITAL STUDENT ID -->

    <section class="student-id"
             aria-labelledby="profile-heading">

        <!-- CARD HEADER -->

        <div class="student-id-heading">

            <div class="student-id-topbar">

                <div class="student-id-brand">

                    <img
                        src="<?= base_url('assets/univentory-logo.png') ?>"
                        width="132"
                        height="122"
                        alt="UniVentory"
                    >

                </div>

                <span class="student-id-type">

                    <svg
                        width="15"
                        height="15"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m22 10-10-5-10 5 10 5 10-5Z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        <path d="M22 10v6"/>
                    </svg>

                    STUDENT

                </span>

            </div>

            <div class="student-id-title">

                <span>UNIVERSITY EVENT ACCESS PASS</span>

                <h2 id="profile-heading">
                    Digital Student ID
                </h2>

                <p>
                    Your personal identity and attendance credential.
                </p>

            </div>

        </div>

        <!-- CARD BODY -->

        <div class="student-id-body">

            <!-- STUDENT INFORMATION -->

            <div class="student-profile">

                <div class="student-profile-intro">

                    <div class="student-id-avatar"
                         aria-hidden="true">

                        <?= esc($initials) ?>

                    </div>

                    <div class="student-profile-name">

                        <span class="student-profile-label">
                            STUDENT PROFILE
                        </span>

                        <h3 class="student-id-name">
                            <?= esc($account['name']) ?>
                        </h3>

                        <p>University Student</p>

                    </div>

                </div>

                <div class="student-profile-divider"></div>

                <h4 class="student-information-title">
                    Personal information
                </h4>

                <?php if ($profile !== null): ?>

                    <dl class="student-information">

                        <!-- SCHOOL ID -->

                        <div class="student-information-item">

                            <div class="student-information-icon">

                                <svg
                                    width="21"
                                    height="21"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <circle cx="8" cy="10" r="2"/>
                                    <path d="M5 16v-1a3 3 0 0 1 6 0v1"/>
                                    <path d="M14 10h4M14 14h4"/>
                                </svg>

                            </div>

                            <div class="student-information-value">

                                <dt>School ID</dt>

                                <dd>
                                    <?= esc($profile['student_number']) ?>
                                </dd>

                            </div>

                        </div>

                        <!-- DEPARTMENT -->

                        <div class="student-information-item">

                            <div class="student-information-icon">

                                <svg
                                    width="21"
                                    height="21"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="m22 10-10-5-10 5 10 5 10-5Z"/>
                                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                                    <path d="M22 10v6"/>
                                </svg>

                            </div>

                            <div class="student-information-value">

                                <dt>Department</dt>

                                <dd>
                                    <?= esc($profile['department']) ?>
                                </dd>

                            </div>

                        </div>

                        <!-- EMAIL -->

                        <div class="student-information-item">

                            <div class="student-information-icon">

                                <svg
                                    width="21"
                                    height="21"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="m3 7 9 6 9-6"/>
                                </svg>

                            </div>

                            <div class="student-information-value">

                                <dt>Email address</dt>

                                <dd>
                                    <?= esc($profile['email']) ?>
                                </dd>

                            </div>

                        </div>

                    </dl>

                <?php else: ?>

                    <div class="student-profile-empty">

                        <strong>Student profile unavailable</strong>

                        <p>
                            Your student information is not
                            currently available.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <!-- QR ATTENDANCE PASS -->

            <section class="student-id-qr"
                     aria-labelledby="qr-heading">

                <div class="student-qr-icon">

                    <svg
                        width="26"
                        height="26"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M4 8V5a1 1 0 0 1 1-1h3"/>
                        <path d="M16 4h3a1 1 0 0 1 1 1v3"/>
                        <path d="M20 16v3a1 1 0 0 1-1 1h-3"/>
                        <path d="M8 20H5a1 1 0 0 1-1-1v-3"/>
                        <path d="M4 12h16"/>
                    </svg>

                </div>

                <h3 id="qr-heading">
                    Attendance Pass
                </h3>

                <p class="student-qr-description">
                    Present your personal QR code during
                    university event check-ins.
                </p>

                <?php if (isset($profile['token'])): ?>

                    <div class="student-qr-frame">

                        <span class="qr-corner qr-top-left"></span>

                        <span class="qr-corner qr-top-right"></span>

                        <span class="qr-corner qr-bottom-left"></span>

                        <span class="qr-corner qr-bottom-right"></span>

                        <canvas
                            width="240"
                            height="240"
                            role="img"
                            aria-label="Personal student check-in QR code"
                            data-event-qr="<?= esc($profile['token'], 'attr') ?>"
                        ></canvas>

                    </div>

                    <div class="student-qr-status">

                        <span></span>

                        Personal QR pass

                    </div>

                    <!-- MANUAL CODE -->

                    <details class="student-manual-code">

                        <summary>

                            <span>Show manual code</span>

                            <svg
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="m6 9 6 6 6-6"/>
                            </svg>

                        </summary>

                        <div class="student-manual-content">

                            <p>
                                Present this code if QR scanning
                                is unavailable.
                            </p>

                            <code>
                                <?= esc($profile['token']) ?>
                            </code>

                        </div>

                    </details>

                    <span class="student-qr-note">
                        For authorized event attendance only.
                    </span>

                <?php else: ?>

                    <div class="student-qr-unavailable">

                        <strong>QR pass unavailable</strong>

                        <p>

                            <?= $profile === null
                                ? 'A student profile is required to display your QR code.'
                                : 'QR passes are awaiting configuration.' ?>

                        </p>

                    </div>

                <?php endif; ?>

            </section>

        </div>

        <!-- CARD FOOTER -->

        <?php if (isset($profile['token'])): ?>

            <div class="student-id-footer">

                <div class="student-security-icon">

                    <svg
                        width="23"
                        height="23"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>

                </div>

                <div>

                    <strong>
                        Keep your digital pass secure
                    </strong>

                    <p>
                        Show your QR at check-in for events and
                        activities you have registered for.
                        Do not share your personal attendance code.
                    </p>

                </div>

            </div>

        <?php endif; ?>

    </section>

    <!-- ACCOUNT PAGE FOOTER -->

    <footer class="student-account-footer">

        <span>UniVentory</span>

        <span class="student-footer-dot"></span>

        University Event Management System

    </footer>

</main>

</body>
</html>
