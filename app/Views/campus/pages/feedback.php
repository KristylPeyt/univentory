<?php

$request = service('request');

$mode = $request->getGet('mode');

$report = $role !== 'admin' && $mode === 'report';

$reviewReports = $role === 'admin' && $mode === 'reports';

$review = $role === 'admin'
    || ($role === 'faculty' && $mode === 'review');

$feedback = new \App\Models\EventFeedback();

$choices = $reviewReports
    ? $feedback->reportedEvents()
    : $feedback->events(
        session()->get('campus_account'),
        $review
    );

$requested = $request->getGet('event');

$selected = is_string($requested)
    && ctype_digit($requested)
    && isset($choices[(int) $requested])
        ? (int) $requested
        : ($review ? array_key_first($choices) : null);
$target = ! $review && $selected !== null ? $choices[$selected] : null;

$tabs = $role === 'admin'
    ? [
        'review' => 'Review responses',
        'reports' => 'Review reports'
    ]
    : [
        'feedback' => 'Give feedback',
        'report' => 'Report an issue'
    ];

if ($role === 'faculty') {
    $tabs['review'] = 'Review responses';
}

$active = $reviewReports
    ? 'reports'
    : ($review ? 'review' : ($report ? 'report' : 'feedback'));

$heading = [
    'reports' => 'Review event reports',
    'review' => 'Review event feedback',
    'report' => 'Report an event issue',
    'feedback' => 'Share your feedback'
][$active];

$description = [
    'reports' => 'Choose an event to read the reports sent to the admin team.',
    'review' => 'Choose an event to review ratings and comments.',
    'report' => 'Choose a reason and send your concern to the admin team.',
    'feedback' => 'Tell the organizers what went well and what they could improve.',
][$active];

?>

<div class="event-feedback-page">

    <!-- PAGE HEADING -->

    <header class="feedback-page-heading">

        <div class="feedback-page-intro">

            <span class="feedback-page-eyebrow">
                CAMPUS EXPERIENCE
            </span>

            <h1 class="page-title">
                Event Feedback
            </h1>

            <p>
                <?= $review
                    ? 'Review event experiences and identify opportunities for improvement.'
                    : 'Share your experience and help improve future university events.' ?>
            </p>

        </div>

        <span class="feedback-role-label">
            <?= esc(ucfirst($role)) ?> Workspace
        </span>

    </header>

    <div class="feedback-content">

        <!-- NAVIGATION TABS -->

        <nav class="actions feedback-options"
             aria-label="Feedback options">

            <?php foreach ($tabs as $tab => $label): ?>

                <?php

                $params = ['mode' => $tab];

                if ($selected !== null) {
                    $params['event'] = $selected;
                }

                ?>

                <a
                    class="button<?= $active === $tab ? ' primary' : '' ?>"
                    href="<?= esc(site_url(
                        $role . '/feedback?' . http_build_query($params)
                    ), 'attr') ?>"
                    <?= $active === $tab
                        ? 'aria-current="page"'
                        : '' ?>
                >

                    <svg width="18"
                         height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <?php if ($tab === 'report' || $tab === 'reports'): ?>

                            <path d="M4 22V3"/>
                            <path d="M4 4c5-4 10 4 16 0v12c-6 4-11-4-16 0"/>

                        <?php elseif ($tab === 'review'): ?>

                            <rect x="3" y="3"
                                  width="18" height="18" rx="3"/>

                            <path d="M8 16v-3M12 16V8M16 16v-5"/>

                        <?php else: ?>

                            <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>

                        <?php endif ?>

                    </svg>

                    <?= esc($label) ?>

                </a>

            <?php endforeach ?>

        </nav>

        <!-- MAIN FEEDBACK CARD -->

        <section
            class="panel form-panel event-feedback"
            aria-labelledby="feedback-heading"
        >

            <header class="feedback-card-heading">

                <div class="feedback-heading-icon">

                    <svg width="27"
                         height="27"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <?php if ($report || $reviewReports): ?>

                            <path d="M4 22V3"/>
                            <path d="M4 4c5-4 10 4 16 0v12c-6 4-11-4-16 0"/>

                        <?php elseif ($review): ?>

                            <rect x="3" y="3"
                                  width="18" height="18" rx="3"/>

                            <path d="M8 16v-3M12 16V8M16 16v-5"/>

                        <?php else: ?>

                            <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>

                            <path d="M8 10h8M8 14h5"/>

                        <?php endif ?>

                    </svg>

                </div>

                <div class="feedback-heading-text">

                    <span class="feedback-card-eyebrow">

                        <?= $reviewReports
                            ? 'EVENT REPORTS'
                            : ($review
                                ? 'EVENT REVIEW'
                                : ($report
                                    ? 'EVENT CONCERN'
                                    : 'EVENT EVALUATION')) ?>

                    </span>

                    <h2 id="feedback-heading">
                        <?= esc($heading) ?>
                    </h2>

                    <p><?= esc($description) ?></p>

                </div>

            </header>

            <!-- SUCCESS MESSAGE -->

            <?php if ($message = session()->getFlashdata('event_feedback_success')): ?>

                <div class="feedback-alert feedback-success"
                     role="status">

                    <strong>Success</strong>

                    <p><?= esc($message) ?></p>

                </div>

            <?php endif ?>

            <!-- ERROR MESSAGE -->

            <?php if ($error = session()->getFlashdata('event_feedback_error')): ?>

                <div class="feedback-alert feedback-error"
                     role="alert">

                    <strong>Something went wrong</strong>

                    <p><?= esc($error) ?></p>

                </div>

            <?php endif ?>

            <!-- EMPTY STATE -->

            <?php if ($choices === []): ?>

                <div class="feedback-empty-wrapper">

                    <?= view(
                        'campus/components/empty',
                        [
                            'heading' => $reviewReports
                                ? 'No event reports yet'
                                : ($review
                                    ? 'No events available for review'
                                    : 'Feedback and reporting open after the event ends')
                        ],
                        ['saveData' => false]
                    ) ?>

                </div>

            <?php else: ?>

                <!-- FEEDBACK FORM -->

                <form
                    class="feedback-form"
                    method="<?= $review || $target === null ? 'get' : 'post' ?>"
                    action="<?= site_url($role . '/feedback') ?>"
                    <?php if ($report && $target): ?>data-report-event="<?= esc($target['title'], 'attr') ?>"<?php endif ?>
                >

                    <?php if ($review || $target === null): ?>

                        <input type="hidden"
                               name="mode"
                               value="<?= esc($active, 'attr') ?>">

                    <?php else: ?>

                        <?= csrf_field() ?>

                        <input type="hidden"
                               name="submission_type"
                               value="<?= esc($active, 'attr') ?>">

                    <?php endif ?>

                    <!-- EVENT INFORMATION -->

                    <div class="feedback-section-heading">

                        <span>01</span>

                        <div>

                            <h3>Event information</h3>

                            <p><?= $target ? ($report ? 'This report is for the event shown below.' : 'Your feedback is for the event shown below.')
                                : 'Select the event you want to ' . ($review ? 'review' : ($report ? 'report.' : 'evaluate.')) ?></p>

                        </div>

                    </div>

                    <?php if ($target): ?>
                      <input type="hidden" name="event" value="<?= (int) $selected ?>">
                      <input type="hidden" name="event_binding" value="<?= esc($feedback::eventBinding((int) $selected, $active), 'attr') ?>">
                      <article class="feedback-event-context feedback-full-width">
                        <?= view('campus/components/poster', ['event' => $target, 'role' => $role], ['saveData' => false]) ?>
                        <div>
                          <p><?= esc(ucfirst($target['request_type'] ?? ($target['category'] ?: 'Event'))) ?></p>
                          <h3><?= esc($target['title']) ?></h3>
                          <?= view('campus/components/meta', ['event' => $target], ['saveData' => false]) ?>
                          <p>Organizer department: <?= esc($target['department'] ?? 'University') ?></p>
                          <a href="<?= site_url($role . '/feedback' . ($report ? '?mode=report' : '')) ?>">Change event</a>
                        </div>
                      </article>
                    <?php else: ?>
                    <label class="feedback-full-width">

                        Event

                        <select name="event" required>

                            <?php if (!$review): ?>

                                <option value="">
                                    Choose an event
                                </option>

                            <?php endif ?>

                            <?php foreach ($choices as $id => $choice): ?>

                                <option
                                    value="<?= (int) $id ?>"
                                    <?= $selected !== null && (int) $id === (int) $selected
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= esc(
                                        $choice['title']
                                        . ' · '
                                        . date(
                                            'M j, Y',
                                            strtotime($choice['starts_at'])
                                        )
                                    ) ?>

                                </option>

                            <?php endforeach ?>

                        </select>

                    </label>
                    <?php endif ?>

                    <?php if ($review || $target === null): ?>

                        <div class="feedback-form-actions">

                            <button type="submit"
                                    class="button primary">

                                <?= ! $review ? 'Continue' : ($reviewReports
                                    ? 'View reports'
                                    : 'View feedback') ?>

                                <svg width="18"
                                     height="18"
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

                        </div>

                    <?php else: ?>

                        <!-- REASON -->

                        <label class="<?= $report ? 'feedback-full-width' : '' ?>">

                            Reason

                            <select name="reason" required>

                                <option value="">
                                    Choose a reason
                                </option>

                                <?php foreach (
                                    $report
                                        ? \App\Models\EventFeedback::REPORT_REASONS
                                        : \App\Models\EventFeedback::FEEDBACK_REASONS
                                    as $reason
                                ): ?>

                                    <option
                                        value="<?= esc($reason, 'attr') ?>"
                                        <?= old('reason') === $reason
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= esc($reason) ?>

                                    </option>

                                <?php endforeach ?>

                            </select>

                        </label>

                        <?php if (!$report): ?>

                            <!-- OVERALL RATING -->

                            <label>

                                Overall rating

                                <select name="rating" required>

                                    <option value="">
                                        Choose a rating
                                    </option>

                                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>

                                        <option
                                            value="<?= $rating ?>"
                                            <?= (string) old('rating') === (string) $rating
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= $rating ?> out of 5

                                        </option>

                                    <?php endfor ?>

                                </select>

                            </label>

                            <!-- EVALUATION QUESTIONS -->

                            <div class="feedback-section-heading feedback-section-divider">

                                <span>02</span>

                                <div>

                                    <h3>Event evaluation</h3>

                                    <p>
                                        Answer the following questions
                                        based on your experience.
                                    </p>

                                </div>

                            </div>

                            <?php foreach (
                                \App\Models\EventFeedback::QUESTIONS
                                as $key => [$question, $options]
                            ): ?>

                                <label>

                                    <?= esc($question) ?>

                                    <select
                                        name="<?= esc($key, 'attr') ?>"
                                        required
                                    >

                                        <option value="">
                                            Choose an answer
                                        </option>

                                        <?php foreach ($options as $option): ?>

                                            <option
                                                value="<?= esc($option, 'attr') ?>"
                                                <?= old($key) === $option
                                                    ? 'selected'
                                                    : '' ?>
                                            >

                                                <?= esc($option) ?>

                                            </option>

                                        <?php endforeach ?>

                                    </select>

                                </label>

                            <?php endforeach ?>

                        <?php endif ?>

                        <!-- ADDITIONAL COMMENTS -->

                        <div class="feedback-section-heading feedback-section-divider">

                            <span><?= $report ? '02' : '03' ?></span>

                            <div>

                                <h3>
                                    <?= $report
                                        ? 'Additional details'
                                        : 'Additional comments' ?>
                                </h3>

                                <p>
                                    <?= $report
                                        ? 'Provide more information about your concern.'
                                        : 'Share any suggestions or recommendations.' ?>
                                </p>

                            </div>

                        </div>

                        <label class="feedback-comment feedback-full-width">

                            <?= $report
                                ? 'Details (optional)'
                                : 'Comment (optional)' ?>

                            <textarea
                                name="message"
                                rows="5"
                                maxlength="2000"
                                placeholder="<?= $report
                                    ? 'Describe your concern about the event...'
                                    : 'Share your thoughts about the event...' ?>"
                            ><?= is_string(old('message', null, false))
                                ? esc(old('message', null, false))
                                : '' ?></textarea>

                            <small class="feedback-field-hint">
                                Maximum of 2,000 characters.
                            </small>

                        </label>

                        <!-- SUBMIT BUTTON -->

                        <div class="feedback-form-actions">

                            <button type="submit"
                                    class="button primary">

                                <?= $report
                                    ? 'Submit report'
                                    : 'Submit feedback' ?>

                                <svg width="18"
                                     height="18"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <path d="m22 2-7 20-4-9-9-4 20-7Z"/>
                                    <path d="M22 2 11 13"/>

                                </svg>

                            </button>

                        </div>

                    <?php endif ?>

                </form>

                <!-- FACULTY AND ADMIN REVIEW RESULTS -->

                <?php if ($review && $selected !== null): ?>

                    <section class="feedback-results"
                             aria-labelledby="feedback-results-title">

                        <div class="feedback-results-heading">

                            <span class="feedback-card-eyebrow">

                                <?= $reviewReports
                                    ? 'EVENT REPORTS'
                                    : 'RESPONSE OVERVIEW' ?>

                            </span>

                            <h3 id="feedback-results-title">

                                <?= esc($choices[$selected]['title']) ?>

                            </h3>

                            <p>

                                <?= $reviewReports
                                    ? 'Review concerns submitted for this event.'
                                    : 'Review the evaluations submitted for this event.' ?>

                            </p>

                        </div>

                        <?php

                        $responses = $reviewReports
                            ? $feedback->reports($selected)
                            : $feedback->responses($selected);

                        $count = count($responses);

                        ?>

                        <!-- SUMMARY CARDS -->

                        <div class="feedback-summary">

                            <div class="feedback-summary-card">

                                <span>

                                    <?= $reviewReports
                                        ? 'TOTAL REPORTS'
                                        : 'TOTAL RESPONSES' ?>

                                </span>

                                <strong><?= $count ?></strong>

                                <small>

                                    <?= $reviewReports
                                        ? 'Submitted event reports'
                                        : 'Submitted evaluations' ?>

                                </small>

                            </div>

                            <?php if (!$reviewReports): ?>

                                <?php

                                $average = $count > 0
                                    ? array_sum(
                                        array_column($responses, 'rating')
                                    ) / $count
                                    : null;

                                ?>

                                <div class="feedback-summary-card">

                                    <span>AVERAGE RATING</span>

                                    <strong>

                                        <?= $average !== null
                                            ? number_format($average, 1)
                                            : '—' ?>

                                        <?php if ($average !== null): ?>
                                            <small>/ 5</small>
                                        <?php endif ?>

                                    </strong>

                                    <?php if ($average !== null): ?>

                                        <div class="feedback-rating-track"
                                             role="meter"
                                             aria-label="Average event rating"
                                             aria-valuemin="0"
                                             aria-valuemax="5"
                                             aria-valuenow="<?= esc((string) $average, 'attr') ?>">

                                            <div
                                                class="feedback-rating-fill"
                                                style="width: <?= max(0, min(100, $average / 5 * 100)) ?>%"
                                            ></div>

                                        </div>

                                    <?php else: ?>

                                        <small>No ratings available yet</small>

                                    <?php endif ?>

                                </div>

                            <?php endif ?>

                        </div>

                        <!-- EMPTY RESPONSES -->

                        <?php if ($responses === []): ?>

                            <div class="feedback-no-responses">

                                <svg width="36"
                                     height="36"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.5"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <rect x="3" y="3"
                                          width="18" height="18" rx="3"/>

                                    <path d="M8 12h8M8 16h5"/>

                                </svg>

                                <h4>

                                    <?= $reviewReports
                                        ? 'No reports yet'
                                        : 'No feedback yet' ?>

                                </h4>

                                <p>

                                    <?= $reviewReports
                                        ? 'No reports have been submitted for this event.'
                                        : 'No evaluations have been submitted for this event.' ?>

                                </p>

                            </div>

                        <?php else: ?>

                            <div class="feedback-response-list">

                                <?php foreach ($responses as $response): ?>

                                    <article class="feedback-response">

                                        <!-- RESPONSE HEADER -->

                                        <div class="feedback-response-header">

                                            <?php if (!$reviewReports): ?>

                                                <div class="feedback-response-rating">

                                                    <svg width="17"
                                                         height="17"
                                                         viewBox="0 0 24 24"
                                                         fill="currentColor"
                                                         aria-hidden="true">

                                                        <path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.9-6.2-3.3-6.2 3.3L7 14.2 2 9.3l6.9-1L12 2Z"/>

                                                    </svg>

                                                    <?= (int) $response['rating'] ?> / 5

                                                </div>

                                            <?php else: ?>

                                                <span class="feedback-report-label">
                                                    Event report
                                                </span>

                                            <?php endif ?>

                                            <span class="feedback-response-meta">

                                                <?= esc(
                                                    ucfirst(
                                                        $response['author_role']
                                                        ?? 'student'
                                                    )
                                                    . ' · '
                                                    . date(
                                                        'M j, Y',
                                                        strtotime($response['submitted_at'])
                                                    )
                                                ) ?>

                                            </span>

                                        </div>

                                        <!-- REASON -->

                                        <?php if (!empty($response['reason'])): ?>

                                            <div class="feedback-response-reason">

                                                <span>REASON</span>

                                                <strong>

                                                    <?= esc($response['reason']) ?>

                                                </strong>

                                            </div>

                                        <?php endif ?>

                                        <!-- MULTIPLE-CHOICE ANSWERS -->

                                        <?php

                                        $answers = json_decode(
                                            $response['answers'] ?? '{}',
                                            true
                                        );

                                        $answers = is_array($answers)
                                            ? $answers
                                            : [];

                                        ?>

                                        <?php if ($answers !== []): ?>

                                            <dl class="feedback-response-answers">

                                                <?php foreach (
                                                    \App\Models\EventFeedback::QUESTIONS
                                                    as $key => [$question]
                                                ): ?>

                                                    <?php if (!isset($answers[$key])) continue; ?>

                                                    <dt>
                                                        <?= esc($question) ?>
                                                    </dt>

                                                    <dd>
                                                        <?= esc($answers[$key]) ?>
                                                    </dd>

                                                <?php endforeach ?>

                                            </dl>

                                        <?php endif ?>

                                        <!-- COMMENT -->

                                        <?php if (trim((string) ($response['message'] ?? '')) !== ''): ?>

                                            <div class="feedback-response-comment">

                                                <span>

                                                    <?= $reviewReports
                                                        ? 'ADDITIONAL DETAILS'
                                                        : 'COMMENT' ?>

                                                </span>

                                                <p>

                                                    <?= nl2br(
                                                        esc($response['message'])
                                                    ) ?>

                                                </p>

                                            </div>

                                        <?php endif ?>

                                    </article>

                                <?php endforeach ?>

                            </div>

                        <?php endif ?>

                    </section>

                <?php endif ?>

            <?php endif ?>

        </section>

    </div>

    <!-- PAGE FOOTER -->

    <footer class="feedback-page-footer">

        <strong>UniVentory</strong>

        <span class="feedback-footer-dot"></span>

        University Event Management System

    </footer>

</div>
