**English** | [Español](installation-admin.es.md)

[Home](../README.md) | [User guide](user-guide.en.md) | **Installation and administration**

# VocLab: Installation and Administration Manual

**Version 1.0**

## Table of contents

1. [Introduction](#1-introduction)
2. [General system architecture](#2-general-system-architecture)
3. [System requirements](#3-system-requirements)
4. [Installation and configuration](#4-installation-and-configuration)
5. [First run](#5-first-run)
6. [User administration](#6-user-administration)
7. [Vocabulary administration](#7-vocabulary-administration)
8. [Customizing VocLab](#8-customizing-voclab)
9. [Security](#9-security)
10. [Backup and maintenance](#10-backup-and-maintenance)
11. [Troubleshooting](#11-troubleshooting)
12. [Final installation checklist](#12-final-installation-checklist)

## 1. Introduction

### 1.1. What is VocLab?

VocLab is a web application for creating, editing, validating, browsing and publishing controlled vocabularies. It supports importing tabular and RDF sources, editing vocabulary content through a table editor, and exporting data in tabular and SKOS/RDF formats.

### 1.2. User roles

VocLab supports two user roles:

- **Administrator (`admin`).** Can create, edit and delete user accounts, assign roles and manage all registered vocabularies.
- **User (`user`).** Can create vocabularies and manage those assigned to their account.

Visitors can browse public vocabularies that have successfully passed validation without signing in.

### 1.3. Scope of this manual

This manual describes the system requirements, installation, configuration and routine administration tasks of VocLab. It also explains how to customize the interface, maintain third-party libraries, perform backups and troubleshoot common issues.

Preparing source files, editing concepts and relationships, and using the vocabulary browsing views are covered in the [VocLab User Guide](user-guide.en.md).

## 2. General system architecture

### 2.1. Application architecture

The web browser provides the browsing and editing interface. PHP implements the application logic and connects to MySQL through PDO. MySQL stores user accounts, vocabulary assignments and vocabulary data. Password recovery emails are sent through a local mail transfer agent.

### 2.2. Source code organization

| Directory | Contents |
|---|---|
| Application root | PHP pages providing access to the various VocLab features. |
| `.htaccess` | Apache URL rewriting rules. |
| `app/` | Application logic, authentication, data management, import, validation and export. |
| `assets/css/` | VocLab-specific CSS stylesheets. |
| `assets/img/` | Images, logos and graphical resources. |
| `assets/js/` | Application-specific JavaScript functions. |
| `assets/vendor/` | Third-party libraries bundled with the distribution. |
| `config/` | Installation configuration. |
| `docs/` | Application manuals and sample vocabularies. |
| `lang/` | User interface translations. |
| `sql/` | Initial database schema and database upgrade scripts. |

### 2.3. Third-party libraries

| Library | Purpose |
|---|---|
| Bootstrap | Responsive design and user interface components. |
| Bootstrap Icons | Icons for buttons, menus and other visual elements. |
| Tabler Icons | Locally embedded SVG icons for vocabulary browsing controls. |
| Tabulator | Displaying and editing tabular data. |
| D3.js | Visualization of structures and relationships. |
| PHPMailer | Sending emails. |
| HARDf | Parsing Turtle and N-Triples. The bundled version includes an RDF/XML parser developed for VocLab using XMLReader and DOM. |
| Swagger UI | Interactive API documentation generated from OpenAPI definitions. |

Dependencies are included in the distribution. Installation does not require Composer, npm or a compilation process.

Some libraries are initially loaded from a CDN and have local fallbacks. Swagger UI uses local files in `assets/vendor/swagger-ui/`; Tabler icons used in browsing views are embedded as SVG in the interface.

Preserve the libraries and their license notices when copying or updating the application. Component and license information is available in [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md).

## 3. System requirements

### 3.1. Technical requirements

The following configuration is recommended for a new installation:

- **Apache HTTP Server 2.4**, with PHP support and the `mod_authz_core` and `mod_rewrite` modules enabled. The directory configuration must allow the URL rewriting and access protection rules defined in the `.htaccess` files distributed with VocLab to be applied.
- **PHP 8.4**, with session support and the `pdo_mysql` and `mbstring` extensions.
- **MySQL 8.4 LTS**.
- **HTTPS**, with a valid TLS certificate.
- **Postfix** or another `sendmail`-compatible mail transfer agent for password recovery.

RDF/XML import requires the **`XMLReader` and `DOM`** extensions in the PHP environment running VocLab. The application also uses functions provided by `filter`, `hash`, `json`, `pcre` and `ctype`, which are generally available in PHP 8.4 installations.

The `mbstring` extension is used for text processing, including the API's alphabetical indexes.

The `intl` extension is optional. When available, it provides language-aware collation and localized language names in operations that use these features. Its absence does not prevent API access.

The versions listed above are recommended for new installations. Other combinations of server software and versions should be tested in the target environment.

### 3.2. PHP configuration

Review the upload size, memory and execution time limits of the PHP environment handling web requests.

The following values can be used as a starting point for files of up to 20 MB:

```ini
upload_max_filesize = 20M
post_max_size = 24M
memory_limit = 256M
max_execution_time = 120
```

The value of `post_max_size` must be greater than that of `upload_max_filesize`. Adjust these limits according to the available server resources and the expected size of the vocabularies to be imported.

### 3.3. Access requirements

Installing VocLab requires access to the web publishing directory, permissions to create or configure the database, and access to the server configuration or assistance from the server administrator.

An operational email service is also required to enable password recovery.

Once the installation is complete, routine administration tasks are performed through the web interface.

## 4. Installation and configuration

### 4.1. Preparing the installation

Prepare Apache, PHP and MySQL according to the system requirements. VocLab can be deployed in the root directory of a website or in a subdirectory, for example, `https://example.org/voclab`.

Complete the initial administrator account configuration before making the application publicly accessible.

### 4.2. Copying the application files

Extract the distribution archive and copy its contents to the appropriate directory on the web server.

For example, an Apache installation on Ubuntu could use the following directory:

```text
/var/www/html/voclab/
```

Preserve the directory structure. Ensure that the PHP files, resources in `assets/`, third-party libraries in `assets/vendor/`, configuration template `config/config.example.php`, SQL schema and hidden `.htaccess` files have been transferred.

The `docs/` directory contains the application manuals and several sample vocabularies, available in `docs/examples/`.

These files can be used to become familiar with VocLab and test its import, validation and export procedures. However, they are not required to run the application.

### 4.3. Creating the database

Create a separate database and a dedicated MySQL account for VocLab.

In the following example, replace the password placeholder with a password chosen for the installation:

```sql
CREATE DATABASE voclab
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE USER 'voclab_user'@'localhost'
IDENTIFIED BY 'REPLACE_WITH_YOUR_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, INDEX, REFERENCES
ON voclab.*
TO 'voclab_user'@'localhost';
```

If MySQL is running on a different server, adjust the host from which the database connection is authorized.

If the database and account are provided by a hosting service, use the connection details supplied for that installation.

### 4.4. General configuration

The VocLab distribution includes the `config/config.example.php` file as a configuration template. For security reasons, the final configuration file is not distributed, as it contains information specific to each installation.

Create a copy of `config/config.example.php` in the same directory and name it `config.php`.

On Linux systems, this can be done by running the following command from the VocLab root directory:

```bash
cp config/config.example.php config/config.php
```

This operation can also be performed using a file manager or an FTP client.

Edit `config/config.php` to specify the MySQL connection details, the public URL of the application and the email sender information.

Example:

```php
<?php

return [
    'db_host' => 'localhost',
    'db_name' => 'voclab',
    'db_user' => 'voclab_user',
    'db_pass' => 'REPLACE_WITH_CONFIGURED_PASSWORD',
    'db_charset' => 'utf8mb4',

    'app_name' => 'voclab',
    'app_url' => 'https://example.org/voclab',

    'mail_from' => 'noreply@example.org',
    'mail_from_name' => 'VocLab',
];
```

| Parameter | Description |
|---|---|
| `db_host` | Address of the MySQL server. |
| `db_name` | Database name. |
| `db_user` | MySQL connection username. |
| `db_pass` | Password of the MySQL account. |
| `db_charset` | Character set used for the database connection. |
| `app_name` | Application identifier. |
| `app_url` | Full public URL without a trailing slash. Used to generate password recovery links and the URLs advertised by the JSKOS capabilities service. |
| `mail_from` | Email address used as the sender. |
| `mail_from_name` | Name displayed as the email sender. |

The `config/config.php` file contains sensitive information and must not be shared or included in public repositories. Preserve the local configuration file when updating VocLab.

### 4.5. Database initialization

When a new, empty database is used, VocLab automatically creates the required tables from `sql/schema.sql` during the first database connection.

The initial schema includes tables for users, vocabularies, vocabulary assignments and password recovery, as well as an initial administrator account.

To update an existing installation containing data, follow the procedure described in [Backup and maintenance](#10-backup-and-maintenance).

### 4.6. Email configuration

VocLab uses PHPMailer and a local `sendmail`-compatible mail transfer agent, such as Postfix.

The PHPMailer library is included in `assets/vendor/phpmailer/`. The executable used is:

```text
/usr/sbin/sendmail
```

Ensure that the mail transfer agent is operational, that the PHP process can execute `sendmail`, and that the sender specified in `config/config.php` is valid for the mail server.

This mechanism allows emails to be sent without storing SMTP credentials in VocLab.

Once a test account has been created:

1. Open the sign-in form.
2. Select **Forgot your password?**
3. Enter the email address of the test account and request password recovery.
4. Check that the message is received and that the link opens the correct installation.
5. Complete the password reset process and verify that it is possible to sign in using the new password.

If the email is not received, check the mail transfer agent logs and the recipient's spam folder.

### 4.7. Directory protection

Preserve the `.htaccess` files located in internal directories and ensure that Apache applies their rules.

Before making the installation publicly accessible, verify that direct web access to `config/config.php` and other protected internal files is denied.

Store MySQL dumps, configuration backups and temporary files containing application data outside the public web directory.

### 4.8. URL configuration

VocLab uses clean URLs through the Apache `mod_rewrite` module. The rewriting rules are defined in the `.htaccess` file located in the application root directory.

On Debian or Ubuntu installations, check whether the module is enabled:

```bash
sudo apache2ctl -M | grep rewrite_module
```

If the module is not enabled, run:

```bash
sudo a2enmod rewrite
sudo apache2ctl configtest
sudo systemctl reload apache2
```

The Apache configuration for the installation directory must allow the URL rewriting and access protection directives used in the `.htaccess` files. This can be achieved using `AllowOverride FileInfo AuthConfig` or an equivalent configuration.

Ensure that the `.htaccess` file in the VocLab root directory has been copied, together with the `.htaccess` files located in internal directories.

URLs are generated according to the application installation path, allowing VocLab to be deployed either in the root directory of a website or in a subdirectory.

The main URL patterns are listed below:

| URL | Function |
|---|---|
| `/` | Home page. |
| `/voc/` | Vocabulary catalogue. |
| `/voc/{alias}` | Vocabulary browsing. |
| `/voc/{alias}/{code}` | Vocabulary resource browsing. |
| `/admin/voc` | Vocabulary management. |
| `/admin/voc/new` | Vocabulary creation. |
| `/admin/voc/{alias}/edit` | Vocabulary editing. |
| `/admin/voc/{alias}/permissions` | Permissions and collaborator management. |
| `/admin/voc/{alias}/delete` | Vocabulary deletion. |
| `/export/{alias}/{format}` | Vocabulary export. |
| `/admin/users` | User management. |
| `/admin/users/new` | User creation. |
| `/admin/users/{id}/edit` | User editing. |
| `/admin/users/{id}/delete` | User deletion. |
| `/admin/setup` | Initial administrator configuration. |
| `/login` | Sign in. |
| `/logout` | Sign out. |
| `/forgot-password` | Password recovery request. |
| `/reset-password?token=...` | Password reset. |
| `/language` | Interface language change. |
| `/account/profile` | Personal profile of the authenticated user. |
| `/api/jskos/...` | JSKOS query operations. |
| `/api/skosmos/...` | Skosmos query operations. |
| `/api/docs/` | Interactive API documentation. |
| `/docs/api/openapi.json` | Main OpenAPI definition in English. |
| `/docs/api/openapi.es.json` | OpenAPI definition in Spanish. |

These URL patterns are relative to the VocLab installation root.

Access to management operations is subject to authentication and user permissions. Deletion operations require POST requests and are protected by CSRF tokens.

Legacy URLs based on PHP files and query parameters remain supported for compatibility with existing links.

### 4.9. Read-only API and interactive documentation

VocLab provides two query interfaces: a subset of the JSKOS API under `/api/jskos/` and a subset of the Skosmos API under `/api/skosmos/`. These paths are relative to the installation root.

The distribution implements 36 operations: 11 JSKOS and 25 Skosmos operations. Detailed reference information is maintained in the OpenAPI files rather than duplicating every parameter description in this manual.

The API provides unauthenticated access only to public vocabularies that have passed validation. Signing in does not extend the visibility of data available through these interfaces.

Queries use GET. OPTIONS supports CORS checks. The API does not provide vocabulary creation, editing or deletion operations.

Skosmos RDF data operations support JSON-LD, Turtle and RDF/XML. The `format` parameter takes precedence over negotiation through the `Accept` header. Other operations use the formats specified in their reference.

The main files and directories are:

| File or directory | Purpose |
|---|---|
| `api.php` | Entry point for JSKOS and Skosmos requests. |
| `app/api_*.php` | Queries, parameter validation and response construction. |
| `api_docs.php` | Public interactive documentation page. |
| `docs/api/openapi.json` | Main reference in English. |
| `docs/api/openapi.es.json` | Reference in Spanish. |
| `assets/vendor/swagger-ui/` | Local Swagger UI files and license notices. |

Installation checks:

1. Open `/api/jskos/status` and verify that it advertises the correct installation URLs.
2. Open `/api/docs/` and check that the JSKOS and Skosmos groups appear.
3. Execute a query against a public, valid vocabulary.
4. Verify that the documentation changes between English and Spanish through the language selector.

The examples use vocabularies and aliases from the demonstration instance. Other installations must substitute identifiers belonging to their available vocabularies.

The definitions are directly available as [OpenAPI in English](api/openapi.json) and [OpenAPI in Spanish](api/openapi.es.json).

## 5. First run

### 5.1. Initial administrator configuration

The initial database schema creates an `admin` account whose password has not yet been configured.

When VocLab is opened for the first time, a form is displayed requesting the administrator's full name, email address and password. The password must be confirmed.

The `admin` username is fixed during this procedure. Once the information has been saved, the administrator can sign in using the newly configured password.

### 5.2. Signing in

Sign in using a username or email address and the corresponding password.

The application displays the available operations according to the role assigned to the account.

### 5.3. Initial checks

1. Sign in and sign out using the administrator account.
2. Open **User management** and create a test account.
3. Import one of the sample CSV vocabularies included in `docs/examples/`, edit it, validate its content and export it.
4. Import `docs/examples/unesco.rdf` or `docs/examples/stw_enriched.ttl` and verify that the import report can be viewed and downloaded.
5. Change the user interface language and test password recovery.

## 6. User administration

### 6.1. Accessing user management

Users with the `admin` role have access to the **User management** section.

From this section, administrators can view, create, edit and delete user accounts. The list distinguishes between administrators and regular users and displays the operations available for each account.

### 6.2. Creating users

The user creation form allows a single account or a batch of accounts to be created, for example, at the beginning of a teaching activity.

Enter one line per user, containing six comma-separated fields in the following order:

```text
username,full_name,email,password,role,preferred_language
```

Example of two user records:

```csv
student001,Alice Smith,alice.smith@example.org,TemporaryPassword01,user,en
student002,James Brown,james.brown@example.org,TemporaryPassword02,user,en
```

| Field | Description |
|---|---|
| `username` | Identifier used to sign in. |
| `full_name` | Full name of the user. |
| `email` | Email address. |
| `password` | Initial password, containing at least eight characters. |
| `role` | User role: `admin` or `user`. |
| `preferred_language` | Preferred user interface language. |

Enter the records in **User management**, execute the account creation process and review the results.

VocLab checks the required fields, email address format, user roles and duplicate records. If errors are detected in the batch, the application reports the issues and stops the account creation process.

### 6.3. Recommendations for educational environments

Use a naming convention that makes it easy to identify groups of accounts, for example, `student001`, `student002` and `student003`.

Assign each student an individual account with the `user` role, a unique password and a valid email address.

Provide initial credentials individually and restrict the `admin` role to those responsible for managing the installation.

### 6.4. Editing users

In **User management**, select **Edit** next to the corresponding account.

The form allows the username, full name, email address, role and preferred language to be modified.

To change the password, enter and confirm the new password. If both password fields are left empty, the existing password is retained.

Save the form to apply the changes.

### 6.5. Assigning roles

Assigning the `admin` role grants global permissions over user accounts and vocabularies.

Assigning the `user` role restricts vocabulary management to those vocabularies assigned to that account.

The initial `admin` account is subject to restrictions that protect its username and role.

### 6.6. Deleting users

Locate the account in **User management**, select **Delete** and confirm the operation.

VocLab prevents the deletion of the initial `admin` account and any accounts that still have associated vocabularies.

Review these associations before deleting an account. The user interface in this version does not provide a dedicated operation for transferring vocabularies between users.

Account deletion is permanent.

### 6.7. Personal profile

Any authenticated user can open **My profile** by selecting their name in the header. The corresponding route is `/account/profile`.

The form supports changes to the account's full name, email address, preferred language and password. It does not allow changes to the username or role.

The email address must have a valid format and must not belong to another account. Changing the email address or password requires the current password.

A new password must be entered and confirmed. Leaving both new-password fields empty preserves the existing password.

After saving, VocLab refreshes the session information and applies the selected preferred language. Changes to the email address or password invalidate the account's other sessions and outstanding password reset links, while retaining the session used to make the change.

Administrative account management remains available through **User management**.

## 7. Vocabulary administration

### 7.1. Accessing vocabularies

The home page displays the vocabularies accessible to the user.

Administrators have two separate listings for managing public and private vocabularies. Both display the ID, alias, title, description, creator, available languages, creation date and available operations.

The listings support searching by alias, title, description or creator and sorting by any data column. These features facilitate the management of installations containing large numbers of vocabularies and users.

Regular users have a public vocabulary listing and a separate listing containing vocabularies they own or have been assigned as collaborators.

The [VocLab User Guide](user-guide.en.md) describes how to use the listings and the available operations.

### 7.2. Creating vocabularies

To create a vocabulary, select **New vocabulary**, enter its metadata, optionally attach a source file, select the visibility setting and save.

VocLab processes the content and performs the corresponding validation checks. If no source file is provided, VocLab creates a vocabulary containing only a concept scheme.

| Field | Description |
|---|---|
| Alias | Mandatory and unique identifier within the installation. Supports up to 64 ASCII characters: letters, numbers, hyphens and underscores. |
| Title | Name of the vocabulary. |
| Description | Information about its content and purpose. |
| Base URI | Identifier used as the base for resource URIs. |
| Prefix | Required vocabulary abbreviation, without the trailing colon. |
| Available languages | Languages used in the vocabulary content. |
| Source file | Optional tabular or RDF file containing the data to be imported. |
| Visibility | Indicates whether the vocabulary can be publicly accessed once it is valid. |

Aliases are stored in lowercase, and their uniqueness is enforced by a database constraint. They are used to generate vocabulary browsing, management and export URLs. They are not part of the RDF identifiers of vocabulary resources.

Changing a vocabulary alias changes the URLs of the vocabulary and all its resources. Links based on the previous alias are not automatically redirected. It is therefore recommended to preserve the aliases of vocabularies whose links have been published or shared.

### 7.3. Import and storage

VocLab supports tabular sources in CSV and TSV formats, as well as RDF vocabularies in Turtle (`.ttl`), N-Triples (`.nt`) and RDF/XML (`.rdf`, `.xml` or `.rdfxml`).

The tabular model retains its sixteen original columns and accepts an optional final column named `otherProperties`. Existing sixteen-column files remain compatible.

The importer converts resources and recognized SKOS properties into the internal VocLab tabular format, which provides the basis for editing, validation and export.

Additional properties and RDF classes on selected SKOS resources, together with connected blank-node structures, are preserved in `otherProperties`. Resource selection and conversion can still produce warnings; review the import report.

MySQL stores vocabulary metadata, the filename and the tabular content used for editing. RDF sources are converted to VocLab’s internal CSV format. A JSON import report preserves validation results, statistics and warnings.

Converted tabular content does not replace a copy of the original RDF document. Archive the original separately when it needs to be retained.

The report contains the validation results, statistics and warnings. It can be reopened from the vocabulary view and downloaded as a TXT file.

VocLab retains the report of the most recent RDF import. Changes made through the table editor preserve this report.

When the source file is replaced with another RDF file, the report of the new import is stored. When the source file is replaced with a tabular file, the previous RDF import report is removed.

#### Configuration and namespaces

The `voclab_vocabularies` table includes the nullable JSON field `settings`. It stores extensible per-vocabulary configuration without requiring a new database column for each additional option.

Currently, it contains additional namespace definitions. For example:

```json
{
  "namespaces": {
    "dc": "http://purl.org/dc/elements/1.1/",
    "schema": "https://schema.org/"
  }
}
```

`NULL` means no custom configuration. The vocabulary’s own prefix and base URI remain in their separate fields and are required.

The standard namespaces `rdf`, `rdfs`, `skos`, `owl` and `xsd` are predefined by the application and need not be stored in `settings`. Owners and administrators manage additional prefixes through vocabulary editing.

RDF import merges namespaces before generating CSV. If an imported prefix conflicts with an existing definition, the existing definition is preserved and an alias is assigned to the imported namespace. The resulting settings are saved with the content.

The optional `otherProperties` column belongs to the tabular content, not to `settings`. Its syntax, editing and display are described in the [user guide](user-guide.en.md#additional-rdf-properties-otherproperties).

### 7.4. Editing vocabularies

Both vocabulary metadata and content can be updated from the editing interface.

There are two main operations:

- **Replace source file.** Allows a tabular or RDF file to be imported, replacing the vocabulary content.
- **Table editor.** Allows records to be edited directly through the Tabulator-based table editor.

When changes are saved, VocLab validates the content again.

The [VocLab User Guide](user-guide.en.md) describes how to use the table editor.

Authorized users can also edit resources from their browsing records. This workflow validates the resulting vocabulary before saving and rejects changes if errors remain. Changes affecting multiple rows are stored in a single transaction, and VocLab checks that the vocabulary has not changed since the form was opened.

This feature adds `vocabulary_resource_editor.php` at the application root, `app/vocabulary_resource_editor.php`, and the scripts `assets/js/vocabulary_resource_editor.js` and `assets/js/vocabulary_resource_picker.js`. Copy them together with the other modified files when updating an installation. This feature requires no additional database schema changes.

### 7.5. Validation

The validation process checks the data structure, identifiers, labels and languages.

It also checks references between resources, hierarchical and associative relationships, and collection membership.

VocLab reports any detected issues so that they can be corrected. Vocabularies that successfully pass these checks are identified as valid.

If unresolved errors remain, review the validation report before publishing or exporting the vocabulary.

### 7.6. Publishing vocabularies

Private vocabularies require the appropriate viewing permissions.

For a vocabulary to be accessible without signing in, it must be **marked as public** and **have successfully passed validation**.

Administrators can change the visibility setting from the vocabulary editing interface.

Public, valid vocabularies are also available through the JSKOS and Skosmos interfaces. The API applies public visibility rules even when a request originates from an authenticated session.

The alias identifies the vocabulary in Skosmos routes and can act as an additional selector in operations that support it. Changing the alias also affects API links based on that alias.

### 7.7. Exporting vocabularies

| Format | Description |
|---|---|
| CSV | Comma-separated tabular data. |
| TBL | Tab-separated tabular data. |
| Turtle | RDF representation using Turtle syntax. |
| RDF/XML | RDF representation using XML syntax. |

Exporting a vocabulary requires it to be valid and the user to have the appropriate viewing permissions.

Valid public vocabularies can also be exported without signing in.

In Turtle and RDF/XML exports, VocLab uses the base URI as the scheme identifier and automatically generates `skos:inScheme` for both concepts and collections.

### 7.8. Deleting vocabularies

Locate the vocabulary in the vocabulary list, select **Delete** and confirm the operation.

This operation also removes its associations with user accounts.

Before deleting a vocabulary that needs to be preserved, export it or verify that a backup is available.

The user interface does not provide an operation to undo vocabulary deletion.

## 8. Customizing VocLab

### 8.1. Customizing the user interface

Make customizations in VocLab-specific files.

Keep a copy of these changes so that they can be reapplied when updating the application.

### 8.2. Visual styles

VocLab-specific styles are defined in `assets/css/style.css`.

This file allows colors, typography, spacing, headers and user interface components to be customized.

To adjust the visual design, add or modify the VocLab CSS rules that complement Bootstrap.

Test the changes on both desktop and mobile devices.

### 8.3. Logo and graphical resources

Graphical resources are located in `assets/img/`.

When replacing a logo, the original filename can be retained to preserve existing references. If a different filename is used, update the corresponding references in the user interface.

SVG is a suitable format for logos displayed at different resolutions.

### 8.4. User interface components

Common components, such as the header and the user identification area, are generated primarily by `app/layout.php`.

This file also centralizes the loading of stylesheets and JavaScript libraries.

Modifying these components may require knowledge of PHP and HTML. After applying the changes, verify that navigation and access to the application continue to work correctly.

### 8.5. Customizing text and languages

The distribution includes Spanish and English translations in `lang/es.php` and `lang/en.php`.

Each file contains the keys used by the application and their translated values:

```php
return [
    'language_name' => 'English',
    'save' => 'Save',
    'cancel' => 'Cancel',
    // ...
];
```

To modify a text string, edit its value while preserving the corresponding key.

For example:

```php
'save' => 'Save changes',
```

To add a new language:

1. Copy one of the existing language files and rename it using the corresponding language code, for example, `lang/fr.php`.
2. Specify the name of the language in its own language using `language_name`, for example, `Français`.
3. Translate the values while preserving all key identifiers.
4. Save the file and verify that the language appears in the language selector.

VocLab automatically detects the language files in `lang/`. If `language_name` is missing, the application uses the language code from the filename as a fallback.

User interface languages are managed independently of the languages available in each vocabulary.

#### Translating the API documentation

Interface text and the API reference are translated separately.

The main reference is in English and is stored in `docs/api/openapi.json`. Translations follow the pattern `docs/api/openapi.{language}.json`, using the same language code as the corresponding file in `lang/`.

For example:

| Interface | API reference |
|---|---|
| `lang/en.php` | `docs/api/openapi.json` |
| `lang/es.php` | `docs/api/openapi.es.json` |
| `lang/it.php` | `docs/api/openapi.it.json` |
| `lang/fr.php` | `docs/api/openapi.fr.json` |

To add a reference translation:

1. Copy the main definition and name the file for the corresponding language.
2. Translate titles, summaries and descriptions.
3. Preserve routes, identifiers, parameter names, types, constraints, internal references and response structures.
4. Retain example data and actual API messages unless explicitly adapting them to other valid data.
5. Validate the OpenAPI document and check its presentation at `/api/docs/`.

The page automatically selects the document corresponding to the interface language. If no readable file exists for that language, it uses the main English reference.

Adding an interface language in `lang/` does not require an API translation. A reference translation added later is detected automatically without changing PHP.

The documentation language does not change API response data. The language parameters of each operation continue to control data queries and presentation.

### 8.6. Customizing third-party libraries

Keep customizations in VocLab-specific stylesheets or scripts.

This allows Bootstrap, Tabulator and other libraries in `assets/vendor/` to be replaced or updated without losing installation-specific customizations.

## 9. Security

### 9.1. Authentication and sessions

VocLab uses PHP sessions to identify authenticated users.

Administrative functions require the `admin` role. Operations involving vocabularies check the corresponding access permissions.

Serve the application over HTTPS to protect credentials and sessions during communication with the server.

### 9.2. Passwords

VocLab stores passwords as hashes generated using PHP password functions.

Administrators can set new passwords when creating or editing user accounts.

Use a unique password for each account and provide initial credentials individually.

### 9.3. Password recovery

Users can request a temporary password recovery link by selecting **Forgot your password?**

The link contains a token, remains valid for **30 minutes** and can only be used once.

VocLab enforces a **60-second** interval between repeated password recovery requests for the same account while the corresponding record is retained.

After a password has been reset, previous sessions are invalidated when their status is checked again.

Expired tokens are removed when a new password recovery request is processed.

### 9.4. Protection against unauthorized operations

VocLab verifies account permissions and implements CSRF protection for operations that modify information.

The Apache configuration must enforce the access restrictions described in [Installation and configuration](#4-installation-and-configuration).

### 9.5. Security recommendations

Restrict the `admin` role to users who require it, protect the local configuration file and store backups outside the public web directory.

Keep the server software and third-party libraries up to date and review their logs when issues occur.

## 10. Backup and maintenance

### 10.1. Components to be backed up

| Component | Contents |
|---|---|
| MySQL database | Accounts, roles, preferences, password hashes, vocabularies, tabular content, assignments, vocabulary-specific settings and import reports. |
| Application files | PHP source code, local configuration, stylesheets, images, scripts, interface translations, OpenAPI definitions and translations, libraries and license notices. |

Both components must be preserved to ensure that the installation can be restored.

Protect configuration files and database dumps, as they contain credentials or user account data.

### 10.2. Backing up MySQL

If command-line access is available, a backup can be generated using `mysqldump`:

```bash
mysqldump \
  -u mysql_user \
  -p \
  --single-transaction \
  --default-character-set=utf8mb4 \
  voclab > voclab_backup.sql
```

Replace `mysql_user` and `voclab` with the corresponding values for the installation.

The command prompts for the password and generates a file containing the database structure and data.

Store the file outside the public web directory.

Including the date in the filename helps identify backups, for example:

```text
voclab_backup_2026-11-26.sql
```

### 10.3. Restoring the database

To test the restoration process, use a previously created test database and an account with the required permissions:

```bash
mysql \
  -u mysql_user \
  -p \
  voclab_restore < voclab_backup.sql
```

Replace `mysql_user` and `voclab_restore` with the corresponding values for the target environment.

Ensure that the backup is compatible with the version of VocLab that will be used.

After importing the database, verify user access and check that vocabularies and reports can be viewed.

### 10.4. Updating VocLab

1. Back up the MySQL database and application files.
2. Preserve the local configuration and customizations.
3. Review the changes introduced by the new distribution, including any changes to the MySQL schema.
4. Follow the update instructions for the new version and replace the application files.
5. Restore or adapt the local configuration.
6. Verify that users can sign in, browse existing vocabularies and use the features affected by the update.

The `sql/schema.sql` file is used to initialize new installations.

When updating an existing installation containing data, apply the database schema changes corresponding to the version being deployed.

**Upgrading from version 1.0.0 to version 1.1.0**

Version 1.1.0 introduces the mandatory unique `alias` field and the nullable JSON `settings` field in the `voclab_vocabularies` table.

To upgrade an existing installation, execute the `sql/upgrade_1.0.0_to_1.1.0.sql` script against the VocLab database.

The script performs the following operations:

- Adds the `alias` field to the vocabulary table.
- Automatically assigns an alias to each existing vocabulary based on its ID (`voc1`, `voc2`, etc.).
- Enforces the mandatory and unique nature of the field.
- Adds `settings JSON NULL` for additional per-vocabulary configuration.

The upgrade preserves existing vocabulary identifiers, contents, permissions and dates.

Before executing the script, back up the database and temporarily suspend access to the application. The schema upgrade and replacement of the PHP files must be performed as part of the same maintenance process.

Execute the script only once. New installations do not require it because their initial schema already includes both fields.

If the alias changes were already applied during development and only `settings` is missing, inspect the table structure and apply only the outstanding change:

```sql
ALTER TABLE voclab_vocabularies
    ADD COLUMN settings JSON NULL AFTER import_report;
```

This statement applies only to installations where the column does not yet exist.

After completing the upgrade, verify vocabulary browsing, creation and editing. Automatically assigned aliases can be changed through the metadata editing interface.

For installations predating persistent RDF import reports, check that the schema includes `import_report` and apply the corresponding upgrade if necessary. Then import an RDF vocabulary and verify that its report can be viewed and downloaded as TXT.

If any of these fields are missing, apply the corresponding schema update.

Afterwards, import an RDF vocabulary and verify that the report can be reopened and downloaded as a TXT file.

Version 1.1.0 also introduces a clean URL system based on vocabulary aliases. During the upgrade, copy the new `.htaccess` file to the application root directory, enable `mod_rewrite`, and ensure that Apache applies the URL rewriting and internal directory protection rules.

**Upgrading from version 1.1.0 to version 1.2.0**

Version 1.2.0 introduces the JSKOS and Skosmos query interfaces, interactive documentation, personal profiles and improvements to vocabulary browsing and presentation.

Upgrading a standard version 1.1.0 installation does not require additional MySQL schema changes. The existing database and local configuration must be preserved.

The procedure is:

1. Back up MySQL and the application files.
2. Preserve `config/config.php` and installation-specific customizations.
3. Copy the new distribution files, including PHP, CSS, JavaScript, translations and `.htaccess` files.
4. Include `assets/vendor/swagger-ui/`, the definitions in `docs/api/` and the corresponding license notices.
5. Preserve or adapt local interface and API documentation translations.
6. Verify existing accounts and vocabularies, personal profiles, API operations and interactive documentation.

The database account retains the permissions required by the existing installation. Neither the initialization schema nor the upgrade script from 1.0.0 to 1.1.0 needs to be executed again.

### 10.5. Updating third-party libraries

Consult the official repository of the library, download a compatible version, retain a copy of the files bundled with VocLab and test the replacement in a test environment.

Verify the features affected by the update.

For example, test the table editor when updating Tabulator, visualizations when updating D3.js, email delivery when updating PHPMailer, and RDF import when updating HARDf.

When updating Swagger UI, verify definition loading in the available languages and request execution through the documentation. Preserve license notices and check compatibility with the OpenAPI version used by VocLab.

### 10.6. Error logs

When an issue occurs, consult the Apache, PHP, MySQL or mail transfer agent logs, depending on the affected feature.

For an Apache installation on Ubuntu, the error log can be viewed using:

```bash
sudo tail -n 50 /var/log/apache2/error.log
```

The actual location of the log depends on the server configuration.

If PHP runs through PHP-FPM, also consult the logs of that service.

## 11. Troubleshooting

| Issue | What to check |
|---|---|
| Unable to connect to MySQL or create database tables | Review the connection settings in `config/config.php`, MySQL availability and account permissions. Check whether the database has been partially initialized. |
| A file cannot be uploaded | Check its size and the upload limits of the PHP environment running VocLab. |
| RDF/XML import fails | Ensure that the `XMLReader` and `DOM` PHP extensions are enabled. Review the import message and the error log. |
| The RDF import report is not displayed | Check whether the most recent source file was RDF and whether the database schema corresponding to the installed version has been applied. |
| The password recovery email is not received | Check the account email address, sender information and mail transfer agent logs. |
| The password recovery link does not work | Verify `app_url` and use the complete link. If it has expired or has already been used, request a new one. |
| A user account cannot be deleted | Check whether it is the initial `admin` account or whether it still has associated vocabularies. |
| A public vocabulary is not displayed or cannot be exported | Check its validation status, visibility and viewing permissions. |
| Styles, icons or controls are missing | Ensure that the files in `assets/` have been copied and that the browser is not using an outdated cached version. |
| API routes are not found | Check the root `.htaccess`, `mod_rewrite`, PHP files and the installation path used in the request. |
| A vocabulary is missing from the API | Check that it is public and valid and that the requested alias or URI is correct. An authenticated session does not grant API access to private vocabularies. |
| Swagger UI does not start | Check `api_docs.php`, the files in `assets/vendor/swagger-ui/` and browser loading errors. |
| The OpenAPI definition does not load | Check that the JSON file exists, is readable and valid, and has correct internal references. |
| Documentation appears in English with another interface language selected | Check whether `openapi.{language}.json` exists. English is the intended fallback when a translation is unavailable. |
| An example query returns no results | Adapt the alias and URIs to the installation's vocabularies and review search and language parameters. |

## 12. Final installation checklist

- [ ] Apache serves VocLab over HTTPS and prevents access to protected internal files.
- [ ] The local configuration contains the public URL and allows a connection to MySQL.
- [ ] The initial administrator account has been configured and a test account can be created.
- [ ] Vocabularies can be imported, edited, validated, browsed and exported.
- [ ] RDF/XML import has been tested, including reopening and downloading the import report.
- [ ] Password recovery has been tested using a test account.
- [ ] The application files and MySQL database have been backed up, and the restoration process has been tested.
- [ ] Apache has `mod_rewrite` enabled and applies the URL rewriting rules.
- [ ] Direct access to vocabularies and resources, management operations through clean URLs and browser history navigation have been tested.
- [ ] The PHP `mbstring` extension is available in the environment running the application.
- [ ] Personal profiles support saving account details and changing the password of a test account.
- [ ] `/api/jskos/status` advertises the correct installation URLs.
- [ ] The JSKOS and Skosmos interfaces provide access to public, valid vocabularies.
- [ ] `/api/docs/` loads the documentation and supports executing queries.
- [ ] English and Spanish OpenAPI definitions are available.
- [ ] Documentation falls back to English when no translation exists for the selected language.