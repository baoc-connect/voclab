# Changelog

All notable changes to VocLab will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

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