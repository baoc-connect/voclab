/**
 * Vocabulary statistics modal behavior.
 *
 * This script calculates and renders descriptive statistics for the current
 * vocabulary. It summarizes resource types, labels, notes, semantic relations,
 * hierarchy roles, mapping links and per-concept indicators, and also supports
 * downloading global and concept-level statistics as CSV files.
 */

(function () {
	'use strict';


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
	 * Returns translated interface strings exposed by the page for statistics.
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
	 * Returns the translated text for a statistics interface key.
	 */
	function tr(key) {
		const i18n = getVocabularyI18n();

		return i18n[key] || key;
	}


	/**
	 * Escapes HTML-sensitive characters before inserting values into the DOM.
	 */
	function escapeHtml(value) {
		return String(value === null || value === undefined ? '' : value)
			.replaceAll('&', '&amp;')
			.replaceAll('<', '&lt;')
			.replaceAll('>', '&gt;')
			.replaceAll('"', '&quot;')
			.replaceAll("'", '&#039;');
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

		return [];
	}


	/**
	 * Extracts the stable resource code used as identifier in statistics.
	 */
	function getResourceCode(resource) {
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

		return type === 'concept' ||
			type === 'skos:concept' ||
			type === 'http://www.w3.org/2004/02/skos/core#concept';
	}


	/**
	 * Checks whether a resource should be treated as a SKOS collection.
	 */
	function isCollection(resource) {
		const type = getResourceType(resource);

		return type === 'collection' ||
			type === 'skos:collection' ||
			type === 'orderedcollection' ||
			type === 'ordered_collection' ||
			type === 'skos:orderedcollection';
	}


	/**
	 * Checks whether a resource should be treated as a SKOS concept scheme.
	 */
	function isConceptScheme(resource) {
		const type = getResourceType(resource);

		return type === 'conceptscheme' ||
			type === 'concept_scheme' ||
			type === 'skos:conceptscheme';
	}


	/**
	 * Normalizes relationship values into a clean list of resource codes or URIs.
	 */
	function normalizeRelationValues(value) {
		if (!value) {
			return [];
		}

		if (Array.isArray(value)) {
			return value.filter(Boolean);
		}

		if (typeof value === 'string') {
			return window.VocLabMultivalue.split(value);
		}

		if (typeof value === 'object') {
			return Object.values(value)
				.flat()
				.filter(Boolean);
		}

		return [];
	}


	/**
	 * Counts the number of literal values stored in a multilingual field.
	 */
	function countMultilingualValues(value) {
		if (!value) {
			return 0;
		}

		if (Array.isArray(value)) {
			return value.length;
		}

		if (typeof value === 'string') {
			return value.trim() === '' ? 0 : 1;
		}

		if (typeof value === 'object') {
			let total = 0;

			Object.values(value).forEach(function (items) {
				if (Array.isArray(items)) {
					total += items.length;
				} else if (items) {
					total++;
				}
			});

			return total;
		}

		return 0;
	}


	/**
	 * Returns the preferred display language for statistics labels.
	 */
	function getDisplayLanguage() {
		const data = getVocabularyData();

		if (data && data.display_language) {
			return data.display_language;
		}

		if (data && data.available_languages && data.available_languages.length > 0) {
			return data.available_languages[0];
		}

		return 'es';
	}


	/**
	 * Returns all preferred labels of a resource in value@language format.
	 */
	function getAllPreferredLabels(resource) {
		if (!resource) {
			return '';
		}

		const labels = resource.prefLabel || {};
		const values = [];

		Object.keys(labels).forEach(function (language) {
			if (Array.isArray(labels[language])) {
				labels[language].forEach(function (label) {
					if (label) {
						values.push(label + '@' + language);
					}
				});
			} else if (labels[language]) {
				values.push(String(labels[language]) + '@' + language);
			}
		});

		if (values.length === 0) {
			return getResourceCode(resource);
		}

		return window.VocLabMultivalue.join(values);
	}


	/**
	 * Builds an index of resources by their local code.
	 */
	function buildIndexes(resources) {
		const byCode = new Map();

		resources.forEach(function (resource) {
			const code = getResourceCode(resource);

			if (code !== '') {
				byCode.set(code, resource);
			}
		});

		return byCode;
	}


	/**
	 * Returns only the concept resources from the vocabulary.
	 */
	function getConcepts(resources) {
		return resources.filter(isConcept);
	}


	/**
	 * Returns only the collection resources from the vocabulary.
	 */
	function getCollections(resources) {
		return resources.filter(isCollection);
	}


	/**
	 * Returns only the concept scheme resources from the vocabulary.
	 */
	function getConceptSchemes(resources) {
		return resources.filter(isConceptScheme);
	}


	/**
	 * Counts the distinct languages used in vocabulary labels.
	 */
	function countLanguages(resources) {
		const languages = new Set();

		resources.forEach(function (resource) {
			['prefLabel', 'altLabel', 'hiddenLabel'].forEach(function (field) {
				const labels = resource[field] || {};

				Object.keys(labels).forEach(function (language) {
					if (language !== '') {
						languages.add(language);
					}
				});
			});
		});

		return languages.size;
	}


	/**
	 * Counts all literal values in a given multilingual field.
	 */
	function countField(resources, field) {
		let total = 0;

		resources.forEach(function (resource) {
			total += countMultilingualValues(resource[field]);
		});

		return total;
	}


	/**
	 * Counts all relationship values stored in a given relation field.
	 */
	function countRelation(resources, field) {
		let total = 0;

		resources.forEach(function (resource) {
			total += normalizeRelationValues(resource[field]).length;
		});

		return total;
	}


	/**
	 * Counts external mapping relations for a resource or resource set.
	 */
	function countMappingRelations(resources) {
		let total = 0;

		resources.forEach(function (resource) {
			total += normalizeRelationValues(resource.sameAs).length;
			total += normalizeRelationValues(resource.exactMatch).length;
			total += normalizeRelationValues(resource.closeMatch).length;
			total += normalizeRelationValues(resource.broadMatch).length;
			total += normalizeRelationValues(resource.narrowMatch).length;
			total += normalizeRelationValues(resource.relatedMatch).length;
		});

		return total;
	}


	/**
	 * Checks whether a resource has at least one annotation value.
	 */
	function hasAnnotation(resource) {
		return countMultilingualValues(resource.definition) > 0 ||
			countMultilingualValues(resource.scopeNote) > 0 ||
			countMultilingualValues(resource.example) > 0;
	}


	/**
	 * Checks whether a resource has at least one semantic relation.
	 */
	function hasSemanticRelation(resource) {
		return normalizeRelationValues(resource.broader).length > 0 ||
			normalizeRelationValues(resource.narrower).length > 0 ||
			normalizeRelationValues(resource.related).length > 0;
	}

	/**
	 * Checks whether a concept has no broader concept.
	 */
	function isRootConcept(resource) {
		return normalizeRelationValues(resource.narrower).length > 0;
	}


	/**
	 * Checks whether a concept has no narrower concept.
	 */	
	function isLeafConcept(resource) {
		return normalizeRelationValues(resource.broader).length > 0;
	}


	/**
	 * Checks whether a concept is explicitly marked as top concept.
	 */	
	function isTopConcept(resource) {
		return normalizeRelationValues(resource.broader).length === 0 &&
			normalizeRelationValues(resource.narrower).length > 0;
	}


	/**
	 * Checks whether a concept is a final hierarchy node.
	 */	
	function isFinalConcept(resource) {
		return normalizeRelationValues(resource.broader).length > 0 &&
			normalizeRelationValues(resource.narrower).length === 0;
	}


	/**
	 * Checks whether a concept is placed between broader and narrower concepts.
	 */	
	function isIntermediateConcept(resource) {
		return normalizeRelationValues(resource.broader).length > 0 &&
			normalizeRelationValues(resource.narrower).length > 0;
	}


	/**
	 * Checks whether a concept has no broader, narrower or related relations.
	 */	
	function isOrphanConcept(resource) {
		return normalizeRelationValues(resource.broader).length === 0 &&
			normalizeRelationValues(resource.narrower).length === 0 &&
			normalizeRelationValues(resource.related).length === 0;
	}


	/**
	 * Checks whether a concept has multiple broader concepts.
	 */	
	function isAmbiguousConcept(resource) {
		return countMultilingualValues(resource.scopeNote) === 0 &&
			normalizeRelationValues(resource.broader).length === 0 &&
			normalizeRelationValues(resource.narrower).length === 0;
	}


	/**
	 * Checks whether a concept has at least one external mapping relation.
	 */	
	function hasMapping(resource) {
		return normalizeRelationValues(resource.sameAs).length > 0 ||
			normalizeRelationValues(resource.exactMatch).length > 0 ||
			normalizeRelationValues(resource.closeMatch).length > 0 ||
			normalizeRelationValues(resource.broadMatch).length > 0 ||
			normalizeRelationValues(resource.narrowMatch).length > 0 ||
			normalizeRelationValues(resource.relatedMatch).length > 0;
	}


	/**
	 * Returns the hierarchy role assigned to a concept for statistics output.
	 */	
	function getHierarchyRole(resource) {
		const broader = normalizeRelationValues(resource.broader).length;
		const narrower = normalizeRelationValues(resource.narrower).length;

		if (broader === 0 && narrower === 0) {
			return tr('stats_hierarchy_role_isolated');
		}

		if (broader === 0 && narrower > 0) {
			return tr('stats_hierarchy_role_top_concept');
		}

		if (broader > 0 && narrower > 0) {
			return tr('stats_hierarchy_role_intermediate');
		}

		return tr('stats_hierarchy_role_final_concept');
	}


	/**
	 * Calculates the hierarchical depth of each concept.
	 */	
	function calculateDepths(concepts, byCode) {
		const depths = {};
		const visiting = new Set();

		function getDepth(code) {
			if (depths[code] !== undefined) {
				return depths[code];
			}

			if (visiting.has(code)) {
				return 0;
			}

			visiting.add(code);

			const resource = byCode.get(code);

			if (!resource) {
				visiting.delete(code);
				depths[code] = 0;
				return 0;
			}

			const broader = normalizeRelationValues(resource.broader)
				.filter(function (parentCode) {
					return byCode.has(parentCode);
				});

			if (broader.length === 0) {
				depths[code] = 0;
				visiting.delete(code);
				return 0;
			}

			let maxParentDepth = 0;

			broader.forEach(function (parentCode) {
				maxParentDepth = Math.max(maxParentDepth, getDepth(parentCode));
			});

			depths[code] = maxParentDepth + 1;
			visiting.delete(code);

			return depths[code];
		}

		concepts.forEach(function (resource) {
			getDepth(getResourceCode(resource));
		});

		return depths;
	}


	/**
	 * Calculates the number of descendants for each concept branch.
	 */	
	function calculateBranchSizes(concepts, byCode) {
		const branchSizes = {};
		const visiting = new Set();

		function getBranchSize(code) {
			if (branchSizes[code] !== undefined) {
				return branchSizes[code];
			}

			if (visiting.has(code)) {
				return 1;
			}

			visiting.add(code);

			const resource = byCode.get(code);

			if (!resource) {
				visiting.delete(code);
				branchSizes[code] = 1;
				return 1;
			}

			const narrower = normalizeRelationValues(resource.narrower)
				.filter(function (childCode) {
					return byCode.has(childCode);
				});

			let total = 1;

			narrower.forEach(function (childCode) {
				total += getBranchSize(childCode);
			});

			visiting.delete(code);

			branchSizes[code] = total;

			return total;
		}

		concepts.forEach(function (resource) {
			getBranchSize(getResourceCode(resource));
		});

		return branchSizes;
	}


	/**
	 * Rounds a numeric value to two decimal places.
	 */	
	function roundNumber(value) {
		if (!Number.isFinite(value)) {
			return 0;
		}

		return Math.round(value * 10000) / 10000;
	}


	/**
	 * Retrieves a vocabulary metadata value from the exposed page data.
	 */	
	function getVocabularyMetadataValue(key) {
		const data = getVocabularyData();

		if (!data) {
			return '';
		}

		if (data[key]) {
			return data[key];
		}

		if (data.metadata && data.metadata[key]) {
			return data.metadata[key];
		}

		return '';
	}


	/**
	 * Creates one global statistics row for summary display and CSV export.
	 */	
	function makeGlobalRow(sectionKey, metricKey, value) {
		return {
			section: tr('stats_section_' + sectionKey),
			metric: tr('stats_metric_' + metricKey),
			description: tr('stats_desc_' + metricKey),
			value: value === null || value === undefined ? '' : value
		};
	}


	/**
	 * Calculates vocabulary-level descriptive statistics.
	 */	
	function calculateGlobalStatistics() {
		const resources = normalizeResources();
		const concepts = getConcepts(resources);
		const collections = getCollections(resources);
		const conceptSchemes = getConceptSchemes(resources);
		const byCode = buildIndexes(resources);
		const depths = calculateDepths(concepts, byCode);

		const conceptCount = concepts.length;
		const prefLabels = countField(resources, 'prefLabel');
		const altLabels = countField(resources, 'altLabel');
		const definitions = countField(resources, 'definition');
		const scopeNotes = countField(resources, 'scopeNote');
		const broaderRelations = countRelation(concepts, 'broader');
		const narrowerRelations = countRelation(concepts, 'narrower');
		const relatedRelations = countRelation(concepts, 'related');
		const hierarchicalRelations = broaderRelations + narrowerRelations;
		const associativeRelations = relatedRelations;
		const mappingRelations = countMappingRelations(concepts);
		const annotatedConcepts = concepts.filter(hasAnnotation).length;
		const connectedConcepts = concepts.filter(hasSemanticRelation).length;
		const orphanConcepts = concepts.filter(isOrphanConcept).length;
		const ambiguousConcepts = concepts.filter(isAmbiguousConcept).length;
		const mappedConcepts = concepts.filter(hasMapping).length;
		const rootConcepts = concepts.filter(isRootConcept).length;
		const leafConcepts = concepts.filter(isLeafConcept).length;
		const topConcepts = concepts.filter(isTopConcept).length;
		const intermediateConcepts = concepts.filter(isIntermediateConcept).length;
		const finalConcepts = concepts.filter(isFinalConcept).length;

		const maxDepth = Object.values(depths).reduce(function (max, depth) {
			return Math.max(max, depth);
		}, 0);

		const averageChildren = conceptCount === 0 ? 0 : countRelation(concepts, 'narrower') / conceptCount;

		return [
			makeGlobalRow('metadata', 'title', getVocabularyMetadataValue('title')),
			makeGlobalRow('metadata', 'description', getVocabularyMetadataValue('description')),
			makeGlobalRow('metadata', 'base_uri', getVocabularyMetadataValue('base_uri') || getVocabularyMetadataValue('baseUri')),
			makeGlobalRow('metadata', 'export_date', new Date().toISOString()),

			makeGlobalRow('resources', 'total_resources', resources.length),
			makeGlobalRow('resources', 'concepts', conceptCount),
			makeGlobalRow('resources', 'collections', collections.length),
			makeGlobalRow('resources', 'concept_schemes', conceptSchemes.length),
			makeGlobalRow('resources', 'languages', countLanguages(resources)),

			makeGlobalRow('labels', 'preferred_labels', prefLabels),
			makeGlobalRow('labels', 'alternative_labels', altLabels),
			makeGlobalRow('labels', 'hidden_labels', countField(resources, 'hiddenLabel')),
			makeGlobalRow('labels', 'notations', countRelation(resources, 'notation')),

			makeGlobalRow('documentation', 'definitions', definitions),
			makeGlobalRow('documentation', 'scope_notes', scopeNotes),

			makeGlobalRow('relations', 'hierarchical_relations', hierarchicalRelations),
			makeGlobalRow('relations', 'associative_relations', associativeRelations),
			makeGlobalRow('relations', 'mapping_relations', mappingRelations),
			makeGlobalRow('relations', 'root_concepts', rootConcepts),
			makeGlobalRow('relations', 'leaf_concepts', leafConcepts),
			makeGlobalRow('relations', 'top_concepts', topConcepts),
			makeGlobalRow('relations', 'intermediate_concepts', intermediateConcepts),
			makeGlobalRow('relations', 'final_concepts', finalConcepts),
			makeGlobalRow('relations', 'orphan_concepts', orphanConcepts),

			makeGlobalRow('indicators', 'max_depth', maxDepth + 1),
			makeGlobalRow('indicators', 'average_children', roundNumber(averageChildren)),
			makeGlobalRow('indicators', 'equivalence_rate', roundNumber(prefLabels === 0 ? 0 : altLabels / prefLabels)),
			makeGlobalRow('indicators', 'connection_rate', roundNumber(conceptCount === 0 ? 0 : connectedConcepts / conceptCount)),
			makeGlobalRow('indicators', 'enrichment_rate', roundNumber(conceptCount === 0 ? 0 : (hierarchicalRelations + associativeRelations) / conceptCount)),
			makeGlobalRow('indicators', 'annotation_rate', roundNumber(conceptCount === 0 ? 0 : annotatedConcepts / conceptCount)),
			makeGlobalRow('indicators', 'ambiguity_rate', roundNumber(conceptCount === 0 ? 0 : ambiguousConcepts / conceptCount)),
			makeGlobalRow('indicators', 'mapping_rate', roundNumber(conceptCount === 0 ? 0 : mappedConcepts / conceptCount))
		];
	}


	/**
	 * Calculates per-concept statistics and structural indicators.
	 */
	function calculateConceptStatistics() {
		const resources = normalizeResources();
		const concepts = getConcepts(resources);
		const byCode = buildIndexes(resources);
		const depths = calculateDepths(concepts, byCode);
		const branchSizes = calculateBranchSizes(concepts, byCode);

		return concepts.map(function (resource) {
			const code = getResourceCode(resource);
			const broader = normalizeRelationValues(resource.broader).length;
			const narrower = normalizeRelationValues(resource.narrower).length;
			const related = normalizeRelationValues(resource.related).length;
			const equivalences =
				normalizeRelationValues(resource.sameAs).length +
				normalizeRelationValues(resource.exactMatch).length +
				normalizeRelationValues(resource.closeMatch).length +
				normalizeRelationValues(resource.broadMatch).length +
				normalizeRelationValues(resource.narrowMatch).length +
				normalizeRelationValues(resource.relatedMatch).length;

			return {
				code: code,
				label: getAllPreferredLabels(resource),
				type: getResourceType(resource),
				depth: depths[code] || 0,
				hierarchy_role: getHierarchyRole(resource),
				branch_size: branchSizes[code] || 1,
				is_root: isRootConcept(resource) ? 1 : 0,
				is_leaf: isLeafConcept(resource) ? 1 : 0,
				pref_labels: countMultilingualValues(resource.prefLabel),
				alt_labels: countMultilingualValues(resource.altLabel),
				hidden_labels: countMultilingualValues(resource.hiddenLabel),
				notations: normalizeRelationValues(resource.notation).length,
				scope_notes: countMultilingualValues(resource.scopeNote),
				definitions: countMultilingualValues(resource.definition),
				equivalences: equivalences,
				broader: broader,
				narrower: narrower,
				related: related,
				hierarchical_relations: broader + narrower,
				associative_relations: related
			};
		});
	}

	/**
	 * Renders the statistics summary inside the modal.
	 */
	function renderStatisticsSummary() {
		const container = document.getElementById('vocabulary-statistics-content');

		if (!container) {
			return;
		}

		const rows = calculateGlobalStatistics();

		let html = '<div class="voclab-statistics-grid">';

		rows.forEach(function (row) {
			html += '<div class="voclab-stat-card">';
			html += '<div class="voclab-stat-section">' + escapeHtml(row.section) + '</div>';
			html += '<div class="voclab-stat-value">' + escapeHtml(row.value) + '</div>';
			html += '<div class="voclab-stat-label">' + escapeHtml(row.metric) + '</div>';
			html += '<div class="voclab-stat-description">' + escapeHtml(row.description) + '</div>';
			html += '</div>';
		});

		html += '</div>';

		container.innerHTML = html;
	}


	/**
	 * Escapes a value for safe inclusion in a CSV cell.
	 */	
	function csvEscape(value) {
		const text = String(value === null || value === undefined ? '' : value);

		if (text.includes('"') || text.includes(';') || text.includes('\n') || text.includes('\r')) {
			return '"' + text.replaceAll('"', '""') + '"';
		}

		return text;
	}


	/**
	 * Converts an array of objects into CSV text.
	 */	
	function rowsToCsv(headers, rows) {
		const lines = [];

		lines.push(headers.map(function (header) {
			return csvEscape(header.label);
		}).join(';'));

		rows.forEach(function (row) {
			lines.push(headers.map(function (header) {
				return csvEscape(row[header.key]);
			}).join(';'));
		});

		return '\uFEFF' + lines.join('\n');
	}


	/**
	 * Downloads CSV content as a local file from the browser.
	 */	
	function downloadCsv(filename, csv) {
		const blob = new Blob([csv], {
			type: 'text/csv;charset=utf-8'
		});

		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');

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
	 * Converts a text value into a filesystem-friendly filename fragment.
	 */	
	function slugify(value) {
		return String(value || 'vocabulary')
			.trim()
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '') || 'vocabulary';
	}


	/**
	 * Builds the filename prefix used for downloaded statistics files.
	 */	
	function getFilenamePrefix() {
		return slugify(getVocabularyMetadataValue('title') || 'vocabulary');
	}


	/**
	 * Downloads the vocabulary-level statistics as a CSV file.
	 */	
	function downloadGlobalStatisticsCsv() {
		const rows = calculateGlobalStatistics();
		const headers = [
			{ key: 'section', label: tr('stats_csv_section') },
			{ key: 'metric', label: tr('stats_csv_metric') },
			{ key: 'description', label: tr('stats_csv_description') },
			{ key: 'value', label: tr('stats_csv_value') }
		];

		downloadCsv(
			getFilenamePrefix() + '-global-statistics.csv',
			rowsToCsv(headers, rows)
		);
	}


	/**
	 * Downloads the per-concept statistics as a CSV file.
	 */	
	function downloadConceptStatisticsCsv() {
		const rows = calculateConceptStatistics();
		const headers = [
			{ key: 'code', label: tr('stats_csv_code') },
			{ key: 'type', label: tr('stats_csv_type') },
			{ key: 'depth', label: tr('stats_csv_depth') },
			{ key: 'hierarchy_role', label: tr('stats_csv_hierarchy_role') },
			{ key: 'branch_size', label: tr('stats_csv_branch_size') },
			{ key: 'is_root', label: tr('stats_csv_is_root') },
			{ key: 'is_leaf', label: tr('stats_csv_is_leaf') },
			{ key: 'pref_labels', label: tr('stats_csv_pref_labels') },
			{ key: 'alt_labels', label: tr('stats_csv_alt_labels') },
			{ key: 'hidden_labels', label: tr('stats_csv_hidden_labels') },
			{ key: 'notations', label: tr('stats_csv_notations') },
			{ key: 'scope_notes', label: tr('stats_csv_scope_notes') },
			{ key: 'definitions', label: tr('stats_csv_definitions') },
			{ key: 'equivalences', label: tr('stats_csv_equivalences') },
			{ key: 'broader', label: tr('stats_csv_broader') },
			{ key: 'narrower', label: tr('stats_csv_narrower') },
			{ key: 'related', label: tr('stats_csv_related') },
			{ key: 'hierarchical_relations', label: tr('stats_csv_hierarchical_relations') },
			{ key: 'associative_relations', label: tr('stats_csv_associative_relations') },
			{ key: 'label', label: tr('stats_csv_label') }			
		];

		downloadCsv(
			getFilenamePrefix() + '-concept-statistics.csv',
			rowsToCsv(headers, rows)
		);
	}


	/**
	 * Opens the statistics modal and renders the current vocabulary statistics.
	 */	
	function openStatisticsModal() {
		const modalElement = document.getElementById('vocabulary-statistics-modal');

		if (!modalElement) {
			console.warn('VocLab statistics: modal element not found.');
			return;
		}

		if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
			console.warn('VocLab statistics: Bootstrap modal is not available.');
			return;
		}

		renderStatisticsSummary();

		const modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);
		modalInstance.show();
	}


	/**
	 * Binds the button that opens the statistics modal.
	 */	
	function bindStatisticsButton() {
		document.querySelectorAll('.tab-button[data-view="statistics"]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				event.stopPropagation();

				if (typeof event.stopImmediatePropagation === 'function') {
					event.stopImmediatePropagation();
				}

				openStatisticsModal();
			}, true);
		});
	}


	/**
	 * Binds the CSV download buttons inside the statistics modal.
	 */	
	function bindDownloadButtons() {
		const globalButton = document.getElementById('statistics-global-button');
		const conceptButton = document.getElementById('statistics-concept-button');

		if (globalButton) {
			globalButton.addEventListener('click', function () {
				downloadGlobalStatisticsCsv();
			});
		}

		if (conceptButton) {
			conceptButton.addEventListener('click', function () {
				downloadConceptStatisticsCsv();
			});
		}
	}

    /**
     * Refreshes visible statistics or clears the previous hidden summary.
     *
     * Opening the modal and downloading CSV files already recalculate
     * statistics from the current shared vocabulary model.
     */
    function refreshStatisticsAfterSave() {
        const modalElement = document.getElementById(
            'vocabulary-statistics-modal'
        );

        if (modalElement?.classList.contains('show')) {
            renderStatisticsSummary();
            return;
        }

        const summary = document.getElementById(
            'vocabulary-statistics-content'
        );

        summary?.replaceChildren();
    }

    document.addEventListener(
        'voclab:vocabulary-updated',
        refreshStatisticsAfterSave
    );
	
	document.addEventListener('DOMContentLoaded', function () {
		bindStatisticsButton();
		bindDownloadButtons();
	});
})();