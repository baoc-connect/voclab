/**
 * Vocabulary graph visualization behavior.
 *
 * This script builds the interactive D3 graph used in the vocabulary detail
 * page. It normalizes vocabulary data, indexes concept relationships, renders
 * expandable hierarchy and related links, manages the Bootstrap graph modal,
 * supports zooming, dragging and expansion controls, and exports the current
 * graph as SVG.
 */

(function () {
	'use strict';

	let svg = null;
	let viewport = null;
	let linkLayer = null;
	let nodeLayer = null;
	let simulation = null;
	let tooltip = null;
	let graphModal = null;
	let singleClickTimer = null;

	let allConcepts = [];
	let conceptByCode = new Map();
	let collectionByCode = new Map();
	let collectionChildren = new Map();
	let collectionRoots = [];
	let conceptRoots = [];
	let graphMode = 'concepts';	let childrenByParent = new Map();
	let parentsByChild = new Map();
	let visibleCodes = new Set();
	let expandedCodes = new Set();

	let graphNodes = [];
	let graphLinks = [];


	/**
	 * Returns the vocabulary data object exposed by the page.
	 */	
	function getVocabularyData() {
		if (window.VOCABULARY_DATA) {
			return window.VOCABULARY_DATA;
		}

		if (typeof VOCABULARY_DATA !== 'undefined') {
			return VOCABULARY_DATA;
		}

		return null;
	}


	/**
	 * Returns translated interface strings exposed by the page for graph controls.
	 */	
	function getVocabularyI18n() {
		if (window.VOCABULARY_I18N) {
			return window.VOCABULARY_I18N;
		}

		if (typeof VOCABULARY_I18N !== 'undefined') {
			return VOCABULARY_I18N;
		}

		return {};
	}


	/**
	 * Resolves the language used to display graph labels.
	 */	
	function getInterfaceLanguage() {
		const data = getVocabularyData();

		if (data && data.display_language) {
			return String(data.display_language).toLowerCase().replace('_', '-').split('-')[0];
		}

		if (data && data.current_language) {
			return String(data.current_language).toLowerCase().replace('_', '-').split('-')[0];
		}

		const htmlLang = document.documentElement.getAttribute('lang');

		if (htmlLang) {
			return htmlLang.toLowerCase().replace('_', '-').split('-')[0];
		}

		return 'en';
	}


	/**
	 * Normalizes a language code for internal language matching.
	 */	
	function normalizeLanguageCode(language) {
		return String(language || '')
			.trim()
			.toLowerCase()
			.replace('_', '-');
	}


	/**
	 * Finds a regional language key matching a base language code.
	 */	
	function findRegionalLanguageMatch(keys, language) {
		const normalizedLanguage = normalizeLanguageCode(language);

		if (normalizedLanguage === '') {
			return '';
		}

		for (let i = 0; i < keys.length; i++) {
			const key = normalizeLanguageCode(keys[i]);

			if (key.startsWith(normalizedLanguage + '-')) {
				return keys[i];
			}
		}

		return '';
	}


	/**
	 * Normalizes the vocabulary data structure into a flat resource array.
	 */	
	function normalizeResources() {
		const data = getVocabularyData();

		if (!data) {
			return [];
		}

		if (Array.isArray(data.resources)) {
			return data.resources;
		}

		if (data.resources && typeof data.resources === 'object') {
			return Object.values(data.resources);
		}

		let resources = [];

		[
			'concepts',
			'collections',
			'schemes',
			'conceptSchemes',
			'concept_schemes'
		].forEach(function (key) {
			const value = data[key];

			if (Array.isArray(value)) {
				resources = resources.concat(value);
			} else if (value && typeof value === 'object') {
				resources = resources.concat(Object.values(value));
			}
		});

		return resources;
	}


	/**
	 * Extracts the stable resource code used as graph node identifier.
	 */	
	function getResourceCode(resource) {
		if (!resource) {
			return '';
		}

		return String(
			resource.code ||
			resource.id ||
			resource.notation ||
			resource.uri ||
			''
		);
	}

	/**
	 * Extracts and normalizes the resource type.
	 */	
	function getResourceType(resource) {
		if (!resource) {
			return '';
		}

		return String(
			resource.resource_type ||
			resource.resourceType ||
			resource.type ||
			''
		).toLowerCase();
	}


	/**
	 * Checks whether a resource should be treated as a SKOS concept.
	 */	
	function isConcept(resource) {
		const type = getResourceType(resource);

		return type === '' ||
			type === 'concept' ||
			type === 'skos:concept' ||
			type === 'http://www.w3.org/2004/02/skos/core#concept';
	}


	/**
	 * Extracts a readable literal value from strings, arrays or objects.
	 */	
	function getLiteralValue(value) {
		if (Array.isArray(value)) {
			return value.length > 0 ? getLiteralValue(value[0]) : '';
		}

		if (value && typeof value === 'object') {
			if (value.value) {
				return String(value.value);
			}

			if (value.label) {
				return String(value.label);
			}

			const values = Object.values(value);

			if (values.length > 0) {
				return getLiteralValue(values[0]);
			}
		}

		return value ? String(value) : '';
	}


	/**
	 * Returns the best preferred label for a resource in the current language.
	 */	
	function getPreferredLabel(resource) {
		const labels =
			resource.prefLabel ||
			resource.pref_label ||
			resource.prefLabels ||
			resource.labels ||
			{};

		const language = normalizeLanguageCode(getInterfaceLanguage());
		const keys = Object.keys(labels);

		if (labels[language]) {
			return getLiteralValue(labels[language]);
		}

		const regionalMatch = findRegionalLanguageMatch(keys, language);

		if (regionalMatch !== '') {
			return getLiteralValue(labels[regionalMatch]);
		}

		if (language !== 'en' && labels.en) {
			return getLiteralValue(labels.en);
		}

		const englishRegionalMatch = findRegionalLanguageMatch(keys, 'en');

		if (englishRegionalMatch !== '') {
			return getLiteralValue(labels[englishRegionalMatch]);
		}

		if (keys.length > 0) {
			return getLiteralValue(labels[keys[0]]);
		}

		return getResourceCode(resource);
	}


	/**
	 * Extracts a resource code from a relationship value.
	 */	
	function extractCodeFromRelationValue(value) {
		if (!value) {
			return '';
		}

		if (typeof value === 'string') {
			return value.trim();
		}

		if (typeof value === 'number') {
			return String(value);
		}

		if (typeof value === 'object') {
			return String(
				value.code ||
				value.id ||
				value.notation ||
				value.uri ||
				value.value ||
				''
			).trim();
		}

		return '';
	}


	/**
	 * Normalizes relationship values into a clean list of resource codes.
	 */	
	function normalizeRelationValues(value) {
		if (!value) {
			return [];
		}

		if (Array.isArray(value)) {
			return value
				.map(extractCodeFromRelationValue)
				.filter(Boolean);
		}

		if (typeof value === 'string') {
			return window.VocLabMultivalue.split(value);
		}

		if (typeof value === 'object') {
			return Object.values(value)
				.flat()
				.map(extractCodeFromRelationValue)
				.filter(Boolean);
		}

		return [];
	}


	/**
	 * Returns the broader concept codes associated with a resource.
	 */	
	function getBroaderValues(resource) {
		return normalizeRelationValues(
			resource.broader ||
			resource.broaderConcepts ||
			resource.broader_concepts
		);
	}


	/**
	 * Returns the broader concept codes associated with a resource.
	 */	
	function getNarrowerValues(resource) {
		return normalizeRelationValues(
			resource.narrower ||
			resource.narrowerConcepts ||
			resource.narrower_concepts
		);
	}


	/**
	 * Returns the related concept codes associated with a resource.
	 */	
	function getRelatedValues(resource) {
		return normalizeRelationValues(
			resource.related ||
			resource.relatedConcepts ||
			resource.related_concepts
		);
	}


	/**
	 * Creates or returns the tooltip element used by graph nodes.
	 */	
	function ensureTooltip() {
		if (tooltip) {
			return tooltip;
		}

		tooltip = document.createElement('div');
		tooltip.className = 'voclab-graph-tooltip';
		tooltip.hidden = true;
		document.body.appendChild(tooltip);

		return tooltip;
	}


	/**
	 * Displays the graph tooltip near the pointer position.
	 */	
	function showTooltip(label, x, y) {
		const element = ensureTooltip();

		element.textContent = label;
		element.style.left = (x + 12) + 'px';
		element.style.top = (y + 12) + 'px';
		element.hidden = false;
	}


	/**
	 * Hides the graph tooltip.
	 */	
	function hideTooltip() {
		if (tooltip) {
			tooltip.hidden = true;
		}
	}


	/**
	 * Selects a resource in the existing vocabulary viewer.
	 */	
	function openResourceInExistingViewer(code) {
		if (!code) {
			return;
		}

		document.dispatchEvent(new CustomEvent('voclab:select-resource', {
			detail: {
				code: code
			}
		}));
	}


	/**
	 * Closes the graph modal when Bootstrap is available.
	 */	
	function closeGraphModal() {
		const modalElement = document.getElementById('vocabulary-graph-modal');

		if (!modalElement) {
			return;
		}

		if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
			return;
		}

		const modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);
		modalInstance.hide();
	}


	/**
	 * Opens a resource in the viewer and closes the graph modal.
	 */	
	function openResourceAndCloseModal(code) {
		if (!code) {
			return;
		}

		openResourceInExistingViewer(code);
		closeGraphModal();
	}


	/**
	 * Marks the graph view button as the active view control.
	 */	
	function activateGraphButton() {
		document.querySelectorAll('.tab-button').forEach(function (button) {
			button.classList.toggle('active', button.dataset.view === 'graph');
		});
	}


	/**
	 * Builds a unique identifier for a directed graph edge.
	 */
	function makeEdgeId(prefix, source, target) {
		return prefix + ':' + source + '>' + target;
	}


	/**
	 * Builds a stable identifier for an undirected graph edge.
	 */	
	function makeUndirectedEdgeId(prefix, source, target) {
		const sorted = [source, target].sort();

		return prefix + ':' + sorted[0] + '-' + sorted[1];
	}


	/**
	 * Adds a child concept to a parent without duplicating the relationship.
	 */	
	function addUniqueChild(parentCode, childCode) {
		if (!childrenByParent.has(parentCode)) {
			childrenByParent.set(parentCode, []);
		}

		if (!childrenByParent.get(parentCode).includes(childCode)) {
			childrenByParent.get(parentCode).push(childCode);
		}
	}


	/**
	 * Adds a parent concept to a child without duplicating the relationship.
	 */
	function addUniqueParent(childCode, parentCode) {
		if (!parentsByChild.has(childCode)) {
			parentsByChild.set(childCode, []);
		}

		if (!parentsByChild.get(childCode).includes(parentCode)) {
			parentsByChild.get(childCode).push(parentCode);
		}
	}


	/**
	 * Builds concept indexes and parent-child maps from the vocabulary data.
	 */
	function buildGraphIndexes() {
		allConcepts = normalizeResources().filter(isConcept);
		conceptByCode = new Map();
		childrenByParent = new Map();
		parentsByChild = new Map();
		visibleCodes = new Set();
		expandedCodes = new Set();

		allConcepts.forEach(function (resource) {
			const code = getResourceCode(resource);

			if (!code) {
				return;
			}

			conceptByCode.set(code, resource);
			childrenByParent.set(code, []);
			parentsByChild.set(code, []);
		});

		allConcepts.forEach(function (resource) {
			const childCode = getResourceCode(resource);

			if (!childCode || !conceptByCode.has(childCode)) {
				return;
			}

			getBroaderValues(resource).forEach(function (parentCode) {
				if (!conceptByCode.has(parentCode)) {
					return;
				}

				addUniqueChild(parentCode, childCode);
				addUniqueParent(childCode, parentCode);
			});

			getNarrowerValues(resource).forEach(function (childFromNarrower) {
				if (!conceptByCode.has(childFromNarrower)) {
					return;
				}

				addUniqueChild(childCode, childFromNarrower);
				addUniqueParent(childFromNarrower, childCode);
			});
		});

		conceptRoots = Array.from(conceptByCode.keys()).filter(function (code) {
			return (parentsByChild.get(code) || []).length === 0;
		});

		if (conceptRoots.length === 0) {
			conceptRoots = Array.from(conceptByCode.keys()).slice(0, 1);
		}

		buildCollectionIndexes();

		visibleCodes = new Set(getInitialCodes());
	}



	/**
	 * Builds collection navigation from the same direct members
	 * as the group view.
	 */
	function buildCollectionIndexes() {

		collectionByCode = new Map();
		collectionChildren = new Map();

		const nested = new Set();

		normalizeResources().forEach(function (resource) {

			if (getResourceType(resource) === 'collection') {

				const code = getResourceCode(resource);

				if (code) {
					collectionByCode.set(code, resource);
				}
			}
		});

		collectionByCode.forEach(function (resource, code) {

			const members = Array.from(
				new Set(normalizeRelationValues(resource.members))
			);

			const subcollections = members.filter(function (member) {
				return collectionByCode.has(member);
			});

			subcollections.forEach(function (member) {
				nested.add(member);
			});

			const concepts = members.filter(function (member) {
				return conceptByCode.has(member);
			});

			const memberSet = new Set(concepts);

			const roots = concepts.filter(function (member) {

				return !(parentsByChild.get(member) || []).some(
					function (parent) {
						return memberSet.has(parent);
					}
				);
			});

			// Keep collection members accessible even in a cyclic hierarchy.
			const reached = new Set();

			function visitMembers(seed) {

				const stack = [seed];

				while (stack.length) {

					const current = stack.pop();

					if (reached.has(current)) {
						continue;
					}

					reached.add(current);

					(childrenByParent.get(current) || []).forEach(
						function (child) {

							if (memberSet.has(child)) {
								stack.push(child);
							}
						}
					);
				}
			}

			roots.forEach(visitMembers);

			concepts.forEach(function (member) {

				if (!reached.has(member)) {
					roots.push(member);
					visitMembers(member);
				}
			});

			collectionChildren.set(
				code,
				subcollections.concat(roots)
			);
		});

		collectionRoots = Array.from(
			collectionByCode.keys()
		).filter(function (code) {

			return !nested.has(code);
		});

		// Give otherwise unreachable cyclic collections an entry point.
		const reached = new Set();

		function visitCollections(seed) {

			const stack = [seed];

			while (stack.length) {

				const code = stack.pop();

				if (reached.has(code)) {
					continue;
				}

				reached.add(code);

				(collectionChildren.get(code) || []).forEach(
					function (child) {

						if (collectionByCode.has(child)) {
							stack.push(child);
						}
					}
				);
			}
		}

		collectionRoots.forEach(visitCollections);

		collectionByCode.forEach(function (resource, code) {

			if (!reached.has(code)) {

				collectionRoots.push(code);

				visitCollections(code);
			}
		});
	}


	/**
	 * Returns the initial graph nodes for the active navigation mode.
	 */
	function getInitialCodes() {

		return graphMode === 'collections'
			? collectionRoots
			: conceptRoots;
	}


	/**
	 * Returns the expandable children of a concept or collection.
	 */
	function getNavigationChildren(code) {

		if (
			graphMode === 'collections' &&
			collectionByCode.has(code)
		) {

			return collectionChildren.get(code) || [];
		}

		return childrenByParent.get(code) || [];
	}


	/**
	 * Collects nodes reachable through branches that remain expanded.
	 */
	function getReachableCodes() {

		const reached = new Set();

		const stack = getInitialCodes().slice();

		while (stack.length) {

			const code = stack.pop();

			if (reached.has(code)) {
				continue;
			}

			reached.add(code);

			if (expandedCodes.has(code)) {

				getNavigationChildren(code).forEach(function (child) {

					stack.push(child);
				});
			}
		}

		return reached;
	}




	/**
	 * Checks whether a resource has expandable children.
	 */
	function hasChildren(code) {

		return getNavigationChildren(code).length > 0;
	}


	/**
	 * Returns the visual radius for a graph node.
	 */
	function getNodeRadius(code) {
		return hasChildren(code) ? 18 : 12;
	}


	/**
	 * Returns the CSS class assigned to a graph node.
	 */	
	function getNodeClass(code) {

		if (collectionByCode.has(code)) {

			return 'voclab-d3-node voclab-d3-node-collection';
		}		

		const parents = parentsByChild.get(code) || [];

		if (parents.length === 0) {
			return 'voclab-d3-node voclab-d3-node-root';
		}

		if (hasChildren(code)) {
			return 'voclab-d3-node voclab-d3-node-has-children';
		}

		return 'voclab-d3-node voclab-d3-node-leaf';
	}


	/**
	 * Creates the graph node object for a concept code.
	 */	
	function createNode(code) {
		const resource =
			conceptByCode.get(code) ||
			collectionByCode.get(code);

		return {
			id: code,
			code: code,
			label: resource ? getPreferredLabel(resource) : code,
			radius: getNodeRadius(code)
		};
	}


	/**
	 * Finds the current graph node object for a concept code.
	 */	
	function getNodeObject(code) {
		return graphNodes.find(function (node) {
			return node.code === code;
		});
	}

	
	/**
	 * Checks whether a concept code already exists in the visible node list.
	 */	
	function visibleNodeExists(code) {
		return graphNodes.some(function (node) {
			return node.code === code;
		});
	}


	/**
	 * Adds a concept to the visible graph node list.
	 */
	function addVisibleNode(code, x, y) {
		if (
			(
				!conceptByCode.has(code) &&
				!collectionByCode.has(code)
			) ||
			visibleNodeExists(code)
		) {
			return;
		}

		const node = createNode(code);

		if (typeof x === 'number' && typeof y === 'number') {
			node.x = x;
			node.y = y;
		}

		graphNodes.push(node);
	}




	/**
	 * Builds the graph links between currently visible nodes.
	 */
	function buildVisibleLinks() {
		const links = [];
		const edgeSet = new Set();

		visibleCodes.forEach(function (parentCode) {
			const children = childrenByParent.get(parentCode) || [];

			children.forEach(function (childCode) {
				if (!visibleCodes.has(childCode)) {
					return;
				}

				const id = makeEdgeId('broader', parentCode, childCode);

				if (edgeSet.has(id)) {
					return;
				}

				edgeSet.add(id);

				links.push({
					id: id,
					source: parentCode,
					target: childCode,
					relationType: 'broader'
				});
			});
		});

		visibleCodes.forEach(function (sourceCode) {
			const resource = conceptByCode.get(sourceCode);

			if (!resource) {
				return;
			}

			getRelatedValues(resource).forEach(function (targetCode) {
				if (!visibleCodes.has(targetCode)) {
					return;
				}

				const id = makeUndirectedEdgeId('related', sourceCode, targetCode);

				if (edgeSet.has(id)) {
					return;
				}

				edgeSet.add(id);

				links.push({
					id: id,
					source: sourceCode,
					target: targetCode,
					relationType: 'related'
				});
			});
		});

		graphLinks = links;

		// Add collection membership relationships.
		if (graphMode === 'collections') {

			visibleCodes.forEach(function (sourceCode) {

				const collection = collectionByCode.get(sourceCode);

				if (!collection) {
					return;
				}

				normalizeRelationValues(collection.members).forEach(
					function (targetCode) {

						if (
							!visibleCodes.has(targetCode) ||
							sourceCode === targetCode
						) {
							return;
						}

						const id = makeEdgeId(
							'member',
							sourceCode,
							targetCode
						);

						if (edgeSet.has(id)) {
							return;
						}

						edgeSet.add(id);

						links.push({
							id: id,
							source: sourceCode,
							target: targetCode,
							relationType: 'member'
						});
					}
				);
			});
		}		


	}


	/**
	 * Resets the graph to its initial set of visible root concepts.
	 */
	function resetVisibleGraph() {
		graphNodes = [];
		graphLinks = [];

		visibleCodes.forEach(function (code) {
			addVisibleNode(code);
		});

		buildVisibleLinks();
	}


	/**
	 * Calculates a link endpoint shortened by the node radius.
	 */
	function getShortenedLinkEnd(link) {
		const source = link.source;
		const target = link.target;

		const dx = target.x - source.x;
		const dy = target.y - source.y;
		const distance = Math.sqrt((dx * dx) + (dy * dy));

		if (distance === 0) {
			return {
				x1: source.x,
				y1: source.y,
				x2: target.x,
				y2: target.y
			};
		}

		const targetRadius = target.radius || 12;
		const arrowPadding = link.relationType === 'broader' ? 8 : 0;
		const shorten = targetRadius + arrowPadding;

		return {
			x1: source.x,
			y1: source.y,
			x2: target.x - (dx / distance) * shorten,
			y2: target.y - (dy / distance) * shorten
		};
	}


	/**
	 * Updates D3 node and link selections after graph data changes.
	 */
	function updateGraphSelections() {
		if (!linkLayer || !nodeLayer) {
			return;
		}

		const links = linkLayer
			.selectAll('line')
			.data(graphLinks, function (link) {
				return link.id;
			});

		links.exit().interrupt().remove();

		links.enter()
			.append('line')
			.attr('class', function (link) {

				if (link.relationType === 'broader') {

					return 'voclab-d3-link voclab-d3-link-hierarchy';
				}

				if (link.relationType === 'member') {

					return 'voclab-d3-link voclab-d3-link-member';
				}

				return 'voclab-d3-link voclab-d3-link-related';
			})
			.attr('marker-end', function (link) {
				if (link.relationType === 'broader') {
					return 'url(#voclab-d3-arrow-hierarchy)';
				}

				return null;
			})
			.style('opacity', 0)
			.transition()
			.duration(200)
			.style('opacity', 1);

		const nodes = nodeLayer
			.selectAll('g')
			.data(graphNodes, function (node) {
				return node.code;
			});

		nodes.exit().interrupt().remove();

		const enteredNodes = nodes.enter()
			.append('g')
			.attr('class', function (node) {
				return getNodeClass(node.code);
			})
			.style('opacity', 0)
			.call(
				d3.drag()
					.on('start', onDragStart)
					.on('drag', onDragged)
					.on('end', onDragEnd)
			);

		enteredNodes.append('circle')
			.attr('r', 0)
			.on('mouseenter', function (event, node) {
				showTooltip(node.label, event.clientX, event.clientY);
			})
			.on('mousemove', function (event, node) {
				showTooltip(node.label, event.clientX, event.clientY);
			})
			.on('mouseleave', function () {
				hideTooltip();
			})
			.on('click', function (event) {
				event.stopPropagation();
			})
			.on('dblclick', function (event, node) {
				event.stopPropagation();

				if (singleClickTimer) {
					window.clearTimeout(singleClickTimer);
					singleClickTimer = null;
				}

				toggleNodeExpansion(node.code);
			})
			.transition()
			.duration(220)
			.attr('r', function (node) {
				return node.radius;
			});

		enteredNodes.append('text')
			.attr('class', 'voclab-d3-label voclab-d3-label-link')
			.attr('x', function (node) {
				return node.radius + 6;
			})
			.attr('y', 4)
			.text(function (node) {
				return node.label;
			})
			.on('mouseenter', function (event, node) {
				showTooltip(node.label, event.clientX, event.clientY);
			})
			.on('mousemove', function (event, node) {
				showTooltip(node.label, event.clientX, event.clientY);
			})
			.on('mouseleave', function () {
				hideTooltip();
			})
			.on('click', function (event) {
				event.stopPropagation();
			})
			.on('dblclick', function (event, node) {
				event.stopPropagation();

				if (singleClickTimer) {
					window.clearTimeout(singleClickTimer);
					singleClickTimer = null;
				}

				openResourceAndCloseModal(node.code);
			});

		enteredNodes
			.on('click', function (event) {
				event.stopPropagation();
			})
			.transition()
			.duration(220)
			.style('opacity', 1);

		nodes.merge(enteredNodes)
			.attr('class', function (node) {
				return getNodeClass(node.code);
			});

		if (simulation) {
			simulation.nodes(graphNodes);
			simulation.force('link').links(graphLinks);
			simulation.alpha(0.95).restart();
		}
	}


	/**
	 * Updates SVG positions during each force simulation tick.
	 */
	function ticked() {
		if (!linkLayer || !nodeLayer) {
			return;
		}

		linkLayer.selectAll('line')
			.attr('x1', function (link) {
				const point = getShortenedLinkEnd(link);

				return point.x1;
			})
			.attr('y1', function (link) {
				const point = getShortenedLinkEnd(link);

				return point.y1;
			})
			.attr('x2', function (link) {
				const point = getShortenedLinkEnd(link);

				return point.x2;
			})
			.attr('y2', function (link) {
				const point = getShortenedLinkEnd(link);

				return point.y2;
			});

		nodeLayer.selectAll('g')
			.attr('transform', function (node) {
				return 'translate(' + node.x + ',' + node.y + ')';
			});
	}


	/**
	 * Expands a concept node by making its children visible.
	 */
	function expandNode(code) {
		if (!hasChildren(code)) {
			return;
		}

		const parentNode = getNodeObject(code);
		const parentX = parentNode && typeof parentNode.x === 'number' ? parentNode.x : 0;
		const parentY = parentNode && typeof parentNode.y === 'number' ? parentNode.y : 0;
		const children = getNavigationChildren(code);
		const newChildren = [];

		children.forEach(function (childCode) {
			if (!visibleCodes.has(childCode)) {
				visibleCodes.add(childCode);
				newChildren.push(childCode);
			}
		});

		const total = Math.max(newChildren.length, 1);

		newChildren.forEach(function (childCode, index) {
			const angle = (2 * Math.PI * index) / total;
			const radius = 110;

			addVisibleNode(
				childCode,
				parentX + Math.cos(angle) * radius,
				parentY + Math.sin(angle) * radius
			);
		});

		expandedCodes.add(code);
		buildVisibleLinks();
		updateGraphSelections();
	}


	/**
	 * Collapses a node while retaining descendants reachable
	 * through other branches.
	 */
	function collapseNode(code) {

		expandedCodes.delete(code);

		visibleCodes = getReachableCodes();

		expandedCodes = new Set(
			Array.from(expandedCodes).filter(function (item) {

				return visibleCodes.has(item);
			})
		);

		graphNodes = graphNodes.filter(function (node) {

			return visibleCodes.has(node.code);
		});

		buildVisibleLinks();

		updateGraphSelections();
	}


	/**
	 * Toggles expansion or collapse for a concept node.
	 */
	function toggleNodeExpansion(code) {
		if (!hasChildren(code)) {
			return;
		}

		if (expandedCodes.has(code)) {
			collapseNode(code);
		} else {
			expandNode(code);
		}
	}


	/**
	 * Expands all nodes accessible in the current navigation mode.
	 */
	function expandAllGraph() {

		if (!svg) {
			return;
		}

		if (graphMode === 'concepts') {

			visibleCodes = new Set(conceptByCode.keys());

		} else {

			const reached = new Set();

			const stack = getInitialCodes().slice();

			while (stack.length) {

				const code = stack.pop();

				if (reached.has(code)) {
					continue;
				}

				reached.add(code);

				getNavigationChildren(code).forEach(
					function (child) {

						stack.push(child);
					}
				);
			}

			visibleCodes = reached;
		}

		expandedCodes = new Set(
			Array.from(visibleCodes).filter(hasChildren)
		);

		const previous = new Map(
			graphNodes.map(function (node) {

				return [node.code, node];
			})
		);

		graphNodes = Array.from(
			visibleCodes,
			function (code) {

				return previous.get(code) || createNode(code);
			}
		);

		buildVisibleLinks();

		updateGraphSelections();
	}


	/**
	 * Collapses the graph back to its initial root-level view.
	 */
	function collapseAllGraph() {

		if (!svg) {
			return;
		}

		visibleCodes = new Set(getInitialCodes());

		expandedCodes = new Set();

		const previous = new Map(
			graphNodes.map(function (node) {

				return [node.code, node];
			})
		);

		graphNodes = Array.from(
			visibleCodes,
			function (code) {

				return previous.get(code) || createNode(code);
			}
		);

		buildVisibleLinks();

		updateGraphSelections();
	}


	/**
	 * Starts node dragging and fixes the node position.
	 */
	function onDragStart(event, node) {
		if (!event.active && simulation) {
			simulation.alphaTarget(0.25).restart();
		}

		node.fx = node.x;
		node.fy = node.y;
	}


	/**
	 * Updates a node position while it is being dragged.
	 */
	function onDragged(event, node) {
		node.fx = event.x;
		node.fy = event.y;
	}


	/**
	 * Ends node dragging and releases the node position.
	 */
	function onDragEnd(event, node) {
		if (!event.active && simulation) {
			simulation.alphaTarget(0);
		}

		node.fx = null;
		node.fy = null;
	}


	/**
	 * Creates the SVG structure, zoom behavior and graph layers.
	 */
	function createSvg(container) {
		const width = container.clientWidth || 900;
		const height = container.clientHeight || 600;

		svg = d3.select(container)
			.append('svg')
			.attr('id', 'vocabulary-graph-svg')
			.attr('class', 'voclab-d3-graph-svg')
			.attr('width', '100%')
			.attr('height', '100%')
			.attr('viewBox', [0, 0, width, height].join(' '));

		const defs = svg.append('defs');

		defs.append('marker')
			.attr('id', 'voclab-d3-arrow-hierarchy')
			.attr('viewBox', '0 -5 10 10')
			.attr('refX', 10)
			.attr('refY', 0)
			.attr('markerWidth', 6)
			.attr('markerHeight', 6)
			.attr('orient', 'auto')
			.append('path')
			.attr('d', 'M0,-5L10,0L0,5')
			.attr('class', 'voclab-d3-arrow-hierarchy');

		viewport = svg.append('g')
			.attr('class', 'voclab-d3-viewport');

		linkLayer = viewport.append('g')
			.attr('class', 'voclab-d3-links');

		nodeLayer = viewport.append('g')
			.attr('class', 'voclab-d3-nodes');

		svg.call(
			d3.zoom()
				.scaleExtent([0.15, 4])
				.on('zoom', function (event) {
					viewport.attr('transform', event.transform);
				})
		);
	}


	/**
	 * Creates the D3 force simulation used to position graph nodes.
	 */
	function createSimulation(container) {
		const width = container.clientWidth || 900;
		const height = container.clientHeight || 600;

		simulation = d3.forceSimulation(graphNodes)
			.force(
				'link',
				d3.forceLink(graphLinks)
					.id(function (node) {
						return node.code;
					})
					.distance(function (link) {

						if (link.relationType === 'member') {
							return 145;
						}

						if (link.relationType === 'broader') {
							return 130;
						}

						return 180;
					})
					.strength(function (link) {

						if (link.relationType === 'member') {
							return 0.65;
						}

						if (link.relationType === 'broader') {
							return 0.75;
						}

						return 0.18;
					})
			)
			.force(
				'charge',
				d3.forceManyBody()
					.strength(function (node) {
						if (hasChildren(node.code)) {
							return -720;
						}

						return -420;
					})
			)
			.force(
				'collision',
				d3.forceCollide()
					.radius(function (node) {
						return node.radius + 34;
					})
					.strength(0.9)
			)
			.force('x', d3.forceX(width / 2).strength(0.035))
			.force('y', d3.forceY(height / 2).strength(0.035))
			.alpha(1)
			.alphaDecay(0.025)
			.velocityDecay(0.32)
			.on('tick', ticked);
	}


	/**
	 * Initializes graph data, SVG rendering and force simulation.
	 */
	function buildGraph(container) {
		if (typeof d3 === 'undefined') {
			container.innerHTML = '<div class="alert alert-warning mb-0">D3 is not available.</div>';
			console.error('VocLab graph: d3 is not available.');
			return;
		}

		buildGraphIndexes();
		resetVisibleGraph();
		createSvg(container);
		createSimulation(container);
		updateGraphSelections();
	}


	/**
	 * Stops the graph force simulation.
	 */
	function pauseSimulation() {
		if (simulation) {
			simulation.stop();
		}
	}


	/**
	 * Restarts the graph force simulation.
	 */
	function resumeSimulation() {
		if (!simulation) {
			return;
		}

		simulation.alpha(0.15).restart();
	}


	/**
	 * Renders the graph inside the Bootstrap modal.
	 */
	function renderGraphInModal() {
		const container = document.getElementById('vocabulary-graph-modal-canvas');

		if (!container) {
			console.warn('VocLab graph: modal canvas not found.');
			return;
		}

		if (svg) {
			resumeSimulation();
			return;
		}

		container.innerHTML = '';

		window.setTimeout(function () {
			buildGraph(container);
		}, 100);
	}


	/**
	 * Opens the graph modal and renders the graph visualization.
	 */
	function openGraphModal() {
		const modalElement = document.getElementById('vocabulary-graph-modal');

		if (!modalElement) {
			console.warn('VocLab graph: modal element not found.');
			return;
		}

		if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
			console.warn('VocLab graph: Bootstrap modal is not available.');
			return;
		}

		graphModal = bootstrap.Modal.getOrCreateInstance(modalElement);
		graphModal.show();
	}


	/**
	 * Binds graph modal lifecycle events.
	 */
	function bindGraphModal() {
		const modalElement = document.getElementById('vocabulary-graph-modal');

		if (!modalElement) {
			return;
		}

		modalElement.addEventListener('shown.bs.modal', function () {
			renderGraphInModal();
		});

		modalElement.addEventListener('hidden.bs.modal', function () {
			pauseSimulation();
			hideTooltip();
		});
	}


	/**
	 * Binds the button that opens the graph modal.
	 */
	function bindGraphButton() {
		document.querySelectorAll('.tab-button[data-view="graph"]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();

				if (typeof event.stopImmediatePropagation === 'function') {
					event.stopImmediatePropagation();
				}

				activateGraphButton();
				openGraphModal();
			}, true);
		});
	}


	/**
	 * Returns the vocabulary title used to build exported graph filenames.
	 */
	function getVocabularyTitleForFilename() {
		const data = getVocabularyData();

		if (data && data.title) {
			return String(data.title);
		}

		return 'vocabulary-graph';
	}


	/**
	 * Converts a text value into a filesystem-friendly filename fragment.
	 */
	function slugifyFilename(value) {
		return String(value || '')
			.trim()
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '') || 'vocabulary-graph';
	}


	/**
	 * Returns the CSS rules embedded in exported SVG files.
	 */
	function getSvgCssText() {
		return `
.voclab-d3-graph-svg {
	background: #ffffff;
}
.voclab-d3-link {
	fill: none;
	stroke-opacity: 0.75;
}
.voclab-d3-link-hierarchy {
	stroke: #6c757d;
	stroke-width: 1.8px;
}
.voclab-d3-link-related {
	stroke: #0d6efd;
	stroke-width: 1.4px;
	stroke-dasharray: 5 4;
	stroke-opacity: 0.6;
}
.voclab-d3-arrow-hierarchy {
	fill: #6c757d;
}
.voclab-d3-node circle {
	stroke: #ffffff;
	stroke-width: 1.5px;
}
.voclab-d3-node-root circle {
	fill: #198754;
	stroke: #146c43;
	stroke-width: 3px;
}
.voclab-d3-node-has-children circle {
	fill: #6c757d;
	stroke: #ced4da;
	stroke-width: 3px;
}
.voclab-d3-node-leaf circle {
	fill: #adb5bd;
}
.voclab-d3-node-collection circle {
	fill: #e8d5ad;
	stroke: #a58b59;
	stroke-width: 2.5px;
}

.voclab-d3-link-member {
	stroke: #a58b59;
	stroke-width: 1.8px;
	stroke-dasharray: 2 3;
}	
.voclab-d3-label {
	font-family: Arial, Helvetica, sans-serif;
	font-size: 11px;
	fill: #212529;
	pointer-events: auto;
	paint-order: stroke;
	stroke: #ffffff;
	stroke-width: 3px;
	stroke-linejoin: round;
}
.voclab-d3-label-link {
	cursor: pointer;
	text-decoration: underline;
	text-decoration-thickness: 1px;
	text-underline-offset: 2px;
}
`;
	}


	/**
	 * Exports the currently rendered graph as a standalone SVG file.
	 */	
	function exportCurrentGraphAsSvg() {
		const originalSvg = document.getElementById('vocabulary-graph-svg');

		if (!originalSvg) {
			console.warn('VocLab graph: SVG element not found.');
			return;
		}

		const clonedSvg = originalSvg.cloneNode(true);
		const width = originalSvg.clientWidth || originalSvg.getBoundingClientRect().width || 1200;
		const height = originalSvg.clientHeight || originalSvg.getBoundingClientRect().height || 800;

		clonedSvg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
		clonedSvg.setAttribute('width', String(Math.round(width)));
		clonedSvg.setAttribute('height', String(Math.round(height)));

		if (!clonedSvg.getAttribute('viewBox')) {
			clonedSvg.setAttribute('viewBox', '0 0 ' + Math.round(width) + ' ' + Math.round(height));
		}

		const style = document.createElementNS('http://www.w3.org/2000/svg', 'style');
		style.textContent = getSvgCssText();
		clonedSvg.insertBefore(style, clonedSvg.firstChild);

		const serializer = new XMLSerializer();
		let source = serializer.serializeToString(clonedSvg);

		if (!source.match(/^<svg[^>]+xmlns=/)) {
			source = source.replace(/^<svg/, '<svg xmlns="http://www.w3.org/2000/svg"');
		}

		source = '<?xml version="1.0" encoding="UTF-8"?>\n' + source;

		const blob = new Blob([source], {
			type: 'image/svg+xml;charset=utf-8'
		});

		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		const filename = slugifyFilename(getVocabularyTitleForFilename()) + '-graph.svg';

		link.href = url;
		link.download = filename;
		document.body.appendChild(link);
		link.click();
		document.body.removeChild(link);

		window.setTimeout(function () {
			URL.revokeObjectURL(url);
		}, 1000);
	}


	/**
	 * Binds the graph SVG export button.
	 */
	function bindGraphExportButton() {
		const button = document.getElementById('graph-export-svg-button');

		if (!button) {
			return;
		}

		button.addEventListener('click', function () {
			exportCurrentGraphAsSvg();
		});
	}


	/**
	 * Binds graph expansion and collapse control buttons.
	 */
	function bindGraphControlButtons() {
		const expandButton = document.getElementById('graph-expand-all-button');
		const collapseButton = document.getElementById('graph-collapse-all-button');

		if (expandButton) {
			expandButton.addEventListener('click', function () {
				expandAllGraph();
			});
		}

		if (collapseButton) {
			collapseButton.addEventListener('click', function () {
				collapseAllGraph();
			});
		}
	}


	/**
	 * Switches the navigation mode without creating another SVG.
	 */
	function setGraphMode(mode) {

		if (
			mode === graphMode ||
			!['concepts', 'collections'].includes(mode)
		) {
			return;
		}

		if (
			mode === 'collections' &&
			!normalizeResources().some(function (resource) {

				return getResourceType(resource) === 'collection';
			})
		) {
			return;
		}

		graphMode = mode;

		const concepts = document.getElementById(
			'graph-mode-concepts'
		);

		const collections = document.getElementById(
			'graph-mode-collections'
		);

		const legend = document.getElementById(
			'graph-membership-legend'
		);

		[
			[concepts, mode === 'concepts'],
			[collections, mode === 'collections']
		].forEach(function (entry) {

			if (!entry[0]) {
				return;
			}

			entry[0].classList.toggle(
				'active',
				entry[1]
			);

			entry[0].setAttribute(
				'aria-pressed',
				String(entry[1])
			);
		});

		if (legend) {

			legend.classList.toggle(
				'd-none',
				mode !== 'collections'
			);
		}

		hideTooltip();

		if (svg) {
			collapseAllGraph();
		}
	}


	/**
	 * Binds the concept and collection graph mode buttons.
	 */
	function bindGraphModeButtons() {

		const concepts = document.getElementById(
			'graph-mode-concepts'
		);

		const collections = document.getElementById(
			'graph-mode-collections'
		);

		if (concepts) {

			concepts.addEventListener('click', function () {

				setGraphMode('concepts');
			});
		}

		if (collections) {

			collections.disabled = !normalizeResources().some(
				function (resource) {

					return getResourceType(resource) === 'collection';
				}
			);

			collections.addEventListener('click', function () {

				setGraphMode('collections');
			});
		}
	}	


    /**
     * Refreshes graph indexes and visible nodes after resource editing.
     *
     * Preserves expanded branches, existing node positions and SVG zoom.
     */
    function refreshGraphAfterSave(event) {
        const originalCode = String(event.detail?.originalCode ?? '');
        const resourceCode = String(event.detail?.resourceCode ?? '');

        function updatedCode(code) {
            const value = String(code);

            return originalCode !== ''
                && originalCode !== resourceCode
                && value === originalCode
                ? resourceCode
                : value;
        }

        pauseSimulation();
        hideTooltip();

        if (singleClickTimer) {
            window.clearTimeout(singleClickTimer);
            singleClickTimer = null;
        }

        const previousExpanded = new Set(
            Array.from(expandedCodes, updatedCode)
        );

        const previousPositions = new Map();

        graphNodes.forEach(function (node) {
            previousPositions.set(
                updatedCode(node.code),
                {
                    x: node.x,
                    y: node.y,
                    vx: node.vx,
                    vy: node.vy,
                    fx: node.fx,
                    fy: node.fy
                }
            );
        });

        const hasCollections = normalizeResources().some(
            function (resource) {
                return getResourceType(resource) === 'collection';
            }
        );

        if (graphMode === 'collections' && !hasCollections) {
            graphMode = 'concepts';
        }

        buildGraphIndexes();

        expandedCodes = new Set(
            Array.from(previousExpanded).filter(function (code) {
                return (
                    conceptByCode.has(code)
                    || collectionByCode.has(code)
                ) && hasChildren(code);
            })
        );

        visibleCodes = getReachableCodes();

        const conceptsButton = document.getElementById(
            'graph-mode-concepts'
        );

        const collectionsButton = document.getElementById(
            'graph-mode-collections'
        );

        [
            [conceptsButton, graphMode === 'concepts'],
            [collectionsButton, graphMode === 'collections']
        ].forEach(function ([button, active]) {
            if (!button) {
                return;
            }

            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });

        if (collectionsButton) {
            collectionsButton.disabled = !hasCollections;
        }

        const legend = document.getElementById(
            'graph-membership-legend'
        );

        if (legend) {
            legend.classList.toggle(
                'd-none',
                graphMode !== 'collections'
            );
        }

        // If unopened, the graph will render from current data on opening.
        if (!svg || !nodeLayer || !linkLayer) {
            graphNodes = [];
            graphLinks = [];
            return;
        }

        graphNodes = Array.from(visibleCodes, function (code) {
            const node = createNode(code);
            const position = previousPositions.get(code);

            if (position) {
                Object.assign(node, position);
            }

            return node;
        });

        buildVisibleLinks();

        // Recreate rendered nodes so labels and sizes are refreshed too.
        nodeLayer.selectAll('*').interrupt().remove();
        linkLayer.selectAll('*').interrupt().remove();

        updateGraphSelections();

        const modalElement = document.getElementById(
            'vocabulary-graph-modal'
        );

        if (!modalElement?.classList.contains('show')) {
            pauseSimulation();
        }
    }

    document.addEventListener(
        'voclab:vocabulary-updated',
        refreshGraphAfterSave
    );


	window.VocLabGraph = {
		render: function () {
			openGraphModal();
		},
		open: function () {
			openGraphModal();
		}
	};

	document.addEventListener('DOMContentLoaded', function () {
		bindGraphButton();
		bindGraphModal();
		bindGraphExportButton();
		bindGraphControlButtons();
		bindGraphModeButtons();
	});
})();