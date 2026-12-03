<?php
$isRequest = in_array($action, ['request', 'admin-save'], true);

$posterUrl = empty($hasPoster)
    ? ''
    : site_url(($workflowRole ?? 'faculty') . '/requests/' . $id . '/poster');
?>

<dialog
    class="panel faculty-dialog workflow-dialog"
    id="<?= esc($dialogId, 'attr') ?>"
    aria-labelledby="<?= esc($dialogId, 'attr') ?>-title"
>

    <!-- DIALOG HEADER -->

    <div class="faculty-toolbar workflow-dialog-heading">

        <div class="workflow-heading-content">

            <span class="workflow-eyebrow">
                UNIVENTORY · EVENT MANAGEMENT
            </span>

            <h2 id="<?= esc($dialogId, 'attr') ?>-title">
                <?= esc($heading) ?>
            </h2>

            <p>Complete the information below to continue.</p>

        </div>

        <button type="button" class="dialog-icon-close dialog-icon-close-light" data-close aria-label="Close dialog"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>

    </div>

    <?php if ($action !== ''): ?>

        <form
            class="faculty-fields"
            method="post"
            <?= $isRequest || in_array($action, ['publish', 'poster'], true)
                ? 'enctype="multipart/form-data"'
                : '' ?>
            action="<?= site_url(($workflowRole ?? 'faculty') . '/workflow/' . $action) ?>"
        >

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="tab"
                value="<?= esc($tab, 'attr') ?>"
            >

            <?php if ($id !== ''): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= esc($id, 'attr') ?>"
                >

            <?php endif ?>

            <!-- EVENT PHOTO UPLOAD -->

            <?php if ($action === 'publish'): ?>

                <div class="workflow-upload-section">

                    <label>
                        Upload event photo

                        <input
                            name="photo_file"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                        >
                    </label>

                    <p class="muted">
                        Use a JPEG, PNG, or WebP up to 2 MB,
                        or provide a photo link below.
                    </p>

                </div>

            <?php endif ?>

            <!-- DYNAMIC FORM FIELDS -->

            <?php foreach ($fields as $field): ?>

                <?php
                [$name, $label, $type, $max, $required, $value] = $field;
                ?>

                <!-- EVENT CLASSIFICATION -->

                <?php if ($type === 'checkbox-group'): ?>

                    <fieldset
                        class="faculty-type-choice"
                        data-single-choice
                    >

                        <legend><?= esc($label) ?></legend>

                        <div class="actions">

                            <?php foreach ($field[6] as $key => $option): ?>

                                <label>

                                    <input
                                        type="checkbox"
                                        name="<?= esc($name, 'attr') ?>[]"
                                        value="<?= esc($key, 'attr') ?>"
                                        <?= $key === $value ? 'checked' : '' ?>
                                    >

                                    <span><?= esc($option) ?></span>

                                </label>

                            <?php endforeach ?>

                        </div>

                    </fieldset>

                    <!-- POSTER UPLOAD -->

                    <?php if ($isRequest): ?>

                        <?= view(
                            'campus/components/poster-upload',
                            compact('posterUrl'),
                            ['saveData' => false]
                        ) ?>

                    <?php endif ?>

                    <fieldset
                        class="faculty-request-details"
                        data-request-details
                    >

                        <legend data-request-legend>
                            Request details
                        </legend>

                    <?php continue ?>

                <?php endif ?>

                <!-- PAYMENT SETTINGS -->

                <?php if ($type === 'payment-choice'): ?>

                    <fieldset class="faculty-payment-choice">

                        <legend>Payment</legend>

                        <div class="actions">

                            <label>

                                <input
                                    type="radio"
                                    name="payment"
                                    value="free"
                                    <?= $value === 'free' ? 'checked' : '' ?>
                                    required
                                >

                                <span>No payment</span>

                            </label>

                            <label>

                                <input
                                    type="radio"
                                    name="payment"
                                    value="paid"
                                    <?= $value === 'paid' ? 'checked' : '' ?>
                                    required
                                >

                                <span>Payment required</span>

                            </label>

                        </div>

                    </fieldset>

                    <!-- PAYMENT DETAILS -->

                    <fieldset
                        class="faculty-payment-details"
                        data-payment-details
                    >

                        <legend>Payment details</legend>

                        <label>

                            Amount (₱)

                            <input
                                type="number"
                                name="amount"
                                min="0.01"
                                max="999999.99"
                                step="0.01"
                                value="<?= esc($field[6]['amount'], 'attr') ?>"
                            >

                        </label>

                        <label>

                            Payment deadline (optional)

                            <input
                                type="date"
                                name="deadline"
                                value="<?= esc($field[6]['deadline'], 'attr') ?>"
                            >

                        </label>

                        <label>

                            Payment method for QR

                            <select name="payment_qr_method">

                                <option value="">
                                    Choose a method (optional)
                                </option>

                                <?php foreach (
                                    \App\Models\FacultyPreview::PAYMENT_METHODS
                                    as $method => $caption
                                ): ?>

                                    <option
                                        value="<?= esc($method, 'attr') ?>"
                                        <?= $field[6]['qr_method'] === $method
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= esc($caption) ?>
                                    </option>

                                <?php endforeach ?>

                            </select>

                        </label>

                        <label>

                            Upload payment QR image

                            <input
                                name="payment_qr_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                            >

                        </label>

                        <p class="muted">
                            JPEG, PNG, or WebP, up to 2 MB.
                        </p>

                        <?php if ($field[6]['qr_method'] !== '' && $id !== ''): ?>

                            <div class="workflow-qr-preview">

                                <span>Current payment QR code</span>

                                <img
                                    class="payment-qr-image"
                                    src="<?= site_url(
                                        ($workflowRole ?? 'faculty')
                                        . '/requests/'
                                        . $id
                                        . '/payment-qr'
                                    ) ?>"
                                    alt="Current payment QR code"
                                    loading="lazy"
                                >

                            </div>

                            <label class="workflow-remove-qr">

                                <input
                                    type="checkbox"
                                    name="remove_payment_qr"
                                    value="1"
                                >

                                Remove current payment QR

                            </label>

                        <?php endif ?>

                    </fieldset>

                    <?php continue ?>

                <?php endif ?>

                <!-- STANDARD FORM FIELDS -->

                <label>

                    <span
                        <?= $isRequest && $name === 'title'
                            ? 'data-request-name'
                            : '' ?>
                    >
                        <?= esc($label) ?>
                    </span>

                    <!-- DEPARTMENT SELECTION -->

                    <?php if ($action === 'request' && $name === 'department'): ?>

                        <select
                            name="department"
                            required
                            aria-describedby="<?= esc($dialogId, 'attr') ?>-department-help"
                        >

                            <option value="">
                                Choose a department
                            </option>

                            <?php foreach (
                                array_merge(
                                    [\Config\CampusDepartments::ALL],
                                    \Config\CampusDepartments::NAMES
                                ) as $department
                            ): ?>

                                <option
                                    value="<?= esc($department, 'attr') ?>"
                                    <?= \Config\CampusDepartments::matches(
                                        $value,
                                        $department
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= esc($department) ?>
                                </option>

                            <?php endforeach ?>

                        </select>

                        <small
                            class="muted"
                            id="<?= esc($dialogId, 'attr') ?>-department-help"
                        >
                            After approval, students and faculty in the
                            selected department can see this event.
                            Choose All departments to share it across campus.
                        </small>

                    <!-- TEXTAREA -->

                    <?php elseif ($type === 'textarea'): ?>

                        <textarea
                            name="<?= esc($name, 'attr') ?>"
                            maxlength="<?= (int) $max ?>"
                            rows="4"
                            <?= $required ? 'required' : '' ?>
                        ><?= esc($value) ?></textarea>

                    <!-- STANDARD INPUT -->

                    <?php else: ?>

                        <input
                            name="<?= esc($name, 'attr') ?>"
                            type="<?= esc($type, 'attr') ?>"
                            value="<?= esc($value, 'attr') ?>"
                            <?= $max > 0
                                ? 'maxlength="' . (int) $max . '"'
                                : '' ?>
                            <?= $type === 'number'
                                ? 'min="1" max="999999"'
                                : '' ?>
                            <?= $required ? 'required' : '' ?>
                        >

                    <?php endif ?>

                </label>

            <?php endforeach ?>

            <?php if ($isRequest): ?>
                </fieldset>
            <?php endif ?>

            <!-- POSTER MANAGEMENT -->

            <?php if ($action === 'poster'): ?>

                <?= view(
                    'campus/components/poster-upload',
                    compact('posterUrl'),
                    ['saveData' => false]
                ) ?>

            <?php endif ?>

            <!-- ADMIN PUBLICATION AUDIENCE -->

            <?php if ($action === 'admin-save'): ?>

                <?= view(
                    'campus/components/publication-audience',
                    [
                        'audience' => $audience ?? 'all',
                        'audienceDepartment' => $audienceDepartment ?? '',
                        'legacyDepartment' => $audienceDepartment ?? null
                    ],
                    ['saveData' => false]
                ) ?>

            <?php endif ?>

            <!-- APPROVED EVENT SELECTION -->

            <?php if (! empty($options)): ?>

                <label>

                    Approved event

                    <select name="id" required>

                        <?php foreach ($options as $eventId => $event): ?>

                            <option value="<?= esc($eventId, 'attr') ?>">
                                <?= esc($event['title']) ?>
                            </option>

                        <?php endforeach ?>

                    </select>

                </label>

            <?php endif ?>

            <!-- FORM ACTIONS -->

            <div class="actions workflow-dialog-actions <?= $action === 'profile' ? 'faculty-profile-actions' : '' ?>">

                <button
                    type="button"
                    class="button workflow-cancel"
                    data-close
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="button primary workflow-submit"
                >

                    <?= esc($submit) ?>

                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M5 12h14"></path>
                        <path d="m12 5 7 7-7 7"></path>
                    </svg>

                </button>

            </div>

        </form>

    <?php else: ?>

        <div class="workflow-message">

            <p><?= esc($message) ?></p>

            <button
                type="button"
                class="button primary"
                data-close
            >
                Close
            </button>

        </div>

    <?php endif ?>

</dialog>