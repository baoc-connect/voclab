/**
 * Delete confirmation modal behavior.
 *
 * This script connects delete buttons to a shared Bootstrap confirmation
 * modal. When a delete button is clicked, the script stores the related form,
 * updates the modal title with the item name and submits the stored form only
 * after the user confirms the deletion.
 */

document.addEventListener('DOMContentLoaded', function () {
	const modalElement = document.getElementById('delete-modal');
	const modalTitle = document.getElementById('delete-modal-title');
	const confirmButton = document.getElementById('delete-modal-confirm');

	if (!modalElement || !modalTitle || !confirmButton) {
		return;
	}

	const deleteModal = new bootstrap.Modal(modalElement);
	let currentForm = null;

	const deleteButtons = document.querySelectorAll('.delete-button');

	deleteButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			currentForm = button.closest('form');

			const title = button.getAttribute('data-title') || '';

			modalTitle.textContent = title;

			deleteModal.show();
		});
	});

	confirmButton.addEventListener('click', function () {
		if (currentForm) {
			currentForm.submit();
		}
	});
});