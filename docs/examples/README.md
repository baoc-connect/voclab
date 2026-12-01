# Sample Vocabularies

The VocLab distribution includes several controlled vocabularies for demonstration, testing, teaching and research purposes.

These examples allow users to explore the VocLab data model and test vocabulary import, editing, validation, browsing, visualization, statistical analysis and export.

All vocabularies originate from external organizations and projects. Their intellectual content remains attributable to their original creators and publishers.

The [MIT License](../../LICENSE) governing the VocLab software does not apply to these datasets.

## 1. Available datasets and licenses

| Vocabulary | Format | File | License |
|---|---|---|---|
| COAR Resource Type Vocabulary | CSV | [coar.csv](coar.csv) | CC BY 4.0 |
| IPTC Media Topics | CSV | [iptc.csv](iptc.csv) | CC BY 4.0 |
| UNESCO Thesaurus | CSV | [unesco-thesaurus.csv](unesco-thesaurus.csv) | CC BY-SA 3.0 IGO |
| UNESCO Thesaurus | RDF/XML | [unesco.rdf](unesco.rdf) | CC BY-SA 3.0 IGO |
| STW Thesaurus for Economics with external mappings | Turtle | [stw_enriched.ttl](stw_enriched.ttl) | Multiple licenses (see Section 5) |

The following licenses apply to the original datasets and their respective components:

- [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/)
- [Creative Commons Attribution-ShareAlike 3.0 IGO (CC BY-SA 3.0 IGO)](https://creativecommons.org/licenses/by-sa/3.0/igo/)
- [Creative Commons CC0 1.0 Universal (CC0 1.0)](https://creativecommons.org/publicdomain/zero/1.0/)

## 2. COAR Resource Type Vocabulary

**File:** `coar.csv`

**Original title:** COAR Resource Type Vocabulary.

**Creator and publisher:** Confederation of Open Access Repositories (COAR), COAR Controlled Vocabularies Interest Group.

**Original source:** https://vocabularies.coar-repositories.org/resource_types/

**Original namespace:** `http://purl.org/coar/resource_type/`

**License:** [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/).

**Licensing information:** https://coar-repositories.github.io/vocabularies-implementation-guide/

### Description

The COAR Resource Type Vocabulary provides standardized concepts for identifying different types and genres of research resources and scholarly publications.

The version included in VocLab contains 71 concepts and one concept scheme.

### Modifications

The original vocabulary has been adapted to the VocLab CSV data model.

The conversion represents multilingual labels, definitions, hierarchical relationships and supported mappings to external vocabularies.

The distributed file is a tabular adaptation and should not be considered an official distribution of the original COAR vocabulary.

The original authorship and applicable licensing conditions must be preserved in subsequent distributions and adaptations.

## 3. IPTC Media Topics

**File:** `iptc.csv`

**Original title:** IPTC Media Topics.

**Creator and copyright holder:** International Press Telecommunications Council (IPTC).

**Original source:** https://iptc.org/standards/media-topics/

**Original namespace:** `http://cv.iptc.org/newscodes/mediatopic/`

**License:** [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/).

**Licensing information:** https://iptc.org/standards/newscodes/

### Description

IPTC Media Topics is a multilingual controlled vocabulary designed for the subject classification of news and media content.

The version included in VocLab contains 1,392 concepts.

### Modifications

The original vocabulary has been converted into the VocLab CSV data model.

The conversion represents multilingual labels, definitions, notations, hierarchical relationships and supported mappings to external resources.

The distributed file is an adaptation of the original IPTC vocabulary and is not an official IPTC distribution.

The adapted dataset is distributed under CC BY 4.0.

Copyright and intellectual authorship of the original vocabulary are attributed to IPTC.

## 4. UNESCO Thesaurus

**Files:**

- `unesco.rdf`
- `unesco-thesaurus.csv`

**Original title:** UNESCO Thesaurus.

**Creator, publisher and rights holder:** United Nations Educational, Scientific and Cultural Organization (UNESCO).

**Original source:** https://vocabularies.unesco.org/

**Original namespace:** `http://vocabularies.unesco.org/thesaurus/`

**License:** [Creative Commons Attribution-ShareAlike 3.0 IGO (CC BY-SA 3.0 IGO)](https://creativecommons.org/licenses/by-sa/3.0/igo/).

### Description

The UNESCO Thesaurus is a multidisciplinary controlled vocabulary used for subject analysis, indexing and information retrieval in areas including education, culture, natural sciences, social and human sciences, communication and information.

Two representations of the vocabulary are included in VocLab.

### RDF/XML representation

The `unesco.rdf` file provides the original RDF/XML representation obtained from the UNESCO vocabularies service.

It retains the original RDF metadata, including license and rights holder information.

### CSV representation

The `unesco-thesaurus.csv` file is an adaptation of the UNESCO Thesaurus to the VocLab tabular data model.

It contains:

- 4,500 concepts.
- 95 collections.
- One concept scheme.

### Modifications

The CSV representation has been generated by converting supported RDF classes and properties into the VocLab data model.

The conversion involves the representation of resources through local identifiers, multilingual labels, hierarchical and associative relationships, descriptive properties and collection membership.

RDF statements and structures not supported by the VocLab data model may not be preserved in the CSV representation.

The CSV adaptation is distributed under CC BY-SA 3.0 IGO, preserving the ShareAlike conditions of the original vocabulary.

UNESCO is not responsible for this adaptation or for any errors or omissions introduced during the conversion.

The inclusion of the UNESCO Thesaurus does not imply endorsement of VocLab by UNESCO.

## 5. STW Thesaurus for Economics

**File:** `stw_enriched.ttl`

**Original title:** STW Thesaurus for Economics (Standard-Thesaurus Wirtschaft).

**Original version:** 9.22.

**Original release date:** November 24, 2026.

**Creator and publisher:** ZBW – Leibniz Information Centre for Economics.

**Original source:** https://zbw.eu/stw/

**Version-specific download page:** https://zbw.eu/stw/version/9.22/download/about.en.html

**Original namespace:** `http://zbw.eu/stw/`

**Original vocabulary license:** [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/).

### Description

The STW Thesaurus for Economics is a bilingual German-English thesaurus covering economics and related subject areas.

It provides a structured conceptual representation of economic terminology and mappings to other knowledge organization systems.

The enriched version prepared for VocLab combines the original STW RDF/Turtle dataset with external semantic mapping datasets distributed separately by ZBW.

### External mappings and licenses

The enriched dataset incorporates mappings between STW and the following knowledge organization systems:

| Vocabulary | Original mapping creator | License or reuse conditions |
|---|---|---|
| [AGROVOC](https://zbw.eu/stw/version/9.22/mapping/agrovoc/about.en.html) | Food and Agriculture Organization of the United Nations (FAO) | CC BY 4.0, according to FAO's general AGROVOC reuse conditions |
| [DBpedia](https://zbw.eu/stw/version/9.22/mapping/dbpedia/about.en.html) | ZBW – Leibniz Information Centre for Economics | CC0 1.0 |
| [EuroVoc](https://zbw.eu/stw/version/9.22/mapping/eurovoc/about.en.html) | Publications Office of the European Union | CC BY 4.0, according to the Publications Office's general reuse conditions |
| [Integrated Authority File (GND)](https://zbw.eu/stw/version/9.22/mapping/gnd/about.en.html) | German National Library (DNB) and ZBW | CC0 1.0 |
| [JEL Classification](https://zbw.eu/stw/version/9.22/mapping/jel/about.en.html) | ZBW – Leibniz Information Centre for Economics | CC0 1.0 |
| [SDMX Subject-Matter Domains](https://zbw.eu/stw/version/9.22/mapping/sdmx/about.en.html) | ZBW – Leibniz Information Centre for Economics | CC0 1.0 |
| [Thesaurus for the Social Sciences (TheSoz)](https://zbw.eu/stw/version/9.22/mapping/thesoz/about.en.html) | GESIS – Leibniz Institute for the Social Sciences | CC BY 4.0 |
| [Wikidata](https://zbw.eu/stw/version/9.22/mapping/wikidata/about.en.html) | Wikidata community, with contributions from the STW thesaurus team | CC0 1.0 |

The mapping datasets have been obtained directly from the official STW distribution service maintained by ZBW. The licensing information for AGROVOC and EuroVoc is based on the general reuse conditions referenced by their respective STW mapping documentation, rather than an explicit license declaration for each individual mapping dataset.

The enriched dataset incorporates the published semantic mappings,
not complete copies of the external vocabularies.

Additional information about the original mappings and their sources is available from:

- [STW mappings](https://zbw.eu/stw/version/9.22/mapping/about.en.html)
- [STW downloads](https://zbw.eu/stw/version/9.22/download/about.en.html)
- [AGROVOC](https://www.fao.org/agrovoc/)
- [Publications Office of the European Union — Copyright and reuse conditions](https://op.europa.eu/en/web/about-us/legal-notices/publications-office-of-the-european-union-copyright)
- [GESIS Controlled Vocabularies](https://data.gesis.org/cvbrowser/en/about)

### Modifications

The VocLab project has prepared an enriched RDF/Turtle file by integrating the original STW vocabulary with separately distributed mapping datasets.

The resulting file includes external semantic relationships expressed using SKOS mapping properties:

- `skos:exactMatch`
- `skos:closeMatch`
- `skos:broadMatch`
- `skos:narrowMatch`
- `skos:relatedMatch`

The original STW metadata, copyright attribution and license information have been retained.

The contribution of the VocLab project consists of the technical integration of existing mapping data into a single RDF/Turtle file.

The intellectual authorship of the original thesaurus and semantic mappings remains attributable to their respective creators.

**Dataset integration:** Juan-Antonio Pastor-Sánchez, University of Murcia, 2026.

**ORCID:** https://orcid.org/0000-0002-1677-1059

### Licensing considerations

The original STW vocabulary is licensed under CC BY 4.0.

The incorporated mapping datasets are subject to the licenses and reuse
conditions indicated in the table above.

The technical integration of these datasets does not replace or
supersede their original licenses.

The original creators and publishers of the vocabulary and mapping
datasets are acknowledged in this document, including those responsible
for components released under CC0 1.0.

The applicable license texts are available at:

- [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/)
- [Creative Commons CC0 1.0 Universal (CC0 1.0)](https://creativecommons.org/publicdomain/zero/1.0/)

Additional reuse conditions are documented by the respective original
publishers:

- [FAO AGROVOC maintenance and licensing](https://www.fao.org/agrovoc/maintenance)
- [Publications Office of the European Union — Copyright and reuse conditions](https://op.europa.eu/en/web/about-us/legal-notices/publications-office-of-the-european-union-copyright)
- [GESIS Controlled Vocabularies](https://data.gesis.org/cvbrowser/en/about)

The enriched file is an unofficial technical integration prepared
for demonstration, research and educational purposes within VocLab.

The dataset is not covered by the MIT License applicable to the
VocLab software.

## 6. Data transformations

The CSV examples have been adapted to the internal VocLab data model to facilitate their use within the application.

These transformations may involve:

- Conversion of RDF resources into tabular records.
- Transformation of resource URIs into local identifiers.
- Representation of multilingual literals using VocLab syntax.
- Representation of multiple values within individual cells.
- Transformation of hierarchical and associative relationships into internal resource references.
- Conversion of supported external mappings.
- Conversion of collection membership relationships.
- Omission of RDF properties and structures outside the scope of the VocLab data model.

These transformations are intended to facilitate technical compatibility with VocLab.

The adapted datasets should not be considered authoritative or complete replacements for the original vocabularies.

Users requiring the complete original data should obtain them directly from their respective publishers.

## 7. License scope and attribution

The sample vocabularies are independent of the VocLab software and are not covered by its MIT License.

Their use, modification and redistribution are governed by the applicable licenses of the original datasets and incorporated components.

When redistributing these vocabularies or creating further adaptations, users must comply with the applicable licensing conditions, including, where required:

- Recognition of the original creators and publishers.
- Preservation of original copyright and license notices.
- Identification of the original data sources.
- Inclusion of links to the applicable licenses.
- Identification of modifications and adaptations.
- Compliance with ShareAlike requirements.

The inclusion of a vocabulary does not imply endorsement of VocLab by its original creators or publishers.

For information about the VocLab software license and the licenses applicable to third-party software libraries, see:

- [VocLab MIT License](../../LICENSE)
- [Third-Party Software Notices](../../THIRD_PARTY_NOTICES.md)

## 8. Updates and maintenance

The examples represent particular snapshots of external vocabularies.

VocLab does not automatically synchronize these files with their original sources.

For updated versions, users should consult the websites and repositories maintained by the corresponding organizations.

## 9. Acknowledgements

The VocLab project acknowledges the work of the organizations, institutions and communities responsible for developing, maintaining and publishing these knowledge organization systems and their semantic mappings:

- Confederation of Open Access Repositories (COAR).
- International Press Telecommunications Council (IPTC).
- United Nations Educational, Scientific and Cultural Organization (UNESCO).
- ZBW – Leibniz Information Centre for Economics.
- German National Library (DNB).
- Food and Agriculture Organization of the United Nations (FAO).
- Publications Office of the European Union.
- GESIS – Leibniz Institute for the Social Sciences.
- Wikidata community.

Their contribution to the availability of reusable controlled vocabularies facilitates research, education, knowledge organization and semantic interoperability.