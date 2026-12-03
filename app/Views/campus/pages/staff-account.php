<?php

    $isFaculty = $role === 'faculty';

    $roleLabel = $isFaculty
        ? 'Faculty Member'
        : 'Administrator';

    $profileTitle = $isFaculty
        ? 'Faculty Profile'
        : 'Administrator Profile';

    $parts = preg_split(
        '/\s+/u',
        trim($details['full_name']),
        -1,
        PREG_SPLIT_NO_EMPTY
    ) ?: [];

    $initials = mb_strtoupper(
        implode('', array_map(
            static fn (string $part): string =>
                mb_substr($part, 0, 1),
            array_slice($parts, 0, 2)
        ))
    );

?>

<div class="staff-account-page">

    <!-- PAGE HEADING -->

    <header class="staff-page-heading">

        <div>

            <span class="staff-page-eyebrow">
                PERSONAL WORKSPACE
            </span>

            <h1 id="staff-account-title">
                My Account
            </h1>

            <p>
                View and manage your university
                account information.
            </p>

            <link rel="stylesheet"
      href="<?= base_url('assets/styles.css') ?>">

<link rel="stylesheet"
      href="<?= base_url('assets/campus.css') ?>">

<link rel="stylesheet"
      href="<?= base_url('assets/staff-account.css') ?>">

        </div>

        <div class="staff-role-badge">

            <span class="staff-role-dot"></span>

            <?= esc($roleLabel) ?>

        </div>

    </header>

    <!-- ACCOUNT CARD -->

    <section class="panel staff-account"
             aria-labelledby="staff-account-title">

        <!-- CARD HEADER -->

        <header class="staff-account-heading">

            <div class="staff-account-topbar">

                <div class="staff-account-brand">

                    <img
                        src="<?= esc(base_url('assets/univentory-wordmark.png'), 'attr') ?>"
                        alt="UniVentory Event Management"
                    >

                </div>

                <span class="staff-account-type">

                    <?= esc(strtoupper($roleLabel)) ?>

                </span>

            </div>

            <div class="staff-account-heading-content">

                <span>UNIVERSITY STAFF ACCOUNT</span>

                <h2><?= esc($profileTitle) ?></h2>

                <p>
                    Your personal and professional
                    university information.
                </p>

            </div>

        </header>

        <!-- ACCOUNT BODY -->

        <div class="staff-account-body">

            <!-- PROFILE INTRODUCTION -->

            <div class="staff-profile-intro">

                <div class="staff-profile-avatar"
                     aria-hidden="true">

                    <?= esc($initials) ?>

                </div>

                <div class="staff-profile-name">

                    <span class="staff-profile-label">

                        <?= esc(strtoupper($profileTitle)) ?>

                    </span>

                    <h3>
                        <?= esc($details['full_name']) ?>
                    </h3>

                    <p>

                        <?= $isFaculty
                            ? 'University Faculty Member'
                            : 'University Administrator' ?>

                    </p>

                </div>

            </div>

            <div class="staff-profile-divider"></div>

            <!-- PERSONAL INFORMATION -->

            <h3 class="staff-information-title">
                Personal information
            </h3>

            <dl class="staff-information">

                <!-- FULL NAME -->

                <div class="staff-information-item">

                    <div class="staff-information-icon">

                        <svg width="22" height="22"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <circle cx="12" cy="8" r="4"/>

                            <path d="M4 21v-2a7 7 0 0 1 7-7h2a7 7 0 0 1 7 7v2"/>

                        </svg>

                    </div>

                    <div class="staff-information-value">

                        <dt>Full name</dt>

                        <dd>
                            <?= esc($details['full_name']) ?>
                        </dd>

                    </div>

                </div>

                <!-- EMAIL ADDRESS -->

                <div class="staff-information-item">

                    <div class="staff-information-icon">

                        <svg width="22" height="22"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <rect x="3" y="5"
                                  width="18" height="14"
                                  rx="2"/>

                            <path d="m3 7 9 6 9-6"/>

                        </svg>

                    </div>

                    <div class="staff-information-value">

                        <dt>Email address</dt>

                        <dd>
                            <?= esc($details['email']) ?>
                        </dd>

                    </div>

                </div>

                <?php if ($isFaculty): ?>

                    <!-- STAFF ID -->

                    <div class="staff-information-item">

                        <div class="staff-information-icon">

                            <svg width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <rect x="3" y="5"
                                      width="18" height="14"
                                      rx="2"/>

                                <circle cx="8" cy="10" r="2"/>

                                <path d="M5 16v-1a3 3 0 0 1 6 0v1"/>

                                <path d="M14 10h4M14 14h4"/>

                            </svg>

                        </div>

                        <div class="staff-information-value">

                            <dt>Staff ID</dt>

                            <dd>

                                <?= esc(
                                    ($details['staff'] ?? '')
                                    ?: 'Not provided'
                                ) ?>

                            </dd>

                        </div>

                    </div>

                    <!-- DEPARTMENT -->

                    <div class="staff-information-item">

                        <div class="staff-information-icon">

                            <svg width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <path d="m22 10-10-5-10 5 10 5 10-5Z"/>

                                <path d="M6 12v5c3 3 9 3 12 0v-5"/>

                                <path d="M22 10v6"/>

                            </svg>

                        </div>

                        <div class="staff-information-value">

                            <dt>Department</dt>

                            <dd>

                                <?= esc(
                                    ($details['department'] ?? '')
                                    ?: 'Not provided'
                                ) ?>

                            </dd>

                        </div>

                    </div>

                <?php endif; ?>

            </dl>

            <!-- PROFILE MANAGEMENT -->

            <?php if ($isFaculty): ?>

                <div class="staff-account-actions">
<a class="staff-manage-button"
                       href="<?= site_url('faculty/manage?tab=profile') ?>">

                        <svg width="19" height="19"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <path d="M12 20h9"/>

                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L9 17l-4 1 1-4Z"/>

                        </svg>

                        <span>Manage faculty profile</span>

                        <svg class="staff-button-arrow"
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

                    </a>

                </div>

            <?php endif; ?>

        </div>

        <!-- ACCOUNT FOOTER -->

        <footer class="staff-account-footer">

            <div class="staff-security-icon">

                <svg width="24" height="24"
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

                <strong>
                    University account information
                </strong>

                <p>
                    Keep your personal and professional
                    information accurate and up to date.
                </p>

            </div>

        </footer>

    </section>

    <!-- PAGE FOOTER -->

    <footer class="staff-page-footer">

        <strong>UniVentory</strong>

        <span class="staff-footer-dot"></span>

        University Event Management System

    </footer>

</div>
