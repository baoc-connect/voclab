/**
 * Password visibility toggle behavior.
 *
 * This script enables password visibility buttons for form fields. Each toggle
 * button switches the associated input between password and text mode and
 * updates its icon and accessibility label accordingly.
 */

document.addEventListener('DOMContentLoaded', function () {
	const buttons = document.querySelectorAll('.password-toggle-button');

	buttons.forEach(function (button) {
		button.addEventListener('click', function () {
			const group = button.closest('.input-group');

			if (!group) {
				return;
			}

			const input = group.querySelector('.password-toggle-input');
			const icon = button.querySelector('i');

			if (!input) {
				return;
			}

			if (input.type === 'password') {
				input.type = 'text';
				button.setAttribute('aria-label', button.getAttribute('data-hide-label'));

				if (icon) {
					icon.classList.remove('bi-eye');
					icon.classList.add('bi-eye-slash');
				}
			} else {
				input.type = 'password';
				button.setAttribute('aria-label', button.getAttribute('data-show-label'));

				if (icon) {
					icon.classList.remove('bi-eye-slash');
					icon.classList.add('bi-eye');
				}
			}
		});
	});
});