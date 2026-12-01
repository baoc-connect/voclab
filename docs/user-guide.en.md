**English** | [Español](user-guide.es.md)

[Home](../README.md) | **User guide** | [Installation and administration](installation-admin.en.md)

# VocLab: User Guide

**VocLab version:** 1.0  
**Date:** November 2026

## Table of contents

- [1. Introduction](#1-introduction)
- [2. Accessing VocLab](#2-accessing-voclab)
- [3. Home page and navigation](#3-home-page-and-navigation)
- [4. Creating vocabularies](#4-creating-vocabularies)
- [5. Structure of CSV and TSV files](#5-structure-of-csv-and-tsv-files)
- [6. Managing concepts and labels](#6-managing-concepts-and-labels)
- [7. Semantic relationships](#7-semantic-relationships)
- [8. Concept schemes and collections](#8-concept-schemes-and-collections)
- [9. Mappings to other vocabularies](#9-mappings-to-other-vocabularies)
- [10. Editing vocabularies](#10-editing-vocabularies)
- [11. Validation and error correction](#11-validation-and-error-correction)
- [12. Browsing and visualizing vocabularies](#12-browsing-and-visualizing-vocabularies)
- [13. Vocabulary statistics](#13-vocabulary-statistics)
- [14. Exporting vocabularies](#14-exporting-vocabularies)
- [15. Deleting vocabularies](#15-deleting-vocabularies)
- [16. Troubleshooting](#16-troubleshooting)
- [Appendix A. Quick field reference](#appendix-a-quick-field-reference)
- [Appendix B. SKOS property reference](#appendix-b-skos-property-reference)
- [Appendix C. Recommendations for developing vocabularies](#appendix-c-recommendations-for-developing-vocabularies)
- [Appendix D. Sample vocabularies](#appendix-d-sample-vocabularies)

## 1. Introduction

### 1.1. What is VocLab?

VocLab is a web application designed to facilitate the creation, editing, validation, browsing and export of controlled vocabularies. It allows vocabularies to be represented according to the principles of SKOS (*Simple Knowledge Organization System*), a W3C data model used to describe knowledge organization systems such as thesauri, taxonomies and concept lists.

VocLab uses CSV and TSV tabular files to store vocabulary information. Each row represents a resource, while the columns specify its labels, definitions, notes and semantic relationships.

The application provides tools for:

- Creating vocabularies from CSV or TSV files.
- Editing vocabulary content through a table editor.
- Organizing concepts through hierarchical and associative relationships.
- Incorporating labels in different languages.
- Documenting concepts through definitions and notes.
- Checking vocabulary validity and consistency.
- Exploring concepts through different visualizations.
- Viewing vocabulary statistics.
- Exporting results in tabular and RDF formats.

VocLab is designed for working with structured vocabularies rather than directly editing their hierarchies graphically. Relationships are defined using resource identifiers and can subsequently be explored visually.

### 1.2. Basic concepts

Before using VocLab, it is useful to become familiar with some basic concepts related to knowledge organization.

- **Controlled vocabulary:** An organized set of terms or concepts used to consistently represent a domain of knowledge.

- **Concept:** A unit of knowledge represented by an identifier and described through labels, definitions and relationships.

- **Preferred label:** The primary designation used to identify a concept in a particular language.

- **Alternative label:** An equivalent designation that can be used to locate a concept, although it is not its preferred form.

- **Hierarchical relationship:** A relationship between concepts that represents different levels of generality or specificity.

- **Associative relationship:** A relationship between semantically connected concepts that do not necessarily have a hierarchical relationship.

- **Concept scheme:** An organized set of concepts constituting a knowledge organization system.

- **Collection:** A grouping of resources used to bring together concepts or other collections according to a particular criterion, without necessarily establishing a hierarchical relationship between them.

### 1.3. User permissions

VocLab distinguishes between administrators (`admin` role) and regular users (`user` role).

Users with the `user` role can:

- Sign in and sign out.
- Create vocabularies.
- Browse their vocabularies.
- Edit the vocabularies assigned to them.
- Validate vocabulary content.
- Change vocabulary visibility.
- Export valid vocabularies.
- Delete vocabularies assigned to them.
- Browse and export valid public vocabularies belonging to other users.

Regular users cannot manage user accounts or modify private vocabularies belonging to other users unless they have been granted access.

## 2. Accessing VocLab

### 2.1. Signing in

To access VocLab, open the corresponding web address in a browser. The application allows public vocabularies to be browsed without signing in.

Authentication is required to create or modify vocabularies.

In the **Sign in** form, enter your username or registered email address and the corresponding account password. Then select the sign-in button.

If the credentials are correct, VocLab displays the home page with the available vocabularies. Otherwise, an error message is displayed and the user can try again.

### 2.2. Password recovery

If you have forgotten your password, select **Forgot your password?** in the sign-in form.

The procedure is as follows:

1. Enter the email address associated with your account.
2. Submit the password recovery request.
3. Check your email.
4. Open the password recovery link.
5. Enter and confirm a new password.
6. Save the new password.

The link remains valid for **30 minutes** and can only be used once. If it expires, a new link must be requested.

For security reasons, VocLab does not indicate whether the email address entered corresponds to an existing account. It also limits repeated requests for the same account within a 60-second interval while the record of the recent request is retained.

### 2.3. Selecting the language

VocLab provides a multilingual user interface. Users can select their preferred language using the language selector.

Languages are displayed using their original names (Español, English). The initial distribution includes Spanish and English.

The selected language is retained throughout the session. When no explicit selection has been made, VocLab uses the preferred language configured for the account or the default application language.

**The user interface language is independent of the languages used in vocabularies.**

For example, VocLab can be used in English while working with a vocabulary containing labels in Spanish, English and French.

### 2.4. Signing out

To finish working with VocLab, select **Sign out**.

This operation ends the session and returns the user to the public area of VocLab.

Signing out is recommended when using a shared computer.

## 3. Home page and navigation

### 3.1. Home page organization

After signing in, VocLab displays the home page, from which vocabularies can be browsed and managed.

The interface includes:

- Identification of the signed-in user.
- Language selector.
- Sign-out option.
- **New vocabulary** button.
- List of vocabularies assigned to the user.
- Catalogue of available public vocabularies.

The **My vocabularies** section displays the vocabularies that the user can manage. Public vocabularies belonging to other users are displayed in a separate section.

### 3.2. Vocabulary information

The vocabulary list displays information that identifies each vocabulary and indicates its current status.

| Field | Description |
|---|---|
| Title | Vocabulary name. |
| Description | Summary of its content. |
| Languages | Languages used in labels and documentation. |
| Status | Validation result. |
| Visibility | Indicates whether the vocabulary is public or private. |
| Updated | Date of the most recent modification. |
| Actions | Available operations. |

### 3.3. Vocabulary statuses

VocLab uses different statuses to indicate the validation result.

- **`valid`:** The vocabulary has successfully passed the validation checks. It can be explored through the available visualizations and exported.

- **`pending`:** The vocabulary contains issues or has not yet been successfully validated. It can be reviewed and edited to correct the detected problems.

- **`invalid`:** A status supported by the application to identify content that fails validation. During normal creation and editing procedures, vocabularies containing errors are retained as pending review.

### 3.4. Vocabulary visibility

Vocabularies can be public or private.

- **Public:** The vocabulary can be browsed without signing in, provided that its status is `valid`.

- **Private:** The vocabulary can only be accessed by users with the appropriate permissions.

A vocabulary marked as public will not be available to visitors until it has successfully passed validation.

### 3.5. Available operations

The main operations are:

- **View:** Opens the vocabulary and allows its content to be explored.
- **Review:** Displays the validation errors of a pending vocabulary.
- **Edit:** Allows vocabulary metadata and content to be modified.
- **Delete:** Removes the vocabulary after confirmation.

These operations are available according to the vocabulary status and user permissions.

## 4. Creating vocabularies

### 4.1. Preparing a vocabulary

In VocLab, vocabulary creation can begin with a tabular file describing its resources.

Before importing it, it is useful to define:

1. The domain of knowledge to be represented.
2. The concepts that will form part of the vocabulary.
3. Resource identifiers.
4. Preferred and alternative labels.
5. Hierarchical and associative relationships.
6. The languages to be used.
7. Any necessary definitions and notes.

The application allows this information to be introduced through CSV or TSV files and subsequently modified using its integrated editor. An existing RDF vocabulary can also be used as a starting point.

### 4.2. Creating a vocabulary

To create a vocabulary:

1. Sign in to VocLab.
2. Select **New vocabulary**.
3. Enter the required metadata.
4. 4. Select the source file containing the vocabulary resources.
5. Set the vocabulary visibility.
6. Select **Save**.

VocLab processes the content, performs the validation checks and stores the vocabulary.

### 4.3. Vocabulary metadata

The creation form requires the following information:

- **Title:** Name identifying the vocabulary. It should be sufficiently descriptive to indicate its content. Example: `Video game genre vocabulary`.

- **Description:** Text explaining the purpose and scope of the vocabulary. Example: `Controlled vocabulary for representing video game genres according to their gameplay mechanics and narrative characteristics.`

- **Base URI:** Address used as the basis for constructing resource identifiers. Example: `https://example.org/vocabularies/video-games/`. Using this address and a resource code, VocLab can construct a URI such as `https://example.org/vocabularies/video-games/VG001`. The base URI must have a valid URL format. A stable base URI should be selected because it forms part of the resource identifiers when the vocabulary is exported as RDF.

- **Prefix:** Abbreviation used to identify the vocabulary. Example: `vg`. A colon is not required at the end of the prefix.

- **Available languages:** Comma-separated list of language codes used in the vocabulary. Example: `es,en,fr`. These languages are used to validate labels and other linguistic fields. The list must include the languages actually used in the vocabulary content.

- **Source file:** File containing the vocabulary resources. VocLab supports CSV (`.csv`), TSV (`.tsv`), TBL (`.tbl`) and tab-separated text (`.txt`) files, as well as RDF files in Turtle (`.ttl`), N-Triples (`.nt`) and RDF/XML (`.rdf`, `.xml` or `.rdfxml`) formats. RDF files are transformed into the internal VocLab tabular model during import.

- **Public visibility:** Option indicating whether the vocabulary can be publicly accessed. Public access is only enabled after the vocabulary has successfully passed validation.

## 5. Structure of CSV and TSV files

### 5.1. Data organization

VocLab uses a tabular model in which each row represents a resource.

The supported resources are:

- Concepts.
- Collections.
- Concept schemes.

The first row contains the column names, and the subsequent rows contain the data.

The file must follow the field structure defined by VocLab.

### 5.2. Vocabulary columns

The canonical structure consists of sixteen columns, using the names and order shown in the following table:

| Column | Description |
|---|---|
| `resource_type` | Resource type. |
| `code` | Resource identifier. |
| `prefLabel` | Preferred labels. |
| `altLabel` | Alternative labels. |
| `hiddenLabel` | Hidden labels. |
| `notation` | Notations or additional codes. |
| `definition` | Resource definitions. |
| `scopeNote` | Scope notes. |
| `broader` | Hierarchically broader concepts. |
| `related` | Associatively related concepts. |
| `memberOf` | Collections to which the resource belongs. |
| `exactMatch` | Exact conceptual equivalence mappings. |
| `closeMatch` | Approximate conceptual equivalence mappings. |
| `broadMatch` | Mappings to broader concepts in other vocabularies. |
| `narrowMatch` | Mappings to narrower concepts in other vocabularies. |
| `relatedMatch` | Associative mappings to concepts in other vocabularies. |

The columns must remain in the specified order, even when some cells contain no data.

The five mapping columns are used exclusively for resources of type `concept` and contain external URI, IRI or URN identifiers.

In contrast, the `broader`, `related` and `memberOf` columns use internal resource codes.

The former `sameAs` column has been removed from the VocLab tabular model.

### 5.3. Resource types

The `resource_type` column accepts three values.

| Value | Meaning | SKOS class |
|---|---|---|
| `concept` | Vocabulary concept. | `skos:Concept` |
| `collection` | Collection of resources. | `skos:Collection` |
| `conceptscheme` | Concept scheme. | `skos:ConceptScheme` |

These values must be entered exactly as shown in the table above.

**They must not be replaced with translated terms**, such as `concepto`.

### 5.4. Resource identification

The `code` column contains the local identifier of each resource.

Example:

```text
VG001
VG002
VG003
```

Codes must be unique within the vocabulary.

VocLab uses these identifiers to construct resource URIs and establish relationships between resources.

For example, if the base URI is:

```text
https://example.org/vocabularies/video-games/
```

and a concept has the following code:

```text
VG002
```

its URI will be:

```text
https://example.org/vocabularies/video-games/VG002
```

### 5.5. Multivalued fields

Some columns allow multiple values to be entered.

In CSV or TSV files, **multiple values are separated using the `|` character**.

For example:

```text
VG002|VG003|VG004
```

The same separator is used in linguistic fields:

```text
Action@en|Acción@es
```

Commas and semicolons must not be used to separate multiple values within a cell.

Commas are used as CSV file delimiters and may also appear within text values, provided that the appropriate CSV quoting rules are followed.

### 5.6. Fields containing linguistic information

VocLab uses the following syntax:

```text
value@language
```

For example:

```text
Action video games@en
```

The language is specified using its language code.

To incorporate several translations:

```text
Action video games@en|Videojuegos de acción@es
```

This syntax is used in the following columns:

- `prefLabel`.
- `altLabel`.
- `hiddenLabel`.
- `definition`.
- `scopeNote`.

It is also recognized by the VocLab processor for notations.

Mandatory linguistic fields must specify a language supported by the vocabulary.

## 6. Managing concepts and labels

### 6.1. Creating concepts

To incorporate a concept, add a row containing the value `concept` in the `resource_type` column.

For example:

| resource_type | code | prefLabel |
|---|---|---|
| concept | VG001 | Action video games@en |

The remaining columns can initially be left empty when additional information is not required.

Concepts can be added to the source file before uploading it or directly through the VocLab table editor.

### 6.2. Preferred labels

The `prefLabel` column contains the primary designations of a resource.

In SKOS, it corresponds to the `skos:prefLabel` property.

Example:

```text
Platform games@en
```

A concept can have preferred labels in several languages:

```text
Platform games@en|Videojuegos de plataformas@es
```

VocLab checks that a resource does not contain two preferred labels in the same language.

It also requires the resource to have a valid preferred label in at least one of the languages defined for the vocabulary.

### 6.3. Alternative labels

The `altLabel` column contains alternative designations.

In SKOS, it corresponds to the `skos:altLabel` property.

For example:

```text
Platformers@en|Juegos de plataformas@es
```

Alternative labels can be used to incorporate synonyms, terminological variants and other designations that facilitate concept retrieval.

They do not replace preferred labels.

### 6.4. Hidden labels

The `hiddenLabel` column allows terms to be incorporated that may be useful for searching, although they should not normally be displayed as concept designations.

In SKOS, it corresponds to the `skos:hiddenLabel` property.

Hidden labels can be used to record spelling variants, common misspellings or other access terms.

For example:

```text
Platfrom games@en
```

They should be used selectively to avoid introducing terms that may create unnecessary ambiguity.

### 6.5. Notations

The `notation` column allows additional codes or notations associated with resources to be recorded.

In SKOS, it corresponds to the `skos:notation` property.

For example:

```text
GEN-001
```

Notations are useful when a vocabulary uses classification codes, standardized abbreviations or identifiers specific to a particular system.

They must not be confused with `code`, which VocLab uses as a local identifier to establish internal relationships.

### 6.6. Definitions

The `definition` column contains an explanation of the meaning of a resource.

In SKOS, it corresponds to the `skos:definition` property.

Example:

```text
Video games whose main gameplay mechanics involve moving and jumping between platforms.@en
```

A definition should clearly express the characteristics that allow a concept to be identified and distinguished from others.

Definitions can be incorporated in several languages using the `|` separator.

### 6.7. Scope notes

The `scopeNote` column allows the use of a concept within the vocabulary to be defined more precisely.

In SKOS, it corresponds to the `skos:scopeNote` property.

For example:

```text
Use for video games in which platforms constitute a primary gameplay mechanic rather than a secondary element.@en
```

Scope notes are particularly useful when closely related concepts exist or when classification ambiguities may arise.

## 7. Semantic relationships

### 7.1. Hierarchical relationships

Hierarchical relationships allow concepts to be organized according to their level of generality or specificity.

VocLab uses the `broader` column to specify broader concepts.

For example:

| code | prefLabel | broader |
|---|---|---|
| VG001 | Action video games@en | |
| VG002 | Platform games@en | VG001 |
| VG003 | Shooter games@en | VG001 |

In this example:

- `VG001` represents the broader concept.
- `VG002` and `VG003` represent more specific concepts.
- Both narrower concepts reference `VG001` through their `broader` field.

VocLab uses these relationships to construct and display the conceptual hierarchy.

The inverse relationship, `skos:narrower`, does not need to be specified explicitly in the tabular file because VocLab derives it from the `broader` relationships.

### 7.2. Hierarchies with multiple levels

Hierarchical relationships can be used to construct conceptual structures with several levels.

For example:

```text
Video games
    │
    └── Action video games
            │
            ├── Platform games
            │
            └── Shooter games
                    │
                    └── First-person shooters
```

Each concept must specify the code of its immediate broader concept in the `broader` column.

### 7.3. Multiple hierarchical relationships

VocLab allows a concept to have more than one broader concept.

In this case, the identifiers are separated using `|`.

For example:

```text
VG001|VG005
```

This possibility should be used when the conceptual structure justifies multiple classification.

It should not be used to represent simple thematic proximity.

### 7.4. Associative relationships

The `related` column allows relationships to be established between semantically connected concepts.

In SKOS, it corresponds to the `skos:related` property.

For example, a video game vocabulary could contain the following concepts:

```text
Survival games
Resource management
```

If both concepts belong to different branches and have a relevant thematic connection, an associative relationship can be established.

The code of the other concept is entered in the `related` column.

Example:

```text
VG025
```

When several relationships exist:

```text
VG025|VG041|VG063
```

**VocLab does not allow associative relationships between concepts that belong to the same hierarchical path.**

This check prevents `related` from being used to represent relationships between concepts that are already connected through a chain of hierarchical relationships.

### 7.5. Relationship validation

During validation, VocLab checks that identifiers used in `broader`, `related` and `memberOf` refer to existing resources.

It also detects certain inconsistencies, including:

- References to nonexistent codes.
- Cycles in hierarchical relationships.
- Associative relationships between concepts on the same hierarchical path.
- Incorrect references to collections.
- Cycles in relationships between collections.

For example, the following circular hierarchy is not permitted:

```text
VG001 → VG002 → VG003 → VG001
```

This type of structure produces a validation error.

## 8. Concept schemes and collections

### 8.1. Concept schemes

VocLab allows concept schemes to be represented using the following resource type:

```text
conceptscheme
```

In SKOS, it corresponds to `skos:ConceptScheme`.

A concept scheme identifies the knowledge organization system to which the concepts belong.

A row such as the following can be included in a tabular file:

| resource_type | code | prefLabel |
|---|---|---|
| conceptscheme | SC001 | Video game genre vocabulary@en |

The scheme constitutes an identifiable resource within the vocabulary.

Only one `conceptscheme` is permitted per vocabulary.

### 8.2. Top concepts

Concepts with no value in the `broader` column are considered root concepts of the hierarchy.

For example:

| code | prefLabel | broader |
|---|---|---|
| VG001 | Gameplay genres@en | |
| VG002 | Narrative genres@en | |

These concepts can appear as entry points in the hierarchical representation.

VocLab identifies root concepts from the absence of broader hierarchical relationships.

### 8.3. Collections

Collections allow resources to be grouped without necessarily establishing a conceptual hierarchy.

They are represented using the following resource type:

```text
collection
```

In SKOS, it corresponds to `skos:Collection`.

For example:

| resource_type | code | prefLabel |
|---|---|---|
| collection | COL001 | Exploration-related genres@en |

Collections can be used to organize sets of concepts according to specific grouping criteria.

### 8.4. Collection membership

The `memberOf` column indicates the collection to which a resource belongs.

In SKOS, collection membership is represented by the `skos:member` property.

For example:

| code | prefLabel | memberOf |
|---|---|---|
| VG012 | Exploration games@en | COL001 |
| VG025 | Adventure games@en | COL001 |

The codes used in `memberOf` must identify resources of type `collection`.

A resource can belong to several collections:

```text
COL001|COL003
```

VocLab also allows a collection to belong to another collection, creating nested collections and grouping structures with several levels, provided that no cycles occur.

The `memberOf` column is also used for this purpose.

A collection can contain both concepts and other collections. However, membership is not transitive: members of a subcollection are not automatically considered members of the parent collection.

These membership relationships must not be confused with hierarchical relationships between concepts, which are established through `broader`.

## 9. Mappings to other vocabularies

VocLab allows semantic mappings to be established between concepts in a vocabulary and concepts in other knowledge organization systems.

These mappings are expressed through five SKOS properties:

| Column | SKOS property | Meaning |
|---|---|---|
| `exactMatch` | `skos:exactMatch` | Exact conceptual equivalence. |
| `closeMatch` | `skos:closeMatch` | Approximate conceptual equivalence. |
| `broadMatch` | `skos:broadMatch` | Mapping to a broader external concept. |
| `narrowMatch` | `skos:narrowMatch` | Mapping to a narrower external concept. |
| `relatedMatch` | `skos:relatedMatch` | Associative mapping to an external concept. |

### 9.1. Internal relationships and external mappings

Internal relationships between concepts are expressed through the `broader` and `related` columns, which use the codes of concepts existing within the vocabulary itself.

Collection membership is expressed through `memberOf`.

Mappings to other vocabularies use complete URI, IRI or URN identifiers.

For example, `C001` may be an internal code, while `https://example.org/thesaurus/concept123` identifies an external concept.

### 9.2. Incorporating mappings

Mappings can be incorporated in a CSV or TSV file or through the VocLab table editor.

For example:

| code | prefLabel | exactMatch |
|---|---|---|
| C001 | University libraries@en | https://example.org/thesaurus/concept123 |

A cell can contain several mappings of the same type, separated using `|`:

```text
https://example.org/thesaurus/concept123|https://example.net/vocabulary/concept456
```

These properties can only be used with resources of type `concept`.

They do not apply to collections or concept schemes.

### 9.3. Mapping types

**Exact mapping (`exactMatch`).** Indicates that two concepts from different vocabularies can be considered sufficiently equivalent to be used interchangeably in certain information retrieval applications.

**Close mapping (`closeMatch`).** Expresses close conceptual equivalence, although differences exist that prevent an exact mapping from being established.

**Hierarchical mappings (`broadMatch` and `narrowMatch`).** Relate a concept to broader or narrower concepts in other vocabularies.

**Associative mapping (`relatedMatch`).** Relates semantically connected external concepts without necessarily expressing equivalence or hierarchy.

### 9.4. Visualization and export

Mappings are displayed in concept records, grouped in the **Mappings to other vocabularies** section.

Identifiers corresponding to web addresses are displayed as links.

During RDF export, VocLab generates the corresponding SKOS properties and preserves the mapping type recorded in each column.

### 9.5. Recommendations

Before incorporating a mapping, verify that the external identifier is correct and examine the definition and scope of the target concept.

Mappings should be based on the meaning of concepts rather than solely on the similarity of their labels.

## 10. Editing vocabularies

### 10.1. Accessing the editing interface

To modify a vocabulary:

1. Sign in.
2. Access **My vocabularies**.
3. Locate the corresponding vocabulary.
4. Select **Edit**.

The editing page is organized into two tabs:

- **Metadata**.
- **Content**.

These tabs allow both general vocabulary information and individual resources to be modified.

### 10.2. Metadata tab

The **Metadata** tab allows the following information to be modified:

- Title.
- Description.
- Base URI.
- Prefix.
- Available languages.
- Public visibility.

It also allows a new tabular or RDF file to be selected to replace the existing vocabulary content.

Changes are saved using the general **Save changes** button.

### 10.3. Replacing the source file

If a new complete version of the vocabulary is available, the original source file can be replaced.

To do so:

1. Access the **Metadata** tab.
2. Select a new file in the corresponding field.
3. Save the changes.
4. Review the validation result.

**Replacing the file replaces the existing tabular content.**

The data should therefore be checked before confirming the operation.

If a new file is selected, it takes precedence over changes made in the table editor when saving.

### 10.4. Content tab

The **Content** tab incorporates a Tabulator-based table editor.

It allows vocabulary rows and columns to be modified directly.

The editor includes:

- Cell editing.
- Global search.
- Row insertion.
- Deletion of selected rows.
- Pagination.
- Selection of the number of visible records.

Changes made in the table are saved when the general **Save changes** button is selected.

### 10.5. Editing cells

To modify a value:

1. Locate the corresponding row.
2. Select the cell to be edited.
3. Enter or modify its content.
4. Confirm the cell edit.
5. Save the vocabulary changes.

For fields that support multiple values, the editor uses multiline text areas.

This makes it easier to enter different labels or relationships without manually typing the `|` character.

### 10.6. Editing multivalued fields

In the table editor, multivalued fields are displayed as lists of values separated by line breaks.

For example:

```text
Platform games@en
Videojuegos de plataformas@es
```

When changes are saved, VocLab converts these values into the format used in the tabular file:

```text
Platform games@en|Videojuegos de plataformas@es
```

This behavior applies to fields that support multiple values, including labels, definitions and relationships.

**The editor uses one line per value, whereas CSV and TSV files use the `|` character to separate values.**

### 10.7. Adding rows

The editor provides four buttons for incorporating new resources into the table:

- **Add at beginning:** Inserts a row at the beginning of the table.
- **Add before:** Inserts a row before the selected row.
- **Add after:** Inserts a row after the selected row.
- **Add at end:** Inserts a row at the end of the table.

To incorporate a resource, select the appropriate button, specify its type (`concept`, `collection` or `conceptscheme`), enter a unique identifier and complete the required fields.

Changes are saved using the general **Save changes** button.

New rows must comply with the same rules as records imported through CSV or TSV files.

### 10.8. Deleting rows

To delete a resource:

1. Select its row.
2. Select **Delete selected row**.
3. Review the confirmation message.
4. Confirm the deletion.
5. Save the changes.

Before deleting a resource, check whether other concepts reference it in their relationships.

Deleting a concept referenced in `broader`, `related` or `memberOf` may produce validation errors.

### 10.9. Searching in the editor

The editor incorporates a global search field that allows records to be located using values contained in their columns.

The search can be used to locate:

- Concepts through their labels.
- Resources through their codes.
- Specific relationships.
- Values contained in other fields.

An option is also available to clear the search and restore the complete table view.

### 10.10. Pagination

The editor initially displays fifteen records per page.

Different page sizes can be selected:

- 15 records.
- 25 records.
- 50 records.
- 100 records.
- All records.

Navigation controls are also provided for moving between pages.

Pagination makes it easier to work with large vocabularies without displaying all their rows simultaneously.

### 10.11. Saving changes

After modifying metadata or content, select **Save changes**.

VocLab processes the information and runs the validation procedure again.

If the vocabulary meets the established requirements, its status becomes `valid`. If errors are detected, it can be retained as `pending` so that they can be corrected later.

**Changes made to individual cells are not permanently saved until the general save button is selected.**

## 11. Validation and error correction

### 11.1. Purpose of validation

VocLab incorporates a validation system to detect problems that may affect vocabulary structure or consistency.

Validation is performed during vocabulary creation and after modifications are saved.

Its purpose is to ensure that resources can be correctly interpreted and exported.

### 11.2. Structural errors

The application checks that the file contains the expected columns.

It also verifies that rows contain the correct number of fields.

Detected problems may include:

- Missing columns.
- Unrecognized columns.
- Incorrect column order.
- Rows containing an incorrect number of values.
- Empty files.

To correct these problems, review the structure of the tabular file.

### 11.3. Identification errors

Resources must have valid and unique codes.

VocLab detects:

- Empty identifiers.
- Duplicate identifiers.
- Missing resource types.
- Unsupported resource types.

For example, two rows cannot use the same value in `code`.

### 11.4. Label errors

Preferred labels must satisfy certain requirements.

VocLab checks that:

- A preferred label exists.
- Its language is specified.
- The language is included among the available vocabulary languages.
- The same language is not repeated in preferred labels within a single resource.

The application also checks language codes used in other linguistic fields.

For example, if a vocabulary only declares:

```text
es,en
```

it cannot use the following label:

```text
Jeux vidéo@fr
```

unless `fr` is first added to its available languages.

### 11.5. Relationship errors

VocLab checks the consistency of semantic relationships.

Detected issues may include:

- References to nonexistent resources.
- Circular hierarchical relationships.
- Associative relationships between concepts on the same hierarchical path.
- References to resources that are not collections.
- Membership cycles between collections.

To correct these problems, review the identifiers and relationship structures.

### 11.6. Reviewing a pending vocabulary

If a vocabulary remains in the `pending` status, the user can access its review.

VocLab displays the detected errors to help locate them.

Messages may include references to the affected rows and resources.

The recommended procedure is:

1. Open the pending vocabulary.
2. Review the list of errors.
3. Identify the affected rows and columns.
4. Select **Edit**.
5. Correct the required values.
6. Save the changes.
7. Check the validation status again.

This process can be repeated until the vocabulary becomes valid.

### 11.7. Review recommendations

Before considering a vocabulary complete, check that:

- All resources have unique identifiers.
- Preferred labels are appropriate.
- Languages are correctly declared.
- No circular hierarchical relationships exist.
- Associative relationships are justified.
- References point to existing resources.
- Definitions and notes are consistent.
- Collections contain the intended resources.

Automatic validation checks formal rules and certain semantic constraints, but it does not replace intellectual review of the vocabulary.

A vocabulary may successfully pass automatic validation while still containing questionable terminological or conceptual decisions.

## 12. Browsing and visualizing vocabularies

### 12.1. Opening a vocabulary

To browse a vocabulary:

1. Access the vocabulary list.
2. Locate the desired vocabulary.
3. Select **View**.

When the vocabulary is valid, VocLab displays its metadata and provides several exploration tools.

The vocabulary browsing page allows concepts and their relationships to be examined from different perspectives.

### 12.2. Vocabulary metadata

The vocabulary browsing page provides general information about the vocabulary, including its title, description, base URI, prefix and available languages.

This information helps identify the vocabulary and understand the scope of its content.

### 12.3. Browsing tools

VocLab provides different views for exploring vocabulary content.

These views allow users to locate concepts through their labels, navigate hierarchical structures, examine collections and explore relationships between resources.

The different views provide complementary approaches to browsing the same vocabulary.

### 12.4. Alphabetical browsing

Alphabetical browsing allows concepts to be located according to their labels.

This approach is particularly useful when the user knows the designation of the concept being searched for but does not know its position within the hierarchy.

Selecting a concept provides access to its detailed information.

### 12.5. Hierarchical browsing

Hierarchical browsing represents the vocabulary through its broader and narrower relationships.

Root concepts provide entry points into the hierarchy. From these concepts, users can navigate to more specific concepts.

The hierarchy is constructed from the relationships defined in the `broader` column.

When a concept has several broader concepts, it may be accessible through different hierarchical paths.

This view helps users understand the organization of the vocabulary and identify potential structural problems.

### 12.6. Browsing collections

Collections provide another way to explore vocabulary resources.

Instead of following conceptual hierarchies, this view allows resources to be browsed according to their membership in collections.

Collections may contain concepts and other collections.

Collection browsing is particularly useful when concepts need to be grouped according to criteria that are independent of their hierarchical relationships.

### 12.7. Concept records

Concept records display the information associated with an individual concept.

Depending on the data available, a record may contain:

- Resource identifier.
- Preferred labels.
- Alternative labels.
- Hidden labels.
- Notations.
- Definitions.
- Scope notes.
- Broader concepts.
- Narrower concepts.
- Related concepts.
- Collections to which the concept belongs.
- Mappings to other vocabularies.

Relationships with other resources allow users to navigate between concept records.

External mappings are displayed according to their corresponding mapping types.

When external identifiers correspond to web addresses, they are displayed as links.

### 12.8. Searching vocabulary content

VocLab provides search tools for locating vocabulary resources.

Searching allows users to access concepts without having to navigate manually through the hierarchical structure.

The available labels and other descriptive information facilitate resource identification and retrieval.

Selecting a result provides access to the corresponding resource information.

### 12.9. Graph visualization

VocLab provides a graph-based representation of vocabulary resources and their semantic relationships.

Graph visualization allows concepts and their connections to be examined visually.

Resources are represented as nodes, while relationships are represented as connections between nodes.

This view provides a complementary approach to hierarchical and alphabetical browsing, particularly when concepts have multiple hierarchical or associative relationships.

Graph visualization can help identify:

- Groups of closely connected concepts.
- Concepts with multiple relationships.
- Isolated or weakly connected resources.
- Connections between different areas of the vocabulary.
- Potential problems in the conceptual structure.

The graph is generated from the vocabulary data. It is not a graphical editor.

To modify concepts or relationships, use the vocabulary editing interface.

### 12.10. RDF import reports

When a vocabulary has been imported from an RDF file, VocLab provides access to the corresponding import report.

The report contains information about the import process, including detected issues, warnings and statistics.

It allows users to identify RDF elements that have not been incorporated into the internal VocLab model and review the results of the transformation.

The report can be viewed again from the vocabulary browsing page and downloaded as a TXT file.

Changes made through the table editor do not remove the stored report.

When a new RDF source file replaces the vocabulary content, the corresponding new report replaces the previous one.

When the content is replaced with a tabular source file, the previous RDF import report is removed.

Viewing and downloading the RDF import report is restricted to users with editing permissions for the vocabulary.

### 12.11. Recommendations for browsing vocabularies

The different browsing and visualization tools should be used together.

Alphabetical browsing is useful for locating known concepts, hierarchical browsing helps examine conceptual organization, and collections provide access through alternative grouping criteria.

Concept records allow detailed information to be reviewed, while graph visualization facilitates the exploration of connections between resources.

These tools can also be used during vocabulary development to complement automatic validation and identify issues that require intellectual review.

## 13. Vocabulary statistics

### 13.1. Purpose of vocabulary statistics

VocLab provides statistical information describing vocabulary content and structure.

Statistics help users understand vocabulary characteristics, identify potential problems and assess the distribution of descriptive properties and semantic relationships.

They complement validation and visualization tools.

### 13.2. General statistics

Statistical information includes measures related to:

- Total number of resources.
- Number of concepts.
- Number of collections.
- Number of concept schemes.
- Languages used.
- Preferred labels.
- Alternative labels.
- Hidden labels.
- Notations.
- Definitions.
- Scope notes.

These indicators provide an overview of vocabulary composition.

### 13.3. Relationship statistics

VocLab also calculates information related to semantic organization:

- Hierarchical relationships.
- Associative relationships.
- External mapping relationships.
- Root concepts.
- Leaf concepts.
- Concepts with descendants.
- Concepts without relevant connections.
- Maximum hierarchy depth.
- Average number of narrower concepts.

These measures allow different structural characteristics of the vocabulary to be analyzed.

### 13.4. Quality and coverage indicators

The application includes indicators designed to describe the coverage of certain properties.

These include measures related to:

- Terminological equivalence.
- Concept connectivity.
- Descriptive enrichment.
- Annotation coverage.
- Ambiguity.
- External mappings.

These indicators are useful when reviewing a vocabulary, although they must be interpreted according to their definitions and the domain being represented.

For example, a higher number of associative relationships does not necessarily indicate a higher-quality vocabulary.

### 13.5. Concept statistics

VocLab allows statistical information related to individual concepts to be examined.

These data facilitate the analysis of concept characteristics and their participation in the vocabulary structure.

They can be used to identify insufficiently documented concepts or concepts with few relationships.

### 13.6. Exporting statistics

The application allows statistical information to be downloaded in CSV format.

This functionality facilitates further processing using spreadsheets and data analysis tools.

It can be used to compare different versions of a vocabulary or document the results of an activity.

## 14. Exporting vocabularies

### 14.1. Available formats

VocLab allows vocabularies that have successfully passed validation to be exported in different tabular and RDF formats.

| Format | Extension | Purpose |
|---|---|---|
| CSV | `.csv` | Editing and exchanging tabular data. |
| TBL | `.tbl` | Exchanging tab-separated data. |
| Turtle | `.ttl` | RDF representation using a compact textual syntax. |
| RDF/XML | `.rdf` | RDF representation using XML. |

Tabular formats allow the data structure used by VocLab to be preserved and reused.

RDF formats represent resources and their relationships through URI identifiers and semantic properties, primarily following the SKOS model.

### 14.2. Tabular export

The CSV and TBL formats allow vocabulary content to be downloaded while preserving its column structure.

To export a vocabulary:

1. Open a valid vocabulary.
2. Locate the export options.
3. Select **CSV** or **TBL**.
4. Save the generated file.

Exported files can be used to review the data, process them using other tools or retain a copy of the vocabulary.

The difference between these formats is the character used to separate columns: commas in CSV and tabs in TBL.

### 14.3. Exporting to Turtle

Turtle is a textual syntax that allows RDF data to be represented in a compact and readable form.

VocLab generates a representation of the vocabulary using SKOS classes and properties, as well as other RDF properties where appropriate.

To export a vocabulary:

1. Open a valid vocabulary.
2. Select **RDF Turtle**.
3. Save the generated file.

For example, a concept may be represented as follows:

```turtle
@prefix skos: <http://www.w3.org/2004/02/skos/core#> .

<https://example.org/vocabularies/video-games/VG001>
    a skos:Concept ;
    skos:prefLabel "Action video games"@en ;
    skos:inScheme <https://example.org/vocabularies/video-games/> .
```

The representation includes the concept URI, its resource type, its labels and its membership in the concept scheme.

Turtle files can be used in RDF-compatible applications, vocabulary editors and knowledge graph management systems.

### 14.4. Exporting to RDF/XML

RDF/XML is another syntax for representing RDF information, using an XML-based structure.

To export a vocabulary:

1. Open the vocabulary.
2. Select **RDF/XML**.
3. Save the generated file.

Turtle and RDF/XML exports represent the same data model, although they use different syntaxes.

The choice of format depends on the requirements of the tool or system in which the vocabulary will be reused.

### 14.5. Automatic generation of SKOS properties

During RDF export, VocLab transforms tabular data into a SKOS-based semantic representation.

In addition to converting labels, definitions and relationships entered in the vocabulary, **VocLab automatically generates certain classes and properties that do not need to be specified in CSV or TSV files**.

These properties complete the RDF representation and express relationships that can be derived from the tabular structure.

#### Identifying the concept scheme and its concepts

VocLab automatically generates statements corresponding to the concept scheme and individual concepts.

| Statement or property | Purpose |
|---|---|
| `rdf:type skos:ConceptScheme` | Identifies the concept scheme. |
| `rdf:type skos:Concept` | Identifies each concept resource. |
| `skos:inScheme` | Links each concept to its concept scheme. |

The scheme URI is obtained from the base URI defined in the vocabulary metadata.

For example, if the base URI is:

```text
https://example.org/vocabularies/video-games/
```

VocLab uses that address to identify the concept scheme.

Concepts automatically receive the `skos:inScheme` property, which establishes their membership in the scheme.

Therefore, **an `inScheme` column does not need to be included in the tabular file**.

#### Identifying top concepts

VocLab automatically identifies concepts that have no broader concept specified in the `broader` column.

These resources are considered top concepts of the scheme.

To represent them, VocLab generates the following properties:

| Property | Purpose |
|---|---|
| `skos:topConceptOf` | Links a top concept to its concept scheme. |
| `skos:hasTopConcept` | Links the scheme to one of its top concepts. |

For example:

```turtle
<https://example.org/vocabularies/video-games/VG001>
    skos:topConceptOf
        <https://example.org/vocabularies/video-games/> .

<https://example.org/vocabularies/video-games/>
    skos:hasTopConcept
        <https://example.org/vocabularies/video-games/VG001> .
```

These properties do not need to be entered in the CSV or TSV file.

To identify a top concept, simply leave its `broader` column empty.

#### Generating inverse hierarchical relationships

In tabular files, hierarchical relationships are specified through the `broader` column, which identifies the broader concept.

For example:

| code | prefLabel | broader |
|---|---|---|
| VG001 | Action video games@en | |
| VG002 | Platform games@en | VG001 |

During RDF export, VocLab generates both directions of the relationship:

- `skos:broader`, from the more specific concept to the broader concept.
- `skos:narrower`, from the broader concept to the more specific concept.

The result can be represented as follows:

```turtle
<https://example.org/vocabularies/video-games/VG002>
    skos:broader
        <https://example.org/vocabularies/video-games/VG001> .

<https://example.org/vocabularies/video-games/VG001>
    skos:narrower
        <https://example.org/vocabularies/video-games/VG002> .
```

**It is not necessary to enter `skos:narrower` relationships in the source file**, because VocLab automatically generates them from `broader` relationships.

#### Representing collections

When a vocabulary contains collections, VocLab identifies them using the `skos:Collection` class.

It also transforms membership relationships specified in the `memberOf` column into `skos:member` properties, which link each collection to its members.

#### Summary of automatically generated properties

| RDF/SKOS class or property | Generation |
|---|---|
| `skos:ConceptScheme` | From the vocabulary base URI. |
| `skos:Concept` | From resources of type `concept`. |
| `skos:Collection` | From resources of type `collection`. |
| `skos:inScheme` | To link each concept to its concept scheme. |
| `skos:topConceptOf` | For concepts without `broader` relationships. |
| `skos:hasTopConcept` | As the inverse relationship from the scheme to its top concepts. |
| `skos:narrower` | As the inverse relationship of `skos:broader`. |
| `skos:member` | From `memberOf` relationships. |

This procedure allows a simple tabular structure to be maintained, avoiding the need for users to enter redundant information.

VocLab generates the complementary statements and relationships required during RDF export.

### 14.6. Export conditions

VocLab only allows vocabularies that have successfully passed validation to be exported.

If a vocabulary is pending review, the detected errors must be corrected before exporting it.

The corresponding access conditions must also be satisfied:

- Users can export valid vocabularies assigned to them.
- Valid public vocabularies can be exported without signing in.
- Private vocabularies can only be exported by users with the appropriate permissions.

### 14.7. Reusing exported vocabularies

Tabular exports facilitate subsequent editing, processing and reimporting vocabulary content into VocLab.

RDF exports allow vocabularies to be reused in applications based on Semantic Web technologies.

They can be used in other vocabulary management systems, RDF repositories and knowledge graph applications.

Automatic export transforms tabular data into a semantic representation, but it does not replace intellectual review of concepts and their relationships.

## 15. Deleting vocabularies

### 15.1. Procedure

Users can delete vocabularies assigned to them.

To do so:

1. Access **My vocabularies**.
2. Locate the corresponding vocabulary.
3. Select **Delete**.
4. Review the confirmation message.
5. Confirm the deletion.

VocLab deletes the vocabulary and its associations with users.

### 15.2. Precautions

**Deletion is permanent and cannot be undone through the user interface.**

Before deleting a vocabulary:

- Check that the correct vocabulary has been selected.
- Download a copy of its data if the vocabulary is valid.
- Retain the original files when necessary.
- Consult the person responsible for the activity if the vocabulary is part of a shared project.

## 16. Troubleshooting

**I cannot sign in.**

> Check that the correct username or email address is being used and that the password has been entered correctly. If you have forgotten your password, use the password recovery link.

**My vocabularies are not displayed.**

> Check that you are signed in using the correct account.
>
> The **My vocabularies** section displays the vocabularies associated with the user.
>
> Public vocabularies belonging to other users are displayed in a separate section.

**I cannot edit a vocabulary.**

> Editing requires signing in and having the appropriate vocabulary permissions. Regular users cannot edit any public vocabulary, but only those assigned to them.

**The CSV file does not pass validation.**

> Check that:
>
> - It contains the expected sixteen columns.
> - The column names are correct.
> - Resources have unique codes.
> - Labels include their corresponding languages.
> - Multivalued fields use `|`.
> - Relationships reference existing resources.

**Relationship errors are displayed.**

> Review the codes entered in `broader`, `related` and `memberOf`.
>
> Check that all identifiers exist and that no circular relationships have been created.
>
> Also check that associative relationships do not connect concepts on the same hierarchical path.

**I cannot export a vocabulary.**

> Export requires the vocabulary to have the `valid` status. If it is pending, the detected errors must be reviewed and corrected.

**I have modified a cell, but the changes have not been saved.**

> Changes made in the table editor must be confirmed using the general **Save changes** button. Moving to another cell or tab does not permanently save the vocabulary.

**I have deleted a concept and new errors have appeared.**

> Other resources may still use its identifier in a relationship. Review the `broader`, `related` and `memberOf` fields to remove or correct references to the deleted concept.

**A public vocabulary is not available without signing in.**

> Public vocabularies must successfully pass validation before becoming available for anonymous access. Check that the vocabulary is marked as public and that its status is `valid`.

## Appendix A. Quick field reference

| Field | Value or content | Example |
|---|---|---|
| `resource_type` | Resource type | `concept` |
| `code` | Local identifier | `VG001` |
| `prefLabel` | Preferred label | `Action video games@en` |
| `altLabel` | Alternative labels | `Action games@en` |
| `hiddenLabel` | Hidden labels | `Acton games@en` |
| `notation` | Additional notation | `GEN-001` |
| `definition` | Definition | `Description of the concept@en` |
| `scopeNote` | Scope note | `Use for...@en` |
| `broader` | Broader concept code | `VG001` |
| `related` | Related concept codes | `VG005\|VG006` |
| `memberOf` | Collection code | `COL001` |
| `exactMatch` | Exact conceptual equivalence | `https://example.org/concept/1` |
| `closeMatch` | Approximate conceptual equivalence | `https://example.org/concept/2` |
| `broadMatch` | Broader external concept | `https://example.org/concept/3` |
| `narrowMatch` | Narrower external concept | `https://example.org/concept/4` |
| `relatedMatch` | Related external concept | `https://example.org/concept/5` |

Multivalued fields use `|` as a separator in tabular files.

In the VocLab editor, these values are displayed on separate lines.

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
| Exact mapping | `skos:exactMatch` |
| Close mapping | `skos:closeMatch` |
| Mapping to a broader concept | `skos:broadMatch` |
| Mapping to a narrower concept | `skos:narrowMatch` |
| External associative mapping | `skos:relatedMatch` |

## Appendix C. Recommendations for developing vocabularies

When developing a controlled vocabulary, the following criteria are recommended.

### Identification

- Use unique and stable identifiers.
- Avoid modifying codes that are already used in relationships.
- Maintain a consistent base URI.
- Define clear conventions for resource codes.

### Terminology

- Use clear and precise preferred labels.
- Avoid unnecessary terminological duplication.
- Incorporate alternative labels when they facilitate retrieval.
- Record languages correctly.
- Use scope notes to resolve ambiguities.

### Conceptual organization

- Construct hierarchies based on justified conceptual relationships.
- Avoid confusing hierarchy with thematic association.
- Review multiple relationships.
- Use collections when resources need to be grouped without modifying the hierarchy.
- Check consistency between different branches.

### Documentation

- Incorporate definitions for concepts that require them.
- Use scope notes to define their meaning more precisely.
- Review equivalences with external resources.
- Maintain consistent description criteria.

### Review

- Run validation after making modifications.
- Review both automatically detected errors and conceptual quality.
- Use visualizations to detect organizational problems.
- Consult statistics to identify insufficiently documented resources.
- Periodically export copies of the vocabulary.

## Appendix D. Sample vocabularies

The VocLab distribution includes several sample vocabularies to help users become familiar with its data model and test its import, editing, validation, visualization and export functionality.

The files are located in the `docs/examples/` directory.

### D.1. Available examples

| Vocabulary | Format | File | Description |
|---|---|---|---|
| COAR | CSV | [coar.csv](examples/coar.csv) | Research resource type vocabulary, useful for working with hierarchies and external mappings. |
| IPTC | CSV | [iptc.csv](examples/iptc.csv) | News media subject category vocabulary containing numerous external mappings. |
| UNESCO Thesaurus | CSV | [unesco-thesaurus.csv](examples/unesco-thesaurus.csv) | Tabular version of the UNESCO Thesaurus, containing concepts, collections and a concept scheme. |
| STW | Turtle | [stw_enriched.ttl](examples/stw_enriched.ttl) | Economics thesaurus in RDF/Turtle enriched with mappings to other vocabularies. |
| UNESCO Thesaurus | RDF/XML | [unesco.rdf](examples/unesco.rdf) | RDF/XML version of the UNESCO Thesaurus for testing RDF import and its transformation into the VocLab tabular model. |

### D.2. Using the examples

To import one of these vocabularies:

1. Sign in and select **New vocabulary**.
2. Enter the corresponding metadata.
3. Select one of the files available in `docs/examples/`.
4. Complete the form and run the import process.
5. Review the validation result.

CSV files directly use the VocLab tabular structure.

Turtle and RDF/XML files are processed by the RDF importer, which transforms recognized properties into the internal model and generates an import report.

### D.3. RDF import considerations

RDF vocabularies may contain classes, properties and structures that are not part of the internal VocLab model.

During import, the application incorporates compatible elements and reports the corresponding warnings and discarded data.

For this reason, a vocabulary imported from RDF does not necessarily preserve all statements contained in the original file.

The STW and UNESCO examples allow this behavior to be examined using relatively large datasets.

### D.4. Recommendations

To become familiar with VocLab, it is recommended to start with COAR because of its small size and then continue with IPTC and the UNESCO Thesaurus to explore larger vocabularies.

RDF files may require additional time and resources during import.

The examples are provided as testing and learning materials. Incorporating them into VocLab does not imply that the application keeps their content synchronized with the original sources.