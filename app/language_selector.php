<?php

/**
 * Language selector rendering helper.
 *
 * This file provides the reusable form used to switch the interface language
 * while preserving the current page as the return destination.
 */

require_once __DIR__ . '/i18n.php';


/**
 * Renders the language selector form.
 *
 * The form submits the selected language to change_language.php and includes
 * the current request URI so the user can be redirected back to the same page.
 */
function render_language_selector(): void
{
	$current_language = current_interface_language();

	// Preserve the current page so the user returns here after changing language.
	$return_to = $_SERVER['REQUEST_URI'] ?? 'index.php';

	?>
	<form method="post" action="change_language.php" class="language-selector">
		<?= csrf_field() ?>
		<input type="hidden" name="return_to" value="<?= htmlspecialchars($return_to, ENT_QUOTES, 'UTF-8') ?>">

		<label for="interface_language"><?= e('language') ?></label>

		<select id="interface_language" name="interface_language" onchange="this.form.submit()">
			<?php foreach (get_available_interface_languages() as $language): ?>
				<option value="<?= htmlspecialchars($language) ?>" <?= $language === $current_language ? 'selected' : '' ?>>
					<?= htmlspecialchars(get_interface_language_label($language)) ?>
				</option>
			<?php endforeach; ?>
		</select>
	</form>
	<?php
}