# Changelog

All notable changes to VocLab will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-23

### Added

#### Read-only vocabulary APIs

- JSKOS-compatible and Skosmos-compatible read-only API interfaces under `/api/jskos/` and `/api/skosmos/`.
- Eleven JSKOS operations covering service capabilities, concept schemes, concepts, top concepts, immediate narrower concepts, ancestors, resource types, resource descriptions, search and suggestions.
- Twenty-five Skosmos operations covering vocabulary discovery, metadata, resource types, labels, top concepts, immediate and transitive relationships, hierarchical context, collections, RDF data, search, alphabetical indexes, statistics and mappings.
- Access to public, validated vocabularies without authentication, independently of the browser session.
- Vocabulary selection through aliases and explicit handling of ambiguous resource URIs.
- Pagination and `X-Total-Count` response headers where supported.
- JSKOS resource representations and OpenSearch suggestions with language priorities.
- RDF resource descriptions and complete vocabulary graphs through Skosmos data operations, supporting JSON-LD, Turtle and RDF/XML.
- RDF content negotiation through the `Accept` header, with explicit `format` parameters taking precedence.
- Read-only integration checks with the JSKOS and Skosmos providers in cocoda-sdk.

#### Interactive API documentation

- Public Swagger UI documentation at `/api/docs/`.
- OpenAPI 3.0.3 definitions covering all 36 implemented operations, including parameters, response structures, formats and errors.
- English documentation in `docs/api/openapi.json` and Spanish documentation in `docs/api/openapi.es.json`.
- Automatic documentation selection according to the interface language, with English as the fallback.
- Support for additional translations through `openapi.{language}.json` files without changing the documentation page.
- Locally bundled Swagger UI 5.36.0, including its license and dependency notices, without requiring Composer or npm.

#### Concept scheme browsing

- Dedicated concept scheme record displaying available metadata and top concepts.
- Concept scheme record shown when opening a vocabulary without selecting a resource.
- Internal links from concept and collection records to the vocabulary's concept scheme.
- Copy-to-clipboard control for resource URIs.
- Editing of explicit concept scheme records through the resource editor, with fields adapted to the resource type.

#### User profiles

- Personal profile form at `/account/profile`, accessible through the authenticated user's name.
- Self-service editing of full name, email address, preferred interface language and password.
- Email format and uniqueness checks, password confirmation and current-password verification for email or password changes.
- Invalidation of other sessions and outstanding password recovery links after sensitive profile changes, while retaining the current session.
- Immediate refresh of the displayed user name and selected interface language after saving.

### Changed

#### Browsing interface

- Empty property sections are omitted from resource records.
- Resource URIs and concept scheme links are displayed beside their respective labels.
- Compact, consistent spacing in shared application headers, preserving the logo dimensions.
- User name and role displayed on the same line, with the role in parentheses.
- User information and language controls aligned with the bottom of the logo.
- Navigation controls represented by locally embedded Tabler SVG icons with translated tooltips and accessible labels.
- Responsive navigation controls that wrap when horizontal space is insufficient.
- Download controls aligned with the vocabulary information block.
- User-profile and vocabulary-title links displayed consistently without underlining.
- Redundant View and Review action buttons removed from vocabulary listings; vocabulary titles remain the access links.

#### RDF export

- Collections automatically receive `skos:inScheme` statements pointing to the vocabulary's canonical concept scheme, matching the existing behavior for concepts.

### Fixed

- Navigation controls being clipped when interface elements are enlarged.
- Text navigation buttons briefly appearing before icons when changing the interface language.
- Excessive spacing between notations and labels in resource records.
- Unnecessary indentation of resource links without a notation.
- Loss of the information panel's scroll position when toggling notation sorting.

## [1.1.0] - 2026-12-21

### Added

#### Editing resources while browsing

- Resource editing directly from browsing records through a permission-controlled modal form.
- Vertical editing of vocabulary fields with translated labels and original CSV column names.
- Reference picker for `broader`, `narrower`, `related` and `memberOf`, searching multilingual preferred, alternative and hidden labels.
- Keyboard navigation and duplicate-free reference insertion with multivalue escape preservation.
- Editable, calculated `narrower` field that updates `broader` values in affected resource rows without adding a CSV column.
- Whole-vocabulary validation before committing resource edits, with field-level errors and preservation of entered values.
- Transactional saving of all affected rows and conflict detection for simultaneous vocabulary edits.
- In-place refresh of resource records, navigation lists, hierarchies, graph indexes and statistics after saving.
- Internal reference updates when resource codes are changed.

#### Additional RDF properties

- Optional multivalued `otherProperties` column for additional RDF predicates and objects.
- Support for resource references, language-tagged literals, typed literals and additional RDF classes.
- Vocabulary-specific namespace management through editable prefix/IRI pairs.
- Predefined RDF, RDFS, SKOS, OWL and XML Schema namespaces.
- Preservation of connected blank-node subgraphs, shared references and cycles during Turtle and RDF/XML import and export.
- Tabular display of additional properties with abbreviated IRIs and nested blank-node descriptions.
- Explicit preservation of RDF collection lists through `skos:memberList`.

#### User and vocabulary management

- Mandatory and unique vocabulary aliases.
- Alias validation and case-insensitive uniqueness enforcement.
- Independent public and private vocabulary listings for administrators.
- Client-side vocabulary filtering based on the user's access profile.
- Ascending and descending sorting by data column in vocabulary management listings.
- Dynamic counters showing matching and total vocabularies.

#### Deployment and maintenance

- Database upgrade script for introducing vocabulary aliases in existing installations.
- Automatic alias assignment to previously registered vocabularies.
- Nullable JSON `settings` field for extensible per-vocabulary configuration, including additional namespaces.

### Changed


#### Data editing and validation

- Consistent escaping of literal pipes and backslashes in multivalued fields using `\|` and `\\`.
- Required vocabulary prefix in both creation and editing forms.
- RDF syntax and namespace validation for additional properties.
- Saving invalid additional-property content as pending, with browsing and export blocked until corrected.
- Namespace conflict resolution before generating imported CSV, keeping abbreviated entries consistent with stored settings.
- Compatibility with existing sixteen-column files; `otherProperties` is an optional final column.

#### User interface

- Simplified public vocabulary catalogue displaying titles, descriptions and available languages.
- Role-based vocabulary listings adapted to installations with large numbers of vocabularies.
- Public vocabulary catalogue displayed before owned and shared vocabularies for regular users.
- Vocabulary titles linked directly to their browsing interface.
- Bootstrap-based sorting controls with visual indicators of the active column and sorting direction.

#### Documentation

- Documentation of resource editing from browsing records, reference selection, calculated narrower relationships and simultaneous-edit conflicts.
- Updated English and Spanish user guides.
- Updated English and Spanish installation and administration manuals.
- Documentation of the database upgrade procedure.
- Documentation of additional RDF properties, namespace configuration, storage escapes and blank-node structures.

## [1.0.0]

Initial public release of VocLab.

### Added

#### Vocabulary creation and editing

- Creation and management of SKOS controlled vocabularies.
- Tabular data model supporting concepts, concept schemes and collections.
- Import of CSV, TSV, Turtle, N-Triples and RDF/XML files.
- Integrated spreadsheet-like vocabulary editor based on Tabulator.
- Insertion of new resources at different positions within the table.
- Multilingual preferred, alternative and hidden labels.
- Definitions, scope notes and notations.
- Hierarchical and associative relationships.
- Polyhierarchical structures and nested collections.
- Support for the five SKOS semantic mapping properties: `exactMatch`, `closeMatch`, `broadMatch`, `narrowMatch` and `relatedMatch`.

#### Validation

- Automatic validation of vocabulary structure and content.
- Resource identifier and reference validation.
- Validation of multilingual labels and language codes.
- Detection of hierarchical cycles and inconsistent semantic relationships.
- Detection of collection membership inconsistencies.
- Review and correction of validation errors.

#### RDF processing and interoperability

- RDF import based on the HARDf library.
- Custom RDF/XML parser extension for HARDf.
- Transformation of supported RDF statements into the VocLab tabular data model.
- Generation, storage and download of RDF import reports.
- Export of vocabularies in CSV and tab-separated formats.
- Export of SKOS vocabularies in Turtle and RDF/XML.
- Automatic generation of complementary SKOS statements and inverse hierarchical relationships.
- Preservation of supported semantic mappings during RDF import and export.

#### Browsing and visualization

- Alphabetical browsing of vocabulary resources.
- Hierarchical navigation.
- Collection-based browsing.
- Detailed resource records.
- Vocabulary content search.
- Interactive graph visualization based on D3.js.
- Vocabulary statistics and structural indicators.
- Export of statistical data for further analysis.

#### User and vocabulary management

- Multi-user architecture.
- Administrator and regular user roles.
- Individual and batch user account creation.
- Vocabulary access permissions.
- Public and private vocabulary management.
- Public browsing and downloading of validated vocabularies.
- Email-based password recovery.
- Initial administrator account configuration.
- Automatic database initialization.

#### User interface and deployment

- Responsive web interface based on Bootstrap.
- English and Spanish user interface translations.
- Extensible language support.
- Bundled third-party libraries.
- Installation without Composer or npm.
- Configuration template for new installations.

#### Documentation and distribution

- User guide in English and Spanish.
- Installation and administration manual in English and Spanish.
- Sample controlled vocabularies.
- Documentation of third-party software components and sample datasets.
- Citation metadata in Citation File Format (CFF).
- Distribution under the MIT License.