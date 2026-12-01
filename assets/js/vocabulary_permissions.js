/**
 * Vocabulary permissions management interface.
 *
 * Provides dynamic user filtering and multiple
 * collaborator selection.
 */

document.addEventListener('DOMContentLoaded', function () {

	const searchInput = document.getElementById('collaborator-search');
	const rows = document.querySelectorAll('.collaborator-row');
	const checkboxes = document.querySelectorAll('.collaborator-checkbox');
	const noResults = document.getElementById('collaborator-search-no-results');
	const selectedCount = document.getElementById('selected-collaborators-count');
	const assignButton = document.getElementById('assign-collaborators-button');

	if (!searchInput || !noResults || !selectedCount || !assignButton) {
		return;
	}

	/**
	 * Normalizes text for case-insensitive and accent-insensitive searches.
	 */
	function normalizeText(value) {
		return value
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.toLowerCase()
			.trim();
	}

	/**
	 * Filters the list of available collaborators.
	 */
	function filterCollaborators() {

		const query = normalizeText(searchInput.value);
		let visibleRows = 0;

		rows.forEach(function (row) {

			const searchText = normalizeText(row.dataset.search || '');
			const matches = searchText.includes(query);

			row.classList.toggle('d-none', !matches);

			if (matches) {
				visibleRows++;
			}
		});

		noResults.classList.toggle('d-none', visibleRows > 0);
	}

	/**
	 * Updates the number of selected users and the assignment button.
	 */
	function updateSelection() {

		let count = 0;

		checkboxes.forEach(function (checkbox) {

			if (checkbox.checked) {
				count++;
			}
		});

		selectedCount.textContent = String(count);
		assignButton.disabled = count === 0;
	}

	// Filter users while typing.
	searchInput.addEventListener('input', filterCollaborators);

	// Update the selection whenever a checkbox changes.
	checkboxes.forEach(function (checkbox) {
		checkbox.addEventListener('change', updateSelection);
	});

	// Initialize the interface.
	filterCollaborators();
	updateSelection();
});