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
	let selectedCode = data.concepts.length > 0 ? data.concepts[0] : null;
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
		return data.resources[code] || null;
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
	 * Builds an internal link with an optional notation column.
	 */
	function resourceLink(code, showNotation = false) {
		const label = escapeHtml(getBestLabel(code));
		const escapedCode = escapeHtml(code);

		if (!showNotation) {
			return '<a href="#" class="resource-link" data-code="' + escapedCode + '">' + label + '</a>';
		}

		const notation = getPreferredNotation(code) ?? '';

		return '<a href="#" class="resource-link resource-link-with-notation" data-code="' + escapedCode + '">' +
			'<span class="resource-notation">' + escapeHtml(notation) + '</span>' +
			'<span class="resource-label">' + label + '</span>' +
			'</a>';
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

		const narrower = resource.narrower ? resource.narrower.slice() : [];
		const hasChildren = narrower.length > 0;
		const isExpanded = expandedHierarchyNodes[code] === true;
		const descendantCount = countDescendantConcepts(code, {});

		narrower.sort(function (a, b) {
			return getBestLabel(a).localeCompare(getBestLabel(b), currentLanguage);
		});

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

	return sortResourceCodes(roots, 'label');
}

function getCollectionSubgroups(code) {
	const resource = getResource(code);

	if (!resource || !resource.members) {
		return [];
	}

	const subgroups = resource.members.filter(function (memberCode) {
		const memberResource = getResource(memberCode);

		return memberResource && memberResource.resource_type === 'collection';
	});

	return sortResourceCodes(subgroups, 'label');
}

	function getCollectionConceptMembers(code) {
		const resource = getResource(code);

		if (!resource || !resource.members) {
			return [];
		}

		const concepts = resource.members.filter(function (memberCode) {
			const memberResource = getResource(memberCode);

			return memberResource && memberResource.resource_type === 'concept';
		});

		return sortResourceCodes(concepts, 'label');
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
	 * Renders a concept and its narrower concepts within one collection only.
	 */
	function renderGroupConceptNode(code, collectionCode, memberSet, visited) {
		const resource = getResource(code);

		if (!resource) {
			return '';
		}

		if (visited[code]) {
			return '<li>' + resourceLink(code) + ' <em>(cycle)</em></li>';
		}

		visited[code] = true;

		const narrower = sortResourceCodes(
			(resource.narrower || []).filter(function (childCode) {
				return memberSet.has(childCode);
			}),
			'label'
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

		html += '<span class="tree-label">' + resourceLink(code) + '</span>';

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
	 * Renders a collection with its subcollections and member concept hierarchy.
	 */
	function renderGroupNode(code, visited) {
		const resource = getResource(code);

		if (!resource) {
			return '';
		}

		if (visited[code]) {
			return '<li>' + resourceLink(code) + ' <em>(cycle)</em></li>';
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

		html += '<span class="tree-label">' + resourceLink(code) + '</span>';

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
	 * Renders the detail panel for the currently selected resource.
	 */
	function renderResourceDetail(code) {
		const resource = getResource(code);

		if (!resource) {
			rightPanel.innerHTML = '<p>' + escapeHtml(tr('resource_not_found')) + '</p>';
			return;
		}

		selectedCode = code;

		let html = '';
		html += '<h3>' + escapeHtml(getBestLabel(code)) + '</h3>';
		html += '<p><strong>' + escapeHtml(tr('type')) + ':</strong> ' + escapeHtml(resource.resource_type) + '</p>';
		html += '<p><strong>' + escapeHtml(tr('uri')) + ':</strong><br><span class="uri">' + escapeHtml(resource.uri) + '</span></p>';

		html += renderLabelSection(tr('preferred_labels'), resource.prefLabel);
		html += renderLabelSection(tr('alternative_labels'), resource.altLabel);
		html += renderLabelSection(tr('hidden_labels'), resource.hiddenLabel);
		html += renderLabelSection(tr('notation'), resource.notation);
		html += renderLabelSection(tr('definition'), resource.definition);
		html += renderLabelSection(tr('scope_note'), resource.scopeNote);

		if (resource.resource_type === 'collection') {
			html += renderRelationSection(tr('subgroups'), getCollectionSubgroups(code));
			html += renderRelationSection(tr('group_concept_members'), getCollectionConceptMembers(code));
		} else {
			html += renderRelationSection(tr('broader_concepts'), resource.broader || []);
			html += renderRelationSection(tr('narrower_concepts'), resource.narrower || []);
			html += renderRelationSection(tr('related_concepts'), resource.related || []);
			html += renderRelationSection(tr('groups_belonging'), resource.memberOf || []);
		}

		// Display external SKOS mappings after internal relationships.
		if (resource.resource_type === 'concept') {
			html += renderMappingSection(resource);
		}

		rightPanel.innerHTML = html;
		bindResourceLinks(rightPanel);

		// Reset the actual scrollable container.
		const scrollContainer = rightContainer.querySelector('.card-body');

		if (scrollContainer) {
			scrollContainer.scrollTop = 0;
		}
	}


	/**
	 * Renders a multilingual label or note section for the selected resource.
	 */
	function renderLabelSection(title, labels) {
		let total = 0;
		let html = '<div class="detail-section">';
		html += '<h4>' + escapeHtml(title) + '</h4>';

		if (!labels) {
			html += '<p><em>' + escapeHtml(tr('no_data')) + '</em></p></div>';
			return html;
		}

		html += '<ul>';

		for (const language of Object.keys(labels)) {
			for (const value of labels[language]) {
				total++;
				html += '<li>' + escapeHtml(value) + ' (' + escapeHtml(language || tr('without_language')) + ')</li>';
			}
		}

		html += '</ul>';

		if (total === 0) {
			html = '<div class="detail-section"><h4>' + escapeHtml(title) + '</h4><p><em>' + escapeHtml(tr('no_data')) + '</em></p>';
		}

		html += '</div>';

		return html;
	}


	/**
	 * Renders a section containing internal vocabulary relationships.
	 */
	function renderRelationSection(title, codes) {
		let html = '<div class="detail-section">';
		html += '<h4>' + escapeHtml(title) + '</h4>';

		if (!codes || codes.length === 0) {
			html += '<p><em>' + escapeHtml(tr('no_data')) + '</em></p></div>';
			return html;
		}

		const order = getResourceOrder();
		const sortedCodes = sortResourceCodes(codes, order);

		html += '<ul>';

		for (const code of sortedCodes) {
			html += '<li>' + resourceLink(code, order === 'notation') + '</li>';
		}

		html += '</ul>';
		html += '</div>';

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
		let html = '<div class="detail-section">';

		html += '<h4>' + escapeHtml(title) + '</h4>';

		if (!values || values.length === 0) {
			html += '<p><em>' + escapeHtml(tr('no_data')) + '</em></p>';
			html += '</div>';

			return html;
		}

		html += '<ul>';

		for (const value of values) {
			html += '<li>';

			if (isHttpUri(value)) {
				html += '<a href="' + escapeHtml(value) + '" target="_blank" rel="noopener noreferrer">';
				html += escapeHtml(value) + ' <span aria-hidden="true">↗</span>';
				html += '<span class="visually-hidden"> ' + escapeHtml(tr('opens_new_window')) + '</span>';
				html += '</a>';
			} else {
				html += escapeHtml(value);
			}

			html += '</li>';
		}

		html += '</ul>';
		html += '</div>';

		return html;
	}


	/**
	 * Checks whether a value is an HTTP or HTTPS URI.
	 */
	function isHttpUri(value) {
		return /^https?:\/\//i.test(value);
	}


	/**
	 * Binds click behavior for internal resource links.
	 */
	function bindResourceLinks(container) {
		const links = container.querySelectorAll('.resource-link');

		links.forEach(function (link) {
			link.addEventListener('click', function (event) {
				event.preventDefault();

				const code = this.getAttribute('data-code');

				renderResourceDetail(code);
				focusRightPanel();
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
			const code = event.detail && event.detail.code;

			if (!code) {
				return;
			}

			if (!getResource(code)) {
				console.warn('VocLab viewer: resource not found from graph', code);
				return;
			}

			selectedCode = code;
			renderResourceDetail(code);
			focusRightPanel();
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
	 * Initializes the vocabulary viewer and renders the initial resource.
	 */
	function init() {
		renderLanguageOptions();
		bindTabs();

		const resourceOrder = document.getElementById('resource_order');
		resourceOrder?.addEventListener('change', function () {
			if (currentView === 'hierarchy') {
				renderHierarchy();
			}

			if (selectedCode && !rightPanel.querySelector('.search-results')) {
				renderResourceDetail(selectedCode);
			}
		});

		bindSearch();
		bindGraphSelectionEvent();
		renderLeftPanel();

		if (selectedCode) {
			renderResourceDetail(selectedCode);
		} else if (data.collections.length > 0) {
			renderResourceDetail(data.collections[0]);
		} else {
			rightPanel.innerHTML = '<p>' + escapeHtml(tr('no_resources')) + '</p>';
		}
	}

	init();
})();