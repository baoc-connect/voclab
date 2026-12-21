/**
 * Vocabulary listing filtering and sorting.
 *
 * Each listing operates independently. Filtering is performed
 * over the fields defined by the server, while sorting is
 * available only for managed vocabulary listings.
 */

document.addEventListener('DOMContentLoaded', function () {

	const listings = document.querySelectorAll('.vocabulary-listing');

	const collator = new Intl.Collator(
		document.documentElement.lang || 'es',
		{
			numeric: true,
			sensitivity: 'base'
		}
	);

	/**
	 * Normalizes text for case-insensitive and
	 * accent-insensitive matching.
	 */
	function normalizeText(value) {

		return String(value || '')
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.toLowerCase()
			.trim();
	}

	listings.forEach(function (listing) {

		const table = listing.querySelector('.vocabulary-listing-table');

		const searchInput = listing.querySelector('.vocabulary-listing-search');

		const counter = listing.querySelector('.vocabulary-listing-count');

		const noResults = listing.querySelector('.vocabulary-listing-no-results');

		if (!table || !searchInput) {

			return;
		}

		const tbody = table.tBodies[0];

		const rows = Array.from(tbody.rows);

		const headers = Array.from(
			table.querySelectorAll('thead th[data-column]')
		);

		// Cache normalized searchable content.
		const searchCache = new Map();

		rows.forEach(function (row) {

			searchCache.set(
				row,
				normalizeText(row.dataset.search)
			);
		});


		/**
		 * Filters the rows of the current listing.
		 */
		function filterRows() {

			const query = normalizeText(searchInput.value);

			const terms = query.split(/\s+/).filter(Boolean);

			let visible = 0;

			rows.forEach(function (row) {

				const text = searchCache.get(row);

				const matches = terms.every(function (term) {

					return text.includes(term);
				});

				row.hidden = !matches;

				if (matches) {

					visible++;
				}
			});

			if (counter) {

				counter.textContent = visible;
			}

			if (noResults) {

				noResults.hidden = visible !== 0;
			}
		}

		searchInput.addEventListener('input', filterRows);


		/**
		 * Sorts the current listing by the selected column.
		 */
		function sortRows(header) {

			const columnIndex = header.cellIndex;

			const columnName = header.dataset.column;

			const previousDirection = header.getAttribute('aria-sort');

			const ascending = previousDirection !== 'ascending';

			rows.sort(function (rowA, rowB) {

				const valueA = rowA.cells[columnIndex].dataset.sortValue || '';

				const valueB = rowB.cells[columnIndex].dataset.sortValue || '';

				let result;

				if (columnName === 'id') {

					result = Number(valueA) - Number(valueB);

				} else {

					result = collator.compare(valueA, valueB);
				}

				return ascending ? result : -result;
			});

			const fragment = document.createDocumentFragment();

			rows.forEach(function (row) {

				fragment.appendChild(row);
			});

			tbody.appendChild(fragment);

			headers.forEach(function (item) {

				item.setAttribute('aria-sort', 'none');

                const button = item.querySelector('.vocabulary-listing-sort');

                if (button) {

                    button.classList.remove('btn-secondary');
                    button.classList.add('btn-outline-secondary');
                }

				const indicator = item.querySelector(
					'.vocabulary-sort-indicator'
				);

				if (indicator) {

					indicator.textContent = '↕';
				}
			});

			header.setAttribute(
				'aria-sort',
				ascending ? 'ascending' : 'descending'
			);


            const activeButton = header.querySelector('.vocabulary-listing-sort');

            if (activeButton) {

                activeButton.classList.remove('btn-outline-secondary');
                activeButton.classList.add('btn-secondary');
            }            

			const indicator = header.querySelector(
				'.vocabulary-sort-indicator'
			);

			if (indicator) {

				indicator.textContent = ascending ? '▲' : '▼';
			}
		}

		headers.forEach(function (header) {

			const button = header.querySelector('.vocabulary-listing-sort');

			if (!button) {

				return;
			}

			button.addEventListener('click', function () {

				sortRows(header);
			});
		});

		filterRows();
	});
});