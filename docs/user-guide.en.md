**English** | [Español](user-guide.es.md)

[Home](../README.md) | **User Guide** | [Installation and Administration](installation-admin.en.md)

# VocLab: User Guide

**VocLab version:** 1.2.0  
**Date:** December 2026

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

VocLab is designed for working with structured vocabularies. Relationships are defined using resource identifiers in the table, and the resulting hierarchies can then be explored visually.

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

VocLab is accessed through its web address. Creating or editing vocabularies requires authentication through the sign-in icon in the upper-right corner of the home page.

In the **Sign in** form, enter the account username or registered email address and password, then select **Sign in**. Valid credentials open the home page with the available vocabularies. Otherwise, an error message appears and another attempt can be made.

When a page requiring authentication is accessed directly, VocLab displays the sign-in form. After authentication, the user returns to the originally requested page, provided that the account has the necessary access permissions.

For password recovery, select **Forgot your password?** in the sign-in form and complete the following steps:

1. Enter the email address associated with the account.
2. Submit the password reset request.
3. Check the email account.
4. Open the password reset link.
5. Enter and confirm a new password.
6. Save the new password.

The link is valid for **30 minutes** and can be used once. An expired link requires a new request. For security, VocLab gives the same response whether or not the address belongs to an existing account. It also limits repeated requests for the same account within a 60-second interval while the recent request remains on record.

The language selector controls the interface language. Languages appear under their own names, such as **Español** and **English**. Both are included in the initial distribution.

The selected language is retained for the session. Without an explicit selection, VocLab uses the preferred language stored in the account or the application default.

**The interface language is independent of the vocabulary languages.** For example, an English interface can be used with a vocabulary containing labels in Spanish, English and French.

Selecting the sign-out icon in the upper-right corner ends the session and returns to the sign-in page. Signing out is recommended after using a shared computer.

### My profile

After authentication, selecting the user's name in the header opens **My profile**.

The form allows the following information to be changed:

- **Full name:** the name displayed in the interface. This does not change the username used to sign in.
- **Email address:** must have a valid format and must not belong to another account.
- **Preferred language:** is stored in the account and applied to the interface after saving.
- **Password:** requires the current password and the new password entered twice.

Changing the email address also requires the current password.

Leaving both new-password fields empty preserves the existing password. Select **Save changes** to apply modifications or **Cancel** to leave without saving.

Changing the email address or password invalidates the account's other sessions and outstanding password reset links. The session used to make the change remains active.

The personal profile does not allow changes to the username or role. These operations are handled through user administration.

## 3. Home page and navigation

The VocLab home page provides access to vocabulary browsing and management. The available listings depend on the user's access profile.

- **Anonymous visitors**: Can browse the catalogue of public vocabularies that have passed validation.
- **Administrators**: Have two separate listings, one for public vocabularies and another for private vocabularies.
- **Authenticated regular users**: Have a listing of public vocabularies belonging to other users and a second listing named **My vocabularies**, which includes both their own vocabularies and those assigned to them as collaborators.

The following fields are displayed in each listing:

| Field | Public catalogue | Administrator | My vocabularies |
|---|---|---|---|
| ID | | Yes | Yes |
| Alias | | Yes | Yes |
| Title | Yes | Yes | Yes |
| Description | Yes | Yes | Yes |
| Creator | | Yes | |
| Languages | Yes | Yes | Yes |
| Creation date | | Yes | Yes |
| Actions | | Yes | Yes |

Vocabularies are initially sorted alphabetically by title. Select a vocabulary title to open it for browsing.

**Searching and sorting vocabularies**

Each listing provides a search field for filtering its contents:

- The public catalogue supports searching by title or description.
- Administrator listings support searching by alias, title, description or creator.
- **My vocabularies** supports searching by alias, title or description.

Filtering is performed as text is entered, regardless of letter case or accents. Each listing displays the number of matching vocabularies relative to the total number available.

Management listings allow vocabularies to be sorted by any data column. Select the corresponding column header button to change the sorting criterion or direction.

VocLab uses the following validation statuses.

- **Valid** means the vocabulary has passed validation. It can be browsed and exported.
- **Pending** means the vocabulary has issues or still needs to pass validation. It can be reviewed and edited to correct the reported issues.
- **Invalid** is a status VocLab can use for content that fails validation. In the usual creation and editing workflows, vocabularies with errors are kept as pending for review.

### Vocabulary visibility

Vocabularies can be public or private.

- **Public** vocabularies are available to visitors without signing in once they pass validation.
- **Private** vocabularies are available to users with the appropriate permissions.

### Available operations

Selecting a **vocabulary title** opens it. The **Actions** column contains the management operations available according to the user's permissions:

- **Edit:** modifies vocabulary metadata or content.
- **Permissions:** manages authorized collaborators.
- **Delete:** removes the vocabulary after confirmation.

Vocabularies awaiting validation must be reviewed through the editing interface to correct their errors before browsing and export become available.

## 4. Creating vocabularies

### Preparing a vocabulary

VocLab supports creating a vocabulary from scratch or importing an existing one. To import a vocabulary, use a tabular file that follows the VocLab structure (CSV, TSV, TXT or TBL), or a SKOS vocabulary in Turtle, N-Triples or RDF/XML.

1. Sign in and select **New vocabulary**.
2. Enter the vocabulary metadata.
3. Leave the **Source file** field empty to start from scratch. To import an existing vocabulary, select its file.
4. Set the vocabulary visibility and select **Save**.

If the **Source file** field is left empty, VocLab creates a concept scheme with no concepts or collections. The title becomes the scheme’s preferred label. If a description is provided, it becomes the scheme’s definition. VocLab assigns both values to the first language in the list of available languages. After saving, open the table editor to add the first resources.

The creation form uses the following metadata fields.

- **Alias** is a mandatory and unique vocabulary identifier within the VocLab installation. It can contain up to 64 characters: ASCII letters, numbers, hyphens (`-`) and underscores (`_`). It is stored in lowercase. Example: `video-games-2026`. It is used to generate vocabulary browsing, management and export URLs. The alias is independent of the vocabulary prefix and base URI.
- **Title** identifies the vocabulary. Use a name that describes its content, such as `Video game genre vocabulary`.
- **Description** explains the purpose and scope of the vocabulary. An example is `Controlled vocabulary for representing video game genres according to their gameplay mechanics and narrative characteristics.`
- **Base URI** provides the basis for constructing resource identifiers. With the base URI `https://ejemplo.org/vocabularios/videojuegos/` and the resource code `VG001`, VocLab can construct the URI `https://ejemplo.org/vocabularios/videojuegos/VG001`. The base URI must be a valid URL. Use a stable base URI because it forms part of the resource identifiers in RDF exports.
- **Prefix** is a required vocabulary abbreviation, such as `vg`. It must start with an ASCII letter and contain only ASCII letters, numbers, hyphens or underscores. Enter it without the trailing colon. A standard prefix, such as `rdf` or `skos`, cannot be associated with a different namespace IRI.
- **Available languages** is a comma-separated list of language codes, such as `es,en,fr`. VocLab uses these codes to validate labels and other language-tagged fields. When importing a file, include all the languages used in its labels.

### The import process

During import, VocLab may detect structural or labeling errors. These errors can be reviewed and corrected by editing the data in VocLab. The vocabulary becomes available for browsing once it passes validation.

| Check | Examples |
|---|---|
| **Structure** | Header, number of columns and resource types. |
| **Identification** | Each resource has a unique code. |
| **Labels and languages** | A valid preferred label is present, language codes are declared, and each resource has at most one preferred label per language. |
| **Relationships** | Referenced resources exist and have the expected types, hierarchies contain no cycles, and hierarchical and associative relationships are consistent. |

RDF import converts selected SKOS resources to VocLab’s tabular structure. Additional properties, additional RDF classes and blank-node structures connected to those properties are preserved in `otherProperties`. Namespace declarations are also recovered. Resource selection and conversion can produce warnings; always review the import report.

After importing an RDF file, the vocabulary owner can open the **Import report** on the vocabulary viewing page. The report lists the file name and format, the date, validation results, statistics and warnings. It can be downloaded as a TXT file.

Warnings identify elements that VocLab omitted or transformed during conversion. VocLab keeps the report from the most recent RDF import as a record of that conversion, including after edits in the table editor. Replacing the source with another RDF file creates a new report. Replacing it with a tabular file removes the previous report.

## 5. Data structure and organization

VocLab uses a tabular model in which each row represents a concept, a collection or a concept scheme. The first row contains the column names.

The format retains the **sixteen original columns**, in their specified order, and accepts an optional final column named `otherProperties`. Existing sixteen-column files remain compatible. Including the additional column gives seventeen columns. Retain columns even when their cells are empty.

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
| `otherProperties` | Additional RDF properties; optional final column. |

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

Use `\|` to include a literal pipe within a stored value without treating it as a separator. A literal backslash is represented by `\\`.

For example, this cell contains two values:

```text
Information \| Documentation@en|Información@es
```

The table editor displays them as two lines:

```text
Information | Documentation@en
Información@es
```

In the grid, type a normal pipe within the text and use one line per value. VocLab applies storage escapes automatically when saving and decodes them when displaying the content.

The `otherProperties` column also recognizes quoted RDF literals. For example, the pipe in `"Information | Documentation"@en` belongs to the literal and does not separate properties. Turtle escapes, such as `\"` for a quotation mark inside a literal or `\n` for a line break, retain their RDF meaning.

In CSV files, commas delimit columns and quotation marks within a quoted cell are doubled. CSV quoting is separate from multivalue storage escapes and RDF syntax. Prefer the grid when editing complex properties.

### Language-tagged fields

Use `value@language` to indicate the language of a value. For example, `artículo@es`. Separate multiple values with `|`.

```text
artículo@es|journal article@en
```

This syntax applies to `prefLabel`, `altLabel`, `hiddenLabel`, `definition` and `scopeNote`. VocLab also accepts it in `notation`. For required language-tagged fields, use a language declared in the vocabulary’s list of available languages.

### Additional RDF properties: `otherProperties`

The optional `otherProperties` column adds RDF properties to concepts, collections and concept schemes. It follows `relatedMatch`. The table editor automatically adds it when opening vocabularies that do not yet include it.

Each entry starts with a predicate and its object, using Turtle syntax. Enter one entry per line in the grid. For example:

```turtle
dc:title "Example"@en
ex:number "1"^^xsd:nonNegativeInteger
owl:sameAs ex:CON002
rdf:type schema:DefinedTerm
```

For these examples, `ex` must be the vocabulary’s own prefix, while `dc` and `schema` must be configured in its namespaces. The standard prefixes `rdf`, `rdfs`, `skos`, `owl` and `xsd` are available automatically.

#### Predicates and object types

A predicate is expressed as a complete IRI in `<…>` or a prefixed name. For example, `dc:title` represents `http://purl.org/dc/elements/1.1/title` when `dc` is associated with that namespace.

Objects may be:

- **Plain literals**: `dc:title "Example"`.
- **Language-tagged literals**: `dc:title "Example"@en`.
- **Typed literals**: `ex:number "1"^^xsd:nonNegativeInteger`.
- **Resources with complete IRIs**: `owl:sameAs <https://ejemplo.org/resource>`.
- **Resources with prefixed names**: `owl:sameAs ex:CON002`.
- **Blank nodes**, with or without nested properties.

Numbers and booleans also support Turtle shorthand. Additional classes can be expressed using `rdf:type`, as in `rdf:type schema:DefinedTerm`.

Do not add a final period to an entry. Multiple entries retain their original order; they are not automatically grouped or sorted by predicate.

#### Blank nodes and nested properties

A blank node represents a resource without its own IRI. It can be described using brackets:

```turtle
ex:detail [ ex:note "Example"@en ; ex:number "1"^^xsd:nonNegativeInteger ]
```

Keep this entire expression on one editor line. Inside the brackets, a semicolon separates properties of the same node.

Two independent `[]` expressions represent distinct nodes. To share a node across entries or resources, use an explicit identifier such as `_:shared`.

An entry may contain both the reference and statements describing the node, separated by intermediate periods:

```turtle
ex:detail _:shared . _:shared ex:note "Test"@en
```

Another entry in the same vocabulary can refer to it:

```turtle
ex:detail _:shared
```

Cyclic structures are also supported:

```turtle
ex:detail _:shared . _:shared ex:next _:other . _:other ex:next _:shared
```

Explicit identifiers share their scope within the vocabulary. Internal names may change during import or export; the relative identity of nodes and their connections must be preserved.

#### Editing and validation

Edit properties in the `otherProperties` column, using one line per entry. Manage their prefixes under **Namespaces** in the **Metadata** tab.

If an entry contains invalid RDF syntax or an unknown prefix, its content is saved but the vocabulary remains pending. Browsing and export are blocked until the errors are corrected. The validation message identifies the resource and affected entry.

Removing a prefix that is still used can also leave the vocabulary pending. Restore its namespace definition, change the prefix used in the content or enter a complete IRI.

Validation checks RDF syntax and prefix resolution. It does not perform OWL reasoning or validate domain, range or every datatype’s value space.

#### Display and interchange

The resource record shows these entries at the end under **Other properties**, using a Property/Value table. IRIs are abbreviated when an applicable prefix exists, while links retain their complete destinations. Languages and datatypes appear beside literal values.

Blank nodes with properties are displayed using nested tables. When traversal encounters a cycle, a node reference is shown instead of repeating its description indefinitely.

RDF import places additional properties of selected resources and their connected blank-node structures in this column. Names are abbreviated using the available namespaces; complete IRIs are retained when no prefix applies.

Turtle and RDF/XML export preserve RDF terms, languages, datatypes and connections between nodes. Additional classes are also preserved.

CSV and TBL files contain the column but do not carry the vocabulary’s namespace settings. Configure any additional prefixes in the destination vocabulary. Complete IRIs in `<…>` avoid that dependency.

Ordered collection lists can be preserved through `skos:memberList` in `otherProperties`. Their content is independent of membership editing through `memberOf`: changing that column does not automatically update an RDF list stored as an additional property.


## 6. Managing concepts and labels

### Creating concepts

To add a concept, insert a row with `concept` in the `resource_type` column. This resource type corresponds to `skos:Concept`.

| `resource_type` | `code` | `prefLabel` |
|---|---|---|
| `concept` | `c_6501` | `artículo@es` |

Other columns may initially remain empty when no information is available. Add concepts to the source file before uploading it or add them directly in the VocLab table editor.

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

### 8.1. Concept scheme

Every vocabulary has a concept scheme, identified in RDF by the class `skos:ConceptScheme`. Its URI is the **base URI defined in the vocabulary metadata**.

An optional `conceptscheme` row can provide labels, notes and additional properties:

| resource_type | code | prefLabel |
|---|---|---|
| conceptscheme | cs_coar | Vocabulario controlado para tipos de recursos@es |

At most one explicit row of this type is allowed per vocabulary.

The row code identifies the element within the table, but **it is not appended to the base URI to construct the scheme URI**. For example, with the base URI `https://example.org/thesaurus/`, the scheme URI is also `https://example.org/thesaurus/`, regardless of the row code.

Without a `conceptscheme` row, VocLab still represents the scheme using the general vocabulary metadata. The browsing record uses the vocabulary title and description as fallback information when the corresponding labels or definition are missing.

Opening a vocabulary without selecting a resource displays the scheme record, including its available properties and top concepts.

### 8.2. Top concepts

Concepts with an empty `broader` field are treated as root or top concepts.

| code | prefLabel | broader |
|---|---|---|
| c_ddb1 | conjunto de datos@es | |
| c_5ce6 | software@es | |

These concepts serve as entry points in the hierarchy and appear in the scheme record. During RDF export, VocLab generates the corresponding `skos:topConceptOf` and `skos:hasTopConcept` relationships.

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

After signing in, select **Edit** on the home page for a vocabulary for which the account has editing permissions. The editing interface has two tabs, **Metadata** and **Content**.

### Metadata

The **Metadata** tab allows vocabulary owners and administrators to change the alias, title, description, base URI, prefix, additional namespaces, available languages and public visibility.

The alias can be changed provided that the new value meets the applicable requirements and is not already assigned to another vocabulary.

Changing the alias changes the browsing, management and export URLs of the vocabulary, as well as the URLs of its resources. Links based on the previous alias are not automatically redirected. It is therefore recommended to preserve the alias once the vocabulary URLs have been published or shared.

A new source file can also be imported to replace the vocabulary content. Select **Save changes** to apply the changes.

### Namespaces

The **Namespaces** section allows prefix/IRI pairs to be added, edited and removed. These definitions resolve prefixed names used in `otherProperties`.

For example:

| Prefix | Namespace IRI |
|---|---|
| `dc` | `http://purl.org/dc/elements/1.1/` |
| `schema` | `https://schema.org/` |

Enter prefixes without the colon. Prefixes are case-sensitive, must start with an ASCII letter and may contain ASCII letters, numbers, hyphens and underscores. Namespace IRIs must be absolute.

To add a definition, select **Add namespace**, complete both fields and save the vocabulary. Edit an existing row to change its definition. Select **Remove** and save to delete one.

The prefixes `rdf`, `rdfs`, `skos`, `owl` and `xsd` are predefined and do not appear as editable rows. The vocabulary’s own prefix is associated with its base URI.

Duplicate prefixes and standard prefixes associated with different IRIs cannot be saved. Before changing or removing a definition, check whether vocabulary properties use it: the change may alter their interpretation or leave the vocabulary pending.

Turtle and RDF/XML import recover namespace declarations. If an imported prefix already exists with a different IRI, VocLab preserves the existing definition and assigns an alternative abbreviation, such as `ns1`, to the imported definition. Generated entries use the name retained in the configuration.


### Editing content

The **Content** tab contains a table editor based on Tabulator. The editor supports editing cells, searching the table, adding or deleting rows, sorting columns, moving between pages and selecting the number of records displayed per page.

To edit a value, locate its row, select the cell and enter the new value. Press Enter or select another cell to confirm the cell edit.

The editor shows multivalued fields as one value per line. For example:

```text
journal article@en
artículo@es
articolo in rivista@it
article@fr
```

When the vocabulary is saved, VocLab converts the line-separated values to the tabular format:

```text
journal article@en|artículo@es|articolo in rivista@it|article@fr
```

To add a resource, select the **Add** button that corresponds to the required insertion position. Enter a unique identifier, add the necessary labels and relationships, and select **Save changes**. New rows must meet the same requirements as imported rows.

To delete a resource, select its row, select **Delete selected row** and confirm. Then select **Save changes**. Before deleting a resource, check whether other rows reference its code. Update any affected references in `broader`, `related` or `memberOf` to avoid validation errors.

### Search and pagination

The editor’s global search field finds rows by values in their columns, including resource labels, codes, relationships and other field values. Clear the search to display the full table again.

The editor initially displays fifteen records per page. The page size can be changed, and navigation controls provide access to the different pages.

### Saving changes

On the vocabulary editing page, select **Save changes** after editing metadata or tabular content. VocLab processes the changes and runs validation again. The vocabulary is marked **Valid** if it passes. If errors are detected, it can be kept as **Pending** and corrected later.

Editing from a resource record follows a different procedure: validation errors leave the form open, and no changes are saved.

**Select Save changes to commit cell edits to the vocabulary.**

### Editing a resource from its record

Users with editing permissions can modify a resource directly from its browsing record. Select **Edit** to open a window showing its current field values in a vertical form.

The scheme record also supports editing its `conceptscheme` row when that row exists and the account has editing permissions. The form displays available descriptive fields, including labels, notations, notes and additional RDF properties. Hierarchical relationships, associative relationships, collection membership and external mapping columns are omitted.

If the scheme is represented only through general vocabulary metadata, an explicit `conceptscheme` row must first be added through the table editor before its description can be edited from the record.

Field labels include the corresponding column name in parentheses. Values retain the tabular storage syntax: multivalued fields use `|` as a separator, and language-tagged values retain their language tags, for example, `Bibliotecas@es|Libraries@en`. The escapes `\|` and `\\` represent a literal pipe and a backslash, respectively.

#### Finding resources to establish relationships

The `broader`, `narrower`, `related` and `memberOf` fields have a **Search** button. It opens an overlay identifying the destination field.

Search covers preferred, alternative and hidden labels in all languages. Results show the resource label and code.

| Field | Resources available for selection |
|---|---|
| `broader` | Broader concepts |
| `narrower` | Narrower concepts |
| `related` | Related concepts |
| `memberOf` | Collections |

Click a result or use the arrow keys and press Enter. Pressing Enter in the search box selects the first result. The code is appended to the destination field without removing existing values or adding a duplicate. If there are more than one hundred matches, refine the query.

**Back to the form** or Escape closes the picker without inserting a code. Selecting a reference changes only the form; it does not save the vocabulary.

The picker is not available for `otherProperties` or external mapping fields.

#### Editing narrower concepts

Concept forms show `narrower` between `broader` and `related`. This is a calculated field, not an additional CSV column.

Adding B as a narrower concept of A adds A's code to B's `broader` field. Removing B removes only that reference, preserving any other broader concepts assigned to B.

#### Saving and correcting errors

Select **Save** to validate the resulting vocabulary, including other rows affected by relationship changes.

If validation fails, no changes are saved. The form retains entered values, marks invalid fields in red and displays messages beside them. The window scrolls to the first invalid field. General problems appear in a visible alert.

If validation succeeds, all changes are saved together. The window closes, and the record, navigation lists, hierarchies, graph and statistics update without reloading the page. Navigation state is preserved where possible.

Unlike the table editor, editing from a resource record does not allow invalid content to be saved as pending.

**Cancel** or the close button discards changes made in the form.

#### Identifier changes and simultaneous editing

Changing the `code` of a concept or collection updates internal references in `broader`, `related` and `memberOf`. It also changes the resource URI and browsing URL. External mappings and IRIs written in `otherProperties` are not automatically rewritten. These references should be reviewed before changing a published identifier.

Changing the code of a `conceptscheme` row does not change the scheme URI, which remains the vocabulary base URI.

If the vocabulary changes while the form is open, saving is rejected to avoid overwriting another edit. Entered values remain available, and **Save** is disabled. Any changes to be retained should be copied before cancelling and reopening the resource. An expired session or revoked permissions also prevents further saving.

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

Once a vocabulary passes validation, its concepts and relationships can be explored through several views.

Opening a vocabulary without selecting a resource displays the concept scheme record, including its metadata and top concepts.

The interface has two main areas:

- **Navigation panel:** provides access to the vocabulary browsing views.
- **Information panel:** displays the selected resource's labels, properties and relationships.

On larger screens, the navigation list and the information panel have independent scrolling.

Navigation controls use icons for **A-Z**, **Hierarchy**, **Collections**, **Graph** and **Statistics**. Hovering over a button or focusing it with the keyboard displays its descriptive tooltip.

The **A-Z** view lists concepts alphabetically by label. It supports finding concepts by name, reviewing terminology and browsing across different branches. Selecting a concept opens its record.

The **Hierarchy** view shows broader and narrower relationships, starting with root concepts that have no broader concept. Expanding a branch reveals its narrower concepts.

The **Collections** view provides access to collections and subcollections. Within a collection, VocLab displays hierarchical relationships among **its direct concept members**. A concept whose broader concept falls outside the collection can appear as a root within that collection. Expansion controls distinguish collections from concepts.

Collections can represent the facets of a taxonomy. A faceted taxonomy organizes concepts along independent dimensions of classification. In VocLab, each facet can be represented by a collection. The `memberOf` field assigns concepts to collections, while `broader` defines their hierarchy. The same collection structure can represent thematic groups or other selections of concepts.

The **Graph** option displays resources and their relationships visually, helping identify connections between concepts and different areas of the vocabulary.

Depending on the selected resource and the available data, its record can display:

- Code and identifier.
- Preferred, alternative and hidden labels.
- Notations.
- Definitions and scope notes.
- Broader, narrower and related concepts.
- Collections.
- External identifiers.
- Additional RDF properties, including language tags, datatypes and nested blank-node descriptions.

Only sections containing information are displayed. Empty property sections are omitted.

The **URI** line displays the resource identifier and a control for copying it to the clipboard.

Concept and collection records include a **Scheme** link. Its text displays the scheme URI, while the link opens the scheme record within VocLab.

Authorized users can select **Edit** in a resource record to modify it without leaving the browsing interface. See [Editing a resource from its record](#editing-a-resource-from-its-record).

### Direct access and URL-based navigation

VocLab uses clean URLs for direct access to vocabularies and their resources.

Each vocabulary has a URL based on its alias. For example:

```text
https://example.org/voclab/voc/video-games-2026
```

Resources can be accessed by adding their code to the vocabulary URL:

```text
https://example.org/voclab/voc/video-games-2026/VG001
```

This mechanism is independent of resource type and supports concepts, collections and concept schemes. Codes containing certain special characters use URL-safe encoding.

Selecting a resource from navigation views, relationships, search results or the graph updates the URL without reloading the page.

This supports:

- Direct access to resources.
- Copying and sharing vocabulary and resource URLs.
- Saving browser bookmarks.
- Opening resources in new tabs.
- Using the browser's back and forward buttons to revisit previously viewed resources.

Direct access does not change vocabulary permissions. Private vocabularies require authentication and the appropriate access permissions.

The interface language is managed independently of URLs. VocLab browsing URLs do not replace the URI identifiers used in the RDF representation.

### Sorting by notation

The **Sort by notation** switch, beside the vocabulary title, changes the ordering of classification resources.

In **Hierarchy**, root concepts and the children of each branch are sorted by notation. In resource records, the same criterion applies to lists of broader, narrower and related concepts and to the scheme's top concepts.

When enabled, the notation appears in a small box beside the label. Resources without a notation do not reserve an empty notation column and appear at the end of the relevant list.

Disabling the switch restores label-based ordering. The **A-Z** view retains alphabetical ordering.

Changing the switch preserves the information panel's scroll position.

### Searching for resources

The browsing interface provides a search form:

1. Select the search language.
2. Enter the search text.
3. Select **Search**.
4. Review the results.
5. Select the required resource.

Search uses resource labels and can cover a specific language or all available languages. **Clear** removes the query.

### API access

Public vocabularies that have passed validation can also be queried through the JSKOS and Skosmos interfaces without signing in.

The API supports resource retrieval, labels and relationships, hierarchy and collection navigation, search, indexes, statistics and mappings. These interfaces are read-only.

Each installation provides interactive documentation at `/api/docs/`, relative to the VocLab installation root. Parameters can be inspected and requests executed directly from the browser:

1. Expand the required operation.
2. Select **Try it out**.
3. Enter the parameters.
4. Select **Execute**.
5. Inspect the request URL, HTTP status, headers and response.

Documentation follows the selected interface language when a translation exists and falls back to English otherwise. The documentation language is independent of the parameters controlling the vocabulary data languages.

The [demonstration instance provides interactive documentation](https://gicd4.atica.um.es/voclab/api/docs/). The definitions are also available as [OpenAPI in English](api/openapi.json) and [OpenAPI in Spanish](api/openapi.es.json).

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

Concept-level statistics support the examination of individual concepts and their role in the vocabulary. Use them to identify concepts with limited documentation or few relationships.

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

Vocabularies can also be downloaded using direct export URLs by specifying the vocabulary alias and the desired format. For example:

```text
https://example.org/voclab/export/video-games-2026/csv
https://example.org/voclab/export/video-games-2026/tbl
https://example.org/voclab/export/video-games-2026/turtle
https://example.org/voclab/export/video-games-2026/rdfxml
```

These URLs are subject to the same validation, visibility and access permission requirements as downloads performed through the user interface.

### RDF export

During RDF export, VocLab converts tabular data into a SKOS representation. It includes resource URIs, resource types, labels and concept scheme membership and generates the following statements.

| Statement or property | Purpose |
|---|---|
| `rdf:type skos:ConceptScheme` | Identifies the concept scheme. |
| `rdf:type skos:Concept` | Identifies each concept. |
| `skos:inScheme` | Links each concept and collection to the vocabulary scheme. |

VocLab uses the base URI defined in the vocabulary metadata as the scheme URI. During RDF export, concepts and collections automatically receive `skos:inScheme` pointing to that URI. An `inScheme` column is therefore not required in the tabular file.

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
| `skos:inScheme` | For each concept's and collection's membership in the scheme. |
| `skos:topConceptOf` | For each concept with no `broader` relationship. |
| `skos:hasTopConcept` | As the inverse link from the scheme to each top concept. |
| `skos:narrower` | As the inverse of `skos:broader`. |
| `skos:related` | In both directions, even if entered in only one direction. |
| `skos:member` | From `memberOf` values. |

VocLab generates these complementary statements during RDF export, so the table only needs to contain the relationships and values used as input.

#### Exporting additional RDF properties

Entries in `otherProperties` are exported with their resources, literals, languages, datatypes, additional classes and blank-node structures. Turtle includes prefix declarations; RDF/XML includes the required namespace declarations.

Abbreviations and internal blank-node identifiers may change without changing RDF meaning. When checking interchange between tools, compare the preservation of terms and connections rather than only the textual equality of files.

### Export conditions

Vocabulary export requires successful validation and the appropriate access permissions.

- Signed-in users can export vocabularies assigned to them.
- Administrators can export any valid vocabulary.
- Visitors can export valid public vocabularies without signing in.

These conditions apply to tabular and RDF exports.

Before exporting, check that resource identifiers are unique and stable, the base URI is correct, preferred labels are appropriate, language codes are valid, relationships are justified, references point to valid resources, and definitions and notes provide sufficient information. Confirm that the vocabulary has passed validation.

When preparing a vocabulary for use in another tool, review the exported RDF and check that its classes, properties and identifiers fit the intended data model. The conversion generates the RDF representation. Editorial review establishes whether the concepts and relationships are appropriate.

## 15. Deleting vocabularies

Users can delete the vocabularies they own. Administrators can delete any vocabulary in the installation. Collaborators cannot delete vocabularies assigned to them.

To delete a vocabulary, select **Delete** in its entry on the home page and confirm. Deleting a vocabulary also removes its associations with users.

**Deletion is permanent.**

Before deleting a vocabulary, verify that the correct vocabulary has been selected. If it is valid, download a copy. Keep the original files when needed and consult the person responsible for any shared work that uses the vocabulary.

## 16. Managing permissions and collaborators

VocLab lets several users edit a vocabulary. The owner and administrators can manage access through **Permissions** on the home page. From that page they can view assigned users, find and add collaborators, and remove collaborators to revoke their editing permissions.

Collaborators can edit concepts and collections, review validation errors, access the import report and export valid vocabularies. The owner and administrators can also edit metadata, replace the source file, change visibility, manage permissions and delete the vocabulary. The owner remains associated with the vocabulary.

## 17. Troubleshooting

**I cannot sign in.**

> Check the username or email address and password. If the password has been forgotten, use the password reset link.

**My vocabularies are missing.**

> Check that the correct account is signed in. **My vocabularies** shows the vocabularies associated with that account. Public vocabularies belonging to other users appear in a separate section.

**I cannot edit a vocabulary.**

> Sign in and check the account's editing permissions for the vocabulary. Public visibility grants browsing access. Editing requires a separate permission.

**The CSV file fails validation.**

> Check the header and the file content.
>
> - The header contains the sixteen original columns and, optionally, `otherProperties` as the final column, with the names and order shown in [section 5](#5-data-structure-and-organization).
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
| `otherProperties` | Additional RDF predicates and objects; optional column | `rdf:type schema:DefinedTerm` |

Separate multiple values with `|` in tabular files and in the resource record editing form. The table editor displays these values on separate lines. The escapes `\|` and `\\` represent literal pipes and backslashes within a value.

Concept forms also include `narrower`, calculated from `broader` relationships. This field is not added as a column to the tabular file.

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