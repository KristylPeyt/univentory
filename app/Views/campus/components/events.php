<?php
$isGrid = ! empty($cards);
$isHero = $hero ?? false;
?>

<div class="campus-events-component">

    <?php if ($items === []): ?>

        <div class="campus-events-empty">

            <?= view('campus/components/empty', [
                'heading' => $empty,
                'message' => $message ?? '',
                'hero' => $isHero
            ], ['saveData' => false]) ?>

        </div>

    <?php else: ?>

        <div
            class="<?= $isGrid ? 'event-grid' : 'event-stack' ?> enhanced-event-list"
            data-event-list
        >

            <?php foreach ($items as $event): ?>

                <?= view('campus/components/event', [
                    'event' => $event,
                    'role' => $role,
                    'hero' => $isHero,
                    'directory' => $directory ?? false,
                    'now' => $now ?? null,
                    'registrationOpen' => $registrationOpen ?? false,
                    'registered' => isset($registered[$event['id']]),
                ], ['saveData' => false]) ?>

            <?php endforeach ?>

        </div>

    <?php endif ?>

</div>
