/**
 * Namespace row controls for vocabulary settings.
 */
(function () {
    'use strict';

    const container = document.getElementById('namespace-rows');
    const template = document.getElementById('namespace-row-template');
    const addButton = document.getElementById('add-namespace');

    if (!container || !template || !addButton) {
        return;
    }

    // Existing rows use consecutive numeric indices.
    // Never reuse an index after removing a row.
    let nextIndex = container.querySelectorAll('.namespace-row').length;

    addButton.addEventListener('click', function () {
        const fragment = template.content.cloneNode(true);

        fragment.querySelectorAll('[data-namespace-field]')
            .forEach(function (input) {
                const field = input.dataset.namespaceField;
                input.name = 'namespaces[' + nextIndex + '][' + field + ']';
            });

        const prefixInput = fragment.querySelector(
            '[data-namespace-field="prefix"]'
        );

        nextIndex++;
        container.appendChild(fragment);
        prefixInput.focus();
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('[data-remove-namespace]');

        if (!button) {
            return;
        }

        button.closest('.namespace-row').remove();
        addButton.focus();
    });
})();