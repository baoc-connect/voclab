/**
 * Source file replacement confirmation behavior.
 *
 * This script detects when a new source file has been selected while editing
 * a vocabulary. If the user submits the form with a replacement file, a
 * Bootstrap confirmation modal is shown before allowing the form submission.
 */

document.addEventListener('DOMContentLoaded', function () {
	const form = document.getElementById('edit-vocabulary-form');
	const fileInput = document.getElementById('source_file');
	const modalElement = document.getElementById('replace-file-modal');
	const confirmButton = document.getElementById('replace-file-confirm');

	if (!form || !fileInput || !modalElement || !confirmButton) {
		return;
	}

	const replaceFileModal = new bootstrap.Modal(modalElement);
	let confirmed = false;

	form.addEventListener('submit', function (event) {
		if (confirmed) {
			return;
		}

		if (fileInput.files.length > 0) {
			event.preventDefault();
			replaceFileModal.show();
		}
	});

	confirmButton.addEventListener('click', function () {
		confirmed = true;
		form.submit();
	});
});