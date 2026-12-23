# Third-Party Software Notices

VocLab incorporates third-party open-source software components to provide user interface, data editing, visualization, email delivery, RDF processing and interactive API documentation capabilities.

VocLab's own source code is distributed under the MIT License. Third-party components remain subject to their respective licenses and copyright notices.

## 1. Third-party components

| Component | Version | License | Location |
|---|---|---|---|
| Bootstrap | 5.3.3 | MIT | `assets/vendor/bootstrap/` |
| Bootstrap Icons | 1.13.1 | MIT | `assets/vendor/bootstrap-icons/` |
| Popper | 2.x (bundled with Bootstrap) | MIT | `assets/vendor/bootstrap/js/` |
| Tabulator | 6.3.1 | MIT | `assets/vendor/tabulator/` |
| D3.js | 7.9.0 | ISC | `assets/vendor/d3/` |
| PHPMailer | 7.2.0 | LGPL 2.1 | `assets/vendor/phpmailer/` |
| HARDf | Extended distribution | MIT | `assets/vendor/hardf/` |
| Tabler Icons | Selected SVG icons | MIT | Embedded in `view_vocabulary.php`; license in `assets/vendor/tabler-icons/` |
| Swagger UI | 5.36.0 | Apache 2.0 | `assets/vendor/swagger-ui/` |

## 2. Bootstrap

**Version:** 5.3.3

**Copyright:** Copyright (c) 2011-2024 The Bootstrap Authors.

**License:** MIT License.

**Website:** https://getbootstrap.com/

**Source repository:** https://github.com/twbs/bootstrap

**License file:** [assets/vendor/bootstrap/LICENSE](assets/vendor/bootstrap/LICENSE)

Bootstrap provides the responsive design framework and user interface components used by VocLab.

The distributed JavaScript bundle also includes Popper.

## 3. Bootstrap Icons

**Version:** 1.13.1

**Copyright:** Copyright (c) 2019-2024 The Bootstrap Authors.

**License:** MIT License.

**Website:** https://icons.getbootstrap.com/

**Source repository:** https://github.com/twbs/icons

**License file:** [assets/vendor/bootstrap-icons/LICENSE](assets/vendor/bootstrap-icons/LICENSE)

Bootstrap Icons provides the icons used in VocLab's navigation, buttons, actions and user interface components.

## 4. Popper

**Version:** 2.x, included in the Bootstrap 5.3.3 JavaScript bundle.

**Copyright:** Copyright (c) 2019 Federico Zivolo.

**License:** MIT License.

**Website:** https://popper.js.org/

**Source repository:** https://github.com/popperjs/popper-core

**License file:** [assets/vendor/bootstrap/LICENSE-POPPER](assets/vendor/bootstrap/LICENSE-POPPER)

Popper is distributed as part of `bootstrap.bundle.min.js` and provides positioning functionality for floating user interface elements.

## 5. Tabulator

**Version:** 6.3.1

**Copyright:** Copyright (c) 2015-2025 Oli Folkerd.

**License:** MIT License.

**Website:** https://tabulator.info/

**Source repository:** https://github.com/olifolkerd/tabulator

**License file:** [assets/vendor/tabulator/LICENSE](assets/vendor/tabulator/LICENSE)

Tabulator provides the interactive tabular editor used to create and modify vocabulary resources and their properties.

## 6. D3.js

**Version:** 7.9.0

**Copyright:** Copyright 2010-2023 Mike Bostock.

**License:** ISC License.

**Website:** https://d3js.org/

**Source repository:** https://github.com/d3/d3

**License file:** [assets/vendor/d3/LICENSE](assets/vendor/d3/LICENSE)

D3.js provides data visualization capabilities, including the graphical representation of vocabulary resources and semantic relationships.

## 7. PHPMailer

**Version:** 7.2.0

**Authors and copyright notices:**

- Marcus Bointon — Copyright 2012-2020.
- Jim Jagielski — Copyright 2010-2012.
- Andy Prevost — Copyright 2004-2009.
- Brent R. Matzelle — Original founder.
- PHPMailer contributors.

**License:** GNU Lesser General Public License, version 2.1 (LGPL 2.1).

**Source repository:** https://github.com/PHPMailer/PHPMailer

**License file:** [assets/vendor/phpmailer/LICENSE](assets/vendor/phpmailer/LICENSE)

PHPMailer provides email creation and delivery functionality, particularly for password recovery.

The library is distributed as a separate PHP component and retains its original license and copyright notices.

PHPMailer source files are included in the VocLab distribution and remain available for inspection, modification and replacement in accordance with the applicable license.

## 8. HARDf

**Version:** Extended distribution of HARDf. The exact upstream release identifier is not available in the bundled files.

**Original copyright:** Copyright (c) 2017 Pieter Colpaert.

**License:** MIT License.

**Source repository:** https://github.com/pietercolpaert/hardf

**License file:** [assets/vendor/hardf/LICENSE](assets/vendor/hardf/LICENSE)

HARDf provides RDF processing functionality for PHP, including support for Turtle, N-Triples, N-Quads and TriG.

VocLab uses HARDf to process RDF data during vocabulary import.

### 8.1. RDF/XML extension

The bundled distribution of HARDf includes an RDF/XML parser extension developed within the VocLab project.

The extension introduces the following classes:

- `RdfXmlParser`
- `RdfXmlParserIterator`

These classes are implemented in:

- `assets/vendor/hardf/src/RdfXmlParser.php`
- `assets/vendor/hardf/src/RdfXmlParserIterator.php`

The extension provides RDF/XML parsing capabilities using the native PHP XMLReader and DOM extensions and produces RDF triples compatible with HARDf's internal data representation.

The extension is distributed under the MIT License as part of the VocLab project.

Further information about its implementation, architecture, usage, configuration and testing is available in:

[HARDf RDF/XML Parser Extension](assets/vendor/hardf/README-RDFXML.md)

The RDF/XML extension is an independent contribution developed within VocLab and should not be interpreted as an official feature of the upstream HARDf project.

The original copyright and license notices of HARDf are preserved.

## 9. Tabler Icons

**Distribution:** Selected SVG icons embedded in the vocabulary browsing interface. The upstream release number of this selection is not recorded.

**Copyright:** Copyright (c) 2020-2026 Paweł Kuna.

**License:** MIT License.

**Website:** https://tabler.io/icons

**Source repository:** https://github.com/tabler/tabler-icons

**License file:** [assets/vendor/tabler-icons/LICENSE](assets/vendor/tabler-icons/LICENSE)

VocLab uses the following Tabler icons for vocabulary browsing controls:

| Icon | Purpose |
|---|---|
| `sort-a-z` | Alphabetical browsing |
| `list-tree` | Hierarchical browsing |
| `category-2` | Collection browsing |
| `topology-star-3` | Graph visualization |
| `chart-column` | Vocabulary statistics |

The selected icons are embedded as SVG markup in `view_vocabulary.php`. Their display does not require the Tabler icon font, an external CDN or the complete Tabler Icons package.

The original copyright and MIT license notice are retained in the distribution.

## 10. Swagger UI

**Version:** 5.36.0.

**Copyright notice:** Copyright 2020-2021 SmartBear Software Inc., as stated in the bundled NOTICE file.

**License:** Apache License, Version 2.0.

**Website:** https://swagger.io/tools/swagger-ui/

**Source repository:** https://github.com/swagger-api/swagger-ui

**Bundled release:** https://github.com/swagger-api/swagger-ui/tree/v5.36.0

**License and notice files:**

- [assets/vendor/swagger-ui/LICENSE](assets/vendor/swagger-ui/LICENSE)
- [assets/vendor/swagger-ui/NOTICE](assets/vendor/swagger-ui/NOTICE)
- [assets/vendor/swagger-ui/swagger-ui-bundle.js.LICENSE.txt](assets/vendor/swagger-ui/swagger-ui-bundle.js.LICENSE.txt)

Swagger UI provides the interactive documentation available at `/api/docs/`. It displays the OpenAPI definition and allows read-only requests to the implemented JSKOS and Skosmos operations.

The distribution includes the browser JavaScript bundle, stylesheet, source maps and license notices. These files are served locally without requiring Composer, npm or a build process during installation.

VocLab provides its own documentation page and OpenAPI definitions. These application-specific files are separate from the Swagger UI distribution.

Dependencies incorporated into the JavaScript bundle retain their respective licenses and copyright notices. Their bundled notices are preserved in `swagger-ui-bundle.js.LICENSE.txt`.

Redistribution must preserve the applicable license and notice files.

## 11. License scope

The MIT License governing VocLab's own source code does not replace or supersede the licenses applicable to third-party components.

Redistribution of VocLab must preserve the applicable copyright notices, license texts and other notices required by the licenses of the included components.

Third-party software remains subject to the terms and conditions of its respective licenses.

## 12. Sample vocabularies

The sample vocabularies included in `docs/examples/` are not covered by the VocLab software license.

Their original sources, copyright notices, licenses and modifications are documented separately in:

[Sample Vocabulary Notices](docs/examples/README.md)