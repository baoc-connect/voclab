/**
 * Reference search overlay inside the resource editing modal.
 */
(function () {
    'use strict';

    const modal = document.getElementById(
        'vocabulary-resource-editor-modal'
    );

    if (!modal) {
        return;
    }

    const fieldLabels = JSON.parse(
        modal.dataset.fieldLabels || '{}'
    );

    const content = modal.querySelector('.modal-content');

    let destination = null;
    let openingButton = null;
    let previousInertStates = [];
    let searchTimer = null;

    // Keep the overlay inside Bootstrap's existing modal focus boundary.
    content.classList.add('position-relative');

    const overlay = document.createElement('section');
    overlay.className =
        'position-absolute top-0 start-0 w-100 h-100 '
        + 'bg-body rounded d-none';

    overlay.style.zIndex = '10';
    overlay.setAttribute('role', 'region');
    overlay.setAttribute('aria-labelledby', 'resource-picker-title');

    const layout = document.createElement('div');
    layout.className = 'd-flex flex-column h-100';

    const header = document.createElement('div');
    header.className = 'p-3 border-bottom flex-shrink-0';

    const title = document.createElement('h3');
    title.id = 'resource-picker-title';
    title.className = 'fs-5 mb-2';
    title.textContent = modal.dataset.pickerTitle;

    const destinationText = document.createElement('p');
    destinationText.className = 'small text-muted mb-3';

    const searchLabel = document.createElement('label');
    searchLabel.htmlFor = 'resource-picker-search';
    searchLabel.className = 'form-label';
    searchLabel.textContent = modal.dataset.searchText;

    const searchInput = document.createElement('input');
    searchInput.id = 'resource-picker-search';
    searchInput.type = 'search';
    searchInput.className = 'form-control';
    searchInput.autocomplete = 'off';
    searchInput.placeholder = modal.dataset.pickerPrompt;
    searchInput.setAttribute('aria-controls', 'resource-picker-results');

    header.append(
        title,
        destinationText,
        searchLabel,
        searchInput
    );

    const body = document.createElement('div');
    body.className = 'p-3 flex-grow-1 overflow-auto';
    body.style.minHeight = '0';

    const status = document.createElement('p');
    status.className = 'small text-muted';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');

    const results = document.createElement('div');
    results.id = 'resource-picker-results';
    results.className = 'list-group';

    body.append(status, results);

    const footer = document.createElement('div');
    footer.className =
        'p-3 border-top d-flex justify-content-end flex-shrink-0';

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'btn btn-secondary';
    closeButton.textContent = modal.dataset.pickerClose;

    footer.appendChild(closeButton);
    layout.append(header, body, footer);
    overlay.appendChild(layout);
    content.appendChild(overlay);

    /**
     * Normalizes labels for case-insensitive, accent-insensitive matching.
     */
    function normalizeText(value) {
        return String(value)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase();
    }

    /**
     * Returns all values from a multilingual label field.
     */
    function getLabelValues(resource, field) {
        return Object.values(resource[field] || {})
            .flat()
            .map(String);
    }

    /**
     * Chooses a preferred label for a result.
     */
    function getDisplayLabel(resource) {
        const labels = resource.prefLabel || {};
        const language = VOCABULARY_DATA.display_language;

        if (Array.isArray(labels[language]) && labels[language].length > 0) {
            return String(labels[language][0]);
        }

        return getLabelValues(resource, 'prefLabel')[0]
            || String(resource.code);
    }

    /**
     * Searches labels and lists resources of the required type.
     */
    function renderResults() {
        results.replaceChildren();
        body.scrollTop = 0;

        if (!destination) {
            return;
        }

        const query = normalizeText(searchInput.value.trim());

        if (query === '') {
            status.textContent = modal.dataset.pickerPrompt;
            return;
        }

        const codeControl = modal.querySelector(
            '[data-resource-field="code"]'
        );

        const excludedCodes = [
            modal.dataset.loadedCode,
            codeControl?.value.trim()
        ];

        const matches = Object.values(
            VOCABULARY_DATA.resources || {}
        ).filter(function (resource) {
            if (resource.resource_type !== destination.resourceType) {
                return false;
            }

            if (excludedCodes.includes(String(resource.code))) {
                return false;
            }

            return [
                'prefLabel',
                'altLabel',
                'hiddenLabel'
            ].some(function (field) {
                return getLabelValues(resource, field)
                    .some(function (label) {
                        return normalizeText(label).includes(query);
                    });
            });
        });

        matches.sort(function (a, b) {
            return getDisplayLabel(a).localeCompare(
                getDisplayLabel(b),
                VOCABULARY_DATA.display_language || undefined,
                { sensitivity: 'base', numeric: true }
            );
        });

        // Limit DOM size while reporting the full number of matches.
        const visibleMatches = matches.slice(0, 100);

        status.textContent = matches.length === 0
            ? modal.dataset.pickerEmpty
            : modal.dataset.pickerCount
                .replace('{shown}', String(visibleMatches.length))
                .replace('{total}', String(matches.length));

        visibleMatches.forEach(function (resource) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className =
                'list-group-item list-group-item-action text-start';

            button.dataset.resourceCode = String(resource.code);

            const label = document.createElement('span');
            label.className = 'd-block fw-semibold';
            label.textContent = getDisplayLabel(resource);

            const code = document.createElement('span');
            code.className = 'd-block small text-muted';
            code.textContent = String(resource.code);

            button.append(label, code);

            button.addEventListener('click', function () {
                if (!destination) {
                    return;
                }

                // The resource editor will handle insertion in step 3.3.
                modal.dispatchEvent(new CustomEvent(
                    'voclab:resource-reference-selected',
                    {
                        detail: {
                            field: destination.field,
                            controlId: destination.controlId,
                            code: String(resource.code)
                        }
                    }
                ));
            });

            results.appendChild(button);
        });
    }

    /**
     * Restores the form without changing its values.
     */
    function closePicker(restoreFocus = true) {
        clearTimeout(searchTimer);

        overlay.classList.add('d-none');

        previousInertStates.forEach(function (entry) {
            entry.element.inert = entry.inert;
        });

        previousInertStates = [];
        destination = null;

        results.replaceChildren();
        searchInput.value = '';
        status.textContent = '';

        if (restoreFocus && openingButton?.isConnected) {
            openingButton.focus();
        }

        openingButton = null;
    }

    modal.addEventListener(
        'voclab:resource-reference-search',
        function (event) {
            if (!overlay.classList.contains('d-none')) {
                return;
            }

            const detail = event.detail;
            const control = document.getElementById(detail.controlId);

            if (
                !control
                || !modal.contains(control)
                || control.disabled
                || control.dataset.resourceField !== detail.field
            ) {
                return;
            }

            destination = {
                field: detail.field,
                controlId: detail.controlId,
                resourceType: detail.resourceType
            };

            openingButton = modal.querySelector(
                '[data-reference-control="' + control.id + '"]'
            );

            const fieldLabel = fieldLabels[detail.field]
                ? fieldLabels[detail.field] + ' (' + detail.field + ')'
                : detail.field;

            destinationText.textContent =
                modal.dataset.pickerDestination + ': ' + fieldLabel;

            // Prevent interaction with the covered form.
            previousInertStates = Array.from(content.children)
                .filter(function (element) {
                    return element !== overlay;
                })
                .map(function (element) {
                    const entry = {
                        element: element,
                        inert: element.inert
                    };

                    element.inert = true;
                    return entry;
                });

            searchInput.value = '';
            overlay.classList.remove('d-none');

            renderResults();
            searchInput.focus();
        }
    );

    /**
     * Moves keyboard focus to a result and keeps it visible.
     */
    function focusResult(button) {
        if (!button) {
            return;
        }

        button.focus({ preventScroll: true });

        button.scrollIntoView({
            block: 'nearest',
            behavior: 'auto'
        });
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);

        // Do not leave results from the previous query selectable.
        results.replaceChildren();
        status.textContent = '';

        searchTimer = setTimeout(renderResults, 120);
    });

    searchInput.addEventListener('keydown', function (event) {
        if (!['Enter', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        clearTimeout(searchTimer);
        renderResults();

        const buttons = Array.from(
            results.querySelectorAll('button[data-resource-code]')
        );

        if (buttons.length === 0) {
            return;
        }

        if (event.key === 'Enter') {
            buttons[0].click();
        } else if (event.key === 'ArrowDown') {
            focusResult(buttons[0]);
        } else {
            focusResult(buttons[buttons.length - 1]);
        }
    });

    overlay.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closePicker();
            return;
        }

        const buttons = Array.from(
            results.querySelectorAll('button[data-resource-code]')
        );

        const index = buttons.indexOf(document.activeElement);

        if (index === -1) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();

            focusResult(
                buttons[Math.min(index + 1, buttons.length - 1)]
            );
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();

            if (index === 0) {
                searchInput.focus();
            } else {
                focusResult(buttons[index - 1]);
            }
        } else if (event.key === 'Home') {
            event.preventDefault();
            focusResult(buttons[0]);
        } else if (event.key === 'End') {
            event.preventDefault();
            focusResult(buttons[buttons.length - 1]);
        }
    });

    closeButton.addEventListener('click', function () {
        closePicker();
    });

    // The insertion handler will request closure after adding a code.
    modal.addEventListener(
        'voclab:resource-reference-inserted',
        function () {
            closePicker(false);
        }
    );

    modal.addEventListener('hidden.bs.modal', function () {
        closePicker(false);
    });
})();
