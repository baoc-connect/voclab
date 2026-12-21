<?php

/**
 * Language selector rendering helper.
 *
 * This file provides the reusable form used to switch the interface language
 * while preserving the current page as the return destination.
 */

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/urls.php';


/**
 * Renders the interface language selector form.
 *
 * The form submits the selected language and preserves
 * the current navigation URL as the return destination.
 */
function render_language_selector(): void
{
    $current_language = current_interface_language();

    // Preserve the current page after changing language.
    $return_to = safe_return_url(
        $_SERVER['REQUEST_URI'] ?? app_url()
    );

    ?>

    <form
        method="post"
        action="<?= authentication_url_html('language') ?>"
        class="language-selector"
    >

        <?= csrf_field() ?>

        <input
            type="hidden"
            name="return_to"
            value="<?= htmlspecialchars($return_to, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="interface_language">
            <?= e('language') ?>
        </label>

        <select
            id="interface_language"
            name="interface_language"
            onchange="this.form.submit()"
        >

            <?php foreach (get_available_interface_languages() as $language): ?>

                <option
                    value="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $language === $current_language ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(
                        get_interface_language_label($language),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>

            <?php endforeach; ?>

        </select>

    </form>

    <?php
}