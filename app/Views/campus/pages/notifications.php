<div class="notification-page">
    <header class="notification-hero">
        <div><span class="notification-eyebrow">STAY CONNECTED</span>
            <h1 id="notifications-heading">Notifications</h1>
            <p>Stay updated with your latest campus activities and reminders.</p>
        </div>
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
    </header>
    <div class="notification-summary">
        <div><span>TOTAL NOTIFICATIONS</span><strong><?= count($items) ?></strong><small>Available updates</small></div>
        <div><span>UNREAD NOTIFICATIONS</span><strong><?= (int) $unreadCount ?></strong><small>Updates awaiting your attention</small></div>
    </div>
    <section class="panel campus-notification-list" aria-labelledby="notification-list-title">
        <header class="campus-notification-heading">
            <div><h2 id="notification-list-title">All notifications</h2><p>Your latest updates and reminders.</p></div>
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="<?= esc(site_url($role . '/notifications/read'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <?php foreach ($items as $key => $item): ?>
                        <?php if ($item['unread']): ?>
                            <input type="hidden" name="keys[]" value="<?= esc($key, 'attr') ?>">
                        <?php endif ?>
                    <?php endforeach ?>
                    <button class="button notification-read-button" type="submit">Mark all as read</button>
                </form>
            <?php endif ?>
        </header>
        <?php if ($items === []): ?>
            <div class="notification-empty">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                <h3>You’re all caught up.</h3><p>New campus updates will appear here.</p>
            </div>
        <?php else: ?>
            <ul class="notification-items">
                <?php foreach ($items as $item): ?>
                    <li class="notification-item<?= $item['unread'] ? ' unread' : '' ?>">
                        <a class="notification-link" href="<?= esc(site_url($item['path']), 'attr') ?>">
                            <span class="notification-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
                            <div class="notification-text">
                                <div class="notification-title"><strong><?= esc($item['title']) ?></strong><?php if ($item['unread']): ?><span class="notification-unread">Unread</span><?php endif ?></div>
                                <p><?= esc($item['message']) ?></p>
                            </div>
                            <svg class="notification-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
        <?php if ($role === 'faculty'): ?>
            <footer class="notification-settings"><a href="<?= site_url('faculty/manage?tab=notifications') ?>">Manage reminder timing <span aria-hidden="true">→</span></a></footer>
        <?php endif ?>
    </section>
    <footer class="notification-footer"> <strong>UniVentory</strong> · University Event Management System</footer>
</div>
