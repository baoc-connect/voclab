/**
 * Vocabulary browser behavior.
 *
 * This script powers the interactive vocabulary detail view. It manages the
 * alphabetical, hierarchical and group-based navigation panels, renders the
 * selected resource details, handles multilingual label display, supports
 * resource search, connects internal resource links and synchronizes resource
 * selection with the graph visualization.
 */

(function () {
	const data = VOCABULARY_DATA;
	const i18n = VOCABULARY_I18N || {};

	let currentView = 'az';
	let currentLanguage = data.display_language || data.available_languages[0];
	const ALL_LANGUAGES = '__all__';
	const routing = data.routing;

	// Reserve a viewer-only identifier without colliding with stored codes.
	let schemeViewerCode = '__voclab_scheme__';

	while (
		Object.prototype.hasOwnProperty.call(
			data.resources,
			schemeViewerCode
		)
	) {
		schemeViewerCode += '_';
	}
	
	const defaultCode = schemeViewerCode;

	const initialCode =
		routing.initial_code
		?? (defaultCode === null ? null : String(defaultCode));

	let selectedCode = initialCode;
	let expandedHierarchyNodes = {};
	let expandedGroupNodes = {};

	const leftPanel = document.getElementById('left-panel');
	const rightPanel = document.getElementById('right-panel');
	const rightContainer = document.getElementById('right-container');
	const searchLanguage = document.getElementById('search_language');
	const searchText = document.getElementById('search_text');
	const searchButton = document.getElementById('search_button');
	const clearSearchButton = document.getElementById('clear_search_button');


	/**
	 * Returns the translated text for a vocabulary viewer interface key.
	 */
	function tr(key) {
		return i18n[key] || key;
	}


	/**
	 * Escapes HTML-sensitive characters before inserting values into the DOM.
	 */	
	function escapeHtml(value) {
		return String(value)
			.replaceAll('&', '&amp;')
			.replaceAll('<', '&lt;')
			.replaceAll('>', '&gt;')
			.replaceAll('"', '&quot;')
			.replaceAll("'", '&#039;');
	}


	/**
	 * Moves keyboard focus to the resource detail panel
	 * and resets its vertical scroll position.
	 */
	function focusRightPanel() {
		if (!rightContainer) {
			return;
		}

		const scrollContainer = rightContainer.querySelector('.card-body');

		if (scrollContainer) {
			scrollContainer.scrollTop = 0;
		}

		rightContainer.focus({
			preventScroll: true
		});

		rightContainer.scrollIntoView({
			behavior: 'instant',
			block: 'start'
		});
	}


	/**
	 * Returns a resource object by its local code.
	 */
	function getResource(code) {
		if (code === schemeViewerCode) {
			return data.scheme || null;
		}

		if (
			code === null
			|| code === undefined
			|| !Object.prototype.hasOwnProperty.call(data.resources, code)
		) {
			return null;
		}

		return data.resources[code];
	}


	/**
	 * Returns the labels of a resource field according to the selected language.
	 *
	 * When all languages are selected, values from every language are returned.
	 */	
	function getLabels(resource, field) {
		if (!resource || !resource[field]) {
			return {};
		}

		return resource[field];
	}


	/**
	 * Returns the best available display label for a resource.
	 *
	 * The current interface language is preferred, with fallbacks to the first
	 * available label and finally to the resource code.
	 */	
	function getBestLabel(code) {
		const resource = getResource(code);

		if (!resource) {
			return code;
		}

		const prefLabels = getLabels(resource, 'prefLabel');

		if (prefLabels[currentLanguage] && prefLabels[currentLanguage].length > 0) {
			return prefLabels[currentLanguage][0];
		}

		for (const language of data.available_languages) {
			if (prefLabels[language] && prefLabels[language].length > 0) {
				return prefLabels[language][0];
			}
		}

		return code;
	}


	/**
	 * Returns the lexicographically smallest notation across all languages.
	 * Returns null when the resource has no notation.
	 */
	function getPreferredNotation(code) {
		const notations = getLabels(getResource(code), 'notation');
		let preferredNotation = null;

		for (const values of Object.values(notations)) {
			for (const value of values) {
				if (value === '') {
					continue;
				}

				if (preferredNotation === null || value < preferredNotation) {
					preferredNotation = value;
				}
			}
		}

		return preferredNotation;
	}



	/**
	 * Returns a copy of the resource codes sorted by label or notation.
	 */
	function sortResourceCodes(codes, criterion) {
		return codes.slice().sort(function (a, b) {
			if (criterion === 'notation') {
				const notationA = getPreferredNotation(a);
				const notationB = getPreferredNotation(b);

				if (notationA !== notationB) {
					if (notationA === null) {
						return 1;
					}

					if (notationB === null) {
						return -1;
					}

					return notationA < notationB ? -1 : 1;
				}
			}

			const labelOrder = String(getBestLabel(a))
				.localeCompare(String(getBestLabel(b)), currentLanguage);

			if (labelOrder !== 0 || criterion !== 'notation') {
				return labelOrder;
			}

			const codeA = String(a);
			const codeB = String(b);

			return codeA < codeB ? -1 : codeA > codeB ? 1 : 0;
		});
	}


	/**
	 * Returns the active sort criterion from the notation switch.
	 * Defaults to label order when the switch is off or absent.
	 */
	function getResourceOrder() {
		return document.getElementById('resource_order')?.checked
			? 'notation'
			: 'label';
	}


	/**
	 * Encodes a resource code as a safe URL path segment.
	 */
	function encodeResourceCode(code) {

		code = String(code);

		// Keep simple resource codes readable.
		if (
			code !== ''
			&& code !== '.'
			&& code !== '..'
			&& !/[^A-Za-z0-9._-]/.test(code)
		) {
			return code;
		}

		// Encode special resource codes using Base64URL.
		const bytes = new TextEncoder().encode(code);

		const binary = Array.from(
			bytes,
			byte => String.fromCharCode(byte)
		).join('');

		return '~' + btoa(binary)
			.replace(/\+/g, '-')
			.replace(/\//g, '_')
			.replace(/=+$/, '');
	}


	/**
	 * Builds the URL of a vocabulary resource.
	 */
	function buildResourceUrl(code) {
		// The vocabulary landing URL identifies the scheme's viewer page.
		if (code === schemeViewerCode) {
			return routing.clean_urls
				? routing.vocabulary_url
				: routing.legacy_url;
		}

		if (routing.clean_urls) {
			return routing.vocabulary_url
				+ '/'
				+ encodeResourceCode(code);
		}

		const url = new URL(
			routing.legacy_url,
			window.location.origin
		);

		url.searchParams.set('code', String(code));

		return url.pathname + url.search;
	}


	/**
	 * Builds an internal link with an optional notation column.
	 */
	function resourceLink(code, showNotation = false) {

		const label = escapeHtml(getBestLabel(code));
		const escapedCode = escapeHtml(code);
		const url = escapeHtml(buildResourceUrl(code));

		if (!showNotation) {

			return '<a href="' + url + '" class="resource-link" data-code="' + escapedCode + '">'
				+ label
				+ '</a>';
		}

		const notation = getPreferredNotation(code) ?? '';

		return '<a href="' + url + '" class="resource-link resource-link-with-notation" data-code="' + escapedCode + '">'
			+ '<span class="resource-notation">' + escapeHtml(notation) + '</span>'
			+ '<span class="resource-label">' + label + '</span>'
			+ '</a>';
	}


	/**
	 * Renders the language selector used by the vocabulary viewer.
	 */
	function renderLanguageOptions() {
		searchLanguage.innerHTML = '';

		const allOption = document.createElement('option');
		allOption.value = ALL_LANGUAGES;
		allOption.textContent = tr('all_languages');
		searchLanguage.appendChild(allOption);

		for (const language of data.available_languages) {
			const option = document.createElement('option');
			option.value = language;
			option.textContent = language;

			if (language === currentLanguage) {
				option.selected = true;
			}

			searchLanguage.appendChild(option);
		}
	}

	
	/**
	 * Renders the left navigation panel according to the active viewer mode.
	 */	
	function renderLeftPanel() {
		if (currentView === 'az') {
			renderAz();
		} else if (currentView === 'hierarchy') {
			renderHierarchy();
		} else {
			renderGroups();
		}
	}


	/**
	 * Renders the alphabetical concept navigation view.
	 */
	function renderAz() {
		const concepts = data.concepts.slice();

		concepts.sort(function (a, b) {
			return getBestLabel(a).localeCompare(getBestLabel(b), currentLanguage);
		});

		let html = '<div class="resource-list">';
		html += '<h3>' + escapeHtml(tr('az')) + '</h3>';

		if (concepts.length === 0) {
			html += '<p>' + escapeHtml(tr('no_concepts')) + '</p>';
		} else {
			html += '<ul>';

			for (const code of concepts) {
				html += '<li>' + resourceLink(code) + '</li>';
			}

			html += '</ul>';
		}

		html += '</div>';

		leftPanel.innerHTML = html;
		bindResourceLinks(leftPanel);
	}


	/**
	 * Renders the hierarchical concept navigation view.
	 */
	function renderHierarchy() {
		let html = '<div class="hierarchy-list">';
		html += '<h3>' + escapeHtml(tr('hierarchy')) + '</h3>';

		if (data.hierarchy_roots.length === 0) {
			html += '<p>' + escapeHtml(tr('no_root_concepts')) + '</p>';
		} else {
			html += '<ul class="tree-list">';

			const roots = sortResourceCodes(data.hierarchy_roots, getResourceOrder());

			for (const code of roots) {
				html += renderHierarchyNode(code, {});
			}

			html += '</ul>';
		}

		html += '</div>';

		leftPanel.innerHTML = html;
		bindResourceLinks(leftPanel);
		bindHierarchyToggles(leftPanel);
	}

	

	/**
	 * Renders one concept node in the hierarchical navigation tree.
	 */
	function renderHierarchyNode(code, visited) {
		const resource = getResource(code);

		if (!resource) {
			return '';
		}

		if (visited[code]) {
			return '<li>' + resourceLink(code, getResourceOrder() === 'notation') + ' <em>(cycle)</em></li>';
		}

		visited[code] = true;

		const narrower = sortResourceCodes(resource.narrower || [], getResourceOrder());
		const hasChildren = narrower.length > 0;
		const isExpanded = expandedHierarchyNodes[code] === true;
		const descendantCount = countDescendantConcepts(code, {});

		let html = '<li class="tree-node">';

		if (hasChildren) {
			html += '<button type="button" class="tree-toggle" data-code="' + escapeHtml(code) + '" aria-expanded="' + (isExpanded ? 'true' : 'false') + '">';
			html += isExpanded ? '−' : '+';
			html += '</button>';
		} else {
			html += '<span class="tree-spacer"></span>';
		}

		html += '<span class="tree-label">' + resourceLink(code, getResourceOrder() === 'notation') + '</span>';

		if (descendantCount > 0) {
			html += ' <span class="tree-count">(' + descendantCount + ')</span>';
		}

		if (hasChildren && isExpanded) {
			html += '<ul>';

			for (const childCode of narrower) {
				html += renderHierarchyNode(childCode, Object.assign({}, visited));
			}

			html += '</ul>';
		}

		html += '</li>';

		return html;
	}



	/**
	 * Counts the descendant concepts of a hierarchy node.
	 */
	function countDescendantConcepts(code, visited) {
		const resource = getResource(code);

		if (!resource || !resource.narrower || resource.narrower.length === 0) {
			return 0;
		}

		if (visited[code]) {
			return 0;
		}

		visited[code] = true;

		let total = 0;

		for (const childCode of resource.narrower) {
			const childResource = getResource(childCode);

			if (!childResource || childResource.resource_type !== 'concept') {
				continue;
			}

			total++;
			total += countDescendantConcepts(childCode, Object.assign({}, visited));
		}

		return total;
	}



	/**
	 * Renders the collection-based navigation view.
	 */
	function renderGroups() {
		const rootCollections = getRootCollections();

		let html = '<div class="group-list">';
		html += '<h3>' + escapeHtml(tr('groups')) + '</h3>';

		if (data.collections.length === 0) {
			html += '<p>' + escapeHtml(tr('no_collections')) + '</p>';
		} else if (rootCollections.length === 0) {
			html += '<p>' + escapeHtml(tr('no_root_collections')) + '</p>';
		} else {
			html += '<ul class="tree-list">';

			for (const code of rootCollections) {
				html += renderGroupNode(code, {});
			}

			html += '</ul>';
		}

		html += '</div>';

		leftPanel.innerHTML = html;
		bindResourceLinks(leftPanel);
		bindGroupToggles(leftPanel);
	}



	/**
	 * Returns the top-level collections in the active sort order.
	 */
	function getRootCollections() {
		const childCollections = {};

		for (const code of data.collections) {
			const resource = getResource(code);

			if (!resource || !resource.memberOf) {
				continue;
			}

			for (const parentCode of resource.memberOf) {
				const parentResource = getResource(parentCode);

				if (parentResource && parentResource.resource_type === 'collection') {
					childCollections[code] = true;
				}
			}
		}

		const roots = data.collections.filter(function (code) {
			return childCollections[code] !== true;
		});

		return sortResourceCodes(roots, getResourceOrder());
	}

	/**
	 * Returns the direct subcollections in the active sort order.
	 */
	function getCollectionSubgroups(code) {
		const resource = getResource(code);

		if (!resource || !resource.members) {
			return [];
		}

		const subgroups = resource.members.filter(function (memberCode) {
			const memberResource = getResource(memberCode);

			return memberResource && memberResource.resource_type === 'collection';
		});

		return sortResourceCodes(subgroups, getResourceOrder());
	}

	/**
	 * Returns the direct concept members in the active sort order.
	 */
	function getCollectionConceptMembers(code) {
		const resource = getResource(code);

		if (!resource || !resource.members) {
			return [];
		}

		const concepts = resource.members.filter(function (memberCode) {
			const memberResource = getResource(memberCode);

			return memberResource && memberResource.resource_type === 'concept';
		});

		return sortResourceCodes(concepts, getResourceOrder());
	}
	



	/**
	 * Returns the root concepts within a collection, based only on its members.
	 */
	function getCollectionConceptRoots(conceptCodes) {
		const memberSet = new Set(conceptCodes);

		return conceptCodes.filter(function (code) {
			const resource = getResource(code);

			return resource && !(resource.broader || []).some(function (parentCode) {
				return memberSet.has(parentCode);
			});
		});
	}


	/**
	 * Renders a member concept and its narrower concepts within the same
	 * collection, using the active sort order and notation display.
	 */
	function renderGroupConceptNode(code, collectionCode, memberSet, visited) {
		const resource = getResource(code);

		if (!resource) {
			return '';
		}

		const order = getResourceOrder();
		const link = resourceLink(code, order === 'notation');

		if (visited[code]) {
			return '<li>' + link + ' <em>(cycle)</em></li>';
		}

		visited[code] = true;

		const narrower = sortResourceCodes(
			(resource.narrower || []).filter(function (childCode) {
				return memberSet.has(childCode);
			}),
			order
		);

		const hasChildren = narrower.length > 0;
		const expandKey = 'concept:' + collectionCode + ':' + code;
		const isExpanded = expandedGroupNodes[expandKey] === true;

		let html = '<li class="tree-node">';

		if (hasChildren) {
			html += '<button type="button" class="tree-toggle" data-expand-key="' + escapeHtml(expandKey) + '" aria-expanded="' + (isExpanded ? 'true' : 'false') + '">';
			html += isExpanded ? '−' : '+';
			html += '</button>';
		} else {
			html += '<span class="tree-spacer"></span>';
		}

		html += '<span class="tree-label">' + link + '</span>';

		if (hasChildren && isExpanded) {
			html += '<ul>';

			for (const childCode of narrower) {
				html += renderGroupConceptNode(
					childCode,
					collectionCode,
					memberSet,
					Object.assign({}, visited)
				);
			}

			html += '</ul>';
		}

		html += '</li>';

		return html;
	}



	/**
	 * Renders a collection, its subcollections and its member concept hierarchy,
	 * showing notations when notation sorting is active.
	 */
	function renderGroupNode(code, visited) {
		const resource = getResource(code);

		if (!resource) {
			return '';
		}

		const link = resourceLink(code, getResourceOrder() === 'notation');

		if (visited[code]) {
			return '<li>' + link + ' <em>(cycle)</em></li>';
		}

		visited[code] = true;

		const subgroups = getCollectionSubgroups(code);
		const concepts = getCollectionConceptMembers(code);
		const conceptRoots = getCollectionConceptRoots(concepts);
		const memberSet = new Set(concepts);

		const hasChildren = subgroups.length > 0 || concepts.length > 0;
		const expandKey = 'collection:' + code;
		const isExpanded = expandedGroupNodes[expandKey] === true;
		const descendantCount = countDescendantCollections(code, {});

		let html = '<li class="tree-node">';

		if (hasChildren) {
			html += '<button type="button" class="tree-toggle tree-toggle-collection" data-expand-key="' + escapeHtml(expandKey) + '" aria-expanded="' + (isExpanded ? 'true' : 'false') + '">';
			html += isExpanded ? '−' : '+';
			html += '</button>';
		} else {
			html += '<span class="tree-spacer"></span>';
		}

		html += '<span class="tree-label">' + link + '</span>';

		if (descendantCount > 0) {
			html += ' <span class="tree-count">(' + descendantCount + ')</span>';
		}

		if (hasChildren && isExpanded) {
			html += '<ul>';

			for (const childCode of subgroups) {
				html += renderGroupNode(
					childCode,
					Object.assign({}, visited)
				);
			}

			for (const conceptCode of conceptRoots) {
				html += renderGroupConceptNode(
					conceptCode,
					code,
					memberSet,
					{}
				);
			}

			html += '</ul>';
		}

		html += '</li>';

		return html;
	}




	function countDescendantCollections(code, visited) {
		if (visited[code]) {
			return 0;
		}

		visited[code] = true;

		const subgroups = getCollectionSubgroups(code);

		let total = 0;

		for (const childCode of subgroups) {
			total++;
			total += countDescendantCollections(childCode, Object.assign({}, visited));
		}

		return total;
	}

	function bindGroupToggles(container) {
		const buttons = container.querySelectorAll('.tree-toggle');

		buttons.forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();

				const expandKey = this.getAttribute('data-expand-key');

				if (expandedGroupNodes[expandKey] === true) {
					delete expandedGroupNodes[expandKey];
				} else {
					expandedGroupNodes[expandKey] = true;
				}

				renderGroups();
			});
		});
	}



	/**
	 * Renders the resource URI and an accessible copy button.
	 */
	function renderResourceUri(resource) {
		let html = '<div class="mb-3">';

		html += '<strong>' + escapeHtml(tr('uri')) + ':</strong> ';
		html += '<span class="uri d-inline align-middle">';
		html += escapeHtml(resource.uri);
		html += '</span> ';

		html += '<button type="button"';
		html += ' class="btn btn-link btn-sm border-0 text-secondary text-decoration-none align-middle ms-3"';
		html += ' id="vocabulary-copy-uri"';
		html += ' title="' + escapeHtml(tr('copy_resource_uri')) + '"';
		html += ' aria-label="' + escapeHtml(tr('copy_resource_uri')) + '">';
		html += '<span aria-hidden="true">⧉</span>';
		html += '</button>';

		html += '<span id="vocabulary-copy-uri-status"';
		html += ' class="small ms-2" role="status" aria-live="polite">';
		html += '</span>';

		html += '</div>';

		return html;
	}


	/**
	 * Copies the exact resource URI without navigating away.
	 */
	function bindResourceUriCopy(resource) {
		const button = rightPanel.querySelector('#vocabulary-copy-uri');
		const status = rightPanel.querySelector(
			'#vocabulary-copy-uri-status'
		);

		if (!button || !status) {
			return;
		}

		button.addEventListener('click', async function () {
			button.disabled = true;
			status.textContent = '';

			try {
				if (!navigator.clipboard?.writeText) {
					throw new Error('Clipboard API is unavailable.');
				}

				await navigator.clipboard.writeText(
					String(resource.uri)
				);

				status.textContent = tr('resource_uri_copied');

			} catch (error) {
				status.textContent = tr('resource_uri_copy_failed');

			} finally {
				button.disabled = false;
			}
		});
	}


	/**
	 * Renders the scheme label and link on the same line.
	 */
	function renderSchemeLink() {
		return '<p><strong>'
			+ escapeHtml(tr('viewer_scheme'))
			+ ':</strong> '
			+ '<a class="resource-link d-inline" href="'
			+ escapeHtml(buildResourceUrl(schemeViewerCode))
			+ '" data-code="'
			+ escapeHtml(schemeViewerCode)
			+ '">'
			+ escapeHtml(data.base_uri)
			+ '</a></p>';
	}


	/**
	 * Refreshes the scheme description after the shared model changes.
	 */
	function refreshViewerScheme() {
		let explicitScheme = null;

		for (const resource of Object.values(data.resources || {})) {
			if (resource.resource_type === 'conceptscheme') {
				explicitScheme = resource;
				break;
			}
		}

		const scheme = explicitScheme
			? JSON.parse(JSON.stringify(explicitScheme))
			: {
				resource_type: 'conceptscheme',
				code: null,
				prefLabel: {},
				altLabel: {},
				hiddenLabel: {},
				notation: {},
				definition: {},
				scopeNote: {},
				broader: [],
				narrower: [],
				related: [],
				memberOf: [],
				members: [],
				otherProperties: []
			};

		scheme.uri = String(data.base_uri || '').trim();

		const hasValues = function (valuesByLanguage) {
			return Object.values(valuesByLanguage || {}).some(
				values => values.some(
					value => String(value ?? '').trim() !== ''
				)
			);
		};

		if (!hasValues(scheme.prefLabel)) {
			scheme.prefLabel = {
				'': [String(data.title || data.base_uri || '')]
			};
		}

		const description = String(data.description || '').trim();

		if (!hasValues(scheme.definition) && description !== '') {
			scheme.definition = {
				'': [description]
			};
		}

		data.scheme = scheme;
		data.scheme_code = explicitScheme
			? String(explicitScheme.code)
			: null;

		if (explicitScheme) {
			data.resources[data.scheme_code] = scheme;
		}
	}


    /**
     * Renders a concept, collection or concept scheme.
     */
    function renderResourceDetail(code) {
        if (
            code === schemeViewerCode
            || getResource(code)?.resource_type === 'conceptscheme'
        ) {
            renderSchemeDetail();
            return;
        }

        const resource = getResource(code);

        if (!resource) {
            rightPanel.innerHTML =
                '<p>' + escapeHtml(tr('resource_not_found')) + '</p>';
            return;
        }

        selectedCode = code;

        const editorModal = document.getElementById(
            'vocabulary-resource-editor-modal'
        );

        const canEdit =
            data.permissions?.can_edit === true && editorModal !== null;

        let html = '';

        html += '<div class="d-flex justify-content-between align-items-start gap-3 mb-2">';
        html += '<h3 class="mb-0">' + escapeHtml(getBestLabel(code)) + '</h3>';

        if (canEdit) {
            html += '<button type="button"';
            html += ' class="btn btn-outline-primary btn-sm flex-shrink-0"';
            html += ' id="vocabulary-resource-edit-button"';
            html += ' data-bs-toggle="modal"';
            html += ' data-bs-target="#vocabulary-resource-editor-modal">';
            html += escapeHtml(tr('resource_editor_edit'));
            html += '</button>';
        }

        html += '</div>';

        html += '<p><strong>' + escapeHtml(tr('type')) + ':</strong> '
            + escapeHtml(resource.resource_type) + '</p>';

        html += renderResourceUri(resource);

        if (
            resource.resource_type === 'concept'
            || resource.resource_type === 'collection'
        ) {
            html += renderSchemeLink();
        }

        html += renderLabelSection(tr('preferred_labels'), resource.prefLabel);
        html += renderLabelSection(tr('alternative_labels'), resource.altLabel);
        html += renderLabelSection(tr('hidden_labels'), resource.hiddenLabel);
        html += renderLabelSection(tr('notation'), resource.notation);
        html += renderLabelSection(tr('definition'), resource.definition);
        html += renderLabelSection(tr('scope_note'), resource.scopeNote);

        if (resource.resource_type === 'collection') {
            html += renderRelationSection(
                tr('subgroups'),
                getCollectionSubgroups(code)
            );

            html += renderRelationSection(
                tr('group_concept_members'),
                getCollectionConceptMembers(code)
            );
        } else {
            html += renderRelationSection(
                tr('broader_concepts'),
                resource.broader || []
            );

            html += renderRelationSection(
                tr('narrower_concepts'),
                resource.narrower || []
            );

            html += renderRelationSection(
                tr('related_concepts'),
                resource.related || []
            );
        }

        html += renderRelationSection(
            tr('groups_belonging'),
            resource.memberOf || []
        );

        if (resource.resource_type === 'concept') {
            html += renderMappingSection(resource);
        }

        html += renderOtherPropertiesSection(resource);

        rightPanel.innerHTML = html;

        bindResourceLinks(rightPanel);
        bindResourceUriCopy(resource);

        if (canEdit) {
            const editButton = rightPanel.querySelector(
                '#vocabulary-resource-edit-button'
            );

            editButton.dataset.resourceCode = String(code);
            editButton.dataset.resourceLabel = getBestLabel(code);
        }

        const scrollContainer = rightContainer.querySelector('.card-body');

        if (scrollContainer) {
            scrollContainer.scrollTop = 0;
        }
    }


	/**
	 * Renders the scheme and enables editing of an explicit scheme row.
	 */
	function renderSchemeDetail() {
		const scheme = data.scheme;

		if (!scheme) {
			return;
		}

		selectedCode = schemeViewerCode;

		let title = '';

		for (const language of [
			currentLanguage,
			...(data.available_languages || []),
			...Object.keys(scheme.prefLabel || {})
		]) {
			const values = scheme.prefLabel?.[language] || [];

			title = values.find(
				value => String(value ?? '').trim() !== ''
			) || '';

			if (title !== '') {
				break;
			}
		}

		title = title || data.title || data.base_uri;

		const editorModal = document.getElementById(
			'vocabulary-resource-editor-modal'
		);

		const schemeCode = data.scheme_code;

		const canEdit =
			data.permissions?.can_edit === true
			&& editorModal !== null
			&& schemeCode !== null
			&& schemeCode !== undefined
			&& Object.prototype.hasOwnProperty.call(
				data.resources,
				schemeCode
			);

		let html = '';

		html += '<div class="d-flex justify-content-between';
		html += ' align-items-start gap-3 mb-2">';
		html += '<h3 class="mb-0">' + escapeHtml(title) + '</h3>';

		if (canEdit) {
			html += '<button type="button"';
			html += ' class="btn btn-outline-primary btn-sm flex-shrink-0"';
			html += ' id="vocabulary-resource-edit-button"';
			html += ' data-bs-toggle="modal"';
			html += ' data-bs-target="#vocabulary-resource-editor-modal">';
			html += escapeHtml(tr('resource_editor_edit'));
			html += '</button>';
		}

		html += '</div>';

		html += '<p><strong>' + escapeHtml(tr('type'));
		html += ':</strong> conceptscheme</p>';

		html += renderResourceUri(scheme);

		html += renderLabelSection(
			tr('preferred_labels'),
			scheme.prefLabel
		);

		html += renderLabelSection(
			tr('alternative_labels'),
			scheme.altLabel
		);

		html += renderLabelSection(
			tr('hidden_labels'),
			scheme.hiddenLabel
		);

		html += renderLabelSection(
			tr('notation'),
			scheme.notation
		);

		html += renderLabelSection(
			tr('definition'),
			scheme.definition
		);

		html += renderLabelSection(
			tr('scope_note'),
			scheme.scopeNote
		);

		html += renderMappingSection(scheme);
		html += renderOtherPropertiesSection(scheme);

		html += renderRelationSection(
			tr('viewer_top_concepts'),
			data.hierarchy_roots || []
		);

		rightPanel.innerHTML = html;

		bindResourceLinks(rightPanel);
		bindResourceUriCopy(scheme);

		if (canEdit) {
			const editButton = rightPanel.querySelector(
				'#vocabulary-resource-edit-button'
			);

			// Edit the stored row, not the viewer-only identifier.
			editButton.dataset.resourceCode = String(schemeCode);
			editButton.dataset.resourceLabel = String(title);
		}

		const scrollContainer = rightContainer.querySelector('.card-body');

		if (scrollContainer) {
			scrollContainer.scrollTop = 0;
		}
	}


	/**
	 * Renders an RDF IRI using a configured prefix when available.
	 *
	 * The link destination and tooltip retain the complete IRI.
	 * The longest matching namespace takes precedence.
	 */
	function renderOtherPropertyIri(value) {
		const iri = String(value ?? '');
		const namespaces = VOCABULARY_DATA.namespaces || {};

		let label = iri;
		let longestMatch = -1;

		for (const [prefix, namespace] of Object.entries(namespaces)) {
			if (
				typeof namespace === 'string' &&
				namespace !== '' &&
				iri.startsWith(namespace) &&
				namespace.length > longestMatch
			) {
				label = prefix + ':' + iri.slice(namespace.length);
				longestMatch = namespace.length;
			}
		}

		const escapedIri = escapeHtml(iri);
		const escapedLabel = escapeHtml(label);

		const linkable = /^(?:https?|ftps?|mailto|tel|urn|doi|did|tag):/i.test(iri);
		const containsControls = /[\u0000-\u0020\u007f]/.test(iri);

		if (!linkable || containsControls) {
			return '<span class="uri" title="' + escapedIri + '">' +
				escapedLabel +
				'</span>';
		}

		return '<a class="uri" href="' + escapedIri + '"' +
			' title="' + escapedIri + '"' +
			' target="_blank" rel="noopener noreferrer">' +
			escapedLabel +
			'</a>';
	}


	/**
	 * Renders an RDF object, including nested blank-node properties.
	 */
	function renderOtherPropertyObject(
		property,
		blankNodes = null,
		ancestors = new Set()
	) {
		const value = String(property.value ?? '');

		if (property.object_type === 'iri') {
			return renderOtherPropertyIri(value);
		}

		if (property.object_type === 'blank') {
			return renderOtherPropertyBlankNode(
				value,
				blankNodes ?? property.embedded_properties ?? {},
				ancestors
			);
		}

		let html = '<span class="voclab-rdf-literal">' +
			escapeHtml(value) +
			'</span>';

		const language = String(property.language ?? '');
		const datatype = String(property.datatype ?? '');

		if (language !== '') {
			html += '<small class="text-muted ms-2">@' +
				escapeHtml(language) +
				'</small>';
		}

		const implicitDatatypes = [
			'http://www.w3.org/2001/XMLSchema#string',
			'http://www.w3.org/1999/02/22-rdf-syntax-ns#langString'
		];

		if (
			datatype !== '' &&
			!implicitDatatypes.includes(datatype)
		) {
			html += '<small class="text-muted ms-2">^^' +
				renderOtherPropertyIri(datatype) +
				'</small>';
		}

		return html;
	}


	/**
	 * Renders a blank-node description without following cycles indefinitely.
	 */
	function renderOtherPropertyBlankNode(identifier, blankNodes, ancestors) {
		const escapedIdentifier = escapeHtml(identifier);

		if (ancestors.has(identifier)) {
			return '<span class="text-muted">' +
				escapeHtml(tr('rdf_blank_node_reference')) +
				' <code>' + escapedIdentifier + '</code></span>';
		}

		const properties = blankNodes[identifier] || [];

		if (!Array.isArray(properties) || properties.length === 0) {
			return '<code>' + escapedIdentifier + '</code>';
		}

		const nextAncestors = new Set(ancestors);
		nextAncestors.add(identifier);

		let html = '<div class="voclab-blank-node">';

		html += '<div class="small text-muted mb-2">';
		html += escapeHtml(tr('rdf_blank_node'));
		html += ' <code>' + escapedIdentifier + '</code>';
		html += '</div>';

		html += '<table class="table table-borderless table-sm mb-0 voclab-other-properties"';
		html += ' aria-label="' + escapeHtml(tr('rdf_blank_node')) + '">';
		html += '<tbody>';

		for (const property of properties) {
			html += '<tr>';

			html += '<th scope="row">';
			html += renderOtherPropertyIri(property.predicate);
			html += '</th>';

			html += '<td>';
			html += renderOtherPropertyObject(
				property,
				blankNodes,
				nextAncestors
			);
			html += '</td>';

			html += '</tr>';
		}

		html += '</tbody></table>';
		html += '</div>';

		return html;
	}


	/**
	 * Renders additional properties in their original order.
	 *
	 * Appearance is defined in the stylesheet.
	 */
	function renderOtherPropertiesSection(resource) {
		const properties = resource.otherProperties;

		if (!Array.isArray(properties) || properties.length === 0) {
			return '';
		}

		let html = '<div class="skos-mappings">';
		html += '<h4>' + escapeHtml(tr('other_properties')) + '</h4>';

		html += '<div class="table-responsive rounded">';
		html += '<table class="table table-borderless table-sm mb-0 voclab-other-properties">';

		html += '<thead><tr>';
		html += '<th scope="col">' + escapeHtml(tr('rdf_property')) + '</th>';
		html += '<th scope="col">' + escapeHtml(tr('rdf_value')) + '</th>';
		html += '</tr></thead><tbody>';

		for (const property of properties) {
			html += '<tr>';

			html += '<th scope="row">';
			html += renderOtherPropertyIri(property.predicate);
			html += '</th>';

			html += '<td>';
			html += renderOtherPropertyObject(property);
			html += '</td>';

			html += '</tr>';
		}

		html += '</tbody></table>';
		html += '</div></div>';

		return html;
	}



	/**
	 * Renders a multilingual label or note section for the selected resource.
	 */
	function renderLabelSection(title, labels) {
		let items = '';

		for (const language of Object.keys(labels || {})) {
			for (const value of labels[language] || []) {
				if (String(value ?? '').trim() === '') {
					continue;
				}

				items += '<li>'
					+ escapeHtml(value)
					+ ' ('
					+ escapeHtml(language || tr('without_language'))
					+ ')</li>';
			}
		}

		if (items === '') {
			return '';
		}

		return '<div class="detail-section">'
			+ '<h4>' + escapeHtml(title) + '</h4>'
			+ '<ul>' + items + '</ul>'
			+ '</div>';
	}


	/**
	 * Renders a section containing internal vocabulary relationships.
	 */
	function renderRelationSection(title, codes) {
		const validCodes = (codes || []).filter(
			code => getResource(code) != null
		);

		if (validCodes.length === 0) {
			return '';
		}

		const order = getResourceOrder();
		const sortedCodes = sortResourceCodes(validCodes, order);

		let html = '<div class="detail-section">';
		html += '<h4>' + escapeHtml(title) + '</h4>';
		html += '<ul>';

		for (const code of sortedCodes) {
			html += '<li>'
				+ resourceLink(code, order === 'notation')
				+ '</li>';
		}

		html += '</ul></div>';

		return html;
	}



	/**
	 * Renders SKOS mapping relationships for a concept.
	 *
	 * Empty mapping properties are omitted from the detail panel.
	 */
	function renderMappingSection(resource) {
		const mappingProperties = [
			['exactMatch', 'exact_match'],
			['closeMatch', 'close_match'],
			['broadMatch', 'broad_match'],
			['narrowMatch', 'narrow_match'],
			['relatedMatch', 'related_match']
		];

		let html = '';

		for (const [property, translationKey] of mappingProperties) {
			const values = resource[property] || [];

			if (!Array.isArray(values) || values.length === 0) {
				continue;
			}

			html += renderExternalLinkSection(
				tr(translationKey),
				values
			);
		}

		if (html === '') {
			return '';
		}

		return '<div class="skos-mappings">' +
			'<h4>' + escapeHtml(tr('skos_mappings')) + '</h4>' +
			html +
			'</div>';
	}	



	/**
	 * Renders a section containing external URI or mapping links.
	 */
	function renderExternalLinkSection(title, values) {
		const nonEmptyValues = (values || []).filter(
			value => String(value ?? '').trim() !== ''
		);

		if (nonEmptyValues.length === 0) {
			return '';
		}

		let html = '<div class="detail-section">';
		html += '<h4>' + escapeHtml(title) + '</h4>';
		html += '<ul>';

		for (const value of nonEmptyValues) {
			html += '<li>';

			if (isHttpUri(value)) {
				html += '<a href="' + escapeHtml(value) + '"';
				html += ' target="_blank" rel="noopener noreferrer">';
				html += escapeHtml(value);
				html += ' <span aria-hidden="true">↗</span>';
				html += '<span class="visually-hidden"> ';
				html += escapeHtml(tr('opens_new_window'));
				html += '</span></a>';
			} else {
				html += escapeHtml(value);
			}

			html += '</li>';
		}

		html += '</ul></div>';

		return html;
	}


	/**
	 * Checks whether a value is an HTTP or HTTPS URI.
	 */
	function isHttpUri(value) {
		return /^https?:\/\//i.test(value);
	}



	/**
	 * Updates the return destination of the interface language selector.
	 */
	function updateLanguageReturnUrl() {

		const returnUrl = window.location.pathname
			+ window.location.search;

		document.querySelectorAll(
			'.language-selector input[name="return_to"]'
		).forEach(function (input) {

			input.value = returnUrl;
		});
	}


	/**
	 * Selects a resource and updates the browser history.
	 */
	function selectResource(code) {

		if (!getResource(code)) {
			return;
		}

		code = String(code);

		const url = buildResourceUrl(code);

		const currentUrl = window.location.pathname
			+ window.location.search
			+ window.location.hash;

		if (url !== currentUrl) {

			window.history.pushState(
				{ voclabResourceCode: code },
				'',
				url
			);
		}

		updateLanguageReturnUrl();

		renderResourceDetail(code);
		focusRightPanel();
	}


	/**
	 * Synchronizes resource selection with browser history navigation.
	 */
	function bindResourceHistory() {

		window.history.replaceState(
			{ voclabResourceCode: selectedCode },
			'',
			window.location.href
		);

		window.addEventListener('popstate', function (event) {

			const code = event.state?.voclabResourceCode
				?? initialCode;

			if (code !== null && getResource(code)) {

				renderResourceDetail(String(code));

			} else {

				selectedCode = null;

				rightPanel.innerHTML =
					'<p>' + escapeHtml(tr('no_resources')) + '</p>';
			}

			updateLanguageReturnUrl();
		});
	}	



	/**
	 * Binds click behavior for internal resource links.
	 */
	function bindResourceLinks(container) {

		const links = container.querySelectorAll('.resource-link');

		links.forEach(function (link) {

			link.addEventListener('click', function (event) {

				// Preserve standard browser behavior for modified clicks.
				if (
					event.button !== 0
					|| event.ctrlKey
					|| event.metaKey
					|| event.shiftKey
					|| event.altKey
				) {
					return;
				}

				event.preventDefault();

				const code = this.getAttribute('data-code');

				selectResource(code);
			});
		});
	}



	/**
	 * Binds expand and collapse controls in the hierarchy navigation view.
	 */
	function bindHierarchyToggles(container) {
		const buttons = container.querySelectorAll('.tree-toggle');

		buttons.forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();

				const code = this.getAttribute('data-code');

				if (expandedHierarchyNodes[code] === true) {
					delete expandedHierarchyNodes[code];
				} else {
					expandedHierarchyNodes[code] = true;
				}

				renderHierarchy();
			});
		});
	}	



	/**
	 * Renders the list of resources matching the current search query.
	 */
	function renderSearchResults(results, query) {
		let html = '<div class="search-results">';
		html += '<h3>' + escapeHtml(tr('search_results')) + '</h3>';
		html += '<p>' + escapeHtml(tr('search_query')) + ': <strong>' + escapeHtml(query) + '</strong></p>';

		if (results.length === 0) {
			html += '<p>' + escapeHtml(tr('no_results')) + '</p>';
		} else {
			html += '<ul>';

			for (const code of results) {
				html += '<li>' + resourceLink(code) + '</li>';
			}

			html += '</ul>';
		}

		html += '</div>';

		rightPanel.innerHTML = html;
		bindResourceLinks(rightPanel);
		focusRightPanel();
	}


	/**
	 * Searches concepts and collections using the current query text.
	 */
	function searchResources(query) {
		const normalizedQuery = query.trim().toLowerCase();

		if (normalizedQuery === '') {
			return [];
		}

		const searchLanguageValue = searchLanguage.value;
		const results = [];

		for (const code of Object.keys(data.resources)) {
			const resource = data.resources[code];

			if (matchesResource(resource, normalizedQuery, searchLanguageValue)) {
				results.push(code);
			}
		}

		results.sort(function (a, b) {
			return getBestLabel(a).localeCompare(getBestLabel(b), currentLanguage);
		});

		return results;
	}



	/**
	 * Checks whether a resource matches a normalized search query.
	 */
	function matchesResource(resource, query, searchLanguageValue) {
		const fields = ['prefLabel', 'altLabel', 'hiddenLabel'];

		for (const field of fields) {
			const labels = resource[field] || {};

			if (searchLanguageValue === ALL_LANGUAGES) {
				for (const language of Object.keys(labels)) {
					const values = labels[language] || [];

					for (const value of values) {
						if (value.toLowerCase().includes(query)) {
							return true;
						}
					}
				}
			} else {
				const values = labels[searchLanguageValue] || [];

				for (const value of values) {
					if (value.toLowerCase().includes(query)) {
						return true;
					}
				}
			}
		}

		return false;
	}



	/**
	 * Binds the navigation tabs that switch between viewer modes.
	 */
	function bindTabs() {
		const buttons = document.querySelectorAll('.tab-button');

		buttons.forEach(function (button) {
			button.addEventListener('click', function (event) {
				const view = this.getAttribute('data-view');

				if (view === 'graph' || view === 'statistics') {
					event.preventDefault();
					return;
				}

				buttons.forEach(function (otherButton) {
					otherButton.classList.remove('active');
				});

				this.classList.add('active');
				currentView = view;

				renderLeftPanel();
			});
		});
	}



	/**
	 * Listens for resource selection events triggered by the graph visualization.
	 */
	function bindGraphSelectionEvent() {

		document.addEventListener('voclab:select-resource', function (event) {

			const code = event.detail?.code;

			if (code === null || code === undefined) {
				return;
			}

			if (!getResource(code)) {

				console.warn(
					'VocLab viewer: resource not found from graph',
					code
				);

				return;
			}

			selectResource(code);
		});
	}


	/**
	 * Binds the search input used to filter vocabulary resources.
	 */
	function bindSearch() {
		searchLanguage.addEventListener('change', function () {
			if (this.value !== ALL_LANGUAGES) {
				currentLanguage = this.value;
				expandedHierarchyNodes = {};

				renderLeftPanel();

				if (selectedCode) {
					renderResourceDetail(selectedCode);
				}
			}
		});

		searchButton.addEventListener('click', function () {
			const query = searchText.value;
			const results = searchResources(query);

			renderSearchResults(results, query);
		});

		clearSearchButton.addEventListener('click', function () {
			searchText.value = '';

			if (selectedCode) {
				renderResourceDetail(selectedCode);
				focusRightPanel();
			}
		});

		searchText.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				searchButton.click();
			}
		});
	}


	/**
	 * Initializes tooltips for navigation icons rendered by PHP.
	 */
	function initNavigationTooltips() {
		const navigation = document.querySelector(
			'.voclab-left .tabs'
		);

		const Tooltip = window.bootstrap?.Tooltip;

		if (!navigation || !Tooltip) {
			return;
		}

		navigation.querySelectorAll('.tab-button').forEach(
			function (button) {
				if (button.dataset.voclabTooltipReady === 'true') {
					return;
				}

				const label =
					button.getAttribute('aria-label')
					|| button.textContent.trim();

				if (!label) {
					return;
				}

				const tooltip = Tooltip.getOrCreateInstance(
					button,
					{
						title: label,
						container: 'body',
						placement: 'bottom',
						trigger: 'hover focus',
						html: false,
						delay: {
							show: 200,
							hide: 0
						}
					}
				);

				button.addEventListener('click', function () {
					tooltip.hide();
				});

				button.addEventListener(
					'keydown',
					function (event) {
						if (event.key === 'Escape') {
							tooltip.hide();
						}
					}
				);

				button.dataset.voclabTooltipReady = 'true';
			}
		);
	}


	/**
	 * Initializes the vocabulary viewer, binds the sort switch
	 * and renders the initial resource.
	 */
	function init() {

		renderLanguageOptions();
		bindTabs();
		initNavigationTooltips();

		const resourceOrder = document.getElementById('resource_order');

		resourceOrder?.addEventListener('change', function () {
			const scrollContainer = rightContainer.querySelector(
				'.card-body'
			);

			const previousScrollTop = scrollContainer?.scrollTop ?? 0;
			const previousScrollLeft = scrollContainer?.scrollLeft ?? 0;

			if (currentView === 'hierarchy') {
				renderHierarchy();
			} else if (currentView === 'groups') {
				renderGroups();
			}

			if (
				selectedCode
				&& !rightPanel.querySelector('.search-results')
			) {
				renderResourceDetail(selectedCode);
			}

			// Restore the position before the browser repaints the panel.
			if (scrollContainer) {
				scrollContainer.scrollTop = previousScrollTop;
				scrollContainer.scrollLeft = previousScrollLeft;
			}
		});

		bindSearch();
		bindGraphSelectionEvent();
		renderLeftPanel();

		if (selectedCode !== null) {

			renderResourceDetail(selectedCode);

		} else {

			rightPanel.innerHTML =
				'<p>' + escapeHtml(tr('no_resources')) + '</p>';
		}

		bindResourceHistory();
	}


    /**
     * Applies persisted vocabulary data and refreshes the viewer panels.
     *
     * Keeps the active view, language, sort order and expanded branches.
     */
    function applySavedResource(event) {
        const detail = event.detail;
        const model = detail?.model;
        const code = String(detail?.resourceCode ?? '');
        const originalCode = String(detail?.originalCode ?? '');

        if (
            !model
            || !model.resources
            || !Array.isArray(model.concepts)
            || !Array.isArray(model.collections)
            || !Array.isArray(model.hierarchy_roots)
            || !Object.prototype.hasOwnProperty.call(
                model.resources,
                code
            )
        ) {
            return;
        }

        const leftScrollContainer = leftPanel.closest('.card-body');
        const rightScrollContainer = rightContainer.querySelector(
            '.card-body'
        );

        const leftScrollTop = leftScrollContainer?.scrollTop ?? 0;
        const rightScrollTop = rightScrollContainer?.scrollTop ?? 0;

        // Retain expanded branches when a resource identifier changes.
        if (originalCode !== '' && originalCode !== code) {
            if (
                Object.prototype.hasOwnProperty.call(
                    expandedHierarchyNodes,
                    originalCode
                )
            ) {
                expandedHierarchyNodes[code] =
                    expandedHierarchyNodes[originalCode];

                delete expandedHierarchyNodes[originalCode];
            }

            const previousCollections = data.collections
                .map(String)
                .sort(function (a, b) {
                    return b.length - a.length;
                });

            const updatedGroupNodes = {};

            Object.entries(expandedGroupNodes).forEach(
                function ([key, value]) {
                    let updatedKey = key;

                    if (key === 'collection:' + originalCode) {
                        updatedKey = 'collection:' + code;
                    } else if (key.startsWith('concept:')) {
                        for (const collectionCode of previousCollections) {
                            const prefix =
                                'concept:' + collectionCode + ':';

                            if (!key.startsWith(prefix)) {
                                continue;
                            }

                            const conceptCode = key.slice(prefix.length);

                            if (!Object.prototype.hasOwnProperty.call(
                                data.resources,
                                conceptCode
                            )) {
                                continue;
                            }

                            const newCollectionCode =
                                collectionCode === originalCode
                                    ? code
                                    : collectionCode;

                            const newConceptCode =
                                conceptCode === originalCode
                                    ? code
                                    : conceptCode;

                            updatedKey =
                                'concept:' + newCollectionCode
                                + ':' + newConceptCode;

                            break;
                        }
                    }

                    updatedGroupNodes[updatedKey] = value;
                }
            );

            expandedGroupNodes = updatedGroupNodes;
        }

        // Preserve the shared object used by the viewer and reference picker.
        data.base_uri = model.base_uri;
        data.resources = model.resources;
        data.concepts = model.concepts;
        data.collections = model.collections;
        data.hierarchy_roots = model.hierarchy_roots;
        data.namespaces = model.namespaces || {};
        data.display_language = currentLanguage;

        refreshViewerScheme();

        selectedCode = code;
        routing.initial_code = code;

        // Replace the current history entry with the persisted identifier.
        window.history.replaceState(
            {
                ...(window.history.state || {}),
                voclabResourceCode: code
            },
            '',
            buildResourceUrl(code)
        );

        updateLanguageReturnUrl();

        // Other navigation modes will use the same updated model on opening.
        renderLeftPanel();
        renderResourceDetail(code);

        function restorePanelScroll() {
            if (leftScrollContainer) {
                leftScrollContainer.scrollTop = leftScrollTop;
            }

            if (rightScrollContainer) {
                rightScrollContainer.scrollTop = rightScrollTop;
            }
        }

        restorePanelScroll();

        detail.applied = true;

        // Notify views that maintain their own indexes or calculated data.
        document.dispatchEvent(new CustomEvent(
            'voclab:vocabulary-updated',
            {
                detail: {
                    resourceCode: code,
                    originalCode: originalCode
                }
            }
        ));

        const editorModal = document.getElementById(
            'vocabulary-resource-editor-modal'
        );

        editorModal?.addEventListener(
            'hidden.bs.modal',
            function () {
                rightContainer.focus({ preventScroll: true });

                requestAnimationFrame(restorePanelScroll);
            },
            { once: true }
        );
    }


    document.addEventListener(
        'voclab:resource-saved',
        applySavedResource
    );
	
	init();
})();