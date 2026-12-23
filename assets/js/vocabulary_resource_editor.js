/**
 * Loads original resource values into the viewer editing modal.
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

    const form = document.getElementById(
        'vocabulary-resource-editor-form'
    );

    const fields = document.getElementById(
        'vocabulary-resource-editor-fields'
    );

    const errors = document.getElementById(
        'vocabulary-resource-editor-errors'
    );

    const saveButton = document.getElementById(
        'vocabulary-resource-editor-save'
    );

    let controller = null;
    let requestNumber = 0;
    let saving = false;
    let saveBlocked = false;
    const saveButtonText = saveButton.textContent;


    /**
     * Displays and focuses errors that do not belong to one field.
     */
    function showErrors(messages) {
        errors.replaceChildren();

        const list = document.createElement('ul');
        list.className = 'mb-0';

        messages.forEach(function (message) {
            const item = document.createElement('li');
            item.textContent = String(message);
            list.appendChild(item);
        });

        errors.appendChild(list);
        errors.classList.remove('d-none');
        errors.tabIndex = -1;

        requestAnimationFrame(function () {
            if (
                !errors.isConnected
                || errors.classList.contains('d-none')
            ) {
                return;
            }

            errors.focus({ preventScroll: true });

            errors.scrollIntoView({
                block: 'nearest',
                behavior: 'auto'
            });
        });
    }    


    /**
     * Clears validation feedback without changing field values.
     */
    function clearValidationFeedback() {
        errors.replaceChildren();
        errors.classList.add('d-none');

        fields.querySelectorAll('[data-resource-field]')
            .forEach(function (control) {
                control.classList.remove('is-invalid');
                control.removeAttribute('aria-invalid');

                const errorId = control.id + '-error';

                const descriptions = (
                    control.getAttribute('aria-describedby') || ''
                ).split(/\s+/).filter(function (id) {
                    return id !== '' && id !== errorId;
                });

                if (descriptions.length > 0) {
                    control.setAttribute(
                        'aria-describedby',
                        descriptions.join(' ')
                    );
                } else {
                    control.removeAttribute('aria-describedby');
                }
            });

        fields.querySelectorAll('[data-resource-error]')
            .forEach(function (feedback) {
                feedback.remove();
            });
    }


    /**
     * Displays field errors and focuses the first invalid control.
     */
    function showValidationErrors(payload) {
        clearValidationFeedback();

        const fieldErrors = (
            payload.field_errors
            && typeof payload.field_errors === 'object'
        ) ? payload.field_errors : {};

        const generalErrors = Array.isArray(payload.general_errors)
            ? payload.general_errors.slice()
            : [];

        const controls = Array.from(
            fields.querySelectorAll('[data-resource-field]')
        );

        let firstInvalid = null;

        controls.forEach(function (control) {
            const name = control.dataset.resourceField;

            if (!Object.prototype.hasOwnProperty.call(fieldErrors, name)) {
                return;
            }

            const messages = fieldErrors[name];

            if (!Array.isArray(messages) || messages.length === 0) {
                return;
            }

            control.classList.add('is-invalid');
            control.setAttribute('aria-invalid', 'true');

            const feedback = document.createElement('div');
            feedback.id = control.id + '-error';
            feedback.className = 'invalid-feedback d-block';
            feedback.dataset.resourceError = name;
            feedback.setAttribute('aria-live', 'polite');

            messages.forEach(function (message) {
                const line = document.createElement('div');
                line.textContent = String(message);
                feedback.appendChild(line);
            });

            control.insertAdjacentElement('afterend', feedback);

            const descriptions = (
                control.getAttribute('aria-describedby') || ''
            ).split(/\s+/).filter(Boolean);

            descriptions.push(feedback.id);

            control.setAttribute(
                'aria-describedby',
                descriptions.join(' ')
            );

            firstInvalid ??= control;
        });

        // Keep errors visible even if their field is absent from the form.
        Object.keys(fieldErrors).forEach(function (name) {
            const exists = controls.some(function (control) {
                return control.dataset.resourceField === name;
            });

            if (!exists && Array.isArray(fieldErrors[name])) {
                generalErrors.push(...fieldErrors[name]);
            }
        });

        if (!firstInvalid && generalErrors.length === 0) {
            generalErrors.push(
                ...(Array.isArray(payload.errors)
                    && payload.errors.length > 0
                    ? payload.errors
                    : [modal.dataset.saveErrorText])
            );
        }

        if (generalErrors.length > 0) {
            showErrors(generalErrors);
        }

        if (firstInvalid) {
            // Run after the submit handler re-enables the controls.
            requestAnimationFrame(function () {
                if (!firstInvalid.isConnected) {
                    return;
                }

                firstInvalid.focus({ preventScroll: true });

                firstInvalid.parentElement.scrollIntoView({
                    block: 'start',
                    behavior: 'auto'
                });
            });
        }
    }    
    

    /**
     * Appends an editable field with a search button for internal references.
     */
    function appendField(name, value, index, helpText = '') {
        const container = document.createElement('div');
        container.className = 'mb-3';

        const id = 'resource-editor-field-' + index;

        const heading = document.createElement('div');
        heading.className =
            'd-flex justify-content-between align-items-center gap-2 mb-2';

        const label = document.createElement('label');
        label.className = 'form-label fw-semibold mb-0';
        label.htmlFor = id;
        label.textContent = fieldLabels[name]
            ? fieldLabels[name] + ' (' + name + ')'
            : name;

        heading.appendChild(label);

        const control = document.createElement(
            name === 'code' || name === 'resource_type'
                ? 'input'
                : 'textarea'
        );

        control.id = id;
        control.name = 'fields[' + name + ']';
        control.dataset.resourceField = name;
        control.className = 'form-control';
        control.value = String(value ?? '');

        if (control.tagName === 'INPUT') {
            control.type = 'text';
        } else {
            control.rows = 3;
        }

        const referenceTypes = {
            broader: 'concept',
            narrower: 'concept',
            related: 'concept',
            memberOf: 'collection'
        };

        if (
            Object.prototype.hasOwnProperty.call(referenceTypes, name)
        ) {
            const searchButton = document.createElement('button');
            searchButton.type = 'button';
            searchButton.className = 'btn btn-outline-primary btn-sm';
            searchButton.textContent = modal.dataset.searchText;

            searchButton.dataset.referenceField = name;
            searchButton.dataset.referenceControl = id;
            searchButton.dataset.referenceType = referenceTypes[name];

            searchButton.setAttribute(
                'aria-label',
                modal.dataset.searchText + ': ' + label.textContent
            );

            searchButton.addEventListener('click', function () {
                if (saving || control.disabled) {
                    return;
                }

                // The reference picker will handle this event.
                modal.dispatchEvent(new CustomEvent(
                    'voclab:resource-reference-search',
                    {
                        detail: {
                            field: name,
                            controlId: id,
                            resourceType: referenceTypes[name]
                        }
                    }
                ));
            });

            heading.appendChild(searchButton);
        }

        container.append(heading, control);

        if (helpText !== '') {
            const help = document.createElement('div');
            help.id = id + '-help';
            help.className = 'form-text';
            help.textContent = helpText;

            control.setAttribute('aria-describedby', help.id);
            container.appendChild(help);
        }

        fields.appendChild(container);
    }



    /**
     * Loads the resource identified by the button opening the modal.
     */
    async function loadResource(event) {
        const currentRequest = ++requestNumber;

        if (controller) {
            controller.abort();
        }

        const currentController = new AbortController();
        controller = currentController;

        fields.replaceChildren();
        fields.setAttribute('aria-busy', 'true');

        errors.replaceChildren();
        errors.classList.add('d-none');

        saveButton.disabled = true;
        saveBlocked = false;

        delete modal.dataset.version;
        delete modal.dataset.loadedCode;
        delete modal.dataset.resourceCode;

        const trigger = event?.relatedTarget;

        const code = trigger?.dataset.resourceCode;
        const label = trigger?.dataset.resourceLabel || code || '';

        document.getElementById(
            'vocabulary-resource-editor-resource'
        ).textContent = code ? label + ' · ' + code : '';

        const loading = document.createElement('p');
        loading.className = 'text-muted mb-0';
        loading.textContent = modal.dataset.loadingText;
        fields.appendChild(loading);

        try {
            if (typeof code !== 'string' || code === '') {
                throw new Error(
                    modal.dataset.loadErrorText + ' [E01]'
                );
            }

            modal.dataset.resourceCode = code;

            const url = new URL(
                modal.dataset.endpoint,
                window.location.origin
            );

            url.searchParams.set('id', modal.dataset.vocabularyId);
            url.searchParams.set('code', code);

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                },
                signal: currentController.signal
            });

            if (currentRequest !== requestNumber) {
                return;
            }

            const responseText = await response.text();

            if (currentRequest !== requestNumber) {
                return;
            }

            let payload;

            try {
                payload = JSON.parse(responseText);
            } catch (exception) {
                throw new Error(
                    modal.dataset.loadErrorText
                    + ' [E02 · HTTP ' + response.status + ']'
                );
            }

            if (!response.ok || payload?.success !== true) {
                fields.replaceChildren();

                const messages = Array.isArray(payload?.errors)
                    && payload.errors.length > 0
                    ? payload.errors.map(String)
                    : [modal.dataset.loadErrorText];

                messages.push('[HTTP ' + response.status + ']');

                showErrors(messages);
                return;
            }

            if (
                !Array.isArray(payload.headers)
                || payload.headers.some(function (name) {
                    return typeof name !== 'string';
                })
                || !payload.resource
                || typeof payload.resource !== 'object'
                || typeof payload.version !== 'string'
                || payload.version === ''
            ) {
                throw new Error(
                    modal.dataset.loadErrorText + ' [E03]'
                );
            }

            const type = String(
                payload.resource.resource_type ?? ''
            ).trim().toLowerCase();

            if (
                type === 'concept'
                && (
                    !payload.headers.includes('broader')
                    || typeof payload.narrower !== 'string'
                )
            ) {
                throw new Error(
                    modal.dataset.loadErrorText + ' [E04]'
                );
            }

            fields.replaceChildren();

            let fieldIndex = 0;

            const excludedSchemeFields = new Set([
                'broader',
                'narrower',
                'related',
                'memberOf',
                'exactMatch',
                'closeMatch',
                'broadMatch',
                'narrowMatch',
                'relatedMatch'
            ]);

            payload.headers.forEach(function (name) {
                // Scheme descriptions do not use concept relationships.
                if (
                    type === 'conceptscheme'
                    && excludedSchemeFields.has(name)
                ) {
                    return;
                }

                appendField(
                    name,
                    payload.resource[name],
                    fieldIndex++,
                    name === 'code' || name === 'resource_type'
                        ? ''
                        : modal.dataset.multivalueHelp
                );

                // Display the derived field only for concepts.
                if (name === 'broader' && type === 'concept') {
                    appendField(
                        'narrower',
                        payload.narrower,
                        fieldIndex++,
                        modal.dataset.narrowerHelp
                    );
                }
            });

            modal.dataset.version = payload.version;
            modal.dataset.loadedCode = code;

            saveButton.disabled = false;
        } catch (exception) {
            if (
                exception.name === 'AbortError'
                || currentRequest !== requestNumber
            ) {
                return;
            }

            fields.replaceChildren();

            console.error(
                'VocLab resource editor loading failed:',
                exception
            );

            const message = String(exception.message || '');

            // Show only diagnostic messages generated by this function.
            showErrors([
                message.startsWith(modal.dataset.loadErrorText)
                    ? message
                    : modal.dataset.loadErrorText + ' [E05]'
            ]);
        } finally {
            if (currentRequest === requestNumber) {
                fields.removeAttribute('aria-busy');
            }
        }
    }



    modal.addEventListener('show.bs.modal', loadResource);

    modal.addEventListener('hidden.bs.modal', function () {
        requestNumber++;

        if (controller) {
            controller.abort();
            controller = null;
        }

        fields.replaceChildren();
        fields.removeAttribute('aria-busy');

        errors.replaceChildren();
        errors.classList.add('d-none');

        delete modal.dataset.version;
        delete modal.dataset.loadedCode;

        saveButton.disabled = true;
    });

    /**
     * Locks editing during persistence and respects rejected save sessions.
     */
    function setSaving(active) {
        saving = active;

        saveButton.disabled =
            active
            || saveBlocked
            || !modal.dataset.version;

        saveButton.textContent = active
            ? modal.dataset.savingText
            : saveButtonText;

        fields.querySelectorAll('input, textarea, select, button')
            .forEach(function (control) {
                control.disabled = active;
            });

        modal.querySelectorAll('[data-bs-dismiss="modal"]')
            .forEach(function (button) {
                button.disabled = active;
            });

        form.setAttribute('aria-busy', active ? 'true' : 'false');
    }

    // A pending request must not be mistaken for cancelled changes.
    modal.addEventListener('hide.bs.modal', function (event) {
        if (saving) {
            event.preventDefault();
        }
    });


    /**
     * Saves resource values while handling validation and stale forms.
     */
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (
            saving
            || saveBlocked
            || !modal.dataset.version
            || !modal.dataset.loadedCode
        ) {
            return;
        }

        // Capture values before disabling the controls.
        const body = new FormData(form);

        body.set('id', modal.dataset.vocabularyId);
        body.set('code', modal.dataset.loadedCode);
        body.set('version', modal.dataset.version);

        clearValidationFeedback();
        setSaving(true);

        try {
            const response = await fetch(modal.dataset.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                },
                body: body
            });

            const payload = await response.json();

            if (!response.ok || payload.success !== true) {
                // These failures require reopening or renewing the session.
                if ([401, 403, 404, 409].includes(response.status)) {
                    saveBlocked = true;
                }

                if (response.status === 422) {
                    showValidationErrors(payload);
                } else {
                    showErrors(
                        Array.isArray(payload.errors)
                            && payload.errors.length > 0
                            ? payload.errors
                            : [modal.dataset.saveErrorText]
                    );
                }

                return;
            }

            if (typeof payload.redirect_url !== 'string') {
                throw new Error('Missing resource destination.');
            }

            const destination = new URL(
                payload.redirect_url,
                window.location.origin
            );

            if (destination.origin !== window.location.origin) {
                throw new Error('Invalid resource destination.');
            }

            const update = {
                model: payload.model,
                resourceCode: payload.resource_code,
                originalCode: modal.dataset.loadedCode,
                applied: false
            };

            document.dispatchEvent(new CustomEvent(
                'voclab:resource-saved',
                { detail: update }
            ));

            if (!update.applied) {
                // Recover the persisted view if local updating fails.
                window.location.assign(destination.href);
                return;
            }

            modal.dataset.version = payload.version;
            modal.dataset.loadedCode = String(payload.resource_code);

            setSaving(false);

            bootstrap.Modal.getInstance(modal).hide();
        } catch (exception) {
            // A network failure does not confirm whether saving completed.
            showErrors([modal.dataset.saveErrorText]);
        } finally {
            setSaving(false);
        }
    });  


    /**
     * Inserts a selected reference into its originating form field.
     */
    modal.addEventListener(
        'voclab:resource-reference-selected',
        function (event) {
            if (saving) {
                return;
            }

            const detail = event.detail;

            if (!detail || typeof detail.code !== 'string') {
                return;
            }

            const referenceTypes = {
                broader: 'concept',
                narrower: 'concept',
                related: 'concept',
                memberOf: 'collection'
            };

            if (
                !Object.prototype.hasOwnProperty.call(
                    referenceTypes,
                    detail.field
                )
            ) {
                return;
            }

            const control = document.getElementById(detail.controlId);

            if (
                !control
                || !fields.contains(control)
                || control.disabled
                || control.dataset.resourceField !== detail.field
            ) {
                return;
            }

            const resource = VOCABULARY_DATA.resources[detail.code];

            if (
                !resource
                || resource.resource_type !== referenceTypes[detail.field]
            ) {
                return;
            }

            const codeControl = fields.querySelector(
                '[data-resource-field="code"]'
            );

            if (
                detail.code === modal.dataset.loadedCode
                || detail.code === codeControl?.value.trim()
            ) {
                return;
            }

            const values = window.VocLabMultivalue.split(control.value);

            if (!values.includes(detail.code)) {
                values.push(detail.code);

                control.value = window.VocLabMultivalue.join(values);

                control.dispatchEvent(new Event('input', {
                    bubbles: true
                }));

                control.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
            }

            // Close the picker and restore interaction with the form.
            modal.dispatchEvent(new CustomEvent(
                'voclab:resource-reference-inserted'
            ));

            requestAnimationFrame(function () {
                if (!control.isConnected) {
                    return;
                }

                control.focus({ preventScroll: true });

                control.setSelectionRange(
                    control.value.length,
                    control.value.length
                );

                control.parentElement.scrollIntoView({
                    block: 'nearest',
                    behavior: 'auto'
                });
            });
        }
    );    
    

})();


