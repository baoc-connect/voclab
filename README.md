**English** | [Español](README.es.md)

<img src="assets/img/voclab.svg" alt="VocLab" height="150">

# VocLab

[![DOI](https://zenodo.org/badge/DOI/10.5281/zenodo.24729365.svg)](https://doi.org/10.5281/zenodo.24729365) [![Online Demo](https://img.shields.io/badge/Online_Demo-VocLab-blue)](https://gicd4.atica.um.es/voclab) [![AI Assisted - Human Led](https://img.shields.io/badge/AI%20Assisted-Human%20Led-00897B)](#responsible-use-of-artificial-intelligence)

**An  open-source web application for managing controlled vocabularies.**

## Online demo

A [demonstration instance of VocLab](https://gicd4.atica.um.es/voclab) is available. This demonstration instance is hosted at the University of Murcia for teaching purposes and only allows browsing vocabularies configured for public access. Vocabulary creation, editing and administration are not available to visitors. Its URL and availability may change in the future.

## Overview

VocLab is a web-based application for creating, editing, validating, exploring and publishing controlled vocabularies, including thesauri, taxonomies, concept schemes and other knowledge organization systems.

It combines a simple tabular data model with Semantic Web technologies, providing an accessible environment for vocabulary development without requiring users to have advanced knowledge of RDF or SKOS syntax.

VocLab is intended for teaching, research and practical applications in knowledge organization, information science, information retrieval, Semantic Web, Linked Data and Digital Humanities.

The user interface is available in English and Spanish, independently of the languages used in the vocabularies.

## Key features

### Vocabulary creation and editing

- Import vocabularies from CSV, TSV, Turtle, N-Triples and RDF/XML files.
- Edit vocabulary content through an integrated spreadsheet-like interface.
- Edit individual resources directly from their browsing records using a modal form.
- Find internal relationship targets by label, including editable narrower relationships.
- Manage multilingual preferred, alternative and hidden labels.
- Document concepts through definitions, scope notes and notations.
- Organize concepts through hierarchical and associative relationships.
- Support polyhierarchical structures and nested collections.
- Establish semantic mappings to external vocabularies using the five SKOS mapping properties.
- Add RDF properties through the multivalued `otherProperties` column.
- Configure additional namespaces using prefix/IRI pairs.

### Validation and consistency

- Check vocabulary structure and resource identifiers.
- Detect duplicate identifiers and missing references.
- Validate linguistic information and language codes.
- Detect hierarchical cycles and inconsistent semantic relationships.
- Review and correct validation errors through the integrated editor.
- Validate resource-record edits before saving, with field-level feedback and simultaneous-edit conflict detection.
- Generate, store and download RDF import reports, including statistics, warnings and errors.

### Browsing and visualization

- Alphabetical browsing.
- Hierarchical navigation.
- Collection-based browsing.
- Detailed resource records.
- Concept scheme record as the vocabulary entry point, displaying its metadata and top concepts.
- Tabular display of additional RDF properties, with abbreviated IRIs and nested blank-node descriptions.
- Vocabulary content search.
- Interactive graph visualization.
- Vocabulary statistics and structural indicators.
- Export of statistical data for further analysis.

### Interoperability and publication

- Export vocabularies in CSV and tab-separated formats.
- Export vocabularies as SKOS/RDF using Turtle and RDF/XML.
- Preserve additional RDF properties and classes, language-tagged and typed literals, and shared blank-node structures.
- Automatically generate complementary SKOS properties and inverse hierarchical relationships.
- Establish mappings to other knowledge organization systems.
- Publish validated vocabularies for public browsing and downloading without authentication.
- Read-only interfaces implementing subsets of the JSKOS and Skosmos APIs.
- API access to resources, search, navigation, collections, statistics and mappings.
- Interactive Swagger UI documentation and OpenAPI definitions.

### User and vocabulary management

- Multi-user environment.
- Administrator and regular user roles.
- Individual and batch user account creation.
- Vocabulary access permissions.
- Public and private vocabularies.
- Email-based password recovery.
- Personal profile for updating full name, email address, preferred language and password.
- Extensible multilingual user interface.

## Read-only API

VocLab provides two query interfaces: a subset of the JSKOS API under `/api/jskos/` and a subset of the Skosmos API under `/api/skosmos/`.

The interfaces offer 36 operations: 11 JSKOS and 25 Skosmos operations. They support vocabulary discovery, resource retrieval, labels and relationships, hierarchy and collection navigation, search, alphabetical indexes, statistics and mappings.

The API provides unauthenticated access only to public vocabularies that have passed validation. It does not support creating, editing or deleting vocabularies.

JSKOS operations return JSON using the structures defined for each operation, including JSKOS resources and OpenSearch suggestions. Skosmos RDF data operations support JSON-LD, Turtle and RDF/XML; other operations have defined JSON or JSON-LD response formats.

Each installation provides interactive documentation at `/api/docs/`, where parameters can be explored and requests executed. These paths are relative to the VocLab installation root.

Documentation follows the selected interface language when a matching translation exists and falls back to English otherwise. Additional translations can be provided through `docs/api/openapi.{language}.json` files; the main English definition is stored in `docs/api/openapi.json`.

[Explore the interactive documentation on the demonstration instance](https://gicd4.atica.um.es/voclab/api/docs/).

## Data model and standards

VocLab uses a tabular data model based on [SKOS (Simple Knowledge Organization System)](https://www.w3.org/TR/skos-reference/), a W3C Recommendation for representing knowledge organization systems.

The internal data model supports concepts, concept schemes, collections, multilingual lexical labels, descriptive properties, semantic relationships and mappings to external vocabularies.

VocLab bridges tabular data management and Semantic Web technologies, allowing users to work with controlled vocabularies in a familiar environment while producing interoperable RDF datasets.

RDF import converts selected SKOS resources into VocLab’s internal model. The optional `otherProperties` column preserves additional properties and classes, language-tagged and typed literals, and connected blank-node structures. Namespace definitions support abbreviated names during editing and display.

Resource selection and SKOS model transformations can still produce omissions or warnings. Import reports allow these operations to be reviewed.

Syntax and editing procedures are described in the [additional RDF properties section of the user guide](docs/user-guide.en.md#additional-rdf-properties-otherproperties).

## Applications

VocLab can be used in a wide range of educational, research and professional contexts:

- Development and maintenance of thesauri and taxonomies.
- Design of controlled vocabularies and classification structures.
- Organization of multilingual terminological resources.
- Development of faceted knowledge organization systems.
- Semantic interoperability between vocabularies.
- Preparation of SKOS datasets for Linked Data applications.
- Vocabulary development for knowledge graphs.
- Analysis of conceptual structures and semantic relationships.
- Teaching and learning about knowledge organization and Semantic Web technologies.

## Online demonstration

An online installation of VocLab is available at the University of Murcia:

**[Access VocLab](https://gicd4.atica.um.es/voclab)**

Public vocabularies can be browsed and downloaded without signing in.

## System requirements

The recommended environment for a new installation is:

| Component | Requirement |
|---|---|
| Web server | Apache HTTP Server 2.4 |
| Application environment | PHP 8.4 |
| Database | MySQL 8.4 LTS |
| PHP extensions | PDO MySQL, XMLReader, DOM and mbstring |
| Secure access | HTTPS |
| Email service | Postfix or another sendmail-compatible mail transfer agent |

The PHP `intl` extension is optional: it enables language-aware collation and localized language names in operations that use these features.

All required third-party application libraries are included in the distribution.

**No Composer, npm or additional dependency installation is required.**

## Quick installation

1. Download the latest VocLab release or clone this repository.
2. Copy the application files to the web server, preserving the directory structure and `.htaccess` files.
3. Create a MySQL database and a dedicated database user.
4. Copy the configuration template:

   ```bash
   cp config/config.example.php config/config.php
   ```

5. Edit `config/config.php` to specify the database credentials, application URL and email settings.
6. Open the application URL in a web browser.
7. Complete the initial administrator account configuration.

VocLab automatically initializes the required database tables when connecting to a new, empty database.

For detailed instructions, system configuration and security recommendations, consult the [Installation and Administration Manual](docs/installation-admin.en.md).

## Documentation

The documentation is available in English and Spanish.

| Document | English | Español |
|---|---|---|
| User guide | [User Guide](docs/user-guide.en.md) | [Manual de usuario](docs/user-guide.es.md) |
| Installation and administration | [Installation and Administration Manual](docs/installation-admin.en.md) | [Manual de instalación y administración](docs/installation-admin.es.md) |
| API reference | [OpenAPI in English](docs/api/openapi.json) | [OpenAPI en español](docs/api/openapi.es.json) |

The user guide describes the VocLab data model, vocabulary creation, editing, validation, browsing, visualization and export.

The installation and administration manual covers system requirements, deployment, configuration, user management, customization, security and maintenance.

## Sample vocabularies

The distribution includes several sample vocabularies for exploring VocLab and testing its import, editing, validation, visualization and export features.

| Vocabulary | Format | File |
|---|---|---|
| COAR Resource Type Vocabulary | CSV | [coar.csv](docs/examples/coar.csv) |
| IPTC Media Topics | CSV | [iptc.csv](docs/examples/iptc.csv) |
| UNESCO Thesaurus | CSV | [unesco-thesaurus.csv](docs/examples/unesco-thesaurus.csv) |
| UNESCO Thesaurus | RDF/XML | [unesco.rdf](docs/examples/unesco.rdf) |
| STW Thesaurus for Economics, enriched with external mappings | Turtle | [stw_enriched.ttl](docs/examples/stw_enriched.ttl) |

See the [sample vocabulary documentation](docs/examples/README.md) for information about their original sources, licenses and modifications.

Sample vocabularies are subject to their respective licenses, independently of the VocLab software license.

## Technologies and dependencies

VocLab is developed using PHP, MySQL, HTML, CSS and JavaScript.

The following third-party libraries are included in the distribution:

| Library | Purpose |
|---|---|
| [Bootstrap](https://getbootstrap.com/) | Responsive user interface |
| [Bootstrap Icons](https://icons.getbootstrap.com/) | Interface icons |
| [Tabulator](https://tabulator.info/) | Interactive tabular data editing |
| [D3.js](https://d3js.org/) | Graph and data visualization |
| [PHPMailer](https://github.com/PHPMailer/PHPMailer) | Email delivery |
| [HARDf](https://github.com/pietercolpaert/hardf) | RDF parsing |
| [Tabler Icons](https://tabler.io/icons) | Locally embedded SVG icons for browsing views |
| [Swagger UI](https://github.com/swagger-api/swagger-ui) | Interactive API documentation generated from OpenAPI |

The bundled version of HARDf includes modifications and a custom RDF/XML parser developed for VocLab.

Third-party libraries retain their original licenses. Further information is available in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).

## Author

**Juan-Antonio Pastor-Sánchez**

University of Murcia, Spain.

ORCID: [0000-0002-1677-1059](https://orcid.org/0000-0002-1677-1059)

Research and teaching interests include knowledge organization,
information retrieval, controlled vocabularies, Semantic Web
technologies, Linked Data and knowledge graphs.

## Citation

If you use VocLab in research, teaching or software development, please cite the specific version used.

Citation metadata is available in [CITATION.cff](CITATION.cff).

When available, include the DOI associated with the corresponding release.

## Responsible use of artificial intelligence

The development of VocLab has been assisted by generative artificial intelligence tools to support software design, programming, code review, technical problem-solving and documentation.

Conceptual design, decisions regarding software architecture and functionality, as well as code review, adaptation, integration and validation, are carried out under human supervision.

The use of these tools reflects a commitment to the responsible, critical and transparent use of artificial intelligence in software development, maintaining human responsibility for the quality, functionality and evolution of the project.

## License

VocLab is distributed under the [MIT License](LICENSE).

Third-party libraries and sample vocabularies are subject to their respective licenses.

## Feedback and contributions

Bug reports, suggestions and contributions are welcome.

Please use the GitHub Issues section to report problems, propose improvements or discuss new features.
