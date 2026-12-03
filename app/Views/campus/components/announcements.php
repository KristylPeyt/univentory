<aside class="panel announcement enhanced-announcements"
       aria-labelledby="announcements-heading">

    <!-- Announcement Header -->
    <header class="announcements-header">

        <div class="announcements-header-icon">
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="24" height="24"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="m3 11 19-5v12L3 14v-3z"/>
                <path d="m7 15 2 5h4l-2-6"/>
                <path d="M22 6v12"/>
            </svg>
        </div>

        <div class="announcements-header-copy">
            <h2 id="announcements-heading">
                Announcements
            </h2>

            <p>Stay informed with campus updates.</p>
        </div>

        <span class="announcements-count">
            <?= count($announcements) ?>
            <?= count($announcements) === 1
                ? 'update'
                : 'updates' ?>
        </span>

    </header>

    <!-- Announcement Content -->
    <div class="announcements-content">

        <?php if ($announcements === []): ?>

            <div class="announcements-empty">

                <div class="announcements-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="28" height="28"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.6"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </div>

                <h3>No announcements yet</h3>

                <p>
                    New campus announcements will appear
                    here once they are published.
                </p>

            </div>

        <?php else: ?>

            <div class="announcements-list"
                 tabindex="0"
                 role="region"
                 aria-label="Campus announcements">

                <?php foreach ($announcements as $announcement): ?>

                    <article class="announcement-item">

                        <div class="announcement-item-icon">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="18" height="18"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">

                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                                <path d="M10 21h4"/>
                            </svg>

                        </div>

                        <div class="announcement-item-copy">

                            <span class="announcement-label">
                                Campus Update
                            </span>

                            <h3>
                                <?= esc($announcement['title']) ?>
                            </h3>

                            <p class="announcement-description">
                                <?= nl2br(esc($announcement['body'])) ?>
                            </p>

                        </div>

                    </article>

                <?php endforeach ?>

            </div>

        <?php endif ?>

    </div>

    <!-- Announcement Footer -->
    <footer class="announcements-footer">

        <svg xmlns="http://www.w3.org/2000/svg"
             width="14" height="14"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.8"
             stroke-linecap="round"
             aria-hidden="true">

            <circle cx="12" cy="12" r="9"/>
            <path d="M12 11v5"/>
            <path d="M12 8h.01"/>
        </svg>

        <span>Stay connected. Stay informed.</span>

    </footer>

</aside>