**English** | [Español](user-guide.es.md)

[Home](../README.md) | **User Guide** | [Installation and Administration](installation-admin.en.md)

# VocLab: User Guide

**VocLab version** 1.0  
**Date** November 2026

## Table of contents

- [1. Introduction](#1-introduction)
- [2. Accessing VocLab](#2-accessing-voclab)
- [3. Home page and navigation](#3-home-page-and-navigation)
- [4. Creating vocabularies](#4-creating-vocabularies)
- [5. Data structure and organization](#5-data-structure-and-organization)
- [6. Managing concepts and labels](#6-managing-concepts-and-labels)
- [7. Semantic relationships](#7-semantic-relationships)
- [8. Concept schemes and collections](#8-concept-schemes-and-collections)
- [9. Mappings to other vocabularies](#9-mappings-to-other-vocabularies)
- [10. Editing vocabularies](#10-editing-vocabularies)
- [11. Validation and error correction](#11-validation-and-error-correction)
- [12. Browsing and visualizing vocabularies](#12-browsing-and-visualizing-vocabularies)
- [13. Statistics and indicators](#13-statistics-and-indicators)
- [14. Exporting vocabularies](#14-exporting-vocabularies)
- [15. Deleting vocabularies](#15-deleting-vocabularies)
- [16. Managing permissions and collaborators](#16-managing-permissions-and-collaborators)
- [17. Troubleshooting](#17-troubleshooting)
- [Appendix A. Quick field reference](#appendix-a-quick-field-reference)
- [Appendix B. SKOS property reference](#appendix-b-skos-property-reference)
- [Appendix C. Recommendations for developing vocabularies](#appendix-c-recommendations-for-developing-vocabularies)

## 1. Introduction

VocLab is a web application for creating, editing, validating, browsing and exporting controlled vocabularies. It represents vocabularies according to the principles of SKOS (**Simple Knowledge Organization System**), a W3C data model for describing knowledge organization systems such as thesauri, taxonomies and concept lists.

VocLab stores vocabulary data in a tabular structure. Each row represents a resource, and the columns hold its labels, definitions, notes and semantic relationships.

VocLab provides tools for the following tasks.

- Create vocabularies from tabular files (CSV or TSV) and RDF files (Turtle, N-Triples and RDF/XML).
- Edit vocabulary content in a table editor.
- Organize concepts through hierarchical and associative relationships.
- Add labels in multiple languages.
- Document concepts with definitions and notes.
- Check vocabulary validity and consistency.
- Explore concepts in different views.
- Consult vocabulary statistics.
- Export vocabularies in tabular and RDF formats.

VocLab is designed for working with structured vocabularies. You define relationships using resource identifiers in the table and can then explore the resulting hierarchies visually.

### Basic concepts

The following terms are used throughout this guide.

| Term | Description |
|---|---|
| Controlled vocabulary | An organized set of concepts used to represent a domain of knowledge consistently. |
| Concept | A unit of knowledge represented by an identifier and described through labels, annotations and relationships. |
| Preferred label | The main designation used to identify a concept in a given language. |
| Alternative label | An equivalent designation that helps users find a concept alongside its preferred label. |
| Hidden label | A variant that helps users find a concept and is generally kept out of its displayed designations. |
| Hierarchical relationship | A relationship between concepts at different levels of generality or specificity. |
| Associative relationship | A semantic link between concepts that do not lie on the same hierarchical path. |
| Concept scheme | An organized set of concepts that constitutes a knowledge organization system. |
| Collection | A group of concepts or other collections assembled according to a shared criterion. Membership is independent of the concept hierarchy. |

### User permissions

VocLab distinguishes between administrators (`admin`) and regular users (`user`).

Regular users can create vocabularies and manage those assigned to them. Their permissions determine which operations are available, including browsing, editing content, reviewing validation results, changing visibility, importing, exporting valid vocabularies and deleting vocabularies.

Administrators can manage all vocabularies and user accounts.

## 2. Accessing VocLab

Open the VocLab web address in your browser. To create or edit vocabularies, select the sign-in icon in the upper-right corner of the home page.

In the **Sign in** form, enter your username or registered email address and your password. Select **Sign in**. If your credentials are correct, VocLab opens the home page with the available vocabularies. If they are incorrect, a message appears and you can try again.

If you have forgotten your password, select **Forgot your password?** in the sign-in form.

1. Enter the email address associated with your account.
2. Submit the password reset request.
3. Check your email.
4. Open the password reset link.
5. Enter and confirm a new password.
6. Save the new password.

The link is valid for **30 minutes** and can be used once. If it expires, request another one. For security, VocLab gives the same response whether or not the address belongs to an existing account. It also limits repeated requests for the same account within a 60-second interval while the recent request remains on record.

Use the language selector to choose the interface language. Languages appear under their own names, such as **Español** and **English**. Both are included in the initial distribution.

VocLab keeps the selected language for the session. If you have not selected a language, it uses your account preference or the application default.

**The interface language is independent of the vocabulary languages.** You can use VocLab in English while working with a vocabulary that has labels in Spanish, English and French.

To sign out, select the sign-out icon in the upper-right corner. This ends your session and returns you to the public area of VocLab. Sign out after using a shared computer.

## 3. Home page and navigation

After you sign in, VocLab opens the home page, where you can browse and manage vocabularies.

**My vocabularies** lists the vocabularies you can manage. Public vocabularies belonging to other users appear in a separate section.

Vocabulary listings provide the following information.

| Field | Description |
|---|---|
| Title | Name of the vocabulary. |
| Description | Summary of its content. |
| Languages | Languages used in its labels and documentation. |
| Status | Validation result. |
| Visibility | Whether the vocabulary is public or private. |
| Updated | Date of the last modification. |
| Actions | Available operations. |

VocLab uses the following validation statuses.

- **Valid** means the vocabulary has passed validation. It can be browsed and exported.
- **Pending** means the vocabulary has issues or still needs to pass validation. You can review it and edit it to correct the reported issues.
- **Invalid** is a status VocLab can use for content that fails validation. In the usual creation and editing workflows, vocabularies with errors are kept as pending for review.

### Vocabulary visibility

Vocabularies can be public or private.

- **Public** vocabularies are available to visitors without signing in once they pass validation.
- **Private** vocabularies are available to users with the appropriate permissions.

### Available operations

- **View** opens the vocabulary for browsing.
- **Review** shows validation errors in a pending vocabulary.
- **Edit** opens the vocabulary metadata and content for editing.
- **Delete** removes the vocabulary after confirmation.

The available actions depend on the vocabulary status and your permissions.

## 4. Creating vocabularies

### Preparing a vocabulary

In VocLab, you can create a vocabulary from scratch or import an existing one. To import a vocabulary, use a tabular file that follows the VocLab structure (CSV, TSV, TXT or TBL), or a SKOS vocabulary in Turtle, N-Triples or RDF/XML.

1. Sign in and select **New vocabulary**.
2. Enter the vocabulary metadata.
3. Leave the **Source file** field empty to start from scratch. To import an existing vocabulary, select its file.
4. Set the vocabulary visibility and select **Save**.

If you leave the **Source file** field empty, VocLab creates a concept scheme with no concepts or collections. The title becomes the scheme’s preferred label. If you enter a description, it becomes the scheme’s definition. VocLab assigns both values to the first language in the list of available languages. After saving, open the table editor to add your first resources.

The creation form uses the following metadata fields.

- **Title** identifies the vocabulary. Use a name that describes its content, such as `Video game genre vocabulary`.
- **Description** explains the purpose and scope of the vocabulary. An example is `Controlled vocabulary for representing video game genres according to their gameplay mechanics and narrative characteristics.`
- **Base URI** provides the basis for constructing resource identifiers. With the base URI `https://ejemplo.org/vocabularios/videojuegos/` and the resource code `VG001`, VocLab can construct the URI `https://ejemplo.org/vocabularios/videojuegos/VG001`. The base URI must be a valid URL. Use a stable base URI because it forms part of the resource identifiers in RDF exports.
- **Prefix** is an abbreviation that identifies the vocabulary, such as `vg`. Enter it without a trailing colon.
- **Available languages** is a comma-separated list of language codes, such as `es,en,fr`. VocLab uses these codes to validate labels and other language-tagged fields. When importing a file, include all the languages used in its labels.

### The import process

During import, VocLab may detect structural or labeling errors. You can review and correct them by editing the data in VocLab. The vocabulary becomes available for browsing once it passes validation.

| Check | Examples |
|---|---|
| **Structure** | Header, number of columns and resource types. |
| **Identification** | Each resource has a unique code. |
| **Labels and languages** | A valid preferred label is present, language codes are declared, and each resource has at most one preferred label per language. |
| **Relationships** | Referenced resources exist and have the expected types, hierarchies contain no cycles, and hierarchical and associative relationships are consistent. |

When importing RDF, VocLab extracts the resources and properties supported by its tabular model. Properties outside the template and files with multiple concept schemes can produce omissions or warnings. The resulting table is the content that VocLab allows you to edit and validate.

After importing an RDF file, the vocabulary owner can open the **Import report** on the vocabulary viewing page. The report lists the file name and format, the date, validation results, statistics and warnings. It can be downloaded as a TXT file.

Warnings identify elements that VocLab omitted or transformed during conversion. VocLab keeps the report from the most recent RDF import as a record of that conversion, including after edits in the table editor. Replacing the source with another RDF file creates a new report. Replacing it with a tabular file removes the previous report.

## 5. Data structure and organization

VocLab uses a tabular model in which each row represents a concept, a collection or a concept scheme. The first row contains the column names. The template has **sixteen columns**. Keep them in the order shown below, including columns with empty cells.

| Column | Content |
|---|---|
| `resource_type` | Resource type. |
| `code` | Local resource identifier. |
| `prefLabel` | Preferred labels. |
| `altLabel` | Alternative labels. |
| `hiddenLabel` | Hidden labels. |
| `notation` | Notations or additional codes. |
| `definition` | Definitions. |
| `scopeNote` | Scope notes. |
| `broader` | Codes of broader concepts. |
| `related` | Codes of related concepts. |
| `memberOf` | Codes of collections to which the resource belongs. |
| `exactMatch` | URIs of external concepts with an exact match. |
| `closeMatch` | URIs of external concepts with a close match. |
| `broadMatch` | URIs of broader external concepts. |
| `narrowMatch` | URIs of narrower external concepts. |
| `relatedMatch` | URIs of external concepts with an associative relationship. |

The `resource_type` column accepts the following values.

| Value | Meaning | SKOS class |
|---|---|---|
| `concept` | A concept in the vocabulary. | `skos:Concept` |
| `collection` | A collection of resources. | `skos:Collection` |
| `conceptscheme` | A concept scheme. | `skos:ConceptScheme` |

Enter `resource_type` values exactly as shown in the table. For the meaning of the five mapping columns, see [9. Mappings to other vocabularies](#9-mappings-to-other-vocabularies).

### Resource identification

The `code` column contains the local identifier of each resource. Codes must be unique within the vocabulary. VocLab uses them to construct resource URIs and establish internal relationships.

For example, with the base URI `https://ejemplo.org/coar/` and the code `c_6501`, the concept URI is `https://ejemplo.org/coar/c_6501`.

### Multivalued fields

In tabular files, use `|` to separate multiple values in a cell.

```text
c_8712|c_6214|c_4567
```

The same separator is used in language-tagged fields.

```text
Acción@es|Action@en
```

In a CSV file, commas delimit columns. When a comma is part of the text in a cell, enclose the cell value in CSV quotes.

### Language-tagged fields

Use `value@language` to indicate the language of a value. For example, `artículo@es`. Separate multiple values with `|`.

```text
artículo@es|journal article@en
```

This syntax applies to `prefLabel`, `altLabel`, `hiddenLabel`, `definition` and `scopeNote`. VocLab also accepts it in `notation`. For required language-tagged fields, use a language declared in the vocabulary’s list of available languages.

## 6. Managing concepts and labels

### Creating concepts

To add a concept, insert a row with `concept` in the `resource_type` column. This resource type corresponds to `skos:Concept`.

| `resource_type` | `code` | `prefLabel` |
|---|---|---|
| `concept` | `c_6501` | `artículo@es` |

You can initially leave other columns empty when there is no information to add. Add concepts to the source file before uploading it or add them directly in the VocLab table editor.

The `prefLabel` column contains the main designations of a resource and corresponds to `skos:prefLabel`. A concept can have preferred labels in multiple languages.

```text
journal article@en|artículo@es|articolo in rivista@it|article@fr
```

VocLab checks that a resource has at most one preferred label per language and a valid preferred label in at least one of the languages declared for the vocabulary.

### Alternative labels

The `altLabel` column contains alternative designations and corresponds to `skos:altLabel`.

```text
article@en|journal articles@en|paper@en
```

Alternative labels record synonyms, terminology variants and other designations that help users retrieve concepts. The preferred label remains the resource’s main designation in each language.

### Hidden labels

The `hiddenLabel` column contains terms that can help users find a concept and are generally kept out of its displayed designations. It corresponds to `skos:hiddenLabel`.

Use hidden labels for spelling variants, common misspellings or other search terms.

```text
articulo cientifico@es
```

Use this field selectively to avoid ambiguity.

### Notations

The `notation` column stores classification codes or other notations associated with resources. It corresponds to `skos:notation`.

```text
GEN-001
```

Notations are useful for classification codes, standardized abbreviations and system-specific identifiers. VocLab uses `code` as the local identifier for internal relationships.

### Definitions

The `definition` column explains the meaning of a resource and corresponds to `skos:definition`.

```text
Publicación académica que presenta resultados de una investigación o sintetiza el conocimiento sobre un tema.@es
```

A definition should clearly identify the characteristics that distinguish the concept. To include definitions in multiple languages, separate them with `|`.

### Scope notes

The `scopeNote` column explains how to use a concept within the vocabulary and corresponds to `skos:scopeNote`.

```text
Utilizar para trabajos de investigación publicados en revistas académicas.@es
```

Scope notes are particularly useful when concepts are closely related or when classification decisions may be unclear.

## 7. Semantic relationships

### Hierarchical relationships

Hierarchical relationships organize concepts by levels of generality and specificity. Enter the code of the broader concept in the `broader` column.

| `resource_type` | `code` | `prefLabel` | `broader` |
|---|---|---|---|
| `concept` | `c_2659` | `publicación periódica@es` | |
| `concept` | `c_0640` | `revista@es` | `c_2659` |
| `concept` | `c_2fe3` | `periódico@es` | `c_2659` |

Here, `c_2659` is the broader concept, while `c_0640` and `c_2fe3` are narrower concepts. VocLab derives the inverse relationship to display narrower concepts. These relationships correspond to `skos:broader` and `skos:narrower`.

### Hierarchies with multiple levels

Hierarchical relationships can be chained to represent several levels.

```text
publicación periódica
    │
    └── periódico
            │
            └── artículo de periódico
```

Each concept should list the code of its immediate broader concept in `broader`.

### Multiple hierarchical relationships

A concept can have more than one broader concept. Separate their codes with `|`.

```text
c_18cf|c_1278
```

Use multiple broader concepts when the knowledge structure warrants multiple classification. For a thematic association, use `related`.

### Associative relationships

Use the `related` column to link concepts that are semantically associated. The column corresponds to `skos:related`. Enter the code of the other concept in the column.

| `resource_type` | `code` | `prefLabel` | `related` |
|---|---|---|---|
| `concept` | `c_ddb1` | `conjunto de datos@es` | `c_ab20` |
| `concept` | `c_ab20` | `plan de gestión de datos@es` | `c_ddb1` |

**VocLab reports a validation error when an associative relationship connects concepts on the same hierarchical path.** A chain of hierarchical relationships already connects those concepts.

### Relationship validation

VocLab checks that the codes entered in `broader`, `related` and `memberOf` refer to existing resources. It also detects issues such as the following.

- References to codes that do not exist.
- Cycles in hierarchical relationships.
- Associative relationships between concepts on the same hierarchical path.
- Invalid references to collections.
- Cycles in collection membership.

For example, this circular hierarchy produces a validation error:

```text
c_2659 → c_0640 → c_0812 → c_2659
```

## 8. Concept schemes and collections

VocLab represents a concept scheme using the `conceptscheme` resource type, which corresponds to `skos:ConceptScheme`. A scheme identifies the knowledge organization system to which the concepts belong.

| `resource_type` | `code` | `prefLabel` |
|---|---|---|
| `conceptscheme` | `cs_coar` | `Vocabulario controlado para tipos de recursos@es` |

VocLab allows one `conceptscheme` per vocabulary. Concepts with an empty `broader` field are treated as root concepts.

| `code` | `prefLabel` | `broader` |
|---|---|---|
| `c_ddb1` | `conjunto de datos@es` | |
| `c_5ce6` | `software@es` | |

Root concepts can serve as entry points to the hierarchy. VocLab identifies them by the absence of broader relationships.

### 8.3. Collections

Collections group resources according to a shared criterion. Membership is independent of hierarchical relationships between concepts.

Use the `collection` resource type, which corresponds to `skos:Collection`.

| `resource_type` | `code` | `prefLabel` |
|---|---|---|
| `collection` | `col_001` | `documentos científicos@es` |

Enter the collection code in the resource’s `memberOf` column. In RDF, VocLab represents membership with `skos:member`, from the collection to its member.

| `resource_type` | `code` | `prefLabel` | `memberOf` |
|---|---|---|---|
| `concept` | `c_6501` | `artículo@es` | `col_001` |
| `concept` | `c_18ws` | `informe científico@es` | `col_001` |

Codes in `memberOf` must identify resources of type `collection`. A resource can belong to multiple collections.

```text
col_001|col_003
```

A collection can also belong to another collection. Use `memberOf` to create nested collections and ensure that membership does not form a cycle. A collection can contain concepts and other collections. Membership applies to the collection indicated directly in `memberOf`. Use `broader` to define hierarchical relationships between concepts.

## 9. Mappings to other vocabularies

Mappings link a VocLab concept to concepts in other vocabularies. In the concept’s row, enter the external concept’s URI in the column that corresponds to the relationship.

| Column | SKOS property | When to use it |
|---|---|---|
| `exactMatch` | `skos:exactMatch` | The concepts are equivalent and can be used interchangeably across a wide range of information retrieval applications. |
| `closeMatch` | `skos:closeMatch` | The concepts are similar enough to be used interchangeably in some information retrieval applications. |
| `broadMatch` | `skos:broadMatch` | The external concept is broader than the VocLab concept. |
| `narrowMatch` | `skos:narrowMatch` | The external concept is narrower than the VocLab concept. |
| `relatedMatch` | `skos:relatedMatch` | The concepts are associatively related. |

Use these columns in rows of type `concept`. VocLab checks that target identifiers are valid URIs, IRIs or URNs. To enter several targets in one cell, use one identifier per line in the table editor. In a tabular file, separate identifiers with `|`.

Before adding a mapping, read the description of the external concept and check its scope. Concepts with similar labels can have different meanings.

## 10. Editing vocabularies

After signing in, select **Edit** on the home page for a vocabulary you have permission to edit. The editing interface has two tabs, **Metadata** and **Content**.

### Metadata

The **Metadata** tab lets you change the title, description, base URI, prefix, available languages and public visibility. You can also import a new source file to replace the vocabulary content. Select **Save changes** to apply your changes.

### Editing content

The **Content** tab contains a table editor based on Tabulator. You can edit cells, search the table, add or delete rows, sort columns, move between pages and select the number of records displayed per page.

To edit a value, locate its row, select the cell and enter the new value. Press Enter or select another cell to confirm the cell edit.

The editor shows multivalued fields as one value per line. For example:

```text
journal article@en
artículo@es
articolo in rivista@it
article@fr
```

When you save, VocLab converts the line-separated values to the tabular format:

```text
journal article@en|artículo@es|articolo in rivista@it|article@fr
```

To add a resource, select the **Add** button that corresponds to where you want to insert the row. Enter a unique identifier, add the necessary labels and relationships, and select **Save changes**. New rows must meet the same requirements as imported rows.

To delete a resource, select its row, select **Delete selected row** and confirm. Then select **Save changes**. Before deleting a resource, check whether other rows reference its code. Update any affected references in `broader`, `related` or `memberOf` to avoid validation errors.

### Search and pagination

The editor’s global search field finds rows by values in their columns, including resource labels, codes, relationships and other field values. Clear the search to display the full table again.

The editor initially displays fifteen records per page. You can change the page size and use the navigation controls to move between pages.

### Saving changes

After editing metadata or content, select **Save changes**. VocLab processes the changes and runs validation again. The vocabulary is marked **Valid** if it passes. If errors are detected, it can be kept as **Pending** and corrected later.

**Select Save changes to commit cell edits to the vocabulary.**

## 11. Validation and error correction

VocLab checks the vocabulary structure and consistency when it is created and after changes are saved. These checks help ensure that resources can be interpreted and exported correctly.

For tabular files such as CSV or TBL, VocLab checks the columns and the number of fields in each row.

| Check | Examples |
|---|---|
| **Structure** | Header, column count and resource types. |
| **Identification** | Missing or duplicate codes. |
| **Labels and languages** | Valid preferred labels, declared language codes, and at most one preferred label per language and resource. |
| **Relationships** | Existence and type of referenced resources, absence of cycles, and consistency between hierarchical and associative relationships. |

Review the vocabulary table to correct these issues.

### Identification errors

VocLab checks for missing or duplicate identifiers, and for missing or unsupported resource types.

### Label errors

VocLab checks that each resource has a preferred label, that its language is specified and declared for the vocabulary, and that the same language does not occur twice among the resource’s preferred labels.

The same language declarations apply to other language-tagged fields. If a vocabulary declares only `es,en`, add `fr` to its available languages before entering a value such as `article@fr`.

### Relationship errors

VocLab checks for references to missing resources, circular hierarchies, associative relationships between concepts on the same hierarchical path, membership references to resources that are not collections, and cycles in collection membership. Review resource codes and the structure of the relationships to correct these issues.

### Reviewing a pending vocabulary

For a vocabulary marked **Pending**, select **Review** to see the validation errors. The messages may identify the rows and resources involved. Resolve all errors to make the vocabulary available for browsing.

### Review recommendations

Before completing a vocabulary, check the following points.

- Each resource has a unique identifier.
- Preferred labels are appropriate and their languages are declared correctly.
- Hierarchical relationships contain no cycles.
- Associative relationships are justified.
- References point to existing resources.
- Definitions and notes are consistent.
- Collections contain the intended resources.

Automatic validation checks formal rules and selected semantic constraints. Editorial review is still needed to assess terminology and conceptual choices.

## 12. Browsing and visualizing vocabularies

Once a vocabulary passes validation, you can explore its concepts and relationships in several views. The **navigation panel** lets you select a view. The **information panel** shows the selected resource’s labels, properties and relationships.

The **A-Z** view lists concepts alphabetically by label. Use it to find a concept by name, review vocabulary terminology or browse concepts across different branches. Select a concept to open its record.

The **Hierarchy** view shows broader and narrower relationships. It starts with root concepts, which have no broader concept. Expand a branch to explore its narrower concepts and examine how the vocabulary is organized.

The **Collections** tab lets you browse collections and subcollections. Within a collection, VocLab displays hierarchical relationships among **its direct concept members**. A concept whose broader concept falls outside the collection can appear as a root within that collection. The expansion controls distinguish collections from concepts.

Collections can represent the facets of a taxonomy. A faceted taxonomy organizes concepts along independent dimensions of classification. In VocLab, each facet can be represented by a collection. Use `memberOf` to assign concepts to collections and `broader` to define their hierarchy. The same collection structure can represent thematic groups or other selections of concepts.

Use **Graph** to explore resources and their relationships visually. The graph can reveal connections between concepts and between different areas of the vocabulary.

Depending on the selected resource and the data available, its record can show the following information.

- Code and identifier.
- Preferred, alternative and hidden labels.
- Notations.
- Definitions and scope notes.
- Broader, narrower and related concepts.
- Collections.
- External identifiers.

### Sorting by notation

Turn on **Sort by notation**, next to the vocabulary title, to browse a classification by its codes. In **Hierarchy**, VocLab sorts root concepts and the children of each branch by notation. In a concept record, the same switch sorts the lists of broader, narrower and related concepts.

When the switch is on, the notation appears in a small box before the label. Concepts without a notation appear at the end of each list. Turn the switch off to return to sorting by label. The **A-Z** view uses alphabetical order.

### Searching for resources

1. Select the search language.
2. Enter the search text.
3. Select **Search**.
4. Review the results.
5. Select the resource you want to view.

Search uses resource labels. You can search in a specific language or across all available languages. Select **Clear** to remove the query.

## 13. Statistics and indicators

Open a valid vocabulary and select **Statistics**. VocLab calculates indicators from its resources and relationships.

Statistics on vocabulary composition include:

- Total resources, and counts of concepts, collections and concept schemes.
- Languages used.
- Preferred, alternative and hidden labels.
- Notations, definitions and scope notes.

Structural statistics include:

- Hierarchical, associative and external mapping relationships.
- Root concepts and leaf concepts.
- Concepts with descendants.
- Concepts without relevant connections.
- Maximum hierarchy depth.
- Average number of narrower concepts.

VocLab also provides indicators for terminology equivalents, concept connectivity, descriptive enrichment, annotation coverage, ambiguity and external mappings. Interpret these measures in light of their definitions and the vocabulary’s domain. For example, the number of associative relationships alone cannot establish vocabulary quality.

Concept-level statistics help you examine individual concepts and their role in the vocabulary. Use them to identify concepts with limited documentation or few relationships.

Download statistics as CSV to analyze them in a spreadsheet or other data analysis tool, compare vocabulary versions or document the results of an activity.

## 14. Exporting vocabularies

VocLab can export vocabularies that have passed validation.

| Format | Extension | Use |
|---|---|---|
| CSV | `.csv` | Editing and exchanging tabular data. |
| TBL | `.tbl` | Exchanging tab-separated data. |
| Turtle | `.ttl` | Representing RDF in a compact text syntax. |
| RDF/XML | `.rdf` | Representing RDF in XML. |

CSV and TBL preserve the vocabulary’s column structure. RDF formats represent resources and relationships through URIs and SKOS properties. Download options are available on the vocabulary viewing page.

### RDF export

During RDF export, VocLab converts tabular data into a SKOS representation. It includes resource URIs, resource types, labels and concept scheme membership and generates the following statements.

| Statement or property | Purpose |
|---|---|
| `rdf:type skos:ConceptScheme` | Identifies the concept scheme. |
| `rdf:type skos:Concept` | Identifies each concept. |
| `skos:inScheme` | Links each concept to its scheme. |

VocLab uses the base URI in the vocabulary metadata as the scheme URI. It adds `skos:inScheme` to each concept automatically. You can omit an `inScheme` column from the tabular file.

#### Identifying top concepts

VocLab treats concepts with an empty `broader` field as top concepts. It generates these properties:

| Property | Purpose |
|---|---|
| `skos:topConceptOf` | Links a top concept to its scheme. |
| `skos:hasTopConcept` | Links the scheme to one of its top concepts. |

#### Generating hierarchical and associative relationships

In tabular files, the `broader` column identifies the broader concept. During RDF export, VocLab generates the relationship in both directions.

- `skos:broader` links the narrower concept to the broader concept.
- `skos:narrower` links the broader concept to the narrower concept.

VocLab also exports `skos:related` in both directions, even when it is entered in only one of the concept rows.

#### Representing collections

VocLab identifies collections using `skos:Collection`. It converts the `memberOf` values to `skos:member` statements that link each collection to its members.

#### Summary of automatically generated properties

| RDF or SKOS class or property | How VocLab generates it |
|---|---|
| `skos:ConceptScheme` | From the vocabulary’s base URI. |
| `skos:Concept` | From resources of type `concept`. |
| `skos:Collection` | From resources of type `collection`. |
| `skos:inScheme` | For each concept’s membership in the scheme. |
| `skos:topConceptOf` | For each concept with no `broader` relationship. |
| `skos:hasTopConcept` | As the inverse link from the scheme to each top concept. |
| `skos:narrower` | As the inverse of `skos:broader`. |
| `skos:related` | In both directions, even if entered in only one direction. |
| `skos:member` | From `memberOf` values. |

VocLab generates these complementary statements during RDF export, so the table only needs to contain the relationships and values used as input.

### Export conditions

You can export a vocabulary once it has passed validation and you have the appropriate access.

- Signed-in users can export vocabularies assigned to them.
- Administrators can export any valid vocabulary.
- Visitors can export valid public vocabularies without signing in.

These conditions apply to tabular and RDF exports.

Before exporting, check that resource identifiers are unique and stable, the base URI is correct, preferred labels are appropriate, language codes are valid, relationships are justified, references point to valid resources, and definitions and notes provide sufficient information. Confirm that the vocabulary has passed validation.

If you plan to use the vocabulary in another tool, review the exported RDF and check that its classes, properties and identifiers fit the intended data model. The conversion generates the RDF representation. Editorial review establishes whether the concepts and relationships are appropriate.

## 15. Deleting vocabularies

To delete a vocabulary you are authorized to manage, select **Delete** in its entry on the home page and confirm. Deleting a vocabulary also removes its associations with users.

**Deletion is permanent.**

Before deleting a vocabulary, verify that you selected the correct one. If it is valid, download a copy. Keep the original files when needed and consult the person responsible for any shared work that uses the vocabulary.

## 16. Managing permissions and collaborators

VocLab lets several users edit a vocabulary. The owner and administrators can manage access through **Permissions** on the home page. From that page they can view assigned users, find and add collaborators, and remove collaborators to revoke their editing permissions.

Collaborators can edit concepts and collections, review validation errors, access the import report and export valid vocabularies. The owner and administrators can also edit metadata, replace the source file, change visibility, manage permissions and delete the vocabulary. The owner remains associated with the vocabulary.

## 17. Troubleshooting

**I cannot sign in.**

> Check your username or email address and password. If you have forgotten your password, use the password reset link.

**My vocabularies are missing.**

> Make sure you are signed in with the correct account. **My vocabularies** shows the vocabularies associated with your account. Public vocabularies belonging to other users appear in a separate section.

**I cannot edit a vocabulary.**

> Sign in and check that you have editing permissions for the vocabulary. Public visibility grants browsing access. Editing requires a separate permission.

**The CSV file fails validation.**

> Check the header and the file content.
>
> - The header contains all sixteen columns, with the names and order shown in [section 5](#5-data-structure-and-organization).
> - Each row has the expected number of fields and each resource has a unique code.
> - Labels include the appropriate language code.
> - Multiple values in a cell are separated with `|`.
> - Internal relationships refer to existing resource codes.
> - Mapping columns contain valid identifiers and are used in rows of type `concept`.

**Relationship errors appear.**

> Review the codes in `broader`, `related` and `memberOf`. Make sure the identifiers exist, the relationships do not create cycles, and associative relationships do not connect concepts on the same hierarchical path.

**I cannot export a vocabulary.**

> The vocabulary must have **Valid** status. If it is pending, review and correct the reported errors.

**I edited a cell, but my changes were lost.**

> Select **Save changes** to commit edits to the vocabulary. Moving to another cell or tab only confirms the cell edit.

**I deleted a concept and new errors appeared.**

> Other resources may still reference its identifier. Check `broader`, `related` and `memberOf` and remove or update any references affected by the deletion.

**A public vocabulary is unavailable when I am signed out.**

> Check that it is marked public and has **Valid** status. A vocabulary must pass validation before visitors can browse it.

## Appendix A. Quick field reference

| Field | Value or content | Example |
|---|---|---|
| `resource_type` | Resource type | `concept` |
| `code` | Local identifier | `VG001` |
| `prefLabel` | Preferred label | `Videojuegos de acción@es` |
| `altLabel` | Alternative labels | `Juegos de acción@es` |
| `hiddenLabel` | Hidden labels | `Accion@es` |
| `notation` | Additional notation | `GEN-001` |
| `definition` | Definition | `Descripción del concepto@es` |
| `scopeNote` | Scope note | `Utilizar para…@es` |
| `broader` | Code of a broader concept | `VG002` |
| `related` | Codes of related concepts | `VG005\|VG006` |
| `memberOf` | Collection code | `COL001` |
| `exactMatch` | URI of an external concept with an exact match | `https://ejemplo.org/conceptos/accion` |
| `closeMatch` | URI of an external concept with a close match | `https://ejemplo.org/conceptos/juegos-de-accion` |
| `broadMatch` | URI of a broader external concept | `https://ejemplo.org/conceptos/videojuegos` |
| `narrowMatch` | URI of a narrower external concept | `https://ejemplo.org/conceptos/plataformas` |
| `relatedMatch` | URI of an associated external concept | `https://ejemplo.org/conceptos/combate` |

Separate multiple values with `|` in tabular files. The VocLab editor displays these values on separate lines.

## Appendix B. SKOS property reference

| VocLab element | SKOS property or class |
|---|---|
| Concept | `skos:Concept` |
| Concept scheme | `skos:ConceptScheme` |
| Collection | `skos:Collection` |
| Preferred label | `skos:prefLabel` |
| Alternative label | `skos:altLabel` |
| Hidden label | `skos:hiddenLabel` |
| Notation | `skos:notation` |
| Definition | `skos:definition` |
| Scope note | `skos:scopeNote` |
| Broader concept | `skos:broader` |
| Narrower concept | `skos:narrower` |
| Associative relationship | `skos:related` |
| Collection member | `skos:member` |
| Exact match | `skos:exactMatch` |
| Close match | `skos:closeMatch` |
| Mapping to a broader external concept | `skos:broadMatch` |
| Mapping to a narrower external concept | `skos:narrowMatch` |
| Associative mapping | `skos:relatedMatch` |

## Appendix C. Recommendations for developing vocabularies

### Identification

- Use unique and stable identifiers.
- Preserve codes that are already used in relationships.
- Use a consistent base URI.
- Establish clear conventions for resource codes.

### Terminology

- Use clear and precise preferred labels.
- Avoid unnecessary duplication of terms.
- Add alternative labels when they help users find a concept.
- Record language codes accurately.
- Use scope notes to resolve ambiguity.

### Conceptual organization

- Build hierarchies based on justified conceptual relationships.
- Use associative relationships for thematic links between concepts.
- Review concepts with multiple broader concepts.
- Use collections to group resources independently of the hierarchy.
- Check consistency across branches.

### Documentation

- Add definitions where needed.
- Use scope notes to clarify how concepts should be used.
- Review mappings to external resources.
- Apply consistent cataloging and description criteria.

### Review

- Run validation after editing.
- Review reported errors and assess conceptual quality.
- Use the browsing views to identify organizational problems.
- Consult the statistics to find resources with limited documentation.
- Export copies of the vocabulary periodically.