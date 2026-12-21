/**
 * Editable vocabulary grid behavior.
 *
 * This script initializes the Tabulator-based editor used on the vocabulary
 * editing page. It converts stored vocabulary rows into editable grid data,
 * manages multiline values for repeatable fields, handles pagination, global
 * search, row creation and row deletion, and serializes the edited table back
 * into hidden form fields before submission.
 */

(function () {
	'use strict';

	if (typeof Tabulator === 'undefined') {
		return;
	}

	const form = document.getElementById('vocabulary-edit-form');
	const gridElement = document.getElementById('vocabulary-grid');
	const gridHeadersInput = document.getElementById('grid_headers');
	const gridDataInput = document.getElementById('grid_data');

	if (!form || !gridElement || !gridHeadersInput || !gridDataInput) {
		return;
	}

	const MULTIVALUE_COLUMNS = [
		'prefLabel',
		'altLabel',
		'hiddenLabel',
		'notation',
		'definition',
		'scopeNote',
		'broader',
		'related',
		'memberOf',
		'exactMatch',
		'closeMatch',
		'broadMatch',
		'narrowMatch',
		'relatedMatch',
		'otherProperties'
	];

	const INITIAL_PAGE_SIZE = 15;
	const PAGE_SIZE_OPTIONS = [15, 25, 50, 100, 'all'];

	const headers = Array.isArray(window.VOCABULARY_GRID_HEADERS)
		? window.VOCABULARY_GRID_HEADERS
		: [];

	const originalRows = Array.isArray(window.VOCABULARY_GRID_ROWS)
		? window.VOCABULARY_GRID_ROWS
		: [];

	const allLabel = window.VOCABULARY_GRID_ALL_LABEL || 'All';

	let selectedRow = null;
	let focusedRow = null;
	const gridRowsByElement = new WeakMap();
	let currentPageSize = INITIAL_PAGE_SIZE;

	const deleteRowModalElement = document.getElementById('delete-grid-row-modal');
	const confirmDeleteRowButton = document.getElementById('confirm-delete-grid-row');

	let deleteRowModal = null;

	if (deleteRowModalElement && typeof bootstrap !== 'undefined') {
		deleteRowModal = new bootstrap.Modal(deleteRowModalElement);
	}

	const paginationTopElement = document.getElementById('vocabulary-grid-pagination-top');
	const paginationBottomElement = document.getElementById('vocabulary-grid-pagination-bottom');


	/**
	 * Checks whether a column stores multiple pipe-separated values.
	 */
	function isMultivalueColumn(columnName) {
		return MULTIVALUE_COLUMNS.includes(columnName);
	}


	/**
	 * Converts stored values into decoded lines for editing.
	 */
	function normalizeMultivalueCellForGrid(value, columnName) {
		const values = columnName === 'otherProperties'
			? window.VocLabOtherProperties.split(value)
			: window.VocLabMultivalue.split(value);

		return values.join('\n');
	}


	/**
	 * Converts editor lines into escaped pipe-separated storage.
	 *
	 * RDF entries preserve whitespace inside their literals.
	 */
	function normalizeMultivalueCellForStorage(value, columnName) {
		const values = String(value ?? '')
			.split(/\r\n|\n|\r/)
			.map(function (item) {
				const trimmed = item.trim();

				return columnName === 'otherProperties'
					? trimmed
					: trimmed.replace(/\s+/g, ' ');
			})
			.filter(function (item) {
				return item !== '';
			});

		return window.VocLabMultivalue.join(values);
	}
	
	
	/**
	 * Prepares stored vocabulary rows for display and editing in the grid.
	 */
	function prepareRowsForGrid(rows) {
		return rows.map(function (row) {
			const preparedRow = {};

			headers.forEach(function (header) {
				const value = row[header] ?? '';

				if (isMultivalueColumn(header)) {
					preparedRow[header] = normalizeMultivalueCellForGrid(value, header);
				} else {
					preparedRow[header] = value;
				}
			});

			return preparedRow;
		});
	}


	/**
	 * Prepares edited grid rows for serialization and server-side processing.
	 */
	function prepareRowsForStorage(rows) {
		return rows.map(function (row) {
			const preparedRow = {};

			headers.forEach(function (header) {
				const value = row[header] ?? '';

				if (isMultivalueColumn(header)) {
					preparedRow[header] = normalizeMultivalueCellForStorage(value, header);
				} else {
					preparedRow[header] = value;
				}
			});

			return preparedRow;
		});
	}


	/**
	 * Escapes HTML-sensitive characters before rendering cell content.
	 */
	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}


	/**
	 * Renders multiline values as safe HTML with line breaks.
	 */	
	function multivalueFormatter(cell) {
		const value = cell.getValue();

		if (value === null || value === undefined || String(value).trim() === '') {
			return '';
		}

		const escaped = String(value)
			.split(/\r?\n/)
			.map(function (item) {
				return escapeHtml(item.trim());
			})
			.filter(function (item) {
				return item !== '';
			});

		return escaped.join('<br>');
	}


	/**
	 * Builds the Tabulator column definitions from the vocabulary headers.
	 */	
	function buildColumns(headers) {
		return headers.map(function (header) {
			const isMultivalue = isMultivalueColumn(header);

			return {
				title: header,
				field: header,
				editor: isMultivalue ? 'textarea' : 'input',
				formatter: isMultivalue ? multivalueFormatter : undefined,
				headerFilter: 'input',
				minWidth: isMultivalue ? 220 : 160,
				resizable: true,
				vertAlign: 'top'
			};
		});
	}


	/**
	 * Checks whether a row matches the global text search query.
	 */	
	function rowMatchesGlobalSearch(data, query) {
		const normalizedQuery = query.trim().toLowerCase();

		if (normalizedQuery === '') {
			return true;
		}

		return Object.values(data).some(function (value) {
			if (value === null || value === undefined) {
				return false;
			}

			return String(value).toLowerCase().includes(normalizedQuery);
		});
	}


	/**
	 * Returns the number of rows currently active after filtering.
	 */	
	function getActiveRowCount() {
		if (typeof table === 'undefined') {
			return originalRows.length;
		}

		const activeData = table.getData('active');

		return Array.isArray(activeData) ? activeData.length : 0;
	}


	/**
	 * Returns the page size currently applied to the grid.
	 *
	 * When "all" is selected, the effective size is based on the active row count.
	 */	
	function getEffectivePageSize() {
		if (currentPageSize === 'all') {
			const activeCount = getActiveRowCount();

			return activeCount > 0 ? activeCount : 1;
		}

		return currentPageSize;
	}


	/**
	 * Builds the compact pagination page list, including ellipsis markers.
	 */	
	function buildPageList(currentPage, maxPage) {
		const pages = [];

		if (maxPage <= 7) {
			for (let page = 1; page <= maxPage; page++) {
				pages.push(page);
			}

			return pages;
		}

		pages.push(1);

		if (currentPage > 4) {
			pages.push('ellipsis-left');
		}

		const start = Math.max(2, currentPage - 1);
		const end = Math.min(maxPage - 1, currentPage + 1);

		for (let page = start; page <= end; page++) {
			pages.push(page);
		}

		if (currentPage < maxPage - 3) {
			pages.push('ellipsis-right');
		}

		pages.push(maxPage);

		return pages;
	}


	/**
	 * Creates a pagination button with its click behavior.
	 */
	function createButton(label, className, disabled, onClick) {
		const button = document.createElement('button');

		button.type = 'button';
		button.className = className;
		button.innerHTML = label;
		button.disabled = disabled;

		button.addEventListener('click', function (event) {
			event.preventDefault();

			if (!disabled) {
				onClick();
			}
		});

		return button;
	}


	/**
	 * Renders one custom pagination control for the vocabulary grid.
	 */	
	function createPageSizeSelect() {
		const select = document.createElement('select');

		select.className = 'form-select form-select-sm voclab-grid-page-size';

		PAGE_SIZE_OPTIONS.forEach(function (optionValue) {
			const option = document.createElement('option');

			option.value = String(optionValue);
			option.textContent = optionValue === 'all' ? allLabel : String(optionValue);

			if (String(currentPageSize) === String(optionValue)) {
				option.selected = true;
			}

			select.appendChild(option);
		});

		select.addEventListener('change', function () {
			const value = this.value;

			currentPageSize = value === 'all' ? 'all' : parseInt(value, 10);

			applyCurrentPageSize(true);
		});

		return select;
	}


	/**
 	* Renders one custom pagination control for the vocabulary grid.
 	*/
	function renderPagination(container) {
		if (!container) {
			return;
		}

		const currentPage = table.getPage() || 1;
		const maxPage = table.getPageMax() || 1;
		const activeRowCount = getActiveRowCount();
		const pageList = buildPageList(currentPage, maxPage);

		container.innerHTML = '';

		const wrapper = document.createElement('div');
		wrapper.className = 'voclab-grid-pagination-inner';

		const left = document.createElement('div');
		left.className = 'voclab-grid-pagination-left';

		const buttonGroup = document.createElement('div');
		buttonGroup.className = 'btn-group btn-group-sm voclab-grid-pagination-buttons';
		buttonGroup.setAttribute('role', 'group');

		buttonGroup.appendChild(
			createButton('&laquo;', 'btn btn-outline-secondary', currentPage <= 1, function () {
				table.setPage(1);
			})
		);

		buttonGroup.appendChild(
			createButton('&lsaquo;', 'btn btn-outline-secondary', currentPage <= 1, function () {
				table.previousPage();
			})
		);

		pageList.forEach(function (page) {
			if (typeof page === 'string') {
				const span = document.createElement('span');

				span.className = 'btn btn-outline-secondary disabled voclab-grid-pagination-ellipsis';
				span.textContent = '…';

				buttonGroup.appendChild(span);

				return;
			}

			buttonGroup.appendChild(
				createButton(
					String(page),
					page === currentPage ? 'btn btn-primary' : 'btn btn-outline-secondary',
					false,
					function () {
						table.setPage(page);
					}
				)
			);
		});

		buttonGroup.appendChild(
			createButton('&rsaquo;', 'btn btn-outline-secondary', currentPage >= maxPage, function () {
				table.nextPage();
			})
		);

		buttonGroup.appendChild(
			createButton('&raquo;', 'btn btn-outline-secondary', currentPage >= maxPage, function () {
				table.setPage(maxPage);
			})
		);

		left.appendChild(buttonGroup);

		const right = document.createElement('div');
		right.className = 'voclab-grid-pagination-right';

		const info = document.createElement('span');
		info.className = 'small text-muted voclab-grid-pagination-info';
		info.textContent = currentPage + ' / ' + maxPage + ' · ' + activeRowCount;

		right.appendChild(info);
		right.appendChild(createPageSizeSelect());

		wrapper.appendChild(left);
		wrapper.appendChild(right);

		container.appendChild(wrapper);
	}


	/**
	 * Refreshes both top and bottom pagination controls.
	 */	
	function renderAllPaginations() {
		renderPagination(paginationTopElement);
		renderPagination(paginationBottomElement);
	}


	/**
	 * Applies the current page size to the table and refreshes pagination.
	 */	
	function applyCurrentPageSize(resetToFirstPage) {
		const effectivePageSize = getEffectivePageSize();

		table.setPageSize(effectivePageSize);

		if (resetToFirstPage) {
			table.setPage(1);
		}

		renderAllPaginations();
	}


	/**
	 * Deletes the currently selected grid row and updates the editor state.
	 */	
	function deleteSelectedRow() {
		if (!selectedRow) {
			return;
		}

		selectedRow.delete();
		selectedRow = null;

		if (deleteRowModal) {
			deleteRowModal.hide();
		}

		if (currentPageSize === 'all') {
			applyCurrentPageSize(false);
		}

		renderAllPaginations();
	}

	const addFirstButton = document.getElementById('grid-add-row-first');
	const addBeforeButton = document.getElementById('grid-add-row-before');
	const addAfterButton = document.getElementById('grid-add-row-after');
	const addLastButton = document.getElementById('grid-add-row-last');

	function updateRelativeAddButtons() {
		const hasReference =
			focusedRow !== null && gridElement.contains(focusedRow.getElement());

		if (addBeforeButton) {
			addBeforeButton.disabled = !hasReference;
		}

		if (addAfterButton) {
			addAfterButton.disabled = !hasReference;
		}
	}

	function rememberFocusedRow(event) {
		const rowElement = event.target.closest('.tabulator-row');
		focusedRow = gridRowsByElement.get(rowElement) ?? null;
		updateRelativeAddButtons();
	}

	gridElement.addEventListener('focusin', rememberFocusedRow);
	gridElement.addEventListener('pointerdown', rememberFocusedRow, true);

	const rows = prepareRowsForGrid(originalRows);

	const table = new Tabulator(gridElement, {
		data: rows,
		layout: 'fitDataStretch',

		pagination: true,
		paginationMode: 'local',
		paginationAddRow: 'table',
		paginationSize: INITIAL_PAGE_SIZE,

		selectableRows: 1,

		columns: buildColumns(headers),

		rowFormatter: function (row) {
			gridRowsByElement.set(row.getElement(), row);
		},

		rowHeader: {
			formatter: 'rowSelection',
			titleFormatter: 'rowSelection',
			hozAlign: 'center',
			headerSort: false,
			width: 45
		}
	});

	table.on('rowSelectionChanged', function (data, rows) {
		selectedRow = rows.length > 0 ? rows[0] : null;
	});

	table.on('renderComplete', updateRelativeAddButtons);
	table.on('pageLoaded', function () {
		renderAllPaginations();
	});

	table.on('dataFiltered', function () {
		if (currentPageSize === 'all') {
			applyCurrentPageSize(true);
		} else {
			renderAllPaginations();
		}
	});

	table.on('dataLoaded', function () {
		renderAllPaginations();
	});

	table.on('dataChanged', function () {
		renderAllPaginations();
	});

	table.on('tableBuilt', function () {
		renderAllPaginations();
	});

	const globalSearchInput = document.getElementById('grid-global-search');
	const clearSearchButton = document.getElementById('grid-clear-search');
	const deleteRowButton = document.getElementById('grid-delete-row');

	if (globalSearchInput) {
		globalSearchInput.addEventListener('input', function () {
			const query = this.value;

			if (query.trim() === '') {
				table.clearFilter();

				if (currentPageSize === 'all') {
					applyCurrentPageSize(true);
				} else {
					table.setPage(1);
					renderAllPaginations();
				}

				return;
			}

			table.setFilter(function (data) {
				return rowMatchesGlobalSearch(data, query);
			});

			if (currentPageSize === 'all') {
				applyCurrentPageSize(true);
			} else {
				table.setPage(1);
				renderAllPaginations();
			}
		});
	}

	if (clearSearchButton) {
		clearSearchButton.addEventListener('click', function (event) {
			event.preventDefault();

			if (globalSearchInput) {
				globalSearchInput.value = '';
			}

			table.clearFilter(true);

			if (currentPageSize === 'all') {
				applyCurrentPageSize(true);
			} else {
				table.setPage(1);
				renderAllPaginations();
			}
		});
	}

	function addGridRow(atTop, referenceRow) {
		const emptyRow = {};

		headers.forEach(function (header) {
			emptyRow[header] = '';
		});

		table.addRow(emptyRow, atTop, referenceRow).then(function (row) {
			if (currentPageSize === 'all') {
				applyCurrentPageSize(false);
			}

			renderAllPaginations();

			if (table.getRows('active').includes(row)) {
				return row.pageTo();
			}
		});
	}

	addFirstButton?.addEventListener('click', function () {
		addGridRow(true);
	});

	addBeforeButton?.addEventListener('click', function () {
		if (focusedRow && gridElement.contains(focusedRow.getElement())) {
			addGridRow(true, focusedRow);
		}
	});

	addAfterButton?.addEventListener('click', function () {
		if (focusedRow && gridElement.contains(focusedRow.getElement())) {
			addGridRow(false, focusedRow);
		}
	});

	addLastButton?.addEventListener('click', function () {
		addGridRow(false);
	});

	if (deleteRowButton) {
		deleteRowButton.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();

			if (!selectedRow) {
				return;
			}

			if (!deleteRowModal) {
				console.error('Bootstrap delete row modal was not found or Bootstrap is not loaded.');
				return;
			}

			deleteRowModal.show();
		});
	}

	if (confirmDeleteRowButton) {
		confirmDeleteRowButton.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();

			deleteSelectedRow();
		});
	}

	form.addEventListener('submit', function () {
		const data = prepareRowsForStorage(table.getData());

		gridHeadersInput.value = JSON.stringify(headers);
		gridDataInput.value = JSON.stringify(data);
	});
})();